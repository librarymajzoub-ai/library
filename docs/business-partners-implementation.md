# Business Partners Implementation Runbook

## Safety model

Business Partners is an additive identity layer. The existing `customers`, `suppliers`, `invoices`, `invoice_items`, `cashbox_transactions`, balance-adjustment, inventory, and stock tables remain the accounting source of truth.

- `partners` stores the unified display identity and active role flags.
- `partner_links` maps at most one original customer and at most one original supplier to a partner. Unique constraints prevent an original record from belonging to multiple partners.
- `partner_activity_logs` records creation, association, merge, split, and role changes.
- Invoices continue storing the original `customer_id` or `supplier_id`.
- Receivables and payables continue using the existing validated customer/supplier balance logic. Net balance is display-only.

The migration is additive and reversible. It creates three new tables and does not alter an existing table or row.

## Required backup before deployment

From `C:\xampp\htdocs\library`, run the existing desktop **Library Database Backup** shortcut, or:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\backup-database-to-repo.ps1
```

Verify that the command reports a successful GitHub push. Record a checksum for the SQL dump:

```powershell
Get-FileHash .\backups\database\library.sql -Algorithm SHA256
```

Do not continue unless the backup file exists, has a non-zero size, and its commit is visible on GitHub.

## Deployment sequence

The following commands are instructions only. They were not run against the current MySQL database during implementation.

1. Put the application into a controlled maintenance window.
2. Create and verify the backup above.
3. Review pending migrations:

```powershell
C:\xampp\php\php.exe artisan migrate:status
```

4. Apply additive migrations only after explicit production approval:

```powershell
C:\xampp\php\php.exe artisan migrate --force
```

5. Generate the legacy-account dry-run report (default behavior changes no data):

```powershell
C:\xampp\php\php.exe artisan partners:sync-legacy
```

6. Review customer, supplier, partner, association, and unlinked counts.
7. After approval, create one separate partner per unlinked legacy account:

```powershell
C:\xampp\php\php.exe artisan partners:sync-legacy --execute
```

8. Run the dry-run command again. Both unlinked counts should be zero. Re-running `--execute` is safe and creates no duplicates.
9. Manually associate genuine customer/supplier pairs from **Business Partners → Link Existing Accounts**. Never associate based only on a name match.

## Rollback

Before legacy synchronization, the migration can be rolled back with:

```powershell
C:\xampp\php\php.exe artisan migrate:rollback --step=1
```

After partner identities or audit history have been created, prefer deploying the previous application code while leaving the additive tables in place. Dropping those tables would discard partner identity/audit data, although it would not alter original customer, supplier, invoice, stock, or cashbox data.

To correct one bad customer/supplier association, use **Linked accounts → Split Customer/Supplier** on the partner profile. This creates a separate standalone partner and does not modify either legacy record or any transaction.

## Verification

The isolated SQLite regression suite verifies:

- Customer-only, supplier-only, and dual-role creation.
- Duplicate-submit and legacy-sync idempotency.
- Existing single-role partner merge.
- Duplicate-association prevention and transaction rollback.
- Safe association splitting with original IDs and invoices preserved.
- Adding the missing role to an existing partner.
- Admin-only authorization.
- Active-role filtering in invoice selection while still submitting legacy IDs.
- Unchanged invoice totals, invoice IDs, customer/supplier counts, cashbox totals, and stock quantities across association.
- USD/LBP and all four invoice types remain covered by the existing invoice regression suites because invoice storage and calculation paths are unchanged.

Run:

```powershell
C:\xampp\php\php.exe artisan test tests\Feature\Partners\BusinessPartnerManagementTest.php
C:\xampp\php\php.exe artisan test tests\Feature\Invoices tests\Feature\Cashbox tests\Feature\Reports
```

Never use `migrate:fresh`, `migrate:refresh`, `db:wipe`, table truncation, or production seed/reset commands for this rollout.

## Implementation verification record (2026-12-12)

- Verified repository backup: `backups/database/library.sql`, 25,414,302 bytes, SHA-256 `FCE9F9A3E6695145A6FF82003D6E25CD81430FDC4272A5E83C5F92E0D676A1F7`.
- Production MySQL migrations executed: **none**.
- Isolated partner/customer/cashbox/report regression result: **69 tests passed, 535 assertions**.
- Partner-specific result: **13 tests passed** covering creation, both role-upgrade directions, linking, merge, split, duplicate protection, rollback, authorization, invoice-option filtering, idempotent sync, legacy deletion protection, and financial/stock preservation.
- Blade compilation: passed.
- Vite production build: passed.
- Desktop and 390×844 mobile Chrome QA: passed with no console errors. The tested interaction was login → partners list → searchable association preview → confirmed association → profile → activity history.

### Existing suite issues not introduced by Business Partners

The wider invoice/operations run still contains existing test-maintenance failures:

- Several tests expect an older redirect URL without the current `back` query parameter. The accounting assertions are not reached after that redirect assertion fails.
- `PurchaseFlowTest` contains an anonymous `ReceiptPrinterService` override with an obsolete method signature (`void` and one argument) that is incompatible with the current service signature (`string` and an optional printer key).

The Business Partners implementation does not change redirect construction or `ReceiptPrinterService`. Cashbox and financial/stock report suites pass in full.
