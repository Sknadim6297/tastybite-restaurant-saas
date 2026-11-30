# Complete Restaurant Inventory, Vendor Purchase & Kitchen Stock Flow Audit

**Date:** 2026-11-30  
**Scope:** AUDIT ONLY — no feature work, no app code fixes, no new migrations, no commit/push/deploy  
**Environment:** Local `resturent_saas` · isolated tenant **Audit Flow Restaurant** (`restaurant_id=20`, owner `audit.flow@restaurant-saas.test`)  
**Evidence:** Code inspection · service-layer E2E on isolated tenant · browser UI checks · feature tests (31 passed)

---

## Executive verdict

| Area | Status |
|------|--------|
| Item master (raw materials) vs POS menu products | **Separated correctly** |
| Vendor → PO → GRN → Main Store stock | **Implemented**; stock rises only on **accepted** GRN post via mapping |
| Direct vendor purchase without PO | **Missing** |
| Kitchen bulk assignment (Main → Kitchen, totals conserved) | **Working** |
| Kitchen daily consumption / return / wastage / closing | **Working** (Phase 4) |
| POS / KOT auto raw-material deduction | **Does not run** (settings UI overstates behaviour) |
| Vendor bills / payments / outstanding | **Working** (Phase 5); bills/payments do not touch stock |
| Phase 6 | **Not started** |
| Local schema drift | **P0:** `inventory_grn_item_details` was missing despite migration marked Ran — GRN inventory post crashed until table restored from existing DDL |

Approved business model (bulk kitchen assignment + manual kitchen consumption, not per-order recipe deduction) matches **runtime behaviour**. Documentation in `docs/audit/restaurant-operations-full-audit.md` is **stale** on vendor AP UI.

---

## 1. Documentation vs implementation

| Source | Finding |
|--------|---------|
| `docs/audit/restaurant-operations-full-audit.md` §E | Claims vendor bills/payments have **no routes/UI** — **FALSE today**. Phase 5 added full UI (`restaurant.vendors.bills.*`, `payments.*`, `outstanding`, `ledger`, `reports`). |
| Same audit §D / recipe deduction P0 | Still accurate that POS does not deduct; settings still advertise consumption. |
| Phase 1–2 kitchen/KOT docs | KOT lifecycle exists; no inventory coupling (verified). |
| Phase 3–5 implementation reports | Align with code for assignment, daily stock, vendor AP. |
| Phase 6 | No `docs/implementation/phase-6*`; Phase 5 explicitly defers it. |

---

## 2. Item Master Audit

### Where / URL
- Nav: **Inventory Management → Inventory Items**
- Create: `GET /restaurant/inventory/items/create` (`restaurant.inventory.items.create`)
- Store: `POST /restaurant/inventory/items` → `InventoryController::storeItem`

### Fields (form + `validateItem`)
| Required | Optional |
|----------|----------|
| name, category_id, base_unit_id, reorder_level, reorder_quantity, standard_cost, tax_rate, status | sku, purchase_unit_id, consumption_unit_id, default_location_id, preferred_vendor_id, description, notes, track_batches, track_expiry |

### Behaviour verified
| Check | Result |
|-------|--------|
| Item code | System `INV######` after insert (browser: Potato → `INV000045`) |
| Category / base unit | Required; purchase/consumption units need same dimension + conversion |
| Min stock | `reorder_level` / `reorder_quantity` |
| Batch / expiry | Checkboxes; cannot flip flags while stock/open batches exist |
| Duplicate prevention | Unique `(restaurant_id, item_code)`; optional unique SKU; **name duplicates allowed** |
| Active / inactive | `status`; archive soft-deactivates |
| Create increases stock? | **No** — `storeItem` only creates row + audit. Potato balance stayed `0` until GRN post |
| Available in purchase / kitchen dropdowns | Active inventory items used in assignment/mapping; PO lines are free-text names mapped later |

### Raw material vs sellable menu product
| | Raw material (e.g. Potato) | Menu product (e.g. Chicken Biryani) |
|--|---------------------------|-------------------------------------|
| Table | `inventory_items` | `restaurant_menu_items` |
| UI | Inventory Items | Menu Management → Products |
| Stock | Location balances / movements | Sold via POS/KOT; **no automatic raw deduction today** |
| Link | Optional recipes (`menu_recipes` → ingredients) | Not the same master |

---

## 3. Vendor Master Audit

