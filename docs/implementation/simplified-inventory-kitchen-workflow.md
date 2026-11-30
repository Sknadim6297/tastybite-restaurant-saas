# Simplified Inventory, Purchase & Kitchen Workflow

**Date:** 2026-11-30  
**Scope:** Hide location UX from restaurant owners; auto Main Store; Direct Purchase; simplified Item/Vendor/Kitchen masters; kitchen assignment without location pickers; sidebar redesign  
**Constraint:** Preserve location tables, `InventoryStockService`, procurement/GRN/vendor AP, historical stock and financials  
**Commit / deploy:** Not performed (awaiting approval)

---

## Verdict: **GO**

Owner-facing workflow no longer requires creating, selecting or mapping stock locations. Internal location accounting remains intact. Automated Phase 1–5 + simplification tests: **41 passed** (310 assertions). Live Audit Flow Restaurant E2E confirmed purchase → Main Store → kitchen assign → over-assign block.

---

## Before and after workflow

### Before

1. Create / manage Stock Locations  
2. Create items (often with technical location/config fields)  
3. Create vendor  
4. Create Purchase Order → confirm → map inventory items → create GRN → receive into a chosen location  
5. Create kitchen, then ensure a kitchen stock location / mapping  
6. Assign stock by picking **source location** and **destination location**  
7. View stock only after choosing a location filter  

### After

1. Main Store is created/resolved automatically  
2. Item Master: name, category, unit, optional purchase unit / min stock / description / status  
3. Vendor Master: business fields only (no location mapping)  
4. **Direct Purchase:** Vendor → Items → Qty → Rate → **Save & receive stock** (auto Main Store via existing PO→GRN→`postGoodsReceipt`)  
5. Kitchen Master: name (+ optional person/description); kitchen inventory location auto-created (`KIT-*`)  
6. Kitchen Stock Assignment: select kitchen + items only; source = Main Store, destination = kitchen location  
7. Stock Overview shows Main Store vs kitchen totals with no location picker  

Advanced PO / GRN / planned partial deliveries remain available under Vendor & Purchase.

---

## Removed UI fields and menus

| Removed from normal owner UX | Still in system |
|------------------------------|-----------------|
| Stock Locations sidebar entry | `inventory_locations` table + routes redirect to Stock Overview |
| Manual location creation / mapping forms in day-to-day flow | Location CRUD services retained |
| Source / destination location pickers on assignment | Resolved in `KitchenStockAssignmentService` |
| Destination inventory location on purchase / GRN for Direct Purchase | Forced to Main Store in `DirectPurchaseService` |
| Location selection on item create | Item create does not post stock |
| Duplicate / nested inventory config nav (old “Stock Control”, “Inventory Items” labels) | Advanced reports/settings/recipes reachable under Inventory Reports workspace tabs |
| Mandatory location filters on stock overview | Overview defaults to Main Store + kitchen summary columns |

---

## Automatic Main Store configuration

`App\Services\MainStoreLocationService`:

- `ensureMainStore(int $restaurantId)` — lock restaurant row; reuse settings default / code `MAIN` / first store-kind location; create `MAIN` / “Main Store” only when missing  
- Prevents duplicate default locations; never silently merges distinct locations with stock  
- Called from Direct Purchase, stock overview, item create paths, and kitchen assignment source resolution  

Existing restaurants keep current Main Store balances and history.

---

## Automatic kitchen location mapping

`KitchenMasterService` continues to create/reuse dedicated `KIT-*` inventory locations when a kitchen is saved. Owner form fields:

- Kitchen name  
- Responsible person (optional) — new column  
- Description (optional)  
- Active / inactive  

No location ID or mapping fields in the UI.

---

## Direct Purchase (internal pipeline)

`DirectPurchaseService::purchaseAndReceive`:

1. Ensure Main Store  
2. Draft PO (`is_direct_purchase=true`, optional `vendor_invoice_number`)  
3. Confirm PO  
4. Auto-map inventory items  
5. Create GRN + post via `InventoryStockService::postGoodsReceipt`  
6. Idempotency via GRN `idempotency_key` (`direct-purchase:{uuid}`) to prevent duplicate stock posting  

