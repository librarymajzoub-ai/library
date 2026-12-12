<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Partner;
use App\Models\PartnerLink;
use App\Models\Supplier;
use App\Services\PartnerManagementService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SyncLegacyPartners extends Command
{
    protected $signature = 'partners:sync-legacy {--execute : Create standalone partner identities for unlinked legacy accounts}';

    protected $description = 'Dry-run or idempotently create separate partner identities for unlinked customers and suppliers.';

    public function handle(PartnerManagementService $service): int
    {
        if (! Schema::hasTable('partners') || ! Schema::hasTable('partner_links')) {
            $this->error('Business Partners tables do not exist. Apply the Business Partners migration first.');

            return self::FAILURE;
        }

        $before = $this->counts();
        $this->table(['Metric', 'Before'], $this->countRows($before));

        $customerIds = Customer::query()->whereDoesntHave('partnerLink')->pluck('id');
        $supplierIds = Supplier::query()->whereDoesntHave('partnerLink')->pluck('id');

        $this->info("Unlinked customers: {$customerIds->count()}");
        $this->info("Unlinked suppliers: {$supplierIds->count()}");

        if (! $this->option('execute')) {
            $this->warn('Dry run only. No data was changed. Re-run with --execute after reviewing the counts and taking a database backup.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($service, $customerIds, $supplierIds) {
            Customer::query()->whereIn('id', $customerIds)->orderBy('id')->each(
                fn (Customer $customer) => $service->createStandaloneForCustomer($customer)
            );
            Supplier::query()->whereIn('id', $supplierIds)->orderBy('id')->each(
                fn (Supplier $supplier) => $service->createStandaloneForSupplier($supplier)
            );
        });

        $after = $this->counts();
        $this->table(['Metric', 'Before', 'After'], collect($before)->map(
            fn ($value, $key) => [$key, $value, $after[$key]]
        )->values()->all());
        $this->info('Legacy partner synchronization completed without modifying any customer or supplier record.');

        return self::SUCCESS;
    }

    private function counts(): array
    {
        return [
            'Customers' => Customer::query()->count(),
            'Suppliers' => Supplier::query()->count(),
            'Partners' => Partner::query()->count(),
            'Associations' => PartnerLink::query()->count(),
            'Unlinked customers' => Customer::query()->whereDoesntHave('partnerLink')->count(),
            'Unlinked suppliers' => Supplier::query()->whereDoesntHave('partnerLink')->count(),
        ];
    }

    private function countRows(array $counts): array
    {
        return collect($counts)->map(fn ($value, $key) => [$key, $value])->values()->all();
    }
}
