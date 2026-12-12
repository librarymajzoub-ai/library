<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Jobs\ProcessMissingProductImageTask;

Artisan::command('cashbox:backfill-external-payments {--apply : Write the missing cashbox records}', function () {
    $result = app(\App\Services\ExternalPaymentCashboxBackfill::class)->run((bool) $this->option('apply'));
    $this->info(($this->option('apply') ? 'Applied: ' : 'Preview: ').json_encode($result));
})->purpose('Add historical external payment cash records without changing account balances');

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
