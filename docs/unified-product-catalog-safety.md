# Unified product catalog safety procedure

This procedure applies to the additive unified product catalog work. The legacy
`books`, `stationeries`, `book_collections`, invoice, inventory, costing, and
accounting tables remain the operational source of truth.

## Mandatory pre-migration checks

1. Work only on `feature/unified-product-catalog` (or a dedicated successor
   branch), never directly on the deployment branch.
2. Confirm the target is a disposable staging or test database. Never copy
   production credentials into `.env`, PHPUnit configuration, or shell history.
3. Create a native database backup and record its size and SHA-256 checksum.
4. Restore that backup into a newly named staging database.
5. Compare the restored counts for `books`, `stationeries`, `book_collections`,
   `invoices`, and `invoice_items` with the source backup.
6. Capture the legacy reconciliation baseline before running migrations:

   ```text
   php artisan products:reconcile-legacy --output=<absolute-baseline-json-path>
   ```

## Guarded staging migration and backfill

Point the process environment at the verified staging database, then run:

```text
php artisan migrate --force
php artisan products:sync-unified --confirm-database=<exact-staging-database-name>
php artisan products:sync-unified --validate-only --confirm-database=<exact-staging-database-name>
php artisan products:reconcile-legacy --compare=<absolute-baseline-json-path> --output=<absolute-after-json-path>
```

The sync command refuses a production environment and refuses to run unless
the exact connected database name is supplied. It does not invoke
`InventoryCostingService` or modify legacy operational tables.

If reconciliation reports any mismatch, stop. Leave the feature flag disabled
and do not promote the migration.

## Rollback rehearsal

On the staging database only:

1. Run `php artisan migrate:rollback --step=1 --force` for the unified catalog
   migration batch.
2. Verify that all additive catalog tables are absent and all legacy tables are
   present.
3. Capture and compare legacy reconciliation again. It must exactly match the
   pre-migration baseline.
4. Run the legacy regression suite with the feature flag disabled.
5. Reapply the migration and rerun the idempotent sync only if continued staging
   testing is required.

If a database restore is required, restore the verified native backup into a
new empty database first, validate its checksum and core table counts, and only
then redirect staging to it. Do not overwrite the original database in place.

## Feature flag

`UNIFIED_PRODUCT_CATALOG_ENABLED=false` is the default. When false, navigation
is hidden and `/products/catalog` returns HTTP 404. When true, the catalog is
still read-only and additionally requires the existing admin authorization
gate. The flag does not redirect legacy product, invoice, inventory, costing,
cashbox, or report reads or writes.
