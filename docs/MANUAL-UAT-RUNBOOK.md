# Manual UAT Runbook

Use this runbook as one guided final test session before delivery.

Status markers:
- `[ ]` Not tested
- `[~]` Tested with issue
- `[x]` Passed

---

## Scenario 1: Smoke Check

1. [ ] Login as `Admin`.
2. [ ] Open `Dashboard`.
3. [ ] Open `Customers`.
4. [ ] Open `Suppliers`.
5. [ ] Open `Books`.
6. [ ] Open `Stationery`.
7. [ ] Open `Invoices`.
8. [ ] Open `Cashbox`.
9. [ ] Open `Inventory`.
10. [ ] Open `Reports`.
11. [ ] Open `Chat`.
12. [ ] Confirm all pages load without crash.

---

## Scenario 2: Master Data Setup

1. [ ] Create `1 supplier`.
2. [ ] Create `1 customer`.
3. [ ] Create at least `2 books`.
4. [ ] Create at least `2 stationery items`.
5. [ ] Create needed book and stationery subcategories.
6. [ ] Confirm codes are unique.
7. [ ] Confirm purchase and sale prices save correctly.
8. [ ] Confirm stock fields save correctly.

---

## Scenario 3: Purchase Flow

1. [ ] Create a `purchase invoice` for the supplier.
2. [ ] Add multiple items.
3. [ ] Save the invoice.
4. [ ] Confirm invoice total is correct.
5. [ ] Confirm paid and remaining values are correct.
6. [ ] Confirm supplier balance updates correctly.
7. [ ] Confirm stock increases.
8. [ ] Print the purchase invoice.
9. [ ] Open purchase report and confirm the invoice appears correctly.

---

## Scenario 4: Sale Flow

1. [ ] Create a `sale invoice` for the customer.
2. [ ] Add multiple items.
3. [ ] Apply payment or partial payment.
4. [ ] Save the invoice.
5. [ ] Confirm invoice total is correct.
6. [ ] Confirm paid and remaining values are correct.
7. [ ] Confirm customer balance updates correctly.
8. [ ] Confirm stock decreases.
9. [ ] Print the sale invoice.
10. [ ] Open sales report and customer report and confirm the sale appears correctly.

---

## Scenario 5: Direct Cash Flow

1. [ ] Open `Cashbox`.
2. [ ] Add direct `income` for a customer if your workflow uses it.
3. [ ] Add direct `expense` for a supplier if your workflow uses it.
4. [ ] Confirm cashbox balance updates correctly.
5. [ ] Confirm customer report reflects direct customer cash correctly.
6. [ ] Confirm supplier report reflects direct supplier cash correctly if used.

---

## Scenario 6: Return Flow

1. [ ] Create a `sale return`.
2. [ ] Confirm returned quantity goes back to stock.
3. [ ] Confirm customer balance is reduced correctly.
4. [ ] Confirm sales and customer reports show the negative effect correctly.
5. [ ] Create a `purchase return`.
6. [ ] Confirm stock decreases correctly.
7. [ ] Confirm supplier balance is reduced correctly.
8. [ ] Confirm purchase and supplier reports reflect the negative effect correctly.

---

## Scenario 7: Inventory Workflow

1. [ ] Open `Inventory`.
2. [ ] Create a manual inventory session as `Admin`.
3. [ ] Confirm it is approved correctly.
4. [ ] Create a manual inventory session as `Normal User`.
5. [ ] Confirm it waits for approval.
6. [ ] Test supplier delivery inventory flow.
7. [ ] Approve the delivery session.
8. [ ] Confirm stock behavior is correct after approval.
9. [ ] Print inventory session.
10. [ ] Delete one session.
11. [ ] Delete selected sessions.
12. [ ] Test product search in inventory.
13. [ ] Test create-missing-product flow.

---

## Scenario 8: Import Workflow

