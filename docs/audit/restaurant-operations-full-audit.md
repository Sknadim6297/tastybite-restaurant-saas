# Restaurant Operations Full Functional Audit

**Project:** `c:\xampp\htdocs\restaurant-saas`  
**Audit date:** 2026-11-27  
**Scope:** Kitchen/KOT, Inventory, Recipes, Vendor/PO/GRN, POS–KOT–Inventory integration, Restaurant Dashboard, security/reliability  
**Method:** Static code inspection (routes, controllers, services, models, migrations, Blade, JS) + existing PHPUnit feature tests on the test database  
**Constraint:** Audit only. No application code, migrations, production data, or business logic were modified.

---

## Executive verdict

| Area | Completion | Classification |
|------|------------|----------------|
| 1. Kitchen / KOT | **42%** | PARTIAL — print/reprint and post-checkout fulfillment exist; no kitchen module |
| 2. Inventory | **86%** | PARTIAL — strong back-office; no POS-driven consumption |
| 3. Recipe Management | **55%** | PARTIAL — CRUD/versioning/costing; not consumed by POS |
| 4. Vendor Management | **72%** | PARTIAL — CRUD + payables math; AP bill/payment UI missing |
| 5. Purchase and GRN | **78%** | PARTIAL — PO→GRN→stock works with tests; returns/AP closure weak |
| 6. POS–KOT–Inventory integration | **18%** | BROKEN / MISSING for stock — KOT print works; recipe stock never deducted |
| 7. Restaurant Dashboard | **35%** | PARTIAL — subscription live; operational cards are placeholders |

**Bottom line:** Inventory, recipes (as definitions), vendors, and PO/GRN are largely built as modules. They are **not fully interconnected** for day-to-day restaurant ops: POS never writes `pos_sale` stock movements despite settings that claim recipe deduction on sale completion; Kitchen/KOT remains a disabled sidebar item while POS KOT printing lives under the POS feature; the dashboard does not surface metrics that already exist elsewhere.

---

## How completion percentages were calculated

For each area, a fixed checklist of product capabilities (from the audit brief) was scored:

| Score | Meaning |
|-------|---------|
| **1.0** | End-to-end implemented and backed by code + (where available) tests |
| **0.5** | Partial: schema/UI/service present but incomplete, unused, or misleading |
| **0.0** | Missing or explicitly disabled / contradicted by tests |

**Percentage = (sum of scores ÷ number of checklist items) × 100**, rounded to nearest integer.  
Items classified **NOT VERIFIED** (no safe runtime path exercised and no conclusive static proof) score **0.5** only if schema/UI strongly implies work in progress; otherwise **0.0**.

Test run used for evidence (2026-11-27):

```text
php artisan test --filter="InventoryStockServiceTest|VendorProcurementTest|VendorManagementTest|PosBillingWorkflowTest|RestaurantTableManagementTest|RestaurantOrderManagementTest"
→ 57 tests, 665 assertions, exit 0 (PDO deprecation warnings only)
```

---

## A. Kitchen / KOT

### Completion: **42%**

Checklist (11): sidebar intent, kitchen dashboard, status FSM, order types, multi-KOT, add-ons, partial cancel, station routing, reprint, table/POS sync, realtime → scores ≈ 4.5/11.

### Feature matrix

#### A1. Sidebar “Kitchen / KOT” marked Soon

| Field | Detail |
|-------|--------|
| **Current implementation** | Hard-coded disabled nav span; no route. SaaS feature `kitchen` seeded as `implemented => false`. |
| **Status** | **VERIFIED WORKING** (intentional placeholder) |
| **Files** | `resources/views/layouts/restaurant-admin.blade.php:50`; `database/migrations/2026_10_13_000007_create_feature_management_tables.php:41` |
| **DB** | `saas_features` (`code = kitchen`) |
| **Tests** | None specifically asserting Soon badge |
| **Missing** | Link to real kitchen board or to Orders/POS KOT |
| **Risks** | Operators assume KOT does not exist while POS can print tickets |
| **Fix** | **P1** — Wire sidebar to kitchen queue when built, or temporarily deep-link to fulfillment/POS KOT and update feature registry |

