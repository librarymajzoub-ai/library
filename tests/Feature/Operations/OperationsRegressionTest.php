<?php

namespace Tests\Feature\Operations;

use App\Models\CashboxTransaction;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OperationsRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_sale_invoice_can_be_edited_and_recalculates_stock_and_cashbox(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Edit Customer',
            'email' => 'edit-customer@example.com',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-500',
            'name' => 'Editable Pen',
            'purchase_price' => 1.50,
            'sale_price' => 3.00,
            'quantity' => 10,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)->post(route('invoices.store'), [
            'invoice_type' => 'sale',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 4.00,
            'discount' => 0,
            'customer_id' => $customer->id,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $stationeryId,
                    'quantity' => 2,
                    'sale_price' => 3.00,
                    'purchase_price' => 1.50,
                ],
            ],
        ]);

        $invoice = Invoice::query()->firstOrFail();

        $response = $this->actingAs($user)->put(route('invoices.update', $invoice), [
            'invoice_updated_at' => (string) $invoice->fresh()->updated_at?->timestamp,
            'discount' => 0,
            'paid' => 6.00,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $stationeryId,
                    'quantity' => 3,
                    'sale_price' => 4.00,
                    'purchase_price' => 1.50,
                ],
            ],
        ]);

        $response->assertRedirect(route('invoices.print', $invoice));
        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'total' => 12.00,
            'paid' => 6.00,
            'remaining' => 6.00,
        ]);
        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoice->id,
            'quantity' => 3,
            'sale_price' => 4.00,
        ]);
        $this->assertDatabaseHas('cashbox_transactions', [
            'invoice_id' => $invoice->id,
            'amount' => 6.00,
            'type' => 'income',
        ]);

        $product = DB::table('stationeries')->where('id', $stationeryId)->first();
        $this->assertSame(7, (int) $product->quantity);
        $this->assertSame(3, (int) $product->sold_quantity);
    }

    public function test_sale_invoice_edit_reverses_customer_credit_created_by_overpayment(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Credit Customer',
            'email' => 'credit-customer@example.com',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-CR-1',
            'name' => 'Credit Notebook',
            'purchase_price' => 1.00,
            'sale_price' => 4.66,
            'quantity' => 10,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)->post(route('invoices.store'), [
            'invoice_type' => 'sale',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 4.66,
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

        $this->actingAs($user)->put(route('invoices.update', $invoice), [
            'invoice_updated_at' => (string) $invoice->fresh()->updated_at?->timestamp,
            'discount' => 0,
            'paid' => 5.22,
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

        $invoice->refresh();
        $customer->refresh();

        $this->assertSame(-0.56, round((float) $invoice->remaining, 2));
        $this->assertSame(-0.56, round((float) $customer->credit_balance, 2));

        $response = $this->actingAs($user)->put(route('invoices.update', $invoice), [
            'invoice_updated_at' => (string) $invoice->fresh()->updated_at?->timestamp,
            'discount' => 0,
            'paid' => 4.66,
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

        $response->assertRedirect(route('invoices.print', $invoice));
        $invoice->refresh();
        $customer->refresh();

        $this->assertSame(0.0, round((float) $invoice->remaining, 2));
        $this->assertSame(0.0, round((float) $customer->credit_balance, 2));
    }

    public function test_sale_invoice_created_with_overpayment_creates_customer_credit(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Create Credit Customer',
            'email' => 'create-credit@example.com',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-CR-2',
            'name' => 'Create Credit Notebook',
            'purchase_price' => 1.00,
            'sale_price' => 4.66,
            'quantity' => 10,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->post(route('invoices.store'), [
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
        $response->assertRedirect(route('invoices.print', $invoice));

        $invoice->refresh();
        $customer->refresh();

        $this->assertSame(-0.56, round((float) $invoice->remaining, 2));
        $this->assertSame(-0.56, round((float) $customer->credit_balance, 2));
    }

    public function test_sale_invoice_edit_is_blocked_when_timestamp_is_stale(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Stale Customer',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-501',
            'name' => 'Stale Pen',
            'purchase_price' => 1.00,
            'sale_price' => 2.00,
            'quantity' => 10,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)->post(route('invoices.store'), [
            'invoice_type' => 'sale',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 2.00,
            'discount' => 0,
            'customer_id' => $customer->id,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $stationeryId,
                    'quantity' => 1,
                    'sale_price' => 2.00,
                    'purchase_price' => 1.00,
                ],
            ],
        ]);

        $invoice = Invoice::query()->firstOrFail();

        $response = $this->actingAs($user)
            ->from(route('invoices.edit', $invoice))
            ->put(route('invoices.update', $invoice), [
                'invoice_updated_at' => '123',
                'discount' => 0,
                'paid' => 2.00,
                'items' => [
                    [
                        'item_type' => 'stationery',
                        'item_id' => $stationeryId,
                        'quantity' => 1,
                        'sale_price' => 2.00,
                        'purchase_price' => 1.00,
                    ],
                ],
            ]);

        $response->assertRedirect(route('invoices.edit', $invoice));
        $response->assertSessionHasErrors('invoice');
    }

    public function test_cashbox_index_shows_combined_running_balance(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        CashboxTransaction::query()->create([
            'type' => 'income',
            'amount' => 30,
            'currency' => 'USD',
            'amount_usd' => 30,
            'description' => 'Income',
            'date' => '2026-04-13 10:00:00',
        ]);

        CashboxTransaction::query()->create([
            'type' => 'expense',
            'amount' => 12,
            'currency' => 'USD',
            'amount_usd' => 12,
            'description' => 'Expense',
            'date' => '2026-04-13 11:00:00',
        ]);

        $response = $this->actingAs($admin)->get(route('cashbox.index'));

        $response->assertOk();
        $response->assertSee('18.00', false);
    }

    public function test_direct_customer_cashbox_transaction_syncs_customer_credit_balance(): void
    {
        $customer = Customer::query()->create([
            'name' => 'Cash Sync Customer',
        ]);

        Invoice::query()->create([
            'invoice_type' => 'sale',
            'customer_id' => $customer->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 40,
            'total' => 100,
            'remaining' => 60,
            'date' => '2026-04-13 10:00:00',
            'user_id' => User::factory()->create(['role' => User::ROLE_ADMIN])->id,
        ]);

        $customer->refresh();
        $this->assertSame(60.0, round((float) $customer->credit_balance, 2));

        $transaction = CashboxTransaction::query()->create([
            'type' => 'income',
            'amount' => 15,
            'currency' => 'USD',
            'amount_usd' => 15,
            'description' => 'Direct payment',
            'date' => '2026-04-13 12:00:00',
            'customer_id' => $customer->id,
        ]);

        $this->assertSame(45.0, round((float) $customer->fresh()->credit_balance, 2));

        $transaction->update([
            'amount' => 20,
        ]);

        $this->assertSame(40.0, round((float) $customer->fresh()->credit_balance, 2));

        $transaction->delete();

        $this->assertSame(60.0, round((float) $customer->fresh()->credit_balance, 2));
    }

    public function test_direct_supplier_cashbox_transaction_syncs_supplier_credit_balance(): void
    {
        $supplier = Supplier::query()->create([
            'name' => 'Cash Sync Supplier',
        ]);

        Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 20,
            'total' => 100,
            'remaining' => 80,
            'date' => '2026-04-13 10:00:00',
            'user_id' => User::factory()->create(['role' => User::ROLE_ADMIN])->id,
        ]);

        $supplier->refresh();
        $this->assertSame(80.0, round((float) $supplier->credit_balance, 2));

        $transaction = CashboxTransaction::query()->create([
            'type' => 'expense',
            'amount' => 30,
            'currency' => 'USD',
            'amount_usd' => 30,
            'description' => 'Direct supplier payment',
            'date' => '2026-04-13 12:00:00',
            'supplier_id' => $supplier->id,
        ]);

        $this->assertSame(50.0, round((float) $supplier->fresh()->credit_balance, 2));

        $transaction->update([
            'type' => 'income',
            'amount' => 10,
        ]);

        $this->assertSame(90.0, round((float) $supplier->fresh()->credit_balance, 2));

        $transaction->delete();

        $this->assertSame(80.0, round((float) $supplier->fresh()->credit_balance, 2));
    }

    public function test_invoice_show_route_redirects_to_print_view(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Invoice Show Customer',
        ]);

        $invoice = Invoice::query()->create([
            'invoice_type' => 'sale',
            'customer_id' => $customer->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 10,
            'total' => 10,
            'remaining' => 0,
            'date' => '2026-04-13 10:00:00',
            'user_id' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('invoices.show', $invoice));

        $response->assertRedirect(route('invoices.print', $invoice));
    }

    public function test_sales_report_date_filter_limits_the_dataset(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Date Filter Customer',
        ]);

        Invoice::query()->create([
            'invoice_type' => 'sale',
            'customer_id' => $customer->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 100,
            'total' => 100,
            'remaining' => 0,
            'date' => '2026-04-13 10:00:00',
            'user_id' => $admin->id,
        ]);

        Invoice::query()->create([
            'invoice_type' => 'sale_return',
            'customer_id' => $customer->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 0,
            'total' => 20,
            'remaining' => 0,
            'date' => '2026-04-13 12:00:00',
            'user_id' => $admin->id,
        ]);

        Invoice::query()->create([
            'invoice_type' => 'sale',
            'customer_id' => $customer->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 50,
            'total' => 50,
            'remaining' => 0,
            'date' => '2026-04-10 09:00:00',
            'user_id' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('reports.sales', [
            'from' => '2026-04-13',
            'to' => '2026-04-13',
        ]));

        $response->assertOk();
        $response->assertSee('$80.00', false);
        $response->assertDontSee('$130.00', false);
    }

    public function test_customer_report_customer_filter_limits_results_to_selected_customer(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $customerA = Customer::query()->create(['name' => 'Customer A']);
        $customerB = Customer::query()->create(['name' => 'Customer B']);

        Invoice::query()->create([
            'invoice_type' => 'sale',
            'customer_id' => $customerA->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 10,
            'total' => 10,
            'remaining' => 0,
            'date' => '2026-04-13 10:00:00',
            'user_id' => $admin->id,
        ]);

        Invoice::query()->create([
            'invoice_type' => 'sale',
            'customer_id' => $customerB->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 20,
            'total' => 20,
            'remaining' => 0,
            'date' => '2026-04-13 11:00:00',
            'user_id' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('reports.customers', [
            'customer_id' => $customerA->id,
        ]));

        $response->assertOk();
        $response->assertSee('Customer A');
        $response->assertDontSee('Customer B</td>', false);
        $response->assertSee('10.00', false);
    }

    public function test_financial_report_date_filter_limits_sales_purchases_and_cash(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $customer = Customer::query()->create(['name' => 'Financial Filter Customer']);
        $supplier = Supplier::query()->create(['name' => 'Financial Filter Supplier']);

        Invoice::query()->create([
            'invoice_type' => 'sale',
            'customer_id' => $customer->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 50,
            'total' => 50,
            'remaining' => 0,
            'date' => '2026-04-13 09:00:00',
            'created_at' => '2026-04-13 09:00:00',
            'updated_at' => '2026-04-13 09:00:00',
            'user_id' => $admin->id,
        ]);

        Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 20,
            'total' => 20,
            'remaining' => 0,
            'date' => '2026-04-13 10:00:00',
            'created_at' => '2026-04-13 10:00:00',
            'updated_at' => '2026-04-13 10:00:00',
            'user_id' => $admin->id,
        ]);

        CashboxTransaction::query()->create([
            'type' => 'income',
            'amount' => 15,
            'currency' => 'USD',
            'amount_usd' => 15,
            'description' => 'In range',
            'date' => '2026-04-13 11:00:00',
        ]);

        CashboxTransaction::query()->create([
            'type' => 'income',
            'amount' => 100,
            'currency' => 'USD',
            'amount_usd' => 100,
            'description' => 'Out of range',
            'date' => '2026-04-10 11:00:00',
        ]);

        $response = $this->actingAs($admin)->get(route('reports.financial', [
            'from' => '2026-04-13',
            'to' => '2026-04-13',
        ]));

        $response->assertOk();
        $response->assertSee('$50.00', false);
        $response->assertSee('$20.00', false);
        $response->assertSee('$15.00', false);
        $response->assertDontSee('$115.00', false);
    }
}
