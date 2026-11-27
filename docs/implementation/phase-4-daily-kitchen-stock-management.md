# Phase 4 — Daily Kitchen Consumption, Unused Stock Return, Wastage & Closing Stock Management

**Date:** 2026-11-27  
**Scope:** Kitchen-only daily consumption; multi-item returns to Main Store; kitchen wastage with cost; date-wise opening/closing; physical variance reconciliation; next-day opening carry-forward; kitchen daily reports (print/PDF/CSV); full audit history  
**Out of scope (deferred to Phase 5+):** Automatic recipe-based / POS / KOT / preparation / payment ingredient deduction

---

## Implementation summary

Phase 4 builds on Phase 3 kitchen masters and kitchen inventory locations. Daily kitchen activity now deducts **only** kitchen location stock via `InventoryStockService::issue()` for consumption and wastage, and returns unused materials with `InventoryStockService::transfer()` back to Main Store (valuation conserved). Closing records opening / assigned / consumed / wastage / returned / expected / actual / variance and posts authorized adjustments only when physical count differs. Confirmed closing quantity becomes next day’s opening.

Approved business formula (tested):

**Closing = Opening + Assigned − Consumed − Wastage − Returned**

Example: `10 + 50 − 40 − 2 − 5 = 13` → next-day opening `13`.

POS, KOT, preparation, and payment paths still do **not** auto-deduct ingredients.

---

## Before / after workflow

| Step | Before | After |
|------|--------|-------|
| Kitchen consumption | Not available | Multi-item daily consumption (`KDC######`) issues from kitchen location only |
| Unused stock | Manual generic transfer | Kitchen → Main Store return (`KSR######`) with audit |
| Wastage | Generic inventory adjust only | Kitchen wastage (`KWS######`) with reason + actual cost |
| Closing / opening | No kitchen day close | Draft → confirm closing (`KCL######`); next-day opening from prior closing |
| Physical variance | Ad-hoc adjust | Variance on closing requires reason; posts authorized stock adjustment once |
| Duplicate / concurrency | N/A | Idempotency keys; restaurant row lock; closed-date blocks new activity |
| Reporting | Assignment slips only | Kitchen daily report with Print / PDF / CSV |

---

## Routes

All under `restaurant.subscription`, prefix `/restaurant/kitchen-inventory`.

| Method | URI | Name |
|--------|-----|------|
| GET/POST | `/consumptions` · `/create` · `/{consumption}` · `/{consumption}/reverse` | `consumptions.*` |
| GET/POST | `/returns` · `/create` · `/{stockReturn}` | `returns.*` |
| GET/POST | `/wastage` · `/create` | `wastage.*` |
| GET/POST | `/closings` · `/create` · `/draft` · `/{closing}` · `/{closing}/confirm` · `/{closing}/reopen` | `closings.*` |
| GET | `/reports` · `/print` · `/pdf` · `/csv` | `reports.*` |

Sidebar **Kitchen Inventory** additions: Daily Consumption, Stock Returns, Kitchen Wastage, Daily Stock Closing, Kitchen Reports (Phase 3 links retained).

---

## Database changes

Migration: `database/migrations/2026_11_27_000004_create_kitchen_daily_stock_tables.php`

### `kitchen_daily_consumptions` / `_items` / `_histories`

- Multi-item consumption header with `consumption_number` (`KDC######`), business date, status, idempotency (+ reversal keys)
- Lines store base qty, unit cost, line cost, movement id
- History events for confirm / reverse

### `kitchen_stock_returns` / `_items` / `_histories`

- Kitchen → destination (Main Store) return with `return_number` (`KSR######`)
- Lines link `stock_transfer_id` from `InventoryStockService::transfer()`
- Audit history

### `kitchen_wastage_records`

- Single-item kitchen write-off with `wastage_number` (`KWS######`), reason enum, cost, movement id, idempotency

### `kitchen_daily_closings` / `_items` / `_histories`

- Unique per restaurant + kitchen + business date
- Status: `draft` → `confirmed` (reopen allowed with reason)
- Line columns: opening, assigned, other_in/out, consumed, wastage, returned, adjustment, expected, actual, variance, value, variance_reason, adjustment_id

---

## Modified and newly created files

### New (Phase 4)

- `database/migrations/2026_11_27_000004_create_kitchen_daily_stock_tables.php`
- `app/Services/KitchenDailyStockService.php`
- Models: `KitchenDailyConsumption(+Item+History)`, `KitchenStockReturn(+Item+History)`, `KitchenWastageRecord`, `KitchenDailyClosing(+Item+History)`
- Controllers: `KitchenConsumptionController`, `KitchenStockReturnController`, `KitchenWastageController`, `KitchenDailyClosingController`, `KitchenDailyReportController`
- Views under `resources/views/restaurant/kitchen-inventory/{consumptions,returns,wastage,closings,reports}/`
- `tests/Feature/KitchenDailyStockManagementTest.php`
- `docs/implementation/phase-4-daily-kitchen-stock-management.md`
- `docs/implementation/screenshots/phase-4/*.png`