- Create: `GET/POST /restaurant/vendors/create` · `VendorManagementService::create` → `VND######`
- Contact fields on form: name, mobile (unique per restaurant), email, address, bank, PAN, payment terms
- **GSTIN / business_name:** exist on model/DB but **omitted from current create/edit form** (intentional per `VendorManagementTest`)
- **Vendor↔item catalog:** none. Mapping is **per PO line** (`inventory_vendor_item_mappings`)
- Any inventory item can be purchased from any vendor (PO line text → later mapping)
- Same inventory item from multiple vendors: **yes**
- System does **not** create duplicate inventory items per vendor
- History: vendor show (POs/GRNs/bills/payments); outstanding: `/restaurant/vendors/outstanding`; ledger: `/restaurant/vendors/ledger`

**Friction:** GST not editable in UI; purchase requires free-text PO lines then a separate mapping step before stock posts.

---

## 4. Purchase Entry Audit

### Required workflow (actual)
```text
Active Vendor → PO draft → Confirm → GRN (against PO) → [map PO lines] → postGoodsReceipt → stock
```

| Question | Answer |
|----------|--------|
| Direct purchase / immediate receipt without PO? | **Missing** — GRN create requires `purchaseOrder` |
| Manual stock-in without vendor doc? | Exists: `/restaurant/inventory/stock/in` (`manual_receipt`) — not vendor-linked |
| PO alone increases stock? | **No** (create + confirm verified; balance unchanged) |
| Payment status on PO? | **No** — AP lives on bills |

PO supports: order date, vendor, multi-item, qty, free-text unit, unit price, discount, tax %, computed totals. Confirmation does not post inventory.

**Would direct purchase simplify ops?** Yes for cash-and-carry — currently operators must draft/confirm PO even when goods are already received. Not implemented (report only).

---

## 5. Goods Received / GRN Audit

- Create only when PO is `confirmed` or `partially_received`
- `VendorProcurementService::receive` stores ordered / previously received / received / rejected / **accepted = received − rejected**
- Partial GRNs + multiple GRNs per PO: **supported** (idempotency_key)
- Destination location: from **mapping**, not GRN form
- Batch/expiry: `inventory_grn_item_details` (required when item tracks batches/expiry)
- Stock: `InventoryStockService::postGoodsReceipt` — **accepted qty only** × `base_quantity_per_unit`
- Duplicate inventory post blocked by movement idempotency `vendor-grn:{id}:line:{id}`

### PO completion edge (open issue)
PO marks `received` when cumulative **`received_quantity` ≥ ordered**, **not** `accepted_quantity`.  
All-rejected full receipt can complete the PO with **zero** inventory. Matches older audit “PARTIAL”.

### Local environment finding (P0)
On this database, `inventory_grn_item_details` was **absent** while migration `2026_10_22_000003` was marked Ran. `postGoodsReceipt` always queries that table → GRN inventory post **failed** until the table was created from the existing migration DDL (environment repair for audit verification only; no new migration file). Restaurant 2 historical stock used **opening / transfers**, not `purchase_receipt` movements — consistent with this gap.

### Phase 6
No Phase 6 implementation. Purchase returns / debit notes remain deferred.

---

## 6. Main Store Inventory Audit

**Service:** `App\Services\InventoryStockService`

| Method | Effect |
|--------|--------|
| `postGoodsReceipt` | GRN accepted → `receive(..., purchase_receipt, source vendor_grn)` |
| `receive` / `issue` | Balance + movement (+ batch when tracked) |
| `transfer` | `transfer_out` + `transfer_in` + `inventory_stock_transfers` |
| `adjust` | Physical / closing variance |
| `reverseIssue` | Cancel path for prior POS issues (none created at checkout today) |

**Tables:** `inventory_stock_balances`, `inventory_movements`, `inventory_item_batches`, `inventory_stock_transfers`, `inventory_adjustments`, audit logs.

**Isolated tenant after GRN post (accepted):** Potato 100 → later assigned; Rice **48** (50 received − 2 rejected); Oil 20; Onion 40; Chicken 25; Masala 5. Six `vendor_grn` movements. Stock posted once (idempotent retry safe).

Main Store is an `inventory_locations` row (`location_kind=store`, typically code `MAIN`), not a hardcoded singleton.

---

## 7. Kitchen Master Audit

