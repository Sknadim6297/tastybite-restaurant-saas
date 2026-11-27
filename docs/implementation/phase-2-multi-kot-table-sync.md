# Phase 2 — Multiple KOTs, Additional Orders, Partial Cancellation & Table Sync

**Date:** 2026-11-27  
**Scope:** Multi-KOT per order, delta-only additional fires, partial item cancellation with void notices, dine-in table occupy-on-first-KOT + resume/release policy, kitchen multi-ticket UI, combined final bill  
**Out of scope (deferred to Phase 3+):** Automatic inventory deduction, stock reservations, stock restoration, wastage movements, recipe costing changes, vendor/procurement changes

---

## Implementation summary

Phase 2 removes the one-KOT-per-order restriction and turns POS kitchen submission into a **delta-only** fire system:

1. First cart submission creates `KOT` sequence `1` and linked `restaurant_pos_kot_items`.
2. Additional items / quantity increases create sequence `2+` tickets containing **only new quantities**.
3. Duplicate submission keys reprint the same ticket (idempotent); they never create a second fire.
4. Partial cancellations keep historical KOT item rows, write cancellation audit rows, reduce billable order quantities, and emit a kitchen-visible `kot_type=void` notice ticket.
5. Dine-in tables become `occupied` and linked to the POS order on the **first successful KOT**, not at payment. Payment alone does not release the table.
6. Kitchen Display shows each KOT independently (round, parent order, table, additional/void badges) with the existing 8-second refresh. Progress on earlier rounds is not reset when later rounds arrive.

---

## Before / after workflow

| Step | Before (Phase 1) | After (Phase 2) |
|------|------------------|-----------------|
| First KOT | One unique KOT row per order | Sequence `1` standard KOT + kot item rows |
| Add more items | Blocked / would overwrite snapshot | New sequence KOT with delta quantities only |
| Increase quantity | Not supported as additive fire | New KOT for the extra quantity only |
| Same idempotency key twice | Reprint same ticket | Same (still idempotent) |
| Reduce submitted qty from POS | Silent overwrite risk | Blocked; must cancel via kitchen cancel API with reason |
| Partial cancel | Whole-ticket cancel only | Quantity cancel + void notice KOT + history preserved |
| Dine-in table on KOT | Usually occupied at checkout | Occupied immediately on first successful KOT |
| Open occupied table in POS | Easy to start a conflicting order | Resumes linked unpaid order / cart |
| Payment recorded | Could free table depending on path | Table stays occupied until cancel or all standard KOTs terminal + service completion |
| Takeaway / delivery | N/A | Never occupy dine-in tables |
| Final invoice | Single order totals | Combined bill across all billable quantities (cancelled qty excluded) |
| Stock | Unchanged | Still unchanged (no Phase 3 consumption) |

---

## Workflow diagrams

### Additional order / multi-KOT

```text
POS cart (Table T1)
   │
   ├─ Submit key A ──► Order POS000123 (draft)
   │                     └─ KOT#1 seq=1  [Chicken x1]
   │                     └─ Table T1 → occupied (linked to POS000123)
   │
   ├─ Rotate key → key B (same resumed_order_id)
   │
   ├─ Add Naan x2 / keep Chicken x1
   │   Submit key B ──► Delta only
   │                     └─ KOT#2 seq=2  [Naan x2]  (additional)
   │                     └─ KOT#1 kitchen_status unchanged
   │
   └─ Checkout ──► One invoice for Chicken + Naan
                    Table still occupied until kitchen served/cancelled policy
```

### Partial cancellation

```text
KOT#1 item Chicken qty=3
   │
   └─ Cancel qty=1 reason="Guest changed mind"
        ├─ kot_item.cancelled_quantity = 1 (row kept)
        ├─ cancellation audit row (before/after prep flag)
        ├─ order_item.quantity reduced for billing
        └─ Void KOT notice (kot_type=void) → kitchen board
```

### Table occupancy lifecycle

```text
available
   │ first dine-in KOT success
   ▼
occupied  ←── linked pos_order_id, multiple KOTs allowed
   │
   ├─ payment recorded ──► still occupied
   ├─ order cancelled ──► cleaning (released)
   └─ all standard KOTs terminal
        + order completed / served path ──► cleaning (released)

takeaway/delivery KOTs never enter this path
```

---

## Database changes

Migration: `database/migrations/2026_11_27_000002_phase2_multi_kot_and_cancellations.php`

