# Single Kitchen Simplification

**Date:** 2026-11-30  
**Scope:** Remove Kitchen Master management; auto one Main Store + one Kitchen per restaurant; rename assignment to Stock Transfer to Kitchen; remove kitchen/location pickers from kitchen inventory ops  
**Constraint:** Preserve kitchen records, inventory locations, stock balances/movements, transfer/consumption/return/wastage/closing history, ledger; no silent multi-kitchen merge  
**Commit / deploy:** Not performed (awaiting approval)

---

## Verdict: **GO**

Owner-facing Kitchen Inventory now assumes one operational Kitchen. Kitchen Master CRUD is disabled (HTTP redirects). Default Kitchen + Main Store are auto-resolved. Potato E2E reconciled to **Main Store 65 kg / Kitchen 13 kg / Combined 78 kg**. Regression suite for kitchen/inventory simplification: **23 passed**. POS / KOT display remains available and unchanged.

---

## Removed owner-facing functionality

| Removed | Status |
|---|---|
| Kitchen Master sidebar entry | Removed |
| Kitchen Masters listing / Add / Edit / Delete | HTTP disabled → redirect to Stock Transfer |
| Kitchen Code / Status / Responsible Person UI | Not exposed |
| Kitchen inventory location display / manual mapping UI | Not exposed |
| Kitchen selection dropdowns on transfer, consumption, return, wastage, closing, balances, reports, history filters | Removed |
| Source / destination location pickers on transfer | Removed |
| Manual unit selection on transfer / daily ops | Auto base unit |

Legacy routes `restaurant.kitchen-inventory.kitchens.*` remain registered only as safe redirects so bookmarks do not 500.

---

## Automatic kitchen configuration

`DefaultKitchenService`:

1. Ensures Main Store via `MainStoreLocationService`
2. Reuses `inventory_settings.default_kitchen_id` when valid
3. Reuses the single active kitchen when exactly one exists
4. Prefers name/code `Kitchen` / `Main Kitchen` / `MAIN` when multiple exist **and** a preferred match is clear (still stores that id; does not merge stock)
5. Creates `Kitchen` via existing `KitchenMasterService` when none exist
6. If multiple active kitchens exist **without** a resolvable default → `ValidationException` asking for reconciliation (no delete/merge/transfer)

`RestaurantProvisioningService` now provisions Main Store + default Kitchen at restaurant creation.

Migration: `2026_11_30_000002_add_default_kitchen_id_to_inventory_settings`.

---

## Stock Transfer to Kitchen

Form fields only:

- Transfer date
- Item selection
- Available Main Store stock
- Transfer quantity
- Item unit (auto)
- Remaining Main Store stock
- Optional remarks
- Multi-item lines supported

Resolved server-side:

- Source = Main Store
- Destination = Default Kitchen

Preserved: atomic transactions, concurrency locks, idempotency keys, transfer history, print/PDF slips, safe reversal, non-negative stock validation (FE + BE).

---

## Final sidebar (Kitchen Inventory)

1. Stock Transfer to Kitchen  
2. Transfer History  
3. Kitchen Stock Balance  
4. Daily Consumption  
5. Stock Return  
6. Wastage  
7. Daily Closing  
8. Kitchen Reports  

Kitchen Master is gone. Kitchen / KOT order display remains a separate top-level module.

---

## Modified files (primary)

### New
- `app/Services/DefaultKitchenService.php`
- `database/migrations/2026_11_30_000002_add_default_kitchen_id_to_inventory_settings.php`
- `tests/Feature/SingleKitchenSimplificationTest.php`
- `docs/implementation/single-kitchen-simplification.md`
- `docs/implementation/screenshots/single-kitchen/*`

### Controllers
- `app/Http/Controllers/Restaurant/KitchenMasterController.php` — redirect-only
- `app/Http/Controllers/Restaurant/KitchenStockAssignmentController.php`
- `app/Http/Controllers/Restaurant/KitchenConsumptionController.php`
- `app/Http/Controllers/Restaurant/KitchenStockReturnController.php`
- `app/Http/Controllers/Restaurant/KitchenWastageController.php`
- `app/Http/Controllers/Restaurant/KitchenDailyClosingController.php`
- `app/Http/Controllers/Restaurant/KitchenDailyReportController.php`

### Services / provisioning
- `app/Services/RestaurantProvisioningService.php`

