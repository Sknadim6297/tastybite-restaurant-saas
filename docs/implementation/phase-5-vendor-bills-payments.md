# Phase 5 — Vendor Bills, Payments & Outstanding Management

**Date:** 2026-11-27  
**Scope:** Complete vendor AP UI on existing billing/accounting services; GRN→bill (accepted qty only); multi-bill payments; ledger; aging dashboard; reports (Print/PDF/CSV)  
**Out of scope:** Purchase returns/debit notes beyond existing support; general ledger/payroll/expenses; vendor advances; automatic recipe stock deduction; Phase 6

---

## Implementation summary

Phase 5 **reuses** the existing AP core instead of inventing parallel tables:

- `VendorBillingService` — draft/post/cancel bills; payments; reversals  
- `VendorAccountingService` — cents-safe outstanding, status, balances  
- `VendorProcurementService::calculateItems()` — tax/discount line math  
- Existing tables: `vendor_bills`, `vendor_bill_items`, `vendor_payments`, `vendor_payment_allocations`, `vendor_financial_adjustments`

What was missing (audit P0) is now complete: **controllers, routes, restaurant UI, GRN→bill workflow, multi-invoice allocation, ledger, aging, reports, and `VendorBillingTest`.**

Confirming a vendor bill records payable liability only. It does **not** call `InventoryStockService` and does not increase stock (stock remains GRN-posted). Vendor payments never change inventory quantities.

---

## Existing services reused

| Service | Reuse |
|---------|--------|
| `VendorBillingService` | Extended: GRN draft, multi-bill `recordAllocatedPayment`, payment validation, idempotent bills |
| `VendorAccountingService` | Extended: ledger, aging buckets, total paid/billed helpers |
| `VendorProcurementService` | Line totals + GRN accepted quantities |
| `InventoryStockService` | Unchanged for AP; still used only by GRN posting |
| `RestaurantAuditLog` | Bill/payment audit events |

---

## Financial calculation rules

- All money uses **integer cents** via `VendorAccountingService::toCents` / `formatCents` (no float posting).
- **Outstanding** = posted bill total − valid (non-reversed) allocations (− credits when present).
- Bill display/status derived: `draft` / `cancelled` / `unpaid` / `partially_paid` / `paid` / `overdue` (overdue when due date passed and outstanding &gt; 0).
- GRN billing uses **accepted_quantity only**; rejected qty excluded; each GRN (and each GRN line) can be billed once.
- Partial GRNs → separate bills per receipt.
- Payment amount must equal sum of allocations; each allocation ≤ bill outstanding.
- Cash: no transaction reference/proof required. UPI/bank transfer: reference required. Cheque: cheque number required.
- Payment reversal creates `VREV######` with reason; restores outstanding; audited.

Example verified in tests and browser ledger:

`Bill ₹945 → Payment ₹300 → Payment ₹645 → Closing payable ₹0 · Status Paid`

---

## Database migrations

New: `database/migrations/2026_11_27_000005_phase5_vendor_bills_payments_enhancements.php`

Adds to existing AP schema:

- `vendor_bills.payment_terms`, `additional_charges`, `idempotency_key` (+ unique per restaurant)
- `vendor_bill_items.goods_receipt_item_id`, `purchase_order_item_id` (+ unique GRN line billing guard)

Core AP tables already existed from `2026_10_22_000002_create_vendor_management_tables.php`.

### Migration instructions

```bash
php artisan migrate
```

No new seeders required. Create bills from confirmed GRNs after Phase 3/procurement data exists.

---

## Routes and permissions

Under `restaurant.subscription` (same as existing Vendor Management; no separate feature flag):

| Area | Prefix / names |
|------|----------------|
| Bills | `restaurant.vendors.bills.*` |
| Payments | `restaurant.vendors.payments.*` (+ print/pdf/reverse) |
| Outstanding | `restaurant.vendors.outstanding.index` |
| Ledger | `restaurant.vendors.ledger.*` (+ print/pdf/csv) |
| Reports | `restaurant.vendors.reports.*` (+ print/pdf/csv) |

Authorization: restaurant owner context via `RestaurantAccessContext` + tenant-scoped queries. Cross-restaurant IDs return 404.

---

## Modified and newly created files

### New

