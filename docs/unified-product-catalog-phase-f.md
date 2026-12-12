# Unified product catalog: Phase F

Phase F adds controlled metadata write paths while preserving every legacy
inventory and accounting write path.

## What changed

- Administrators can manage manual classifications, publishers, and brands at
  `/products/taxonomy` when the unified catalog feature flag is enabled.
- Book create/edit forms can assign additional classifications, one publisher,
  and author, language, ISBN, subject, and edition attributes.
- Stationery create/edit forms can assign additional classifications and one
  brand.
- Book collection create/edit can assign additional classifications and one
  publisher.
- Products created from the inventory missing-product workflow receive a
  collision-safe unified identity automatically when the feature is enabled.
- Deleting a mapped legacy product makes its unified identity an inactive
  historical tombstone instead of reusing or losing the identity.

## Compatibility boundaries

The existing `books`, `stationeries`, and `book_collections` records are still
created and updated first and remain the operational source of truth. Unified
metadata contains no stock, price, invoice, balance, payment, or costing write
logic. When `UNIFIED_PRODUCT_CATALOG_ENABLED=false`, metadata validation,
queries, synchronization, form fields, navigation, and taxonomy routes are all
bypassed or hidden.

Legacy and system-generated classification nodes are read-only. Manual book
and book-collection classifications are restricted to direct children of their
catalog root; stationery classifications may be nested. Assigned taxonomy
records cannot be deleted.

## Verification

- SQLite: 5 focused tests, 73 assertions passed.
- MySQL: 5 focused tests, 73 assertions passed.
- Existing feature-disabled book, barcode, and inventory creation checks
  passed.
- Staging identity validation passed with 8,592 mappings and no mapping errors.
- Staging legacy reconciliation still reports zero differences.
- No schema migration was needed for Phase F and no production deployment or
  feature enablement was performed.