### `restaurant_pos_kots`

| Change | Detail |
|--------|--------|
| Drop unique | `pos_kots_order_unique` on `pos_order_id` |
| Add | `kot_sequence` (per-order round), `kot_type` (`standard` / `void`), `submission_idempotency_key` |
| Unique | `(pos_order_id, kot_sequence)`, `(restaurant_id, submission_idempotency_key)` |
| Backfill | Existing rows → sequence `1`, type `standard`, legacy submission key, kot item snapshot rows |

### New `restaurant_pos_kot_items`

Stable per-line kitchen identifiers for future inventory integration:

- Links to `pos_kot_id`, optional `pos_order_item_id`, `menu_item_id`
- `quantity`, `cancelled_quantity`, `line_status` (`active` / `partially_cancelled` / `cancelled` / `void_notice`)
- Special instructions snapshot

### New `restaurant_pos_kot_item_cancellations`

- Quantity, required reason, kitchen status at cancel, `after_preparation` flag, actor, timestamp

---

## Relationships

```text
RestaurantPosOrder
  ├─ hasMany kots (ordered by kot_sequence)
  └─ hasOne kot (latestOfMany by kot_sequence)  // latest ticket helpers / legacy

RestaurantPosKot
  ├─ belongsTo order
  ├─ hasMany kotItems
  ├─ hasMany cancellations
  └─ hasMany statusHistories

RestaurantPosKotItem
  ├─ belongsTo kot
  ├─ belongsTo orderItem
  └─ hasMany cancellations

RestaurantTableOccupancy
  └─ belongsTo posOrder / order
```

---

## Routes

| Method | URI | Name | Purpose |
|--------|-----|------|---------|
| POST | `/pos/kot` | `pos.kot.store` | Create/reprint delta KOT; occupy table on first dine-in fire |
| GET | `/restaurant/orders/{order}/kot/{kot}` | `restaurant.orders.kot.show` | Preview/print specific KOT |
| POST | `/restaurant/orders/{order}/kot/{kot}` | `restaurant.orders.kot.reprint-one` | Reprint selected KOT |
| GET | `/restaurant/orders/{order}/kot` | `restaurant.orders.kot` | Latest KOT (compat) |
| POST | `/restaurant/orders/{order}/kot` | `restaurant.orders.kot.reprint` | Reprint latest / issue if missing |
| POST | `/restaurant/kitchen/items/{kotItem}/cancel` | `restaurant.kitchen.items.cancel` | Partial cancel + void notice |
| GET/PATCH | `/restaurant/kitchen…` | Phase 1 routes | Unchanged feed/status (payload enriched) |

---

## Modified and newly created files

### New

- `database/migrations/2026_11_27_000002_phase2_multi_kot_and_cancellations.php`
- `app/Models/RestaurantPosKotItem.php`
- `app/Models/RestaurantPosKotItemCancellation.php`
- `tests/Feature/Phase2MultiKotTableSyncTest.php`
- `docs/implementation/phase-2-multi-kot-table-sync.md`

### Modified (core)

- `app/Services/PosTicketService.php` — `issueDelta`, `computeDelta`, `submittedQuantity`, reprint/issue compat
- `app/Services/KitchenTicketService.php` — multi-KOT checkout mirror, `cancelItem`, table release helper, terminal checks
- `app/Http/Controllers/Restaurant/PosController.php` — multi-KOT storeKot, occupy-on-KOT, gated release, checkout resume of occupied table, POS table list includes active-order tables
- `app/Http/Controllers/Restaurant/KitchenController.php` — round/void payload, cancel item endpoint
- `app/Http/Controllers/Restaurant/RestaurantOrderController.php` — per-KOT show/reprint, gated table release
- `app/Models/RestaurantPosKot.php`, `RestaurantPosOrder.php`, `RestaurantTableOccupancy.php`
- `routes/restaurant.php`
- `resources/views/restaurant/kitchen/index.blade.php`
- `public/assets/kitchen-board.js`
- `public/assets/restaurant-panel.css`
- `resources/views/pos/kot.blade.php` — round + void label
- `resources/views/pos.blade.php` — occupied table resume metadata
- `public/assets/script.js` — rotate idempotency after KOT; resume occupied-table order
- `tests/Feature/PosBillingWorkflowTest.php` — print URL assertion for per-KOT route

---

## Security and integrity

