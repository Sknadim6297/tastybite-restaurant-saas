# Phase 1 — Kitchen / KOT Management

**Date:** 2026-11-27  
**Scope:** Dedicated kitchen display, kitchen ticket lifecycle, POS integration without payment gate, sidebar + SaaS feature enablement  
**Out of scope (deferred):** Automatic stock deduction, multiple KOTs / add-on fires, table occupy-on-KOT sync, station routing, recipe snapshots

---

## Implementation summary

Phase 1 adds a Kitchen Display System at `/restaurant/kitchen` on top of existing POS KOT printing.

- Kitchen tickets use a dedicated `kitchen_status` on `restaurant_pos_kots` (separate from payment and order `status`).
- Tickets appear as soon as POS prints a KOT, including unpaid draft orders.
- Checkout no longer forces kitchen progress back to pending.
- Reprint still increments `reprint_count` on the same KOT row and does not reset kitchen status.
- No inventory movements or billing math were changed.

---

## Before / after workflow

| Step | Before | After |
|------|--------|-------|
| Print KOT from POS | Snapshot ticket created; draft `fulfillment_status=kot`; invisible to kitchen UI | Same print path; ticket gets `kitchen_status=pending` and appears on Kitchen Display |
| Kitchen prepare before pay | Not possible (no kitchen board; fulfillment gated on paid completed orders) | Accept → Preparing → Ready → Served/Dispatched while unpaid |
| Checkout after kitchen progress | Always set `fulfillment_status=pending` | Preserves kitchen status; mirrors equivalent fulfillment status only at checkout |
| Reprint KOT | Same row, `reprint_count++` | Unchanged; kitchen status preserved |
| Cancel paid/unpaid completed order | Order cancelled | Order cancelled + kitchen ticket set to `cancelled` |
| Sidebar | “Kitchen / KOT · Soon” | Live link to `/restaurant/kitchen` |
| SaaS feature `kitchen` | `implemented=false` | `implemented=true`, enabled, attached to plans that already have POS |

---

## Routes

| Method | URI | Name | Middleware |
|--------|-----|------|------------|
| GET | `/restaurant/kitchen` | `restaurant.kitchen.index` | `restaurant` + subscription + `restaurant.feature:kitchen` |
| GET | `/restaurant/kitchen/feed` | `restaurant.kitchen.feed` | same (JSON poll) |
| PATCH | `/restaurant/kitchen/{kot}/status` | `restaurant.kitchen.status` | same |

Existing POS/order KOT print routes are unchanged.

---

## Database changes

Migration: `database/migrations/2026_11_27_000001_add_kitchen_status_to_restaurant_pos_kots.php`

### `restaurant_pos_kots` columns added

- `kitchen_status` (default `pending`)
- `accepted_at`, `preparing_at`, `ready_at`, `served_at`, `dispatched_at`, `cancelled_at`
- index `(restaurant_id, kitchen_status)`

### New table `restaurant_pos_kot_status_histories`

Kitchen transition audit trail (`from_status`, `to_status`, actor, reason, timestamps).

### SaaS feature update

- `saas_features.code=kitchen` → implemented + enabled
- Plans that already include enabled POS receive enabled kitchen plan feature rows

Existing KOT rows are backfilled from order fulfillment/cancel state.

---

## Modified and newly created files

### New

- `app/Http/Controllers/Restaurant/KitchenController.php`
- `app/Services/KitchenTicketService.php`
- `app/Models/RestaurantPosKotStatusHistory.php`
- `resources/views/restaurant/kitchen/index.blade.php`
- `public/assets/kitchen-board.js`
- `database/migrations/2026_11_27_000001_add_kitchen_status_to_restaurant_pos_kots.php`
- `tests/Feature/KitchenKotManagementTest.php`
- `docs/implementation/phase-1-kitchen-kot-management.md`

### Modified

- `app/Models/RestaurantPosKot.php` — kitchen fields + histories relation
- `app/Services/PosTicketService.php` — set `kitchen_status=pending` on create; preserve on reprint
- `app/Http/Controllers/Restaurant/PosController.php` — preserve kitchen progress on checkout; cancel kitchen ticket on order cancel
- `routes/restaurant.php` — kitchen routes
- `resources/views/layouts/restaurant-admin.blade.php` — sidebar link + kitchen script
- `app/Services/RestaurantDashboardAccessService.php` — allow super-admin GET kitchen routes
- `public/assets/restaurant-panel.css` — kitchen board styles

---

## Kitchen lifecycle

Validated transitions (`KitchenTicketService`):

```text
pending → accepted → preparing → ready → served   (dine-in / takeaway)
pending → accepted → preparing → ready → dispatched (delivery)
Any of the above (except terminal served/dispatched) → cancelled
```

Invalid transitions return validation errors. Cancelled tickets cannot advance.  
Timestamps and `restaurant_pos_kot_status_histories` + `restaurant_audit_logs` are written on each change.

Payment status and order `status` remain independent. Draft POS workflow values (`kot` / `held` / `resumed`) are not overwritten by kitchen actions.

---

## Dashboard behaviour

- KPI counts: Pending, Accepted, Preparing, Ready, Served/Done, Cancelled
- Filters: status, order type (dine-in / takeaway / delivery), search (KOT / order / table)
- Ticket cards: numbers, type, table, created time, elapsed timer, items + instructions, payment pill, actions
- Background refresh via `/restaurant/kitchen/feed` every 8s (no full reload)
- Elapsed clock updates every 1s locally

Screenshots were not captured in this automated pass; open `/restaurant/kitchen` after migrate to verify visually.

---

## Test results

```text
php artisan test --filter="KitchenKotManagementTest|PosBillingWorkflowTest|RestaurantOrderManagementTest|RestaurantTableManagementTest|InventoryStockServiceTest|VendorProcurementTest|VendorManagementTest|PosPageTest"

Tests: 70 passed (841 assertions)
```

`KitchenKotManagementTest` covers:

- Unpaid KOT on kitchen board
- Paid checkout without duplicate ticket / without resetting kitchen progress
- Valid + invalid transitions
- Cancelled order blocks further prep
- Reprint does not duplicate or reset status
- Tenant isolation
- Order-type feed filter
- Feature registry + sidebar link

Kitchen actions create **zero** `inventory_movements` in the cancel test.

---

## Deployment / migration

1. Deploy code.
2. Run:

```bash
php artisan migrate
```

3. Confirm `saas_features` kitchen row is implemented/enabled.
4. Confirm subscription plans that should use kitchen include the kitchen feature (migration attaches it to plans that already have POS).
5. Smoke-check: print KOT from POS → open `/restaurant/kitchen` → Accept → checkout → confirm status still Preparing/Accepted as advanced.

Rollback note: `down()` drops kitchen history table and columns and reverts the kitchen feature flag; do not run on production with live kitchen history unless intentionally discarding it.

---

## Remaining limitations (Phase 2+)

| Item | Notes |
|------|-------|
| Multiple KOTs / add-on fires | Still one KOT row per order (`unique pos_order_id`) |
| Table occupy on first KOT | Still occupies primarily at checkout |
| Station / printer routing | Not implemented |
| Automatic stock deduction | Explicitly excluded this phase |
| Realtime websockets | Polling only (8s) |
| Delivery customer/address on KOT | Not added |
| Partial line void | Whole-ticket cancel only |

---

## Approval gate

Phase 1 complete. **Do not start Phase 2** (multi-KOT, table sync, inventory consumption) until approved.
