# Library Project UAT Checklist

Use this checklist before selling or delivering the system to your customer.

Mark each item as:
- `[ ]` Not tested
- `[~]` Tested with issue
- `[x]` Passed

Coverage labels used in this document:
- `Automated` = covered by passing automated tests.
- `Manual` = still needs browser or real-user workflow testing.
- `Mixed` = some logic is automated, but final UI/print/workflow confirmation is still manual.

---

## Automated Assessment By Codex

Date: `2026-04-13`

These items were checked directly from the local project using CLI commands and code inspection.

- `[x]` Laravel boots successfully with `php artisan about`.
- `[x]` Route registration works with `php artisan route:list`.
- `[x]` The project currently has `117` registered routes.
- `[x]` PHP syntax check passed for all scanned files under `app`, `routes`, and `tests`.
- `[x]` Automated test suite now passes with `29` passing tests and `106` assertions.
- `[x]` Login flow has automated coverage for page access, valid login, and invalid login.
- `[x]` Customer module has automated coverage for create, validation, permission check, and system-customer delete protection.
- `[x]` Invoice module has automated coverage for sale creation, stock movement, cashbox transaction creation, and out-of-stock confirmation blocking.
- `[x]` Purchase flow has automated coverage for purchase creation, stock increase, supplier cash outflow, and purchase-report net totals after returns.
- `[x]` Cashbox has automated coverage for direct customer income, supplier expense updates, and permission blocking.
- `[x]` Inventory has automated coverage for admin auto-approval, user pending approval, and supplier-delivery submission workflow.
- `[x]` Reports module has automated coverage for admin access, non-admin blocking, and sales net-total handling after returns.
- `[x]` Customer, supplier, financial, and stock reports now have automated coverage for balance math, return handling, cash totals, and stock valuation totals.
- `[x]` Chat now has automated coverage for message creation, participant-only access, and read-state updates.
- `[x]` Price history now has automated coverage for supplier purchase-price comparison data.
- `[ ]` Browser-based UAT items below still require manual testing with real scenarios and data.

---

## Coverage Map

- `Authentication And Access`: `Mixed`
  Automated: login success/failure, protected access, report/customer/cashbox permission blocking
  Manual: logout flow, menu visibility, full UI permission experience
- `Dashboard`: `Manual`
  Manual: widgets, charts, notifications, cross-screen totals, UI behavior
- `Users And Profile`: `Manual`
  Manual: user CRUD, role editing UI, profile image upload/replace
- `Customers`: `Mixed`
  Automated: create, validation, permission blocking, system-customer delete protection
  Manual: edit/delete UI, print page, details page, filters, profile balance display
- `Suppliers`: `Mixed`
  Automated: supplier math is covered indirectly through purchase/supplier reports
  Manual: supplier CRUD UI, print page, details page, filters
- `Books`: `Manual`
  Manual: CRUD, barcode/code checks, search, UI stock display
- `Stationery`: `Manual`
  Manual: CRUD, code checks, search, UI stock display
- `Item Labels`: `Manual`
  Manual: generate/print labels and visual output
- `Invoices`: `Mixed`
  Automated: sale flow, purchase flow, out-of-stock blocking, stock change, cashbox impact, return-aware reports
  Manual: edit/delete UI, print page, multi-item UX, search UX, currency UX
- `Cashbox`: `Mixed`
  Automated: create/update direct transactions and permission blocking
  Manual: list page behavior, delete UI, visual totals, workflow usability
- `Inventory`: `Mixed`
  Automated: admin approval path, user pending path, supplier delivery path
  Manual: import file flow, print page, delete flows, search UX, create-missing-product UX
- `Stock Overview`: `Manual`
  Manual: overview page and PDF exports
- `Reports`: `Mixed`
  Automated: sales, purchase, customer, supplier, financial, and stock report calculations plus report access control
  Manual: filters in browser, print pages, chart rendering, layout verification
- `Price Comparison And History`: `Mixed`
  Automated: price history supplier-price summary
  Manual: price comparison page, product search UI, save flow, print page
- `Chat`: `Mixed`
  Automated: message creation, participant-only access, read-state updates
  Manual: chat page UX, conversation list behavior, unread badge in UI
