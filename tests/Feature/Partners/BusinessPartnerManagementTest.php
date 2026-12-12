<?php

namespace Tests\Feature\Partners;

use App\Models\CashboxTransaction;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PartnerLink;
use App\Models\Stationery;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PartnerManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class BusinessPartnerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_customer_supplier_and_dual_role_partners(): void
    {
        $admin = $this->admin();

        foreach (['customer', 'supplier', 'both'] as $type) {
            $response = $this->actingAs($admin)->post(route('partners.store'), [
                'name' => Str::headline($type).' Partner',
                'account_type' => $type,
                'creation_token' => (string) Str::uuid(),
            ]);

            $response->assertRedirect();
        }

        $this->assertDatabaseCount('partners', 3);
        $this->assertDatabaseCount('customers', 2);
        $this->assertDatabaseCount('suppliers', 2);
        $this->assertDatabaseHas('partners', ['name' => 'Both Partner', 'is_customer' => 1, 'is_supplier' => 1]);
    }

    public function test_duplicate_creation_submission_is_idempotent(): void
    {
        $admin = $this->admin();
        $token = (string) Str::uuid();
        $payload = ['name' => 'Single Submission', 'account_type' => 'both', 'creation_token' => $token];

        $this->actingAs($admin)->post(route('partners.store'), $payload)->assertRedirect();
        $this->actingAs($admin)->post(route('partners.store'), $payload)->assertRedirect();

        $this->assertDatabaseCount('partners', 1);
        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseCount('suppliers', 1);
    }

    public function test_existing_customer_and_supplier_are_associated_without_changing_legacy_ids_or_financial_data(): void
    {
        $admin = $this->admin();
        $customer = Customer::query()->create(['name' => 'ABC Library', 'credit_balance' => 300]);
        $supplier = Supplier::query()->create(['name' => 'ABC Trading', 'credit_balance' => 800]);
        $invoiceIds = collect(['sale', 'sale_return', 'purchase', 'purchase_return'])->map(function ($type) use ($customer, $supplier) {
            return Invoice::query()->create([
                'invoice_type' => $type,
                'customer_id' => str_starts_with($type, 'sale') ? $customer->id : null,
                'supplier_id' => str_starts_with($type, 'purchase') ? $supplier->id : null,
                'total' => 10,
                'paid' => 2,
                'remaining' => 8,
                'discount' => 0,
                'payment_type' => 'on_account',
                'currency' => 'USD',
                'exchange_rate' => 1,
                'date' => now(),
            ])->id;
        });
        CashboxTransaction::query()->create([
            'type' => 'income', 'amount' => 5, 'amount_usd' => 5, 'currency' => 'USD',
            'customer_id' => $customer->id, 'description' => 'Preserved receipt', 'date' => now(),
        ]);
        $before = $this->financialSnapshot();

        $this->actingAs($admin)->post(route('partners.associate'), [
            'customer_id' => $customer->id,
            'supplier_id' => $supplier->id,
            'name' => 'ABC Library',
            'confirmed' => '1',
        ])->assertRedirect();

        $link = PartnerLink::query()->firstOrFail();
        $this->assertSame($customer->id, $link->customer_id);
        $this->assertSame($supplier->id, $link->supplier_id);
        $this->assertEquals($invoiceIds->all(), Invoice::query()->orderBy('id')->pluck('id')->all());
        $this->assertSame($before, $this->financialSnapshot());
        $this->assertDatabaseHas('partner_activity_logs', ['action' => 'associated']);
        $this->actingAs($admin)->get(route('partners.show', $link->partner_id))
            ->assertOk()
            ->assertSee('ABC Library')
            ->assertSee('Informational net');

        $this->actingAs($admin)->delete(route('customers.destroy', $customer))->assertRedirect();
        $this->actingAs($admin)->delete(route('suppliers.destroy', $supplier))->assertRedirect();
        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);
    }

    public function test_two_existing_single_role_partners_can_be_merged_without_deleting_either_partner(): void
    {
        $admin = $this->admin();
        $customer = Customer::query()->create(['name' => 'Merge Customer']);
        $supplier = Supplier::query()->create(['name' => 'Merge Supplier']);
        $service = app(PartnerManagementService::class);
        $customerPartner = $service->createStandaloneForCustomer($customer, $admin);
        $supplierPartner = $service->createStandaloneForSupplier($supplier, $admin);

        $merged = $service->associate([
            'customer_id' => $customer->id,
            'supplier_id' => $supplier->id,
            'name' => 'Merged Identity',
        ], $admin);

        $this->assertSame($customerPartner->id, $merged->id);
        $this->assertDatabaseCount('partners', 2);
        $this->assertDatabaseHas('partner_links', ['partner_id' => $merged->id, 'customer_id' => $customer->id, 'supplier_id' => $supplier->id]);
        $this->assertDatabaseHas('partners', ['id' => $supplierPartner->id, 'is_active' => 0]);
        $this->assertDatabaseMissing('partner_links', ['partner_id' => $supplierPartner->id]);
    }

    public function test_duplicate_association_does_not_create_duplicate_partner_or_links(): void
    {
        $customer = Customer::query()->create(['name' => 'Repeat Customer']);
        $supplier = Supplier::query()->create(['name' => 'Repeat Supplier']);
        $service = app(PartnerManagementService::class);
        $data = ['customer_id' => $customer->id, 'supplier_id' => $supplier->id, 'name' => 'Repeat Partner'];

        $first = $service->associate($data);
        $second = $service->associate($data);

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('partners', 1);
        $this->assertDatabaseCount('partner_links', 1);
    }

    public function test_incorrect_dual_role_association_can_be_split_safely(): void
    {
        $admin = $this->admin();
        $service = app(PartnerManagementService::class);
        $partner = $service->create(['name' => 'Split Partner', 'account_type' => 'both'], $admin);
        $customerId = $partner->link->customer_id;
        $supplierId = $partner->link->supplier_id;
        $invoice = Invoice::query()->create([
            'invoice_type' => 'sale', 'customer_id' => $customerId, 'total' => 40, 'paid' => 0,
            'remaining' => 40, 'discount' => 0, 'payment_type' => 'on_account', 'currency' => 'USD',
            'exchange_rate' => 1, 'date' => now(),
        ]);

        $this->actingAs($admin)->delete(route('partners.unlink', [$partner, 'customer']), ['confirmed' => '1'])->assertRedirect();

        $this->assertDatabaseHas('customers', ['id' => $customerId]);
        $this->assertDatabaseHas('suppliers', ['id' => $supplierId]);
        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'customer_id' => $customerId]);
        $this->assertDatabaseHas('partner_links', ['partner_id' => $partner->id, 'customer_id' => null, 'supplier_id' => $supplierId]);
        $this->assertDatabaseHas('partner_links', ['customer_id' => $customerId, 'supplier_id' => null]);
        $this->assertDatabaseHas('partner_activity_logs', ['action' => 'disassociated']);
    }

    public function test_existing_partner_can_gain_the_other_role_without_affecting_history(): void
    {
        $admin = $this->admin();
        $partner = app(PartnerManagementService::class)->create(['name' => 'Growing Partner', 'account_type' => 'customer'], $admin);
        $customerId = $partner->link->customer_id;

        $this->actingAs($admin)->put(route('partners.update', $partner), [
            'name' => 'Growing Partner',
            'is_active' => '1',
            'customer_role_active' => '1',
            'add_supplier_role' => '1',
        ])->assertRedirect(route('partners.show', $partner));

        $partner->refresh()->load('link');
        $this->assertTrue($partner->is_customer);
        $this->assertTrue($partner->is_supplier);
        $this->assertSame($customerId, $partner->link->customer_id);
        $this->assertNotNull($partner->link->supplier_id);
    }

    public function test_supplier_only_partner_can_gain_a_customer_role(): void
    {
        $admin = $this->admin();
        $partner = app(PartnerManagementService::class)->create(['name' => 'Supplier Becoming Dual', 'account_type' => 'supplier'], $admin);
        $supplierId = $partner->link->supplier_id;

        $this->actingAs($admin)->put(route('partners.update', $partner), [
            'name' => $partner->name,
            'is_active' => '1',
            'supplier_role_active' => '1',
            'add_customer_role' => '1',
        ])->assertRedirect(route('partners.show', $partner));

        $partner->refresh()->load('link');
        $this->assertTrue($partner->is_customer);
        $this->assertTrue($partner->is_supplier);
        $this->assertSame($supplierId, $partner->link->supplier_id);
        $this->assertNotNull($partner->link->customer_id);
    }

    public function test_conflicting_association_rolls_back_without_moving_links(): void
    {
        $service = app(PartnerManagementService::class);
        $dual = $service->create(['name' => 'Protected Dual', 'account_type' => 'both']);
        $other = $service->create(['name' => 'Other Customer', 'account_type' => 'customer']);
        $originalLinks = PartnerLink::query()->orderBy('id')->get()->toArray();

        try {
            $service->associate([
                'customer_id' => $other->link->customer_id,
                'supplier_id' => $dual->link->supplier_id,
                'name' => 'Invalid Merge',
            ]);
            $this->fail('A conflicting dual-role association should be rejected.');
        } catch (\Illuminate\Validation\ValidationException) {
            $this->assertSame($originalLinks, PartnerLink::query()->orderBy('id')->get()->toArray());
        }
    }

    public function test_partner_filters_and_invoice_options_use_unified_name_and_active_roles(): void
    {
        $admin = $this->admin();
        $service = app(PartnerManagementService::class);
        $active = $service->create(['name' => 'Unified Active Name', 'account_type' => 'both'], $admin);
        $inactive = $service->create(['name' => 'Hidden Partner Name', 'account_type' => 'customer'], $admin);
        $inactive->update(['customer_role_active' => false]);

        $index = $this->actingAs($admin)->get(route('partners.index', ['type' => 'both']));
        $index->assertOk()->assertSee('Unified Active Name')->assertDontSee('Hidden Partner Name');

        $invoiceForm = $this->actingAs($admin)->get(route('invoices.create'));
        $invoiceForm->assertOk()->assertSee('Unified Active Name')->assertDontSee('Hidden Partner Name');
        $this->assertSame($active->name, $active->customer->partner_display_name);
    }

    public function test_non_admin_cannot_manage_partner_associations(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($user)->get(route('partners.index'))->assertForbidden();
        $this->actingAs($user)->get(route('partners.association'))->assertForbidden();
    }

    public function test_legacy_sync_is_dry_run_by_default_and_idempotent_when_executed(): void
    {
        Customer::query()->create(['name' => 'Legacy Customer']);
        Supplier::query()->create(['name' => 'Legacy Supplier']);

        $this->artisan('partners:sync-legacy')->assertSuccessful();
        $this->assertDatabaseCount('partners', 0);

        $this->artisan('partners:sync-legacy', ['--execute' => true])->assertSuccessful();
        $this->artisan('partners:sync-legacy', ['--execute' => true])->assertSuccessful();

        $this->assertDatabaseCount('partners', 2);
        $this->assertDatabaseCount('partner_links', 2);
        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseCount('suppliers', 1);
    }

    public function test_association_preserves_stock_and_cashbox_totals(): void
    {
        $customer = Customer::query()->create(['name' => 'Stock Customer']);
        $supplier = Supplier::query()->create(['name' => 'Stock Supplier']);
        $stationery = Stationery::query()->create([
            'code' => 'PARTNER-STOCK-1', 'name' => 'Preserved Stock', 'quantity' => 17,
            'sold_quantity' => 3, 'sale_price' => 5, 'purchase_price' => 2,
        ]);
        CashboxTransaction::query()->create([
            'type' => 'expense', 'amount' => 22, 'amount_usd' => 22, 'currency' => 'USD',
            'supplier_id' => $supplier->id, 'description' => 'Preserved payment', 'date' => now(),
        ]);
        $cashBefore = (float) CashboxTransaction::query()->sum('amount_usd');
        $stockBefore = [$stationery->quantity, $stationery->sold_quantity];

        app(PartnerManagementService::class)->associate([
            'customer_id' => $customer->id, 'supplier_id' => $supplier->id, 'name' => 'Stock Partner',
        ]);

        $this->assertSame($cashBefore, (float) CashboxTransaction::query()->sum('amount_usd'));
        $this->assertSame($stockBefore, [$stationery->fresh()->quantity, $stationery->fresh()->sold_quantity]);
    }

    public function test_legacy_screens_remain_available_before_partner_migration_is_applied(): void
    {
        Schema::dropIfExists('partner_activity_logs');
        Schema::dropIfExists('partner_links');
        Schema::dropIfExists('partners');

        $admin = $this->admin();
        $customer = Customer::query()->create(['name' => 'Legacy Safe Customer']);
        Supplier::query()->create(['name' => 'Legacy Safe Supplier']);

        $this->actingAs($admin)->get(route('invoices.index'))->assertOk();
        $this->actingAs($admin)->get(route('invoices.create'))->assertOk();
        $this->actingAs($admin)->get(route('partners.index'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
        $this->assertSame('Legacy Safe Customer', $customer->partner_display_name);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function financialSnapshot(): array
    {
        return [
            'customers' => Customer::query()->count(),
            'suppliers' => Supplier::query()->count(),
            'invoices' => Invoice::query()->count(),
            'invoice_total' => (float) Invoice::query()->sum('total'),
            'invoice_paid' => (float) Invoice::query()->sum('paid'),
            'invoice_remaining' => (float) Invoice::query()->sum('remaining'),
            'cashbox' => CashboxTransaction::query()->count(),
            'cashbox_total' => (float) CashboxTransaction::query()->sum('amount_usd'),
        ];
    }
}
