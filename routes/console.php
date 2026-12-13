<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use App\Models\CashboxTransaction;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\User;
use App\Jobs\ProcessMissingProductImageTask;

Artisan::command('cashbox:backfill-external-payments {--apply : Write the missing cashbox records}', function () {
    $result = app(\App\Services\ExternalPaymentCashboxBackfill::class)->run((bool) $this->option('apply'));
    $this->info(($this->option('apply') ? 'Applied: ' : 'Preview: ').json_encode($result));
})->purpose('Add historical external payment cash records without changing account balances');

Artisan::command('financial:reconcile-balances {--apply : Write the recalculated customer and supplier balances}', function () {
    $customerRows = Customer::query()->get()->map(function (Customer $customer) {
        $invoiceBalance = (float) DB::table('invoices')
            ->where('customer_id', $customer->id)
            ->selectRaw("COALESCE(SUM(CASE WHEN invoice_type = 'sale' THEN remaining WHEN invoice_type = 'sale_return' THEN -remaining ELSE 0 END), 0) AS balance")
            ->value('balance');

        $directCashBalance = (float) CashboxTransaction::query()
            ->whereNull('invoice_id')
            ->affectsAccountBalance()
            ->where('customer_id', $customer->id)
            ->where('type', 'income')
            ->selectRaw('COALESCE(SUM(COALESCE(amount_usd, amount, 0)), 0) AS balance')
            ->value('balance');

        $manualBalanceChange = Schema::hasTable('customer_balance_adjustments')
            ? (float) DB::table('customer_balance_adjustments')
                ->where('customer_id', $customer->id)
                ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'debit' THEN amount ELSE -amount END), 0) AS balance")
                ->value('balance')
            : 0.0;

        $expected = $invoiceBalance - $directCashBalance + $manualBalanceChange;
        $stored = (float) $customer->getRawOriginal('credit_balance');

        return [
            'type' => 'customer',
            'id' => $customer->id,
            'name' => $customer->name,
            'stored' => round($stored, 3),
            'expected' => round($expected, 3),
            'difference' => round($expected - $stored, 3),
        ];
    })->all();

    $supplierRows = Supplier::query()->get()->map(function (Supplier $supplier) {
        $invoiceBalance = (float) DB::table('invoices')
            ->where('supplier_id', $supplier->id)
            ->selectRaw("COALESCE(SUM(CASE WHEN invoice_type = 'purchase' THEN remaining WHEN invoice_type = 'purchase_return' THEN -remaining ELSE 0 END), 0) AS balance")
            ->value('balance');

        $adjustmentCredits = Schema::hasTable('supplier_discount_adjustments')
            ? (float) DB::table('supplier_discount_adjustments')->where('supplier_id', $supplier->id)->sum('total_amount')
            : 0.0;

        $manualBalanceChange = Schema::hasTable('supplier_balance_adjustments')
            ? (float) DB::table('supplier_balance_adjustments')
                ->where('supplier_id', $supplier->id)
                ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'debit' THEN amount ELSE -amount END), 0) AS balance")
                ->value('balance')
            : 0.0;

        $directCashSettlements = (float) CashboxTransaction::query()
            ->whereNull('invoice_id')
            ->affectsAccountBalance()
            ->where('supplier_id', $supplier->id)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'expense' THEN COALESCE(amount_usd, amount, 0) ELSE -COALESCE(amount_usd, amount, 0) END), 0) AS balance")
            ->value('balance');

        $expected = $invoiceBalance - $adjustmentCredits - $directCashSettlements + $manualBalanceChange;
        $stored = (float) $supplier->getRawOriginal('credit_balance');

        return [
            'type' => 'supplier',
            'id' => $supplier->id,
            'name' => $supplier->name,
            'stored' => round($stored, 3),
            'expected' => round($expected, 3),
            'difference' => round($expected - $stored, 3),
        ];
    })->all();

    $rows = collect([...$customerRows, ...$supplierRows])
        ->filter(fn (array $row) => abs($row['difference']) > 0.011)
        ->values();

    if ($rows->isEmpty()) {
        $this->info('All customer and supplier balances already match their source transactions.');

        return 0;
    }

    $this->table(['Type', 'ID', 'Name', 'Stored', 'Expected', 'Difference'], $rows->map(fn (array $row) => [
        $row['type'], $row['id'], $row['name'], $row['stored'], $row['expected'], $row['difference'],
    ])->all());

    if (! $this->option('apply')) {
        $this->warn('Preview only. Re-run with --apply after taking a database backup to update balances.');

        return 0;
    }

    foreach ($rows as $row) {
        $row['type'] === 'customer'
            ? Customer::syncCreditBalance((int) $row['id'])
            : Supplier::syncCreditBalance((int) $row['id']);
    }

    $this->info("Reconciled {$rows->count()} account balance(s).");

    return 0;
})->purpose('Audit and optionally recalculate stored customer and supplier balances');

Artisan::command('inventory:rebuild-costing {--apply : Rebuild purchase batches and sale allocations}', function () {
    if (! $this->option('apply')) {
        $this->warn('This command rebuilds costing records and writes to the database.');
        $this->line('Take a database backup, then re-run with --apply.');

        return 0;
    }

    app(\App\Services\InventoryCostingService::class)->rebuild();
    $this->info('Inventory costing rebuilt from invoices and supplier adjustments.');

    return 0;
})->purpose('Rebuild purchase batches, sale allocations, and supplier discount impacts');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('products:process-missing-image {task}', function (string $task) {
    (new ProcessMissingProductImageTask((int) $task))->handle();

    return 0;
})->purpose('Process one queued missing product image');

Artisan::command('app:ensure-admin', function () {
    $name = trim((string) env('ADMIN_NAME', 'Administrator'));
    $email = trim((string) env('ADMIN_EMAIL'));
    $password = (string) env('ADMIN_PASSWORD');

    if ($email === '' || $password === '') {
        $this->error('ADMIN_EMAIL and ADMIN_PASSWORD must be configured.');

        return 1;
    }

    $user = User::firstOrNew(['email' => $email]);
    $user->fill([
        'name' => $name ?: 'Administrator',
        'password' => Hash::make($password),
        'role' => User::ROLE_ADMIN,
        'can_create_inventory_items' => true,
        'can_receive_supplier_deliveries' => true,
        'can_use_product_units' => true,
    ]);
    $user->save();

    $this->info('Production administrator is ready.');

    return 0;
})->purpose('Create or update the production administrator from environment variables');