UI: `/restaurant/vendors/direct-purchase/create` — no location field.

---

## Stock Management overview

Route: `restaurant.inventory.stock.overview`  

Shows per item: name, category, unit, Main Store qty, kitchen qty, low-stock flag, links into history. Banner states default store is Main Store. Opening / adjustments remain on sibling tabs without forcing location literacy for overview.

---

## Kitchen Stock Assignment

Header: date, kitchen, received by (optional), remarks  
Rows: item, available Main Store stock (FE), qty, unit, remaining preview  
BE: insufficient Main Store stock throws validation (`Insufficient Main Store stock…`)  
History / MIS / Print / PDF / safe reversal preserved.

---

## Final sidebar structure

### Inventory Management

- Overview  
- Item Master  
- Categories & Units  
- Stock Management  
- Stock History  
- Inventory Reports  

### Vendor & Purchase

- Vendor Master  
- Direct Purchase  
- Purchase History  
- Purchase Orders  
- Goods Received  
- Vendor Bills  
- Vendor Payments  
- Outstanding Dues  

### Kitchen Inventory

- Kitchen Master  
- Kitchen Stock Assignment  
- Assignment History  
- Kitchen Stock Balance  
- Daily Consumption  
- Stock Return  
- Wastage  
- Daily Closing  
- Kitchen Reports  

Restaurant admin theme unchanged.

---

## Database changes

Migration: `database/migrations/2026_11_30_000001_simplify_inventory_kitchen_workflow.php`

| Table | Columns added |
|-------|----------------|
| `restaurant_kitchens` | `responsible_person` (nullable string) |
| `kitchen_stock_assignments` | `received_by` (nullable string) |
| `vendor_purchase_orders` | `is_direct_purchase` (bool default false), `vendor_invoice_number` (nullable) |

No location tables dropped. No stock reset. No silent location merge.

---

## Modified / added files

### Added

- `app/Services/MainStoreLocationService.php`  
- `app/Services/DirectPurchaseService.php`  
- `app/Http/Controllers/Restaurant/DirectPurchaseController.php`  
- `resources/views/restaurant/vendors/direct-purchase/create.blade.php`  
- `resources/views/restaurant/vendors/direct-purchase/history.blade.php`  
- `resources/views/restaurant/inventory/stock-overview.blade.php`  
- `database/migrations/2026_11_30_000001_simplify_inventory_kitchen_workflow.php`  
- `tests/Feature/DirectPurchaseSimplificationTest.php`  

### Modified (primary)

- `routes/restaurant.php`  
- `resources/views/layouts/restaurant-admin.blade.php`  
- `resources/views/restaurant/inventory/partials/workspace-tabs.blade.php`  
- `resources/views/restaurant/inventory/items/form.blade.php`  
- `resources/views/restaurant/vendors/form.blade.php`  
- `resources/views/restaurant/kitchen-inventory/kitchens/form.blade.php`  
- `resources/views/restaurant/kitchen-inventory/assignments/create.blade.php`  
- `resources/views/restaurant/inventory/stock/form.blade.php`  
- `app/Http/Controllers/Restaurant/InventoryController.php`  
- `app/Http/Controllers/Restaurant/VendorController.php`  
- `app/Http/Controllers/Restaurant/KitchenMasterController.php`  
- `app/Http/Controllers/Restaurant/KitchenStockAssignmentController.php`  
- `app/Services/KitchenMasterService.php`  
- `app/Services/KitchenStockAssignmentService.php`  
- `app/Models/VendorPurchaseOrder.php`, `RestaurantKitchen.php`, `KitchenStockAssignment.php`  
- `tests/Feature/InventoryStockServiceTest.php`, `VendorManagementTest.php`  

Preserved unchanged core: `InventoryStockService`, procurement/GRN posting, vendor billing/payments.

---

## Browser verification (Audit Flow Restaurant)

Logged in as `Audit Flow Owner` on `http://127.0.0.1:8000`.

