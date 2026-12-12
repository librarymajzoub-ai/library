<?php

namespace Tests\Feature\Invoices;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DailyCustomerSalesTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_sales_are_separate_and_limited_to_one_per_customer_per_date(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $customer = Customer::query()->create(['name' => 'Daily Customer']);
        $date = '2026-08-09';

        $this->actingAs($user)->post(route('daily-sales.start'), [
            'customer_id' => $customer->id,
            'date' => $date,
        ])->assertRedirect(route('invoices.create', [
            'daily_sale' => 1,
            'daily_sale_date' => $date,
            'customer_id' => $customer->id,
        ]));

        Invoice::query()->create([
            'invoice_type' => 'sale', 'is_daily_sale' => true, 'daily_sale_date' => $date,
            'customer_id' => $customer->id, 'currency' => 'USD', 'exchange_rate' => 1,
            'total' => 0, 'paid' => 0, 'remaining' => 0, 'discount' => 0,
            'payment_type' => 'on_account', 'date' => now(), 'user_id' => $user->id,
        ]);

        $this->actingAs($user)->post(route('daily-sales.start'), [
            'customer_id' => $customer->id,
            'date' => $date,
        ])->assertRedirect(route('daily-sales.index', ['date' => $date, 'invoice' => 1]));

        $this->actingAs($user)->get(route('invoices.index'))->assertSee('Daily Customer');
        $this->actingAs($user)->get(route('daily-sales.index', ['date' => $date]))->assertSee('Daily Customer');
    }

    public function test_daily_sale_uses_normal_stock_cash_and_invoice_logic(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $customer = Customer::query()->create(['name' => 'Account Customer']);
        $itemId = DB::table('stationeries')->insertGetId([
            'code' => 'DAILY-1', 'name' => 'Daily Pen', 'purchase_price' => 1,
            'sale_price' => 2.5, 'quantity' => 10, 'sold_quantity' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->post(route('invoices.store'), [
            'invoice_type' => 'sale', 'is_daily_sale' => 1, 'daily_sale_date' => '2026-08-09',
            'currency' => 'USD', 'exchange_rate' => 1, 'discount' => 0,
            'received_usd' => 5, 'customer_id' => $customer->id,
            'items' => [[
                'item_type' => 'stationery', 'item_id' => $itemId, 'quantity' => 2,
                'sale_price' => 2.5, 'purchase_price' => 1, 'discount' => 0,
            ]],
        ]);

        $invoice = Invoice::query()->firstOrFail();
        $response->assertRedirect(route('daily-sales.index', ['date' => '2026-08-09', 'invoice' => $invoice->id]));
        $this->assertTrue($invoice->is_daily_sale);
        $this->assertDatabaseHas('stationeries', ['id' => $itemId, 'quantity' => 8, 'sold_quantity' => 2]);
        $this->assertDatabaseHas('cashbox_transactions', ['invoice_id' => $invoice->id, 'amount' => 5]);
    }
}
