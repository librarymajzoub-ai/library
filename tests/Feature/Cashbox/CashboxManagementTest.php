<?php

namespace Tests\Feature\Cashbox;

use App\Models\CashboxTransaction;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashboxManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_customer_income_transaction(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Cash Customer',
            'email' => 'cash-customer@example.com',
        ]);

        $response = $this->actingAs($admin)->post(route('cashbox.store'), [
            'type' => 'income',
            'amount' => 25.75,
            'description' => 'Direct payment',
            'date' => '2026-04-13',
            'party' => 'customer_' . $customer->id,
        ]);

        $response->assertRedirect(route('cashbox.index'));
        $this->assertDatabaseHas('cashbox_transactions', [
            'type' => 'income',
            'amount' => 25.75,
            'amount_usd' => 25.75,
            'currency' => 'USD',
            'customer_id' => $customer->id,
            'supplier_id' => null,
        ]);
    }

    public function test_admin_can_update_supplier_expense_transaction(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Paper Supplier',
            'email' => 'supplier@example.com',
        ]);

        $transaction = CashboxTransaction::query()->create([
            'type' => 'income',
            'amount' => 10,
            'currency' => 'USD',
            'amount_usd' => 10,
            'description' => 'Old',
            'date' => '2026-04-12 00:00:00',
        ]);

        $response = $this->actingAs($admin)->put(route('cashbox.update', $transaction), [
            'type' => 'expense',
            'amount' => 40.50,
            'description' => 'Supplier payment',
            'date' => '2026-04-13',
            'party' => 'supplier_' . $supplier->id,
        ]);

        $response->assertRedirect(route('cashbox.index'));
        $this->assertDatabaseHas('cashbox_transactions', [
            'id' => $transaction->id,
            'type' => 'expense',
            'amount' => 40.50,
            'amount_usd' => 40.50,
            'currency' => 'USD',
            'supplier_id' => $supplier->id,
            'customer_id' => null,
        ]);
    }

    public function test_non_admin_cannot_access_cashbox(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $response = $this->actingAs($user)->get(route('cashbox.index'));

        $response->assertForbidden();
    }
}