1. [ ] Upload a valid CSV or XLSX inventory file.
2. [ ] Confirm imported rows are read correctly.
3. [ ] Approve imported session.
4. [ ] Confirm imported quantities are correct.
5. [ ] Upload an invalid import file.
6. [ ] Confirm validation message is clear.

---

## Scenario 9: Report Reconciliation

1. [ ] Open `Dashboard`.
2. [ ] Note total sales and user sales.
3. [ ] Open `Sales Report`.
4. [ ] Open `Customer Report`.
5. [ ] Open `Supplier Report`.
6. [ ] Open `Financial Report`.
7. [ ] Open `Stock Report`.
8. [ ] Compare totals using the same test dataset.
9. [ ] Confirm dashboard totals match reports.
10. [ ] Confirm customer balances match invoices and payments.
11. [ ] Confirm supplier balances match purchases, returns, and payments.
12. [ ] Confirm stock quantities match purchases, sales, returns, and approved inventory sessions.
13. [ ] Confirm printed totals match on-screen totals.

---

## Scenario 10: Print And Export Check

1. [ ] Print invoice.
2. [ ] Print customer page.
3. [ ] Print supplier page.
4. [ ] Print sales report.
5. [ ] Print purchase report.
6. [ ] Print customer report.
7. [ ] Print supplier report.
8. [ ] Print financial report.
9. [ ] Print stock report.
10. [ ] Export books stock PDF.
11. [ ] Export stationery stock PDF.
12. [ ] Export all stock PDF.
13. [ ] Confirm print and export layouts are correct.
14. [ ] Confirm print and export totals are correct.

---

## Scenario 11: Permission Check

1. [ ] Logout from `Admin`.
2. [ ] Login as limited user.
3. [ ] Try opening restricted pages directly by URL.
4. [ ] Confirm forbidden pages are blocked.
5. [ ] Confirm allowed pages still work.
6. [ ] Confirm visible menus and actions match the user�s permissions.

---

## Scenario 12: Chat And Price Tools

1. [ ] Open `Chat`.
2. [ ] Send a message between users.
3. [ ] Confirm unread count updates.
4. [ ] Confirm only conversation participants can see messages.
5. [ ] Open price comparison page.
6. [ ] Search for products.
7. [ ] Save prices if that workflow is used.
8. [ ] Print price comparison if used.
9. [ ] Open product price history page.
10. [ ] Confirm supplier price history is correct.

---

## Scenario 13: Edge Cases

1. [ ] Test zero quantity.
2. [ ] Test negative values where not allowed.
3. [ ] Test very high discount.
4. [ ] Test `100%` discount.
5. [ ] Test duplicate code.
6. [ ] Test very large totals.
7. [ ] Test long names in UI and print.
8. [ ] Refresh browser after submit and confirm no duplicate transaction is created.

---

## Scenario 14: Final Demo Scenario

1. [ ] Create supplier.
2. [ ] Create customer.
3. [ ] Add products.
4. [ ] Record purchase invoice.
5. [ ] Confirm stock increased.
6. [ ] Record sale invoice.
7. [ ] Confirm stock decreased.
8. [ ] Record partial payment.
9. [ ] Record direct cashbox payment if used.
10. [ ] Record sale return.
11. [ ] Check customer profile balance.
12. [ ] Check supplier profile balance.
13. [ ] Check dashboard.
14. [ ] Check sales report.
15. [ ] Check customer report.
16. [ ] Check supplier report.
17. [ ] Check stock report.
18. [ ] Check financial report.
19. [ ] Print invoice and reports.

---

## Scenario 15: Release Decision

1. [ ] Confirm no money calculation is wrong.
2. [ ] Confirm no stock movement is wrong.
3. [ ] Confirm no permission leak exists.
4. [ ] Confirm no common workflow crashes.
5. [ ] Confirm print/export works correctly.
6. [ ] Confirm demo data is prepared.
7. [ ] Confirm backup/restore plan exists.
8. [ ] Confirm the customer�s daily workflow works from start to finish.