### Views / nav
- `resources/views/layouts/restaurant-admin.blade.php`
- `resources/views/restaurant/kitchen-inventory/assignments/create.blade.php`
- `resources/views/restaurant/kitchen-inventory/assignments/index.blade.php`
- `resources/views/restaurant/kitchen-inventory/balances/index.blade.php`
- `resources/views/restaurant/kitchen-inventory/consumptions/create.blade.php`
- `resources/views/restaurant/kitchen-inventory/consumptions/index.blade.php`
- `resources/views/restaurant/kitchen-inventory/returns/create.blade.php`
- `resources/views/restaurant/kitchen-inventory/returns/index.blade.php`
- `resources/views/restaurant/kitchen-inventory/wastage/create.blade.php`
- `resources/views/restaurant/kitchen-inventory/wastage/index.blade.php`
- `resources/views/restaurant/kitchen-inventory/closings/create.blade.php`
- `resources/views/restaurant/kitchen-inventory/closings/index.blade.php`
- `resources/views/restaurant/kitchen-inventory/reports/index.blade.php`

### Tests updated
- `tests/Feature/KitchenStockAllocationTest.php`

### Intentionally preserved
- `KitchenMasterService`, `KitchenStockAssignmentService`, `KitchenDailyStockService`, `InventoryStockService`
- Tables / FKs for kitchens, locations, balances, movements, assignments, consumptions, returns, wastage, closings
- Kitchen Master blade files unused by HTTP (routes redirect); no table drops

---

## Database safety

| Asset | Action |
|---|---|
| `restaurant_kitchens` | Kept; reused / auto-created |
| Kitchen inventory locations | Kept |
| Stock balances / movements / ledger | Kept |
| Historical assignments / daily ops | Kept |
| Multi-kitchen historical rows | Kept; conflict reported instead of merge |
| Tables / FKs | Not dropped |

---

## Browser E2E (Single Kitchen E2E restaurant)

Provisioned restaurant `Single Kitchen E2E` with auto Main Store + Kitchen. Potato / kg purchased into Main Store (100 kg).

| Step | Result |
|---|---|
| 1. Create new restaurant | Auto Main Store + Kitchen (`kitchen_count=1`) |
| 2. Auto configuration | Verified via provisioning + `DefaultKitchenService` |
| 3–4. Potato kg + 100 kg stock | Seeded / purchased into Main Store |
| 5. Transfer 40 kg | Browser confirmed MIS000005 Main Store → Kitchen |
| 6. Main Store 60 kg | Verified |
| 7. Kitchen 40 kg | Browser balance table |
| 8. Transfer 70 kg | Rejected: insufficient Main Store (60 kg) |
| 9. Consume 20 kg | Applied from Kitchen |
| 10. Return 5 kg | Kitchen → Main Store |
| 11. Waste 2 kg | Kitchen write-off |
| 12. Final Main Store | **65 kg** |
| 13. Final Kitchen | **13 kg** (browser balance) |
| 14. Combined | **78 kg** |
| 15. No kitchen/location pickers | Transfer / consumption / balances / sidebar verified |
| 16. Historical records | Transfer slip + history intact |
| 17. POS / KOT | Kitchen Display loads; no inventory auto-deduct path changed |

### Screenshots

Stored under `docs/implementation/screenshots/single-kitchen/`:

1. `01-sidebar-no-kitchen-master.png`
2. `02-stock-transfer-form.png`
3. `03-transfer-confirmed.png`
4. `04-kitchen-balance-40.png`
5. `05-consumption-no-kitchen-select.png`
6. `06-final-kitchen-balance-13.png`
7. `07-kitchen-kot-unaffected.png`

---

## Automated test results

```
php artisan test --filter="SingleKitchenSimplificationTest|KitchenStockAllocationTest|KitchenDailyStockManagementTest|DirectPurchaseSimplificationTest|InventoryFixedUnitTest"
```

**23 passed** (179 assertions), including:

- Kitchen Master HTTP disabled + default kitchen auto-managed
- Potato reconciliation without kitchen selection
- Multi-active-kitchen conflict reporting
- Existing single kitchen reuse
- Provisioning creates Main Store + Kitchen
- Assignment / daily stock / POS non-deduction regressions

---

## Stock reconciliation (mandatory scenario)

| Event | Main Store | Kitchen | Combined |
|---|---:|---:|---:|
| Opening purchase | 100 | 0 | 100 |
| Transfer 40 | 60 | 40 | 100 |
| Reject transfer 70 | 60 | 40 | 100 |
| Consume 20 | 60 | 20 | 80 |
| Return 5 | 65 | 15 | 80 |
| Waste 2 | 65 | 13 | 78 |

---

## GO / NO-GO checklist

| Criterion | Status |
|---|---|
| Kitchen Master removed from owner UI | Pass |
| One default Kitchen + Main Store auto | Pass |
| No duplicate kitchen on reuse | Pass |
| Multi-kitchen conflict reported, not merged | Pass |
| Transfer UI simplified | Pass |
| Daily ops use default Kitchen | Pass |
| Non-negative stock + atomic/idempotent services | Pass |
| Tables/history preserved | Pass |
| Browser E2E 1–17 | Pass |
| Regression tests | Pass |
| Commit/push/deploy | Not done (as requested) |

**Final verdict: GO**