#### A2. Dedicated kitchen dashboard

| Field | Detail |
|-------|--------|
| **Current implementation** | None. No `KitchenController`, no `/restaurant/kitchen*` routes. Closest: Orders fulfillment lists + POS print popup. |
| **Status** | **MISSING** |
| **Files** | `routes/restaurant.php` (orders under `restaurant.feature:pos`); `RestaurantOrderController`; `PosController::storeKot` |
| **DB** | N/A |
| **Tests** | N/A |
| **Missing** | Cook-facing queue by status/station |
| **Risks** | Kitchen cannot work from a dedicated board; draft KOT orders filtered out of order lists (`status != draft`) |
| **Fix** | **P0** — Kitchen board listing open tickets by `fulfillment_status` / ticket age |

#### A3. Pending → accepted/confirmed → preparing → ready → served → cancelled

| Field | Detail |
|-------|--------|
| **Current implementation** | FSM on **completed** POS orders: `pending → confirmed → preparing → ready → served|dispatched → completed`. Cancel via order cancel. Draft uses `kot` / `held` / `resumed` outside this FSM. “Accepted” = `confirmed`. |
| **Status** | **PARTIAL** |
| **Files** | `RestaurantOrderController.php` (~150–158, ~261–284); `PosController::complete`, `::cancel`, `::storeKot` |
| **DB** | `restaurant_pos_orders.fulfillment_status`; `restaurant_pos_order_status_history` |
| **Tests** | `RestaurantOrderManagementTest::test_fulfillment_updates_allow_only_the_next_status_and_record_history` — **passed** |
| **Missing** | Kitchen lifecycle for pre-payment draft KOT; no accept-from-kitchen UI |
| **Risks** | Ticket printed while draft never appears in Orders until checkout |
| **Fix** | **P0** — Either advance draft KOT into a kitchen-visible queue, or require checkout before kitchen work |

#### A4. Dine-in / takeaway / delivery

| Field | Detail |
|-------|--------|
| **Current implementation** | `order_type` validated on POS complete/KOT; type-specific lists and ready→served/dispatched/completed transitions. |
| **Status** | **VERIFIED WORKING** |
| **Files** | `PosController::storeKot`, `::complete`; `RestaurantOrderController::dineIn`, `::fulfillment` |
| **DB** | `restaurant_pos_orders.order_type` |
| **Tests** | Order management + PosBillingWorkflow (takeaway KOT reprint) — **passed** |
| **Missing** | Rider/dispatch ops beyond `dispatched` status |
| **Fix** | **P2** if delivery ops needed |

#### A5. Multiple KOTs for one order

| Field | Detail |
|-------|--------|
| **Current implementation** | **Exactly one** KOT row per order (`unique(pos_order_id)`). Further prints increment `reprint_count`. |
| **Status** | **VERIFIED WORKING** for single-ticket design; multi-round KOTs **MISSING** |
| **Files** | `app/Services/PosTicketService.php`; migration `2026_10_26_000001_add_pos_invoices_kots_and_payment_details.php` |
| **DB** | `restaurant_pos_kots` |
| **Tests** | `PosBillingWorkflowTest` kot reprint assertions — **passed** |
| **Missing** | Second/fire tickets for add-on rounds |
| **Fix** | **P1** — Support multiple KOT numbers per order (course/fire) |

#### A6. Additional items / quantity changes after KOT

| Field | Detail |
|-------|--------|
| **Current implementation** | On draft, `storeKot` deletes all lines and recreates cart, then refreshes snapshot. After checkout, reprint does **not** refresh items (`issue(..., false)`). |
| **Status** | **PARTIAL** |
| **Files** | `PosController::storeKot` (~651–703); `PosTicketService::issue`, `::refreshSnapshot` |
| **DB** | `restaurant_pos_order_items`, `restaurant_pos_kots.items` (JSON) |
| **Tests** | No mid-service add-on test |
| **Missing** | Delta/add-on KOT |
| **Risks** | Kitchen may cook from stale snapshot if cart changes without re-print |
| **Fix** | **P0** for dine-in multi-course; emit delta tickets |

