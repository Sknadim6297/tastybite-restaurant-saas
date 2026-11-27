# Phase 3 — Kitchen Stock Allocation & Material Issue Management

**Date:** 2026-11-27  
**Scope:** Kitchen masters linked to inventory locations; date-wise bulk Main Store → Kitchen material issues; kitchen balances; assignment history; print/PDF slips; safe reversal with audit  
**Out of scope (deferred to Phase 4+):** Automatic recipe/POS/KOT stock deduction; daily kitchen consumption; stock returns as a separate daily workflow; wastage closing; physical reconciliation

---

## Implementation summary

Phase 3 adds a **Kitchen Inventory** workspace that allocates raw materials in bulk from Main Store to kitchen-owned inventory locations.

Approved workflow:

**Main Store Inventory → Bulk Material Assignment → Kitchen Inventory**

Confirmation calls existing `InventoryStockService::transfer()` so batch/FEFO handling, weighted-average valuation, restaurant locks, and transfer idempotency remain in the inventory core. Restaurant-wide quantity and valuation are conserved (stock moves between locations; it is not consumed).

POS orders, KOT generation, kitchen preparation, and payment completion still do **not** deduct raw materials.

---

## Before / after workflow

| Step | Before | After |
|------|--------|-------|
| Kitchen identity | None (only KOT display) | Restaurant-specific kitchen masters with dedicated inventory locations (`location_kind=kitchen`) |
| Issue materials to kitchen | Manual generic transfer only | Date-wise multi-item material issue with available-stock display and insufficient-stock blocking |
| Stock after issue | N/A | Main Store decreases; Kitchen location increases; totals conserved |
| Traceability | Transfer rows only | Assignment header/lines, MIS slip number, print + PDF, assignment audit history |
| Correction | Manual reverse transfer | Safe assignment reversal (kitchen → Main Store) with reason + history |
| Auto recipe deduction | Still possible via inventory settings/recipes elsewhere | Explicitly unchanged for POS/KOT/payment paths in this phase |

---

## Routes

All under `restaurant.subscription` (same pattern as Inventory Management).

| Method | URI | Name |
|--------|-----|------|
| GET | `/restaurant/kitchen-inventory/kitchens` | `restaurant.kitchen-inventory.kitchens.index` |
| GET/POST | `/restaurant/kitchen-inventory/kitchens/create` · `/` | `kitchens.create` / `kitchens.store` |
| GET/PUT/DELETE | `/restaurant/kitchen-inventory/kitchens/{kitchen}` | `kitchens.edit` / `update` / `destroy` |
| GET | `/restaurant/kitchen-inventory/assignments/create` | `assignments.create` |
| POST | `/restaurant/kitchen-inventory/assignments` | `assignments.store` |
| GET | `/restaurant/kitchen-inventory/assignments` | `assignments.index` |
| GET | `/restaurant/kitchen-inventory/assignments/{assignment}` | `assignments.show` |
| GET | `/restaurant/kitchen-inventory/assignments/{assignment}/slip` | `assignments.slip` |
| GET | `/restaurant/kitchen-inventory/assignments/{assignment}/pdf` | `assignments.pdf` |
| POST | `/restaurant/kitchen-inventory/assignments/{assignment}/reverse` | `assignments.reverse` |
| GET | `/restaurant/kitchen-inventory/balances` | `balances.index` |
| GET | `/restaurant/kitchen-inventory/available-stock` | `available-stock` |

Sidebar group **Kitchen Inventory**: Kitchen Masters, Stock Assignment, Kitchen Stock Balance, Assignment History.

---

## Database changes

Migration: `database/migrations/2026_11_27_000003_create_kitchen_stock_allocation_tables.php`

### `inventory_locations`

- Added `location_kind` (`store` default, `kitchen` for kitchen-linked locations)

### `restaurant_kitchens`

- Restaurant-scoped kitchen master
- Unique `code` / `name` per restaurant
- Unique `inventory_location_id` (one kitchen ↔ one location)

### `kitchen_stock_assignments`

- Source/destination locations, business date, status (`confirmed` / `reversed`)
- `assignment_number` (`KSA######`), `slip_number` (`MIS######`)
- Idempotency key + optional reversal idempotency key
- Confirm/reverse actor timestamps and reason

### `kitchen_stock_assignment_items`