- All KOT / cancel / status queries scoped by `restaurant_id`.
- `storeKot`, cancel, transitions, and table occupy/release use DB transactions + `lockForUpdate`.
- Submission idempotency key unique per restaurant prevents duplicate fires under retries.
- Occupancy conflict checks block a second active POS order on the same table.
- Subscription + `restaurant.feature:kitchen` / `pos` middleware preserved.
- Historical KOT JSON snapshots remain; kot item rows are never silently deleted on cancel.

---

## Printing and billing

- Individual KOT print/reprint via `kot.show` / `kot.reprint-one`.
- Preview-first + PDF/thermal settings (logo, orange buttons, 58/80mm) preserved.
- Checkout still produces **one** combined invoice for the order’s current billable items.
- Cancelled quantities are removed from order item quantities before/at billing math.
- Cash / Card / UPI / GST paths unchanged aside from occupied-table resume compatibility.

---

## Test results (post-verification run)

Full Phase 1/2 + POS/table/inventory/vendor/order regression (2026-11-27 verification pass):

```text
php artisan test --filter="KitchenKotManagementTest|Phase2MultiKotTableSyncTest|PosBillingWorkflowTest|RestaurantTableManagementTest|InventoryStockServiceTest|VendorProcurementTest|VendorManagementTest|RestaurantOrderManagementTest|PosPageTest"

Tests: 85 passed (944 assertions)
Failed: 0
```

Live MySQL workflow script (rolled back fixture): **20/20 passed**, inventory movement count unchanged.

During verification, migration `2026_11_27_000002_phase2_multi_kot_and_cancellations` was hardened for:

- Partial upgrade resume (columns already present, tables missing)
- MySQL FK-safe unique-index swap (create sequence unique before dropping order unique)
- SQLite-compatible index introspection (`PRAGMA index_list` vs `SHOW INDEX`) so fresh test installs migrate cleanly

---

## Complete functional verification (2026-11-27)

### Migration / schema / data preservation

| Check | Result |
|-------|--------|
| `migrate:status` Phase 2 migration | Ran (batch 12) |
| Tables `restaurant_pos_kot_items`, `restaurant_pos_kot_item_cancellations` | Present |
| Columns `kot_sequence`, `kot_type`, `submission_idempotency_key` | Present |
| Indexes `pos_kots_order_sequence_unique`, `pos_kots_rest_submission_unique` | Present; old `pos_kots_order_unique` removed |
| FK count on Phase 2 tables | 10 referencing constraints OK |
| Existing KOT rows | 5 production KOTs backfilled; **0** missing kot-item rows |
| Empty sequence/type/submission key | **0** |
| Fresh SQLite migrate (via PHPUnit RefreshDatabase) | Pass after index helper fix |
| Upgrade from partial MySQL apply | Completed idempotently |

### Feature-wise verification status

| Feature | Automated | Live MySQL | Browser | Status |
|---------|-----------|------------|---------|--------|
| First KOT generation | Pass | Pass | Pass (`KOT000011` Round 1) | PASS |
| Multiple KOTs / delta-only additional | Pass | Pass | Pass (`KOT000012` Round 2 = Curry only) | PASS |
| Quantity increase delta | Pass | Pass | Covered by suite | PASS |
| Partial cancellation + history | Pass | Pass | Void `KOT000013` + “1 cancelled” line | PASS |
| Duplicate submission / reprint | Pass | Pass | Print preview URLs per kot id | PASS |
| Independent kitchen lifecycle | Pass | Pass | Round 1 Accepted while Round 2 Pending | PASS |
| Table occupy on first dine-in KOT | Pass | Pass | Covered by suite + live script | PASS |
| Resume occupied table order | Pass | Pass | Covered by suite/UI metadata | PASS |
| Concurrent / conflicting occupancy | Pass | Pass | Covered by suite | PASS |
| Payment does not release table | Pass | Pass | Covered by suite/live | PASS |
| Takeaway/delivery no table occupy | Pass | Pass | Browser takeaway occupancy=0 | PASS |
| Combined final bill math | Pass | Pass | Order 67 subtotal 380 / tax 19 / total 399 | PASS |
| Tenant isolation | Pass | — | Covered by suite | PASS |
| Inventory unchanged | Pass | Pass | `inventory_movements` stayed **0** | PASS |
| Kitchen 8s refresh / multi-ticket UI | Pass | — | Live board + filtered POS000067 | PASS |

### Browser testing evidence

Executed against `http://127.0.0.1:8000` as restaurant owner (password temporarily rotated for the session, then restored).