#### A7. Partial KOT cancellation

| Field | Detail |
|-------|--------|
| **Current implementation** | None. Whole-order cancel only. |
| **Status** | **MISSING** |
| **Files** | `PosController::cancel` |
| **DB** | No line-void flags on KOT items |
| **Fix** | **P1/P0** depending on product need — void lines with kitchen void slip |

#### A8. Kitchen / station routing

| Field | Detail |
|-------|--------|
| **Current implementation** | None (no station map, no split print). |
| **Status** | **MISSING** |
| **Fix** | **P1** for multi-station kitchens |

#### A9. KOT reprint without duplicate operations

| Field | Detail |
|-------|--------|
| **Current implementation** | Same KOT row; `reprint_count++`; audit `pos_kot_reprinted`. Idempotent POS key returns same ticket. |
| **Status** | **VERIFIED WORKING** |
| **Files** | `PosTicketService.php`; `RestaurantOrderController::reprintKot`; `resources/views/pos/kot.blade.php` |
| **Tests** | `PosBillingWorkflowTest` — **passed** |
| **Risks** | Reprint does not create stock movements (good); also does not refresh completed-order items |
| **Fix** | **P2** — Document/refresh policy |

#### A10. Table and POS synchronization

| Field | Detail |
|-------|--------|
| **Current implementation** | Occupancy/table `occupied` tied primarily to **checkout/complete**, not to KOT print. Table management otherwise solid (tests). |
| **Status** | **PARTIAL** |
| **Files** | `PosController::complete`; table occupancy helpers; `RestaurantTableManagementTest` |
| **DB** | `restaurant_tables`, `restaurant_table_occupancies`, `restaurant_table_status_histories` |
| **Tests** | Table management suite — **passed** |
| **Missing** | Occupy-on-KOT / release rules for unpaid kitchen tickets |
| **Risks** | Table may remain available after KOT until payment |
| **Fix** | **P0** — Align occupancy with first KOT for dine-in |

#### A11. Real-time kitchen updates

| Field | Detail |
|-------|--------|
| **Current implementation** | No websockets/SSE for kitchen. Table filters poll ~30s; super-admin notifications poll; order filters are AJAX-on-demand. |
| **Status** | **MISSING** |
| **Fix** | **P1** — Polling or broadcast for kitchen board |

### Kitchen / KOT — recommended backlog

| Priority | Item |
|----------|------|
| **P0** | Dedicated kitchen queue UI; make draft KOTs visible or bind kitchen work to post-checkout |
| **P0** | Occupy table on first dine-in KOT |
| **P0** | Add-on / delta KOT support |
| **P1** | Enable/relabel sidebar; station routing; live updates |
| **P2** | Partial voids; delivery dispatch depth |

---

## B. Inventory

### Completion: **86%**

### Feature matrix

| Feature | Status | Implementation | Files / DB | Tests | Gaps / risks | Fix |
|---------|--------|----------------|------------|-------|--------------|-----|
| Item CRUD | **VERIFIED WORKING** | Create/edit/archive, categories, locations | `InventoryController` items*; `inventory_items` | `InventoryStockServiceTest` UI smoke | Soft archive only | — |
| Opening stock | **VERIFIED WORKING** | `openingStock` → `receive(..., 'opening')` | `InventoryController::openingStock`; `InventoryStockService::receive` | WAC + idempotency test | — | — |
| Stock-in / stock-out | **VERIFIED WORKING** | Manual receipt/issue forms | `stockIn`, `stockOut` | Service issue/receive tests | — | — |
| Manual adjustments | **VERIFIED WORKING** | `adjustStock` / `adjust` with batch rules | `InventoryStockService::adjust` | Tracked adjustment test | — | — |
| Transfers | **VERIFIED WORKING** | Location→location | `transfer` | Covered in reports filters | Multi-step approval N/A | **P2** |
| Physical counts | **VERIFIED WORKING** | Start/update/post count | `counts*`, `postCount` | Demo seeder paths | — | — |
| Units & conversions | **VERIFIED WORKING** | Dimensions + factor table; convertQuantity | `inventory_units`, `inventory_unit_conversions` | Conversion test — **passed** | Cross-dimension blocked | — |
| Low stock thresholds | **PARTIAL** | `reorder_level` + overview/report filter `low` | Inventory overview/reports | Smoke | No push alerts; dashboard card Soon | **P2** |
| Expiry / batch | **VERIFIED WORKING** | FEFO issue; batch on receive/adjust | `inventory_item_batches` | FEFO test — **passed** | — | — |
| Negative stock prevention | **VERIFIED WORKING** | `allow_negative_stock` setting; reject issue | `InventoryStockService::issue` | Insufficient stock test — **passed** | — | — |
| Wastage / damaged | **VERIFIED WORKING** | `storeWastage` movement type `wastage` | wastage routes | Report filter | — | — |
| Stock ledger | **VERIFIED WORKING** | `ledger` + export | `inventory_movements` | — | — | — |
| Valuation | **VERIFIED WORKING** | Weighted average on balances | settings `valuation_method` | WAC test — **passed** | FIFO/LIFO not implemented | **P2** |
| Consumption reports | **PARTIAL** | Report filter `consumption` / `manual_issue` | `InventoryController::reports` | — | No automated POS consumption → report understates usage | **P0** (with POS wire-up) |

