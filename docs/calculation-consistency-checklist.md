# Calculation Consistency Checklist

This checklist is the safety guide for financial, stock, and reporting math across the app.

## Goal

Every page that shows totals, balances, stock, profit, discount, or payment state should agree with the same business rules and source data.

## Source Of Truth Rules

### 1. Invoice totals

- Gross line total must be `quantity * active unit price`.
- Active unit price must be:
  - `sale_price` for `sale` and `sale_return`
  - `purchase_price` for `purchase` and `purchase_return`
- Invoice discount is a percentage, not a fixed amount.
- Net invoice total must be:
  - `gross_total - (gross_total * discount / 100)`
- Remaining must be:
  - `invoice.total - invoice.paid`
- Printed invoice totals, edit/create screen totals, and report totals must match this rule.

### 2. Payment math

- Mixed received amounts must be normalized into USD first.
- For `sale`:
  - applied paid amount cannot exceed invoice total
  - change is allowed
- For `purchase`, `purchase_return`, and `sale_return`:
  - paid amount may exceed total if business rules allow credit
  - no sale-style change calculation should be used unless explicitly intended
- Cashbox entries must use the same paid amount as the stored invoice.

### 3. Discount math

- Discount amount must always be derived from invoice gross total and stored discount percent.
- Discount percent reports must be based on:
  - `gross_total`
  - `discount_amount`
  - `net_total`
- Do not treat `invoice.discount` as a money amount anywhere.

### 4. Profit math

- Historical profit must use historical cost, not current product cost.
- Preferred source:
  - `sale_allocations.purchase_unit_cost`
- Fallback source, if no allocation exists:
  - invoice item purchase cost captured at transaction time
- Current product `purchase_price` must not be used to recalculate old sale profit.
- Customer reports, sales reports, supplier reports, and invoice profit must use the same cost basis.

### 5. Stock math

- Decide one source of truth for stock reporting:
  - live product table quantity
  - or reconstructed movement ledger
- If reports use reconstructed movement, that choice must be intentional and documented.
- Manual inventory changes, imports, and stock corrections must be reflected by the chosen stock-report source.
- `sold_quantity` and `quantity` updates must stay consistent for:
  - sale
  - sale return
  - purchase
  - purchase return

### 6. Customer balance math

- Customer balance must equal:
  - sale remaining
  - minus sale return remaining
  - minus direct cash receipts
- Customer detail pages, receipt summaries, model sync logic, and customer reports must use the same formula.
- Balance labels must consistently mean:
  - positive = customer owes us
  - negative = customer has credit

### 7. Supplier balance math

- Supplier balance must equal:
  - purchase remaining
  - minus purchase return remaining
  - minus supplier discount adjustments
  - minus net direct settlement cash
- Supplier detail pages, receipt summaries, model sync logic, and supplier reports must use the same base formula.
- Filtered supplier reports may estimate proportional balance, but that must be labeled as filtered/estimated if not exact.

### 8. Date filters

- Each report family must define whether it uses:
  - `date`
  - or `created_at`
- The same business concept must not switch date fields between related pages.
- If different date fields are intentional, the UI must state that clearly.

### 9. Invoice item display math

- Invoice display pages must read from:
  - `actualItem`
  - `sale_price`
  - `purchase_price`
  - computed subtotal
- No page should use obsolete fields like `price` or `item` if the current model uses polymorphic `actualItem`.

## Current Known Mismatches

### High priority

- `Invoice::profit` uses current product purchase price instead of historical cost.
- Stock report reconstructs stock from invoice history instead of using live quantity.
- Customer pages/reports use `created_at` while other reports often use `date`.
- `resources/views/invoices/show.blade.php` uses outdated fields and wrong discount arithmetic.

### Medium priority

- Purchase order builder calculates `suggested_order_quantity` but totals use `order_quantity`, which defaults to zero.
- Filtered supplier report balances are proportional approximations, not exact ledger balances.

## Safe Fix Order

1. Repair or remove broken invoice show-page math.
2. Standardize historical profit calculation on sale allocations.
3. Standardize date filtering rules across reports.
4. Choose and document stock-report source of truth.
5. Review purchase order builder defaults and UX wording.
6. Mark or refine proportional filtered-balance calculations.

## Verification Checklist

- Create a sale with discount, mixed USD/LBP payment, and confirm:
  - create page total
  - stored invoice total
  - print page total
  - receipt printer total
  all match.
- Edit the same invoice and confirm totals and stock stay unchanged except for intended edits.
- Change a product purchase price after old sales exist and confirm old profit does not change.
- Compare customer balance in:
  - customer page
  - invoice receipt summary
  - customer report
- Compare supplier balance in:
  - supplier page
  - invoice receipt summary
  - supplier report without subcategory filter
- Compare stock in:
  - product list
  - invoice sellable quantity
  - stock report
- Compare the same date range across:
  - sales report
  - customer report
  - financial report
  - supplier report
  and confirm date semantics are aligned.