- `Numbers Reconciliation`: `Mixed`
  Automated: many report formulas and invoice/cashbox calculations
  Manual: final cross-screen reconciliation on the same dataset, especially dashboard vs printed views
- `Edge Cases`: `Mixed`
  Automated: validation and out-of-stock blocking for selected flows
  Manual: high discounts, browser refresh duplication, very large totals, long names, UI stress cases
- `Real-World End-To-End Scenario`: `Manual`
  Manual: full business simulation with realistic data
- `Final Release Gate`: `Manual`
  Manual: final delivery decision after browser/UAT confirmation

---

## 1. Test Setup

- [ ] Create an `Admin` user for full-access testing.
- [ ] Create a `Normal User` with limited permissions.
- [ ] Prepare 2 customers.
- [ ] Prepare 2 suppliers.
- [ ] Prepare at least 5 books.
- [ ] Prepare at least 5 stationery items.
- [ ] Prepare different stock quantities, prices, and discounts.
- [ ] If currencies are enabled, prepare at least 2 currencies and exchange rates.
- [ ] Use a copy of real-like data, not your only live database.

---

## 2. Authentication And Access

### Login / Logout
- [ ] Login with valid credentials.
- [ ] Login with invalid password.
- [ ] Login with inactive or unauthorized user if applicable.
- [ ] Logout successfully.
- [ ] Protected pages redirect to login when not authenticated.

### Role And Permission Checks
- [ ] Admin can access dashboard, reports, users, settings-like pages.
- [ ] Limited user cannot access restricted modules directly by URL.
- [ ] Limited user sees only allowed menus and actions.
- [ ] Unauthorized actions return a proper error instead of breaking the page.

---

## 3. Dashboard

- [ ] Dashboard loads without error.
- [ ] Counts for customers, suppliers, books, and invoices are correct.
- [ ] Monthly sales chart loads.
- [ ] Monthly sales chart reflects returns correctly.
- [ ] Total sales per user is correct.
- [ ] Dashboard totals match the corresponding reports.
- [ ] Notifications load correctly.
- [ ] Dismiss selected notifications works.
- [ ] Dismiss all notifications works.

---

## 4. Users And Profile

### Users
- [ ] Create a new user.
- [ ] Edit a user.
- [ ] Delete a user if allowed.
- [ ] Assign correct role.
- [ ] Assign permission-related flags correctly.

### Profile Image
- [ ] Upload profile image.
- [ ] Replace profile image.
- [ ] Invalid file upload is rejected properly.

---

## 5. Customers

- [ ] Open customers list.
- [ ] Create customer with valid data.
- [ ] Create customer with missing required fields and verify validation.
- [ ] Edit customer details.
- [ ] Delete customer if allowed.
- [ ] Open customer details page.
- [ ] Print customer page.
- [ ] Customer balance shown in profile is correct.
- [ ] Customer appears correctly in invoice and report filters.

---

## 6. Suppliers

- [ ] Open suppliers list.
- [ ] Create supplier with valid data.
- [ ] Validation appears for invalid or incomplete data.
- [ ] Edit supplier.
- [ ] Delete supplier if allowed.
- [ ] Open supplier details page.
- [ ] Print supplier page.
- [ ] Supplier balance is correct.
- [ ] Supplier appears in purchase and report filters.

---

## 7. Books

- [ ] Open books list.
- [ ] Create book manually.
- [ ] Edit book.
- [ ] Delete book if allowed.
- [ ] Search for book.
- [ ] Verify barcode/code uniqueness checks.
- [ ] Confirm stock quantity displays correctly.
- [ ] Confirm selling price and purchase price save correctly.

### Book Subcategories
- [ ] Create subcategory.
- [ ] Edit subcategory.
- [ ] Delete subcategory if allowed.
- [ ] Book can be assigned to the correct subcategory.

---

## 8. Stationery

- [ ] Open stationery list.
- [ ] Create stationery item.
- [ ] Edit stationery item.
- [ ] Delete stationery item if allowed.
- [ ] Search for stationery item.
- [ ] Verify code uniqueness checks.
- [ ] Confirm stock quantity displays correctly.
- [ ] Confirm purchase and selling prices save correctly.