- Nav: **Kitchen Inventory → Kitchen Masters** · `/restaurant/kitchen-inventory/kitchens`
- Create: name, code (immutable after create), status active/inactive, optional description
- On create: dedicated location `KIT-{CODE}`, `location_kind=kitchen`, linked via `inventory_location_id` (unique)
- Multi-kitchen: verified Main / Biryani / Chinese on audit tenant
- Inactive / archived kitchens blocked from assignment (UI + validation + service lock)
- Duplicate location code rejected; kitchen name/code unique per restaurant

---

## 8. Kitchen Stock Assignment Audit (critical)

| Item | Detail |
|------|--------|
| Nav | Kitchen Inventory → **Stock Assignment** |
| URL | `GET /restaurant/kitchen-inventory/assignments/create` |
| Source | Resolved Main Store (`inventory_settings.default_location_id` or first active store) — read-only on form |
| Dest | Active kitchen → its inventory location |
| Date | `business_date` |
| Multi-item | Yes; duplicate item in one assignment rejected |
| Available qty | **Source location only** (not restaurant-wide) |
| FE insufficient check | Displays available; **no client max** vs available |
| BE insufficient check | **Rejected** — e.g. `Insufficient Main Store stock for Potato. Available 0.000000 kg.` |
| Draft | **None** — confirm posts immediately |
| Slip / PDF | Material Issue Slip (`/slip`, `/pdf`) · numbers `KSA######` / `MIS######` |
| Received by | **Not modeled** on assignment (returns have `received_by`) |
| History / reverse | Assignment history + reverse transfer kitchen→main |

**Business example (conserved total):** Assignment uses `InventoryStockService::transfer()` only — not consumption and not AP expense. Restaurant-wide qty/valuation conserved (tests + E2E).

---

## 9. Stock Transfer Database Path

```text
POST /restaurant/kitchen-inventory/assignments
  → KitchenStockAssignmentController::store
  → KitchenStockAssignmentService::confirmAssignment
     (DB::transaction + restaurant lock + idempotency_key)
  → InventoryStockService::transfer per line
     (idempotency kitchen-assign:{id}:line:…)
  → inventory_stock_transfers + transfer_out/in movements + balances
```

| Guard | Status |
|-------|--------|
| Duplicate confirm | Idempotent |
| Concurrent | `lockForUpdate` on restaurant / locations / balances |
| Negative stock | Blocked unless `allow_negative_stock` |
| Multi-item rollback | Single transaction |
| Batch / FEFO | Preserved in `transfer()` |
| Cross-restaurant | Scoped asserts + tenant tests |
| Safe reverse | Separate reverse transfer + history |

---

## 10. Kitchen Daily Stock (Phase 4)

| Activity | Stock effect |
|----------|--------------|
| Consumption | `issue` at **kitchen** location only (`kitchen_consumption`) |
| Return | `transfer` kitchen → Main Store |
| Wastage | `issue` at kitchen (`wastage`) |
| Closing confirm | `adjust` **only if** physical variance ≠ 0 — does **not** re-post consumption/returns/wastage |
| Next-day opening | Prior confirmed closing `actual_closing_quantity` |

Verified E2E: consumption left Main Store unchanged. Feature tests cover closing, variance, reopen gate, POS non-deduction.

**Note:** Reopen closing does **not** auto-reverse prior `KCA` adjustments.

---

## 11. POS and KOT Integration

| Event | Auto deduct raw materials? |
|-------|----------------------------|
| Cart / KOT generate / accept / preparing / ready / served | **No** |
| Billing / payment / print / reprint | **No** |
| Order cancel | `reverseIssue` only if prior `pos_sale` movements exist (none created at complete) |

`inventory_settings.consume_recipes` + `deduction_event` are **persisted and shown in settings UI** but **not read** by POS/KOT checkout code. Recipes remain for costing/mapping; they do not currently conflict with manual kitchen consumption at runtime — but UI copy can mislead operators into thinking sales deduct stock.

Feature proof: `KitchenStockAllocationTest::test_pos_and_kitchen_flow_does_not_auto_deduct_raw_materials`, `RestaurantOrderManagementTest::test_pos_checkout_does_not_consume_active_recipe_stock` — **passed**.

---

## 12. Vendor Billing and Payment Audit

```text
PO → GRN → Vendor Bill (accepted qty) → Payment → Outstanding → Ledger
```