- Multi-item lines with selected unit quantity, base quantity, available snapshot, linked stock transfer ids

### `kitchen_stock_assignment_histories`

- Event audit trail for confirm/reverse

---

## Modified and newly created files

### New

- `database/migrations/2026_11_27_000003_create_kitchen_stock_allocation_tables.php`
- `app/Models/RestaurantKitchen.php`
- `app/Models/KitchenStockAssignment.php`
- `app/Models/KitchenStockAssignmentItem.php`
- `app/Models/KitchenStockAssignmentHistory.php`
- `app/Services/KitchenMasterService.php`
- `app/Services/KitchenStockAssignmentService.php`
- `app/Http/Controllers/Restaurant/KitchenMasterController.php`
- `app/Http/Controllers/Restaurant/KitchenStockAssignmentController.php`
- `resources/views/restaurant/kitchen-inventory/**`
- `tests/Feature/KitchenStockAllocationTest.php`
- `docs/implementation/phase-3-kitchen-stock-allocation.md`
- `docs/implementation/screenshots/phase-3/*.png`

### Modified

- `routes/restaurant.php` — kitchen-inventory route group
- `resources/views/layouts/restaurant-admin.blade.php` — Kitchen Inventory nav + `@stack('scripts')`
- `app/Models/InventoryLocation.php` — `location_kind`
- `app/Http/Controllers/Restaurant/InventoryController.php` — new store locations default to `store`

---

## Migration instructions

```bash
php artisan migrate
```

No seeders are required for Phase 3. Existing inventory locations default to `location_kind=store`. Create at least one Main Store location (or set Inventory Settings → default location), then create a kitchen master before issuing stock.

---

## Test results

### Phase 3 focused

```text
php artisan test --filter=KitchenStockAllocationTest

Tests: 8 passed (53 assertions)
```

Coverage includes:

- Kitchen master + dedicated kitchen location
- Multi-item assignment with gram→kg conversion
- Quantity + valuation conservation
- Idempotent re-submit
- Insufficient stock blocking
- Safe reversal + audit history
- Tenant isolation
- POS/KOT/payment non-deduction regression
- Sidebar/page rendering

### Regression (Phase 1/2 + inventory + POS + tables)

```text
php artisan test --filter="KitchenStockAllocationTest|KitchenKotManagementTest|Phase2MultiKotTableSyncTest|PosBillingWorkflowTest|InventoryStockServiceTest|RestaurantTableManagementTest"

Tests: 58 passed (587 assertions)
```

---

## Browser verification

Executed against `http://127.0.0.1:8000` as restaurant owner **Sk Nadim / Test resturent**.

Verified end-to-end:

1. Sidebar **Kitchen Inventory** visible
2. Created **Hot Kitchen** → linked location `KIT-HOT`
3. Confirmed multi-item issue: Rice 2.5 kg + Oil 1.5 L from Main Store
4. Assignment `KSA000001` / slip `MIS000001` confirmed
5. Kitchen Stock Balance showed Hot Kitchen holdings
6. Print slip rendered; PDF download link available
7. Reversal UI present with reason + audit history

Screenshots:

- `docs/implementation/screenshots/phase-3/01-kitchen-masters.png`
- `docs/implementation/screenshots/phase-3/02-assignment-form.png`
- `docs/implementation/screenshots/phase-3/03-assignment-confirmed.png`
- `docs/implementation/screenshots/phase-3/04-kitchen-balances.png`
- `docs/implementation/screenshots/phase-3/05-material-issue-slip.png`

---

## Limitations

- No draft assignment workflow; submit confirms immediately
- One row per inventory item per assignment (combine quantities instead of duplicates)
- Unit selectors prefer item base/purchase/consumption units; other convertible units remain available through inventory unit conversions
- Reversal requires sufficient remaining kitchen stock for the original base quantities
- Phase 4 daily consumption / returns / closing is not implemented
- Automatic recipe deduction remains out of scope for POS/KOT/payment

---

## Final GO / NO-GO verdict

**GO for Phase 3.**

Kitchen Stock Allocation & Material Issue Management is implemented, covered by automated tests, regression-clean against Phase 1/2 + inventory/POS/table suites, and browser-verified for the Main Store → Kitchen assignment workflow.

**Do not start Phase 4 until explicit approval.**  
**Do not commit, push, or deploy without approval.**