### Modified (supporting Phase 4)

- `routes/restaurant.php` — Phase 4 route groups
- `resources/views/layouts/restaurant-admin.blade.php` — Phase 4 nav links
- `app/Services/InventoryStockService.php` — transfer/issue options honor `occurred_at` for business-date ledger alignment
- `app/Services/KitchenStockAssignmentService.php` — closed-date guard via `KitchenDailyStockService::assertKitchenOpen`

Phase 1–3 kitchen / assignment / KOT functionality is preserved.

---

## Migration instructions

```bash
php artisan migrate
```

Requires Phase 3 tables (`restaurant_kitchens`, kitchen locations, assignments). No Phase 4 seeders. Create kitchens and assign stock (Phase 3) before consumption / closing.

---

## Stock rules enforced

1. Consumption / wastage call `issue()` against the **kitchen location only** — Main Store is not deducted again.
2. Returns use `transfer(kitchen → Main Store)` so combined restaurant quantity and valuation are preserved.
3. Closing confirmation does **not** re-deduct consumption/wastage/returns; it only posts variance adjustments when actual ≠ expected.
4. Insufficient kitchen stock is rejected (no negatives).
5. Idempotency keys prevent duplicate consumption / return / wastage / closing headers.
6. Confirmed closing locks the kitchen business date until reopened.
7. `openingQuantity()` for day D uses prior confirmed closing actuals (carry-forward).
8. Tenant isolation on all controllers/services; restaurant row lock around mutations.
9. POS / KOT / payment regression asserts no automatic ingredient deduction.

---

## Test results

### Phase 4 focused

```text
php artisan test --filter=KitchenDailyStockManagementTest

Tests: 8 passed (39 assertions)
```

Coverage:

- Business example 10+50−40−2−5 → closing 13 → next-day opening 13
- Insufficient stock blocks consumption / return / wastage
- Idempotent consumption; duplicate kitchen+date closing blocked
- Physical variance → authorized adjustment without double deduction
- Closed date blocks activity until reopen
- Tenant isolation + POS non-deduction
- HTTP pages + report print/PDF/CSV render
- Return preserves combined valuation

### Regression (Phase 1–3 + inventory + POS + tables)

```text
php artisan test --filter="KitchenDailyStockManagementTest|KitchenStockAllocationTest|KitchenKotManagementTest|Phase2MultiKotTableSyncTest|PosBillingWorkflowTest|InventoryStockServiceTest|RestaurantTableManagementTest"

Tests: 66 passed (626 assertions)
```

(PHPUnit reports these as “deprecated” solely due to PHP 8.5 `PDO::MYSQL_ATTR_SSL_CA` notices; exit code 0 — all assertions green.)

---

## Browser verification

Executed against `http://127.0.0.1:8000` as restaurant owner **Sk Nadim / Test resturent** (Hot Kitchen · Phase 3 rice/oil stock).

Verified end-to-end:

1. Sidebar Phase 4 links visible under Kitchen Inventory
2. Multi-item consumption form → confirmed **KDC000001** (Hot Kitchen; kitchen location only)
3. Stock return Hot Kitchen → Main Store → confirmed **KSR000001**
4. Wastage form with reasons; history after record
5. Daily closing sheet loads expected quantities; draft **KCL000001** saved
6. Closing confirmed (zero variance; no extra deduction); audit history drafted → confirmed
7. Kitchen daily report filters + Print / PDF / CSV actions available

Screenshots:

- `docs/implementation/screenshots/phase-4/01-consumption-confirmed.png`
- `docs/implementation/screenshots/phase-4/02-returns-form.png`
- `docs/implementation/screenshots/phase-4/02-return-confirmed.png`
- `docs/implementation/screenshots/phase-4/03-wastage-form.png`
- `docs/implementation/screenshots/phase-4/03-wastage-history.png`
- `docs/implementation/screenshots/phase-4/04-closing-sheet.png`
- `docs/implementation/screenshots/phase-4/04-closing-draft.png`
- `docs/implementation/screenshots/phase-4/04-closing-confirmed.png`
- `docs/implementation/screenshots/phase-4/05-kitchen-daily-report.png`

---

## Limitations

- Consumption reverse restores kitchen stock; return reverse is not exposed in UI in this phase (confirm-only return flow)
- Wastage is single-item per submit (multi-item via multiple records)
- Closing reopen unlocks the date but does not auto-reverse posted variance adjustments
- Report totals aggregate confirmed activity for the selected range; live ledger remains source of truth for on-hand qty
- Automatic recipe / POS / KOT stock deduction remains explicitly out of scope

---

## Final GO / NO-GO verdict

**GO for Phase 4.**

Daily Kitchen Consumption, Unused Stock Return, Wastage & Closing Stock Management is implemented on top of Phase 3 locations and `InventoryStockService`, covered by automated Phase 4 tests, regression-clean against Phase 1–3 + inventory/POS/table suites, and browser-verified for consumption → return → wastage → closing → reports.

**Do not start Phase 5 until explicit approval.**  
**Do not commit, push, or deploy without approval.**
