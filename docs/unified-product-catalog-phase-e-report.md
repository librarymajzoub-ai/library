# Unified product catalog: Phase A–E verification

Date: 2026-11-08

Branch: `feature/unified-product-catalog`

Operational source database: unchanged (`library`)

Staging database: `library_unified_staging_20261108_115558`

## Safety baseline

- Native MySQL backup:
  `storage/backups/unified-products/library-pre-unified-20261108-115558.sql`
- Size: 24,536,406 bytes
- SHA-256:
  `D55B8B7858373FD37511E03393F44D16DA762A868B6735A631414420EE94EFAE`
- The backup was restored into the named staging database. Core source and
  restored counts matched: 4,493 books, 4,075 stationeries, 16 collections,
  11,643 invoices, and 78,715 invoice lines.

## Additive schema and backfill

The migration creates only these tables:

- `products`
- `product_legacy_keys`
- `product_classifications`
- `product_classification_assignments`
- `publishers`
- `product_publisher`
- `brands`
- `brand_product`
- `product_attributes`

The abandoned `items` table remains unused and empty. No legacy product,
invoice, inventory, cashbox, costing, balance, permission, or report table is
changed by the migration or sync command.

Final staging registry counts:

| Identity type | Active | Historical tombstones |
| --- | ---: | ---: |
| Book | 4,493 | 6 |
| Stationery | 4,075 | 2 |
| Book collection | 16 | 0 |
| Total | 8,584 | 8 |

There are 8,592 products and 8,592 unique legacy mappings. All 3,382 numeric
IDs shared by a book and stationery map to distinct unified product IDs. The
eight inactive tombstones are books 4276, 4277, 4351, 4352, 4691, and 4810,
and stationeries 466 and 1667.

Classification counts are 107 book nodes, 22 stationery nodes, and one book
collection node. Book and stationery subcategories are direct children of
their type roots. Publisher, brand, and general attribute relationships are
available without adding deeper book category levels. There are currently no
legacy publisher or brand columns to backfill, so both registries correctly
contain zero migrated names. Existing school and grade arrays are copied to
`product_attributes` as rerunnable legacy-derived attributes.

## Reconciliation

The complete legacy table hashes and every captured aggregate matched before
sync, after sync, after rollback, and after the final reapply. Each comparison
reported zero differences.

Representative unchanged totals:

| Measure | Before and after |
| --- | ---: |
| Net sales | 559,894.720 |
| Net purchases | 602,458.988 |
| Cash in | 557,971.734 |
| Cash out | 598,302.958 |
| Net cash | -40,331.224 |
| Customer balance sum | 21,824.170 |
| Supplier balance sum | 28,716.262 |
| Allocation COGS | 391,605.1108 |
| Allocation gross profit | 194,679.0852 |
| Purchase batches | 13,446 |
| Sale allocations | 61,387 |
| Preserved zero-base-quantity lines | 5,229 |

No costing rebuild was invoked by migration, backfill, validation, or
reconciliation.

## Automated and database-engine verification

- New focused suite on SQLite: 3 tests, 40 assertions, all passed.
- New focused suite on MySQL: 3 tests, 40 assertions, all passed.
- Focused legacy cashbox/report/inventory/payment/unified group: 66 passed,
  2 pre-existing inventory redirect assertions failed (the application now
  redirects through invoice print with a `back` URL).
- Targeted legacy FIFO base-unit costing test: passed (3 assertions).
- Actual PostgreSQL 17.6: the new migration created all 9 tables and rolled
  them all back successfully.

The full pre-existing suite is not currently a clean baseline. It stops on an
existing anonymous `ReceiptPrinterService` test double whose `printInvoice`
signature no longer matches the service. Earlier legacy failures include stale
redirect expectations and unrelated price/rounding assertions. These files and
legacy behaviors were not changed as part of this additive implementation.

An actual PostgreSQL fresh migration of the full historical schema is blocked
before reaching the unified migration by
`2026_04_19_120000_add_recorded_at_to_inventory_sessions_table.php`: PostgreSQL
rejects a `COALESCE` between a timestamp and concatenated text. The new unified
migration itself is verified compatible; remediation of that historical
migration is outside Phase A–E and remains an explicit deployment risk.

## Feature flag and rollback

`UNIFIED_PRODUCT_CATALOG_ENABLED` defaults to `false`.

- False: no navigation link is rendered and `/products/catalog` returns 404.
- True: the route is read-only and requires the existing admin role gate.
- Enabling it does not redirect or replace any legacy create, invoice,
  inventory, costing, cashbox, barcode, PDF, label, or report path.

The staging rollback rehearsal removed all 9 additive tables, left all legacy
core tables present, and produced a zero-difference reconciliation. The
migration and idempotent sync were then reapplied and again produced a
zero-difference reconciliation.

No production migration or deployment was performed.