**Misleading settings:** UI checkbox “Deduct active recipe ingredients when POS orders are completed” (`inventory/settings.blade.php`) and `deduction_event` / `consume_recipes` columns are **stored but unused** by POS.

---

## C. Recipes and product mapping

### Completion: **55%**

| Feature | Status | Notes |
|---------|--------|-------|
| Map menu products → ingredients | **VERIFIED WORKING** | `storeRecipe` links `menu_item_id` + ingredients |
| Multiple ingredients | **VERIFIED WORKING** | Array of ingredients, unique item per recipe |
| Qty + unit conversion | **VERIFIED WORKING** | Converts to `base_quantity` via `convertQuantity` |
| Product variants / add-ons | **MISSING** | No variant recipe model |
| Recipe costing | **VERIFIED WORKING** | Estimated cost on recipes index + `ingredient_costs` report |
| Missing recipe handling | **MISSING** | POS never looks up recipes; silent skip |
| Auto consumption by order qty | **MISSING** | Confirmed by code + `test_pos_checkout_does_not_consume_active_recipe_stock` |
| Recipe changes / historical accuracy | **PARTIAL** | Versioning + activate one active version; **no** snapshot on order lines (`menu_recipe_id` / `recipe_version` / `restaurant_pos_order_item_ingredients` unused at checkout) |

**Tables:** `menu_recipes`, `menu_recipe_ingredients`, `restaurant_pos_order_items` (nullable recipe cols), `restaurant_pos_order_item_ingredients` (unused in live path).

**Files:** `InventoryController::recipes|storeRecipe|activateRecipe|reports`; models `MenuRecipe`, `MenuRecipeIngredient`.

**Tests:** Recipe form POST in `InventoryStockServiceTest`; intentional non-deduction in `RestaurantOrderManagementTest`.

| Priority | Fix |
|----------|-----|
| **P0** | On sale (or configured event): lock active recipe, snapshot ingredients, `issue` stock with `source_type=pos_sale` |
| **P0** | Flip/update `test_pos_checkout_does_not_consume_active_recipe_stock` when implementing |
| **P1** | Policy when recipe missing (block sale / warn / allow) |
| **P2** | Variants/add-ons |

---

## D. KOT and inventory integration (POS–KOT–Inventory)

### Completion: **18%**

### Exact stock deduction trigger

**There is no forward deduction trigger for POS sales in current application code.**

| Event | Deducts stock? | Evidence |
|-------|----------------|----------|
| Order / draft creation | **No** | Line items created without recipe fields |
| KOT generation (`storeKot`) | **No** | Tickets only |
| Kitchen acceptance / preparing / ready | **No** | Status-only updates |
| Order completion / payment (`PosController::complete`) | **No** | Payment + invoice; **no** `InventoryStockService::issue` |
| Bill / KOT print or reprint | **No** | Print snapshot only |
| Order cancel | **Would reverse** if `pos_sale` movements existed | `reverseIssue` loop — currently a **no-op** for normal sales |