| Step | Result |
|------|--------|
| Sidebar shows Inventory / Vendor & Purchase / Kitchen Inventory sections | Pass — no Stock Locations menu |
| Item Master create — no location field; copy says create does not add stock | Pass |
| Direct Purchase page — vendor + items; “Save & receive stock”; no location | Pass |
| Stock Overview — Main Store banner; items listed without location filter | Pass |
| Kitchen Assignment — kitchen select only; no source/destination location | Pass |
| Live service E2E on restaurant_id=20: buy 100 kg Potato → assign 50 → block 60 | Pass |

### Screenshots

![Stock overview](assets/stock-overview.png)

![Stock overview after E2E](assets/stock-overview-after-e2e.png)

![Direct Purchase](assets/direct-purchase.png)

![Item Master create](assets/item-master-create.png)

![Kitchen Stock Assignment](assets/kitchen-assignment.png)

---

## Stock reconciliation evidence

Source dump: `docs/implementation/assets/stock-reconciliation.txt` (Audit Flow Restaurant, `restaurant_id=20`)

```
Main Store location_id=9 name=Main Store code=MAIN

Locations retained:
- #9 MAIN Main Store
- #10 KIT-MAINK Main Kitchen Kitchen Store
- #11 KIT-BIR Biryani Kitchen Kitchen Store
- #12 KIT-CHN Chinese Kitchen Kitchen Store

E2E Potato movement:
BEFORE Potato Main=0 Biryani=0
Purchased 100 kg Potato into Main Store
Assigned 50 kg Potato to Biryani Kitchen
OVER-ASSIGN BLOCKED: Insufficient Main Store stock for Potato. Available 50.000000 kg.
AFTER Potato Main=50 Biryani=50 (+ prior kitchen history totals preserved)

Item balances after E2E (excerpt):
- Potato: Main Store=50.000 Kitchen=130.000 Total=180.000  (kitchen includes prior audit history)
- Rice: Main Store=48.000 Kitchen=0.000
- Chicken: Main Store=25.000 Kitchen=0.000
Direct POs: 1 | Movements: 15 (history not wiped)
```

Prior kitchen potato inventory (from earlier audit operations) remained; new purchase/assignment only adjusted Main Store and added 50 kg to Biryani — no reset of production data.

---

## Automated test results

Command:

```bash
php artisan test --filter="DirectPurchaseSimplification|VendorManagement|KitchenStock|InventoryStock|VendorBilling|KitchenDaily"
```

**Result:** Tests: **41 deprecated** (PHP 8.5 `PDO::MYSQL_ATTR_SSL_CA` notice only), **0 failed**, **310 assertions**, ~7.5s  

Coverage includes:

- Direct purchase → Main Store qty 100 → assign 50 → over-assign blocked  
- Kitchen master location auto-create; assignment idempotency; reversal  
- Daily consumption / return / wastage / closing / physical variance  
- Vendor management + billing/payments (no inventory double-post on bill/pay)  
- Inventory stock service + dashboard/sidebar regression (updated for new nav; locations route redirects)  

---

## Remaining limitations

1. Advanced PO → GRN path still exposes location where required for planned/partial receiving (intentional).  
2. Opening stock / adjustment forms may still show location for power users; overview and Direct Purchase do not.  
3. Inventory Reports workspace still surfaces recipes, vendor mapping, counts, batches, settings as advanced tabs (not in primary sidebar).  
4. Item form “Advanced settings” still contains batch/expiry/tax/cost for tracked items — collapsed optional, not removed.  
5. Restaurants with multiple historical store-kind locations are not auto-merged; Main Store resolution prefers settings/`MAIN` and reports conflicts by reuse rules (no silent merge).  
6. Browser native screenshots required Cursor window visible; captures taken via CDP `Page.captureScreenshot` when the IDE browser surface was available.  

---

## Final GO / NO-GO

| Criterion | Status |
|-----------|--------|
| Location UI removed from normal owner workflow | Pass |
| Auto Main Store + kitchen locations | Pass |
| Direct Purchase posts once to Main Store | Pass |
| Assignment auto source/dest + qty validation | Pass |
| Phase 1–5 regressions green | Pass |
| Historical data preserved | Pass |
| No commit/push/deploy without approval | Honoured |

**GO** — ready for stakeholder review and approved commit when requested.
