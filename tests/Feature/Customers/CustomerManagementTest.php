<?php

namespace Tests\Feature\Customers;

use App\Models\Customer;
use App\Models\CashboxTransaction;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_customer(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this->actingAs($admin)->post(route('customers.store'), [
            'name' => 'Acme Customer',
            'email' => 'customer@example.com',
            'phone' => '12345678',
            'address' => 'Main street',
        ]);

        $response->assertRedirect(route('customers.index'));
        $this->assertDatabaseHas('customers', [
            'name' => 'Acme Customer',
            'email' => 'customer@example.com',
        ]);
    }

    public function test_customer_creation_requires_a_name(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('customers.create'))
            ->post(route('customers.store'), [
                'name' => '',
                'email' => 'customer@example.com',
            ]);

        $response->assertRedirect(route('customers.create'));
        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_non_admin_cannot_access_customer_index(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $response = $this->actingAs($user)->get(route('customers.index'));

        $response->assertForbidden();
    }

    public function test_system_customer_cannot_be_deleted(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $customer = Customer::query()->create([
            'name' => 'System Customer',
            'email' => 'system@example.com',
            'is_system' => true,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('customers.index'))
            ->delete(route('customers.destroy', $customer));

        $response->assertRedirect(route('customers.index'));
        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
        ]);
    }

    public function test_customer_show_explains_difference_between_net_sales_and_net_paid_as_customer_credit(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Credit Summary Customer',
            'email' => 'credit-summary@example.com',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-CUST-1',
            'name' => 'Customer Summary Pen',
            'purchase_price' => 1.00,
            'sale_price' => 4.66,
            'quantity' => 10,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'sale',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 5.22,
            'discount' => 0,
            'customer_id' => $customer->id,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $stationeryId,
                    'quantity' => 1,
                    'sale_price' => 4.66,
                    'purchase_price' => 1.00,
                ],
            ],
        ]);

        $invoice = Invoice::query()->firstOrFail();
        $this->assertSame(-0.56, round((float) $invoice->remaining, 2));

        $response = $this->actingAs($admin)->get(route('customers.show', $customer));

        $response->assertOk();
        $response->assertSee('Customer Credit');
        $response->assertSee('Balance Check');
        $response->assertSee('4.66');
        $response->assertSee('5.22');
        $response->assertSee('-0.56');
    }

    public function test_fully_paid_invoice_is_visible_in_customer_balance_activity(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = Customer::query()->create(['name' => 'Fully Paid Customer']);

        $invoice = Invoice::query()->create([
            'invoice_type' => 'sale',
            'customer_id' => $customer->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 25,
            'total' => 25,
            'remaining' => 0,
            'date' => '2026-08-19 10:00:00',
            'user_id' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('customers.show', $customer));

        $response->assertOk();
        $response->assertSee('Invoice #' . $invoice->id);
        $response->assertSee('Sale Invoice');
        $response->assertSee('Invoice Payment');

        $flow = $response->viewData('balanceFlow');
        $this->assertCount(2, $flow);
        $this->assertSame(0.0, round((float) $flow->first()['balance_after'], 3));
    }

    public function test_customer_cashbox_expense_does_not_change_the_customer_balance(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = Customer::query()->create(['name' => 'Customer With Expense']);

        Invoice::query()->create([
            'invoice_type' => 'sale', 'customer_id' => $customer->id,
            'payment_type' => 'cash', 'currency' => 'USD', 'exchange_rate' => 1,
            'discount' => 0, 'paid' => 0, 'total' => 100, 'remaining' => 100,
            'date' => '2026-09-17 10:00:00', 'user_id' => $admin->id,
        ]);
        CashboxTransaction::query()->create([
            'type' => 'expense', 'amount' => 25, 'amount_usd' => 25, 'currency' => 'USD',
            'description' => 'Customer-related expense', 'date' => '2026-09-17 11:00:00',
            'customer_id' => $customer->id,
        ]);

        $response = $this->actingAs($admin)->get(route('customers.show', $customer));

        $response->assertOk();
        $this->assertSame(100.0, (float) $response->viewData('summary')['balance']);
        $this->assertSame(100.0, (float) $customer->fresh()->credit_balance);
    }

}