Repo-wide: the only `pos_sale` references in `app/` are **reads** in `PosController::cancel`. No writer assigns `source_type => 'pos_sale'`.

```441:449:app/Http/Controllers/Restaurant/PosController.php
                RestaurantPosOrderItem::create([
                    'restaurant_id' => $restaurantId,
                    'pos_order_id' => $order->id,
                    'menu_item_id' => $product->id,
                    'item_name' => $itemName,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'special_instructions' => $this->lineInstructions($line),
                ]);
```

```747:750:app/Http/Controllers/Restaurant/PosController.php
                ->where('source_type', 'pos_sale')->where('source_id', $sale->id)->get();
            foreach ($movements as $movement) {
                $this->stock->reverseIssue($owner, $movement, 'pos-reversal:' . $sale->id . ':movement:' . $movement->id);
```

**Test evidence (passed):** `RestaurantOrderManagementTest::test_pos_checkout_does_not_consume_active_recipe_stock` — with active recipe + `consume_recipes=true`, asserts `inventory_movements` count **0**, `menu_recipe_id` **null**, ingredient snapshot count **0**.

### Integration concerns

| Concern | Status |
|---------|--------|
| Duplicate deduction from print/reprint | **Not an issue today** (no deduction) |
| Missing deductions | **P0** — inventory will drift vs sales |
| Order edits / partial cancel vs stock | **MISSING** |
| Concurrent orders / insufficient stock at sale | **MISSING** for POS path (service supports rejection for manual issue) |
| Cancel restoring consumed ingredients | Reverse path exists; user rule “do not auto-restore prepared food” is **not** modeled — if deduction is added at sale_completed, cancel reverse may conflict with kitchen waste policy (**P0 design decision**) |

| Priority | Fix |
|----------|-----|
| **P0** | Implement single idempotent deduction at chosen event (`sale_completed` per settings), keyed per order line/ingredient |
| **P0** | Decide cancel policy: reverse unused stock vs wastage for prepared food |
| **P1** | Never deduct on print/reprint (keep print side-effect free) |

---

## E. Vendor and purchase integration

### Vendor Management completion: **72%**  
### Purchase / GRN completion: **78%**

### Workflow

```text
Vendor → Purchase Order → Goods Received → (optional mapping) → postInventory
       → inventory_movements (source_type vendor_grn) → stock balances / WAC
Parallel (incomplete UI): VendorBill → VendorPayment → accounting balances
```

| Step | Status | Evidence |
|------|--------|----------|
| Vendor CRUD | **VERIFIED WORKING** | `VendorController`, `VendorManagementService`; `VendorManagementTest` (9) **passed** |
| PO create / confirm / cancel | **VERIFIED WORKING** | `VendorProcurementService`; `VendorProcurementTest` **passed** |
| Partial GRN | **VERIFIED WORKING** | Idempotent receive; outstanding qty enforced |
| Duplicate GRN prevention | **VERIFIED WORKING** | `idempotency_key` + unique index; inventory line keys `vendor-grn:{id}:line:{id}` |
| Rejected goods | **PARTIAL** | Quantities stored; stock uses `accepted_quantity`; PO completion uses **received** qty (all-reject edge) |
| GRN → stock increase | **VERIFIED WORKING** | `InventoryStockService::postGoodsReceipt` after mapping |
| Purchase costs into WAC | **VERIFIED WORKING** | Unit cost from PO line totals |
| Purchase returns (AP) | **MISSING** | Inventory reason `return_to_vendor` only; no debit note |
| Outstanding vendor payments | **PARTIAL** | Balances computed from posted bills; **no routes/UI** to create bills or record payments (`VendorBillingService` exists unexposed) |
| GRN → auto vendor bill | **MISSING** | Schema can reference PO/GRN; no controller |

**Routes:** `restaurant.vendors.*`, `restaurant.vendors.purchase-orders.*`, `restaurant.vendors.goods-received.*` (+ `inventory.post`).

