<?php

namespace Tests\Feature\Cashbox;

use App\Models\CashboxTransaction;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashboxIndexFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashbox_index_can_filter_by_customer_and_supplier(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $customerA = Customer::query()->create(['name' => 'Cash Customer A']);
        $customerB = Customer::query()->create(['name' => 'Cash Customer B']);
        $supplierA = Supplier::query()->create(['name' => 'Cash Supplier A']);
        $supplierB = Supplier::query()->create(['name' => 'Cash Supplier B']);

        $customerTxA = CashboxTransaction::query()->create([
            'type' => 'income',
            'amount' => 10,
            'currency' => 'USD',
            'amount_usd' => 10,
            'description' => 'Customer A income',
            'date' => '2026-04-13 10:00:00',
            'customer_id' => $customerA->id,
        ]);

        $customerTxB = CashboxTransaction::query()->create([
            'type' => 'income',
            'amount' => 12,
            'currency' => 'USD',
            'amount_usd' => 12,
            'description' => 'Customer B income',
            'date' => '2026-04-13 11:00:00',
            'customer_id' => $customerB->id,
        ]);

        $supplierTxA = CashboxTransaction::query()->create([
            'type' => 'expense',
            'amount' => 8,
            'currency' => 'USD',
            'amount_usd' => 8,
            'description' => 'Supplier A expense',
            'date' => '2026-04-13 12:00:00',
            'supplier_id' => $supplierA->id,
        ]);

        $supplierTxB = CashboxTransaction::query()->create([
            'type' => 'expense',
            'amount' => 9,
            'currency' => 'USD',
            'amount_usd' => 9,
            'description' => 'Supplier B expense',
            'date' => '2026-04-13 13:00:00',
            'supplier_id' => $supplierB->id,
        ]);

        $customerResponse = $this->actingAs($admin)->get(route('cashbox.index', [
            'customer_id' => $customerA->id,
        ]));

        $customerResponse->assertOk();
        $customerResponse->assertSee('Customer A income');
        $customerResponse->assertDontSee('Customer B income');
        $customerResponse->assertDontSee('Supplier A expense');
        $customerResponse->assertDontSee('Supplier B expense');

        $supplierResponse = $this->actingAs($admin)->get(route('cashbox.index', [
            'supplier_id' => $supplierB->id,
        ]));

        $supplierResponse->assertOk();
        $supplierResponse->assertSee('Supplier B expense');
        $supplierResponse->assertDontSee('Supplier A expense');
        $supplierResponse->assertDontSee('Customer A income');
        $supplierResponse->assertDontSee('Customer B income');
    }

    public function test_cashbox_index_orders_newest_created_record_first_even_when_dates_are_out_of_order(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $futureDatedTransaction = CashboxTransaction::query()->create([
            'type' => 'income',
            'amount' => 10,
            'currency' => 'USD',
            'amount_usd' => 10,
            'description' => 'Future dated transaction',
            'date' => '2026-06-13 10:00:00',
            'created_at' => '2026-06-13 10:00:00',
            'updated_at' => '2026-06-13 10:00:00',
        ]);

        $newerRecord = CashboxTransaction::query()->create([
            'type' => 'income',
            'amount' => 15,
            'currency' => 'USD',
            'amount_usd' => 15,
            'description' => 'Newest created transaction',
            'date' => '2026-06-12 18:38:18',
            'created_at' => '2026-06-12 18:38:18',
            'updated_at' => '2026-06-12 18:38:18',
        ]);

        $response = $this->actingAs($admin)->get(route('cashbox.index'));

        $response->assertOk();
        $response->assertSeeInOrder([
            '#' . $newerRecord->id,
            '#' . $futureDatedTransaction->id,
        ], false);
    }
}