### Stationery Subcategories
- [ ] Create subcategory.
- [ ] Edit subcategory.
- [ ] Delete subcategory if allowed.
- [ ] Stationery item can be assigned to the correct subcategory.

---

## 9. Item Labels

- [ ] Item labels page opens.
- [ ] Generate missing labels works.
- [ ] Print labels works.
- [ ] Printed label data matches item name/code/price.

---

## 10. Invoices

Test all invoice types:
- [ ] Sale
- [ ] Sale return
- [ ] Purchase
- [ ] Purchase return

### Common Invoice Checks
- [ ] Create invoice with one item.
- [ ] Create invoice with multiple items.
- [ ] Edit invoice.
- [ ] Delete invoice if allowed.
- [ ] View invoice details.
- [ ] Print invoice.
- [ ] Search product from invoice page.
- [ ] Invoice totals update correctly when changing quantity/price/discount.
- [ ] Paid amount saves correctly.
- [ ] Remaining amount saves correctly.
- [ ] Currency/exchange rate saves correctly if used.
- [ ] Invoice is attached to the logged-in user correctly.

### Sale Invoices
- [ ] Stock decreases after sale.
- [ ] Customer balance updates after sale.
- [ ] Partial payment updates customer balance correctly.
- [ ] Full payment leaves zero remaining.
- [ ] Discount is reflected correctly.

### Sale Returns
- [ ] Sale return subtracts from totals correctly.
- [ ] Stock increases back correctly after return.
- [ ] Customer balance is reduced correctly.
- [ ] Reports reflect return as negative sales.

### Purchase Invoices
- [ ] Stock increases after purchase.
- [ ] Supplier balance updates after purchase.
- [ ] Purchase totals appear in purchase reports.

### Purchase Returns
- [ ] Stock decreases correctly after purchase return.
- [ ] Supplier balance decreases correctly.
- [ ] Reports reflect return as negative purchase.

---

## 11. Cashbox

- [ ] Open cashbox list.
- [ ] Create income transaction.
- [ ] Create expense transaction.
- [ ] Edit cashbox transaction.
- [ ] Delete cashbox transaction if allowed.
- [ ] Customer-linked cash entry affects customer balance correctly.
- [ ] Supplier-linked cash entry affects supplier balance correctly if supported.
- [ ] Cashbox totals are correct after multiple entries.
- [ ] Direct cash entries without invoice behave correctly in reports.

---

## 12. Inventory

### Manual Inventory
- [ ] Inventory page opens.
- [ ] Create manual inventory session.
- [ ] Add products to inventory session.
- [ ] Save inventory session.
- [ ] Approve inventory session.
- [ ] Approved session updates stock correctly.

### Supplier Delivery
- [ ] Create supplier delivery inventory.
- [ ] Approve supplier delivery session.
- [ ] Stock changes correctly after approval.

### Import
- [ ] Upload import file.
- [ ] Invalid import file shows proper validation.
- [ ] Approve imported session.
- [ ] Imported quantities are correct.

### Inventory Management
- [ ] Open inventory session details.
- [ ] Print inventory session.
- [ ] Delete one inventory session.
- [ ] Delete selected sessions.
- [ ] Delete all sessions if intentionally used.
- [ ] Search products in inventory works.
- [ ] Create missing product from inventory flow works.

---

## 13. Stock Overview

- [ ] Stock overview page opens.
- [ ] Books stock is correct.
- [ ] Stationery stock is correct.
- [ ] Combined stock view is correct.
- [ ] Export books PDF works.
- [ ] Export stationery PDF works.
- [ ] Export all stock PDF works.

---

## 14. Reports

### Reports Landing
- [ ] Reports index page opens.
- [ ] Only authorized users can access reports.

### Sales Report
- [ ] Sales report opens.
- [ ] Date filter works.
- [ ] Total sales is correct.
- [ ] Daily sales figures are correct.
- [ ] Customer sales summary is correct.
- [ ] Sale returns reduce sales correctly.
- [ ] Print sales report works.

### Purchase Report
- [ ] Purchase report opens.
- [ ] Date filter works.
- [ ] Totals are correct.
- [ ] Purchase returns reduce totals correctly.
- [ ] Print purchase report works.