**Tables:** `vendors`, `vendor_purchase_orders`, `vendor_purchase_order_items`, `vendor_goods_receipts`, `vendor_goods_receipt_items`, `inventory_vendor_item_mappings`, `inventory_grn_item_details`, `inventory_movements`, `vendor_bills`, `vendor_payments`, `vendor_payment_allocations`, `vendor_financial_adjustments`.

| Priority | Fix |
|----------|-----|
| **P0** | Expose vendor bills/payments UI + tests |
| **P1** | Optional GRN→draft bill; purchase return/credit; PO complete on **accepted** qty |
| **P2** | Harden concurrent GRN unique-key races |

---

## F. Restaurant dashboard

### Completion: **35%**

**Files:** `DashboardController::index` (subscription + approval only); `resources/views/restaurant/dashboard.blade.php` lines 83–90 (static “Coming soon” cards).

| Card | Can use existing DB today? | Status | Notes |
|------|----------------------------|--------|-------|
| Today's Sales | **Yes** — `restaurant_pos_orders` paid/completed totals (same idea as Orders reports/overview) | **MISSING** on dashboard | Wire query only |
| Today's Orders | **Yes** — order counts by date | **MISSING** | Wire query only |
| Pending KOT | **Partial** — `fulfillment_status` in `kot`/`pending`/`preparing` and/or `restaurant_pos_kots` | **MISSING** | Needs metric definition; no kitchen ticket status column |
| Available Tables | **Yes** — `restaurant_tables.status` | **MISSING** | Table management already counts |
| Low Stock Alerts | **Yes** — reorder vs balances (inventory overview) | **MISSING** | Reuse inventory low filter |
| Staff Overview | **No** — Staff module marked Soon; access model is owner-centric | **MISSING** | Needs new module |
| Subscription Status | **Yes** — already rendered above cards | **PARTIAL** | Card redundant; live block exists |

| Priority | Fix |
|----------|-----|
| **P1** | Wire six data-ready cards in `DashboardController` |
| **P2** | Remove/relabel Subscription card; staff card after Staff module |

---

## G. Security and reliability

| Control | Status | Notes |
|---------|--------|-------|
| Restaurant tenant isolation | **VERIFIED WORKING** (pattern + tests) | `restaurant_id` scoping; foreign IDs 404 in vendor/POS/order/table tests |
| Auth / subscription / feature middleware | **VERIFIED WORKING** | `restaurant`, `restaurant.subscription`, `restaurant.feature:pos` |
| Authorization model | **PARTIAL** | Owner (+ super-admin impersonation); no kitchen/staff roles |
| DB transactions | **VERIFIED WORKING** | POS complete/KOT, inventory, procurement, GRN |
| Row locking | **VERIFIED WORKING** | `lockForUpdate` on orders, stock balances, PO/GRN, restaurants |
| Idempotency | **VERIFIED WORKING** | POS orders/payments, GRN, inventory movements |
| Audit logs | **PARTIAL** | Broad use on POS/inventory/vendor; not every sub-action |
| Data consistency risks | **P0** | Settings promise POS recipe consumption that does not run; cancel message claims stock reversed when usually nothing was deducted |

---

## H. Test evidence summary

| Suite | Result | Relevance |
|-------|--------|-----------|
| `InventoryStockServiceTest` | Passed (depr.) | WAC, FEFO, conversions, negative stock, UI |
| `VendorProcurementTest` | Passed | Partial GRN, mapping gate, tenant, idempotency |
| `VendorManagementTest` | Passed | Vendor CRUD/scoping |
| `PosBillingWorkflowTest` | Passed | Payments, invoice, **KOT reprint non-duplication**, tenant |
| `RestaurantOrderManagementTest` | Passed | Fulfillment FSM, **POS does not consume recipe stock**, idempotent pay |
| `RestaurantTableManagementTest` | Passed | Tables, reservations, POS occupancy on complete |

**Not covered by tests:** kitchen dashboard, POS stock deduction (positive path), vendor AP payments UI, dashboard metrics, station routing, partial KOT void.

Unrelated note: full-suite historically had a failure in `RestaurantAuthenticationTest` (“Future Renewal Period”) outside this ops filter.

---

## Module interconnection diagram (as-built)