- Controllers: `VendorBillController`, `VendorPaymentController`, `VendorOutstandingController`, `VendorLedgerController`, `VendorReportController`
- Views: `resources/views/restaurant/vendors/{bills,payments,outstanding,ledger,reports}/**`
- Migration: `2026_11_27_000005_phase5_vendor_bills_payments_enhancements.php`
- Test: `tests/Feature/VendorBillingTest.php`
- Report: `docs/implementation/phase-5-vendor-bills-payments.md`
- Screenshots: `docs/implementation/screenshots/phase-5/*`

### Modified

- `app/Services/VendorBillingService.php`
- `app/Services/VendorAccountingService.php`
- `app/Models/VendorBill.php`, `VendorBillItem.php`
- `app/Http/Controllers/Restaurant/VendorController.php` (dashboard metrics/aging)
- `routes/restaurant.php`
- `resources/views/layouts/restaurant-admin.blade.php` (Vendor nav)
- `resources/views/restaurant/vendors/overview.blade.php`
- `resources/views/restaurant/vendors/goods-received/show.blade.php` (Create vendor bill CTA)

---

## Navigation / UI

Vendor Management sidebar now includes:

Vendor Overview · Vendors · Purchase Orders · Goods Received · **Vendor Bills** · **Vendor Payments** · **Outstanding Dues** · **Vendor Ledger** · **Vendor Reports**

Existing restaurant-admin theme preserved.

---

## Test results

### Phase 5 focused

```text
php artisan test --filter=VendorBillingTest

Tests: 9 passed (42 assertions)
```

Coverage includes GRN→accepted bill, duplicate GRN prevention, partial GRN bills, full/partial/multi payments, multi-bill allocation, overpayment + idempotency, cash vs UPI rules, reversal + ledger, overdue aging, tenant isolation, reports/PDF/CSV, inventory unchanged on bill/payment.

### Regression (Phase 1–4 + vendor + inventory + POS + tables)

```text
php artisan test --filter="VendorBillingTest|VendorProcurementTest|VendorManagementTest|KitchenDailyStockManagementTest|KitchenStockAllocationTest|KitchenKotManagementTest|Phase2MultiKotTableSyncTest|PosBillingWorkflowTest|InventoryStockServiceTest|RestaurantTableManagementTest"

Tests: 89 passed (804 assertions)
```

(PHPUnit “deprecated” = PHP 8.5 PDO SSL constant notices only; exit code 0.)

---

## Browser E2E verification

Against `http://127.0.0.1:8000` as **Sk Nadim / Test resturent**:

1. Vendor Overview shows bills/paid/outstanding/aging tiles and new sidebar links  
2. PO `PO000016` → GRN `GRN000009` (accepted 9 kg; rejected excluded)  
3. Vendor bill draft from GRN → `VBILL000001` / `INV-P5-001`  
4. Confirm bill → **Unpaid** (no inventory change)  
5. Partial cash `VPAY000001` ₹300 + final UPI `VPAY000002` ₹645 → **Paid**  
6. Vendor ledger: +945 / −300 / −645 → closing **₹0**  
7. Outstanding dues empty after settle; reports Print/PDF/CSV available  

Screenshots:

- `docs/implementation/screenshots/phase-5/phase5-bill-draft.png`
- `docs/implementation/screenshots/phase-5/phase5-bill-confirmed.png`
- `docs/implementation/screenshots/phase-5/phase5-payment-form.png`
- `docs/implementation/screenshots/phase-5/phase5-ledger.png`
- `docs/implementation/screenshots/phase-5/phase5-outstanding.png`
- `docs/implementation/screenshots/phase-5/phase5-reports.png` (if captured)

---

## Remaining limitations

- Vendor advances are not implemented (overpayment blocked).
- Purchase returns / debit notes remain out of scope beyond existing inventory return tooling.
- Posted bills cannot be silently edited/deleted; only draft cancel is allowed.
- Payment reversal restores payable outstanding but does not auto-delete historical payment rows (correct audit trail).
- Manual bill lines are supported; preferred path is GRN-linked billing.
- Concurrent payment safety uses restaurant row locks + bill locks + idempotency keys (no distributed lock service).

---

## Final GO / NO-GO verdict

**GO for Phase 5.**

Vendor Bills, Payments & Outstanding Management completes the existing AP backend with full restaurant UI, GRN-safe billing, cents-accurate payments/ledger/aging, exportable reports, automated tests, and browser E2E verification, while preserving Phase 1–4 behaviour and avoiding duplicate inventory or payable posting.

**Do not start Phase 6 until explicit approval.**  
**Do not commit, push, or deploy without approval.**