### Customer Report
- [ ] Customer report opens.
- [ ] Date filter works.
- [ ] Customer filter works.
- [ ] Gross sales is correct.
- [ ] Discount amount is correct.
- [ ] Net sales is correct.
- [ ] Paid amount is correct.
- [ ] Balance is correct.
- [ ] Direct cashbox entries are reflected correctly.
- [ ] Print customer report works.

### Supplier Report
- [ ] Supplier report opens.
- [ ] Date filter works.
- [ ] Supplier balances are correct.
- [ ] Purchase and return calculations are correct.
- [ ] Print supplier report works.

### Stock Report
- [ ] Stock report opens.
- [ ] Quantities are correct.
- [ ] Sales amount is correct.
- [ ] Purchase amount is correct.
- [ ] Print stock report works.

### Financial Report
- [ ] Financial report opens.
- [ ] Revenue figures are correct.
- [ ] Cost figures are correct.
- [ ] Profit figures are correct.
- [ ] Print financial report works.

---

## 15. Price Comparison And History

- [ ] Price comparison page opens.
- [ ] Product search works.
- [ ] Save prices works.
- [ ] Print price comparison works.
- [ ] Product price history page opens.
- [ ] Price history data is correct.

---

## 16. Chat

- [ ] Chat page opens.
- [ ] Conversation list loads.
- [ ] Send message works.
- [ ] Receive/read messages works.
- [ ] Unread count updates correctly.
- [ ] Messages are limited to authorized conversations only.

---

## 17. Numbers Reconciliation

These are the most important release checks.

- [ ] Dashboard total sales equals report total sales for the same dataset.
- [ ] Dashboard user sales totals are correct.
- [ ] Customer balance equals sum of sale and sale return invoices minus payments/direct cash effects.
- [ ] Supplier balance equals sum of purchase and purchase return invoices minus payments if applicable.
- [ ] Cashbox totals reconcile with invoice payments and manual cash entries.
- [ ] Stock quantity matches all purchases, sales, returns, and inventory approvals.
- [ ] Printed totals match on-screen totals.

---

## 18. Edge Cases

- [ ] Quantity `0` is rejected or handled correctly.
- [ ] Negative values are rejected where not allowed.
- [ ] Very high discount behaves correctly.
- [ ] Discount `100%` behaves correctly.
- [ ] Empty required fields show validation errors.
- [ ] Duplicate product codes are blocked if they must be unique.
- [ ] Very large totals save correctly.
- [ ] Long customer/supplier/item names do not break layout.
- [ ] Deleting records with linked data behaves safely.
- [ ] Browser refresh after form submit does not duplicate transactions unexpectedly.

---

## 19. Real-World End-To-End Scenario

Run this full business story on a test database:

- [ ] Create supplier.
- [ ] Create customer.
- [ ] Add new products.
- [ ] Record a purchase invoice from supplier.
- [ ] Confirm stock increased.
- [ ] Record a sale invoice for customer.
- [ ] Confirm stock decreased.
- [ ] Take partial payment.
- [ ] Add direct customer cashbox payment if your business uses it.
- [ ] Record a sale return.
- [ ] Check customer profile balance.
- [ ] Check supplier profile balance.
- [ ] Check dashboard.
- [ ] Check sales report.
- [ ] Check customer report.
- [ ] Check stock report.
- [ ] Check financial report.
- [ ] Print invoice and reports.

If this scenario passes cleanly, your project is much closer to being safe for delivery.

---

## 20. Final Release Gate

Only deliver when all are true:

- [ ] No blocking bug in money flow.
- [ ] No wrong total in reports/dashboard.
- [ ] No permission leak.
- [ ] No page crash in common actions.
- [ ] Print pages work.
- [ ] Customer demo data is prepared.
- [ ] Backup/restore plan exists.
- [ ] You tested with the same workflow your customer will actually use.

---

## Suggested Bug Severity

### Blocker
- Wrong money calculation
- Wrong stock movement
- Data loss
- Unauthorized access
- Cannot create invoice

### High
- Report mismatch
- Print fails
- Edit/delete breaks linked records
- Customer or supplier balances wrong

### Medium
- Search/filter issue
- UI issue causing slow work
- Validation missing but data still saves

### Low
- Styling issue
- Spelling issue
- Minor layout issue