```text
[POS Cart]
   ├─ storeKot ──► restaurant_pos_kots (print/reprint)     ✅
   ├─ complete ──► payments + invoices + fulfillment=pending ✅
   │                 └─ recipe consume / pos_sale issue      ❌ MISSING
   └─ cancel ──► reverseIssue(pos_sale)                      ⚠ no-op usually

[Orders Admin]
   └─ fulfillment status FSM (completed orders only)         ✅ partial kitchen

[Inventory back-office]
   └─ items / opening / in-out / adjust / transfer / count / wastage / ledger ✅

[Recipes]
   └─ versioned BOM + costing UI                             ✅
        └─ linked from POS                                   ❌

[Vendors]
   └─ Vendor → PO → GRN → mapping → postGoodsReceipt → stock ✅
        └─ Bills / Payments UI                               ❌ (service only)

[Dashboard]
   └─ Subscription live; ops cards Coming soon               ⚠
```

---

## Priority backlog (cross-cutting)

| ID | Priority | Item |
|----|----------|------|
| 1 | **P0** | Implement POS recipe consumption (honor `consume_recipes` / `deduction_event`) with idempotent `pos_sale` movements + order ingredient snapshots |
| 2 | **P0** | Kitchen queue UI + visibility of in-service KOTs; table occupy-on-KOT |
| 3 | **P0** | Define cancel vs wastage policy once deduction exists |
| 4 | **P0** | Vendor bill/payment UI + tests (service already present) |
| 5 | **P1** | Dashboard operational metrics from existing tables |
| 6 | **P1** | Multi/fire KOT + station routing; sidebar/feature flag alignment |
| 7 | **P1** | GRN→bill automation; purchase returns/credits |
| 8 | **P2** | Realtime kitchen; staff module; FIFO valuation; low-stock notifications |

---

## Classification legend used in this report

| Label | Meaning |
|-------|---------|
| **VERIFIED WORKING** | Implemented and confirmed via code path and/or passing tests |
| **PARTIAL** | Meaningful implementation with material gaps |
| **BROKEN** | Present but incorrect/misleading relative to claimed behavior |
| **MISSING** | Not implemented |
| **NOT VERIFIED** | Insufficient evidence in this audit pass |

Settings UI claiming POS recipe deduction while tests assert zero movements is treated as **BROKEN** product contract for integration (implementation **MISSING**).

---

## Addendum — corroborating parallel audits

Additional read-only passes ([Kitchen KOT audit](d82c0c49-59fd-41bd-983f-5e00a10f3b3a), [Inventory recipe audit](284c167f-15f1-46e0-88fb-6e1240da57e5), [Vendor dashboard audit](c7092c65-16fa-4d02-a2ac-dae306a85491)) confirmed the same critical conclusions. Extra details folded in here:

| Finding | Detail |
|---------|--------|
| Misleading POS copy | `resources/views/pos/orders.blade.php` states recipe stock is deducted on sale completion and restored on cancel — **false today** (same class of issue as inventory settings checkbox). |
| Delivery logistics | `order_type=delivery` works as a flag + `dispatched` transition; POS does **not** collect/send `customer_name` / `customer_mobile` / `delivery_address` on KOT/checkout. |
| Cancel vs prepared food | If `pos_sale` deduction is later added at sale complete, blind `reverseIssue` on cancel would restore stock even after kitchen prep — violates “prepared ingredients must not auto-restore.” Guard by fulfillment stage before implementing. |
| Settings runtime reads | Only `allow_negative_stock` (and alert/expiry flags on overview) are consumed from `inventory_settings`; `consume_recipes`, `deduction_event`, and restaurant `default_location_id` are write-only today. |
| Alternate % bands | Independent scorings landed nearby: Kitchen ~28–42%, Inventory ~86–93%, Recipes ~55–61%, Vendor ~72–74%, Purchase/GRN ~76–78%, POS–inventory ~15–18%, Dashboard ~20–35%. Headline percentages in this document remain the primary figures. |

---

## Audit sign-off

- **No application code was changed** as part of this audit.  
- Report path: `docs/audit/restaurant-operations-full-audit.md`  
- **Awaiting approval** before any implementation of fixes.