| Check | Result |
|-------|--------|
| Bill uses accepted qty only | Yes (Rice rejected 2 → stock 48; bill uses accepted) |
| Duplicate GRN bill | Blocked |
| Full / partial payments | Working |
| Bill/payment change stock? | **No** |
| Assignment/consumption change vendor outstanding? | **No** |
| Payment reversal | `VREV######` restores outstanding; history preserved |
| Purchase return / debit note / refund AP | Schema stub (`vendor_financial_adjustments`); **no full UI workflow** — Phase 6 / deferred |

Browser: `/restaurant/vendors/outstanding` listed `VBILL000002` · Audit Fresh Supplies after partial ₹1000 payment.

---

## 13. Browser / E2E verification log

**Tenant:** Audit Flow Restaurant (id 20) — isolated; not production data.

| Step | Result |
|------|--------|
| Login as audit owner | Dashboard OK |
| Item create UI `/inventory/items/create` | Fields as documented; Potato created `INV000045` |
| Category/units prerequisite | Empty dropdowns until masters exist (seeded for tenant) |
| Kitchen balances UI | Chinese Kitchen shows `Potato (INV000045) 80.000000 kg` |
| Assignment create page | 200; shows Available |
| Purchase orders / settings / menu products | Separate pages; settings exposes consume_recipes |
| Outstanding dues | Shows posted bill |
| Service E2E | PO confirm no stock → GRN post accepted → assign transfer → over-assign blocked → kitchen consumption → bill/pay no stock change |
| Feature tests (procurement, allocation, daily, billing, POS non-consume) | **31 passed** (PDO deprecation notices only) |

---

## Findings summary (priority)

### P0
1. **Schema drift:** Ensure `inventory_grn_item_details` exists in all environments; migration “Ran” without table breaks all GRN inventory posting.
2. **Stale ops audit doc:** Update `restaurant-operations-full-audit.md` vendor AP section to match Phase 5.

### P1
3. PO completion uses **received** not **accepted** quantity (all-reject completes PO with no stock).
4. No **direct purchase / PO-less GRN** for immediate receipt workflows.
5. Inventory settings / order UI **overstate** recipe auto-deduction.
6. Assignment has **no FE max** vs available; BE only.
7. Assignment **no draft** / no **received_by**.
8. Vendor form omits GSTIN despite DB support.
9. Closing **reopen** does not reverse physical adjustments.
10. Purchase returns / debit notes incomplete (Phase 6).

### P2
11. Duplicate item **names** allowed.
12. PO unit is free text; conversion only at mapping (`base_quantity_per_unit`) — easy operator confusion.
13. Mapping step easy to miss → GRN creates with `post complete: false` until mapped.

---

## Flow diagram (actual)

```text
Inventory Item Master (no stock)
        │
Vendor ─┴─► PO draft ─► confirm (no stock)
                │
                ▼
             GRN receive (accepted/rejected)
                │  + PO-line → inventory mapping
                ▼
     InventoryStockService::postGoodsReceipt
                │  (accepted × factor → Main Store)
                ▼
         Main Store balances
                │
                ▼
   Kitchen Stock Assignment (transfer)
                │
        ┌───────┴───────┐
   Main Store ↓     Kitchen ↑   (restaurant total unchanged)
                │
                ▼
   Phase 4: consume / return / wastage / close (kitchen-scoped)
                │
GRN ─► Vendor Bill (AP only) ─► Payments ─► Outstanding / Ledger
        (never posts stock)
```

POS/KOT/billing path is **parallel** and does **not** join this raw-material ledger today.

---

## Appendix — Key files

| Area | Path |
|------|------|
| Routes | `routes/restaurant.php` |
| Items | `app/Http/Controllers/Restaurant/InventoryController.php` |
| Stock core | `app/Services/InventoryStockService.php` |
| PO/GRN | `app/Services/VendorProcurementService.php` |
| GRN HTTP | `app/Http/Controllers/Restaurant/VendorGoodsReceiptController.php` |
| Kitchen master | `app/Services/KitchenMasterService.php` |
| Assignment | `app/Services/KitchenStockAssignmentService.php` |
| Daily stock | `app/Services/KitchenDailyStockService.php` |
| Vendor AP | `app/Services/VendorBillingService.php`, `VendorAccountingService.php` |
| POS | `app/Http/Controllers/PosController.php` |

---

*End of audit. No application features were implemented in this pass.*