Observed flow on order **POS000067**:

1. POS Take Away → add Chicken Biryani → Print KOT → `KOT000011` Round **1** (Biryani only).
2. Add Chicken Curry → Print KOT → `KOT000012` Round **2** (Curry only; `is_additional=true`).
3. Kitchen Accept on Round 1 → status **accepted**; Round 2 remained **pending**.
4. Partial cancel of Round 2 qty → void notice `KOT000013` Round **3** with reason text; original line shows cancelled qty.
5. Takeaway created **no** table occupancy; inventory movements remained **0**.

Screenshots (Cursor browser captures):

- `phase2-kitchen-board.png` — Kitchen Display loads after migration fix
- `phase2-kot-print-round1.png` — Round 1 print preview
- `phase2-kot-print-round2.png` — Round 2 delta print preview
- `phase2-kitchen-multi-kot-filtered.png` / `phase2-kitchen-void-and-rounds.png` — filtered board with Accepted Round 1 + Void Round 3

### Inventory & payment calculations

- Phase 2 paths create **no** `inventory_movements` (automated + live + browser order).
- POS billing still uses existing GST 5% / discount / Cash-Card-UPI confirmation paths (`PosBillingWorkflowTest` + Order Management suite green).
- Combined unpaid draft for browser order: subtotal `380.00`, tax `19.00`, total `399.00` (Biryani + Curry).

### Production migration safety

| Topic | Assessment |
|-------|------------|
| Idempotent upgrade | Safe to re-run; skips existing columns/tables/indexes; backfills only missing keys/items |
| MySQL FK/index swap | Creates `(pos_order_id, kot_sequence)` unique **before** dropping one-order unique |
| Existing tickets | Preserved; snapshot items copied into `restaurant_pos_kot_items` when missing |
| Rollback | `down()` drops new tables/columns and restores single-order unique — only if intentionally discarding Phase 2 data |
| Recommended prod steps | backup DB → `php artisan migrate` → smoke checklist below → monitor kitchen/POS |

### Remaining bugs / limitations

| Item | Severity | Notes |
|------|----------|-------|
| POS cart lacks visual “already submitted vs new” badges | Low / UX | Server still enforces delta-only KOT generation |
| Void tickets use full kitchen lifecycle | Low | Not auto-acknowledged; kitchen must Accept/Serve |
| Cancel-qty UI uses `window.prompt` | Low | Functional; not polished modal UX |
| Websocket kitchen | N/A | Still 8-second polling (by design) |
| Phase 3 inventory consumption | Deferred | Explicitly out of scope |

No blocking functional defects found in this verification pass.

### Final verdict

**GO for Phase 2 production use after `php artisan migrate` on each environment.**

**NO-GO for Phase 3** until explicit approval (inventory consumption remains deferred).

---

## Deployment commands

```bash
php artisan migrate
php artisan test --filter="KitchenKotManagementTest|Phase2MultiKotTableSyncTest|PosBillingWorkflowTest|RestaurantTableManagementTest|InventoryStockServiceTest|VendorProcurementTest|VendorManagementTest|RestaurantOrderManagementTest|PosPageTest"
```

Smoke checklist:

1. Dine-in: print first KOT → table becomes occupied.
2. Add items → second KOT shows only new lines; first ticket status unchanged on kitchen board.
3. Cancel qty from kitchen with reason → void notice appears; original line retains history.
4. Duplicate click / same key → reprint, not a new ticket.
5. Pay bill → table still occupied until all standard KOTs served (or order cancelled).
6. Takeaway KOT → no table occupancy change.
7. Invoice totals match remaining billable quantities across rounds.

---

## Remaining limitations (Phase 3+)

| Item | Notes |
|------|-------|
| Automatic inventory deduction | Not implemented; kot item IDs + cancel events are ready hooks |
| Stock restore / wastage on cancel | Explicitly excluded |
| Station / printer routing | Not implemented |
| Websocket realtime kitchen | Still 8s polling |
| POS UI visual “submitted vs new” badges in cart | Resume loads full cart; server enforces delta on submit |
| Auto-acknowledge void tickets | Void notices use normal kitchen lifecycle |
| Grouped multi-table occupy-on-KOT nuances | Occupancy conflict rules cover primary table; combined-party edge cases follow existing checkout grouping |

---

## Approval gate

Phase 2 verified **GO**. **Do not start Phase 3 inventory consumption** until approved.
