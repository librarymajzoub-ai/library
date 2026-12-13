# Financial and stock reconciliation

Run these commands from `C:\xampp\htdocs\library` with XAMPP running.

## 1. Preview account balances

```powershell
C:\xampp\php\php.exe artisan financial:reconcile-balances
```

The command compares stored customer and supplier balances with invoices,
account-affecting cashbox entries, balance adjustments, and supplier discounts.
It is preview-only unless `--apply` is supplied.

## 2. Back up before rebuilding costing

```powershell
C:\xampp\mysql\bin\mysqldump.exe -u root library > backups\database\library-before-costing-rebuild.sql
```

## 3. Recalculate stale account balances, if the preview reports differences

```powershell
C:\xampp\php\php.exe artisan financial:reconcile-balances --apply
```

The current database already matches the application balance formula, so this
step should normally report no changes.

## 4. Rebuild purchase batches and sale allocations

```powershell
C:\xampp\php\php.exe artisan inventory:rebuild-costing --apply
```

This deletes and recreates costing allocations from the invoice history and
supplier discount adjustments. It fixes stale allocation links, but it does not
guess the physical stock count.

## 5. Resolve negative stock

Negative stock must be checked against the physical count and business history.
Do not simply set negative quantities to zero. Record the missing purchase or
use the Inventory stock-adjustment workflow so the correction appears in the
appropriate purchase/sale movement and reports.

After the correction, verify the Sales, Purchases, Customer, Supplier,
Financial, and Stock reports using the same date range.
