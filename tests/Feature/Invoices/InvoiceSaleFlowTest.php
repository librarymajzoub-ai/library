<?php

namespace Tests\Feature\Invoices;

use App\Models\Currency;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\ProductUnit;
use App\Models\Stationery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InvoiceSaleFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_sale_return_can_be_changed_to_sale_without_returnable_quantity(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Currency::query()->create(['name' => 'USD', 'rate_to_lbp' => 1]);
        $product = Stationery::query()->create([
            'code' => 'RETURN-TO-SALE',
            'name' => 'Returned pen',
            'purchase_price' => 1,
            'sale_price' => 2,
            'quantity' => 10,
            'sold_quantity' => 2,
        ]);
        $items = [[
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'quantity' => 2,
            'sale_price' => 2,
            'purchase_price' => 1,
        ]];
        $returnItems = $items;
        $returnItems[0]['quantity'] = -2;
        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'sale_return',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 4,
            'items' => $returnItems,
        ])->assertSessionHasNoErrors();
        $invoice = Invoice::query()->firstOrFail();
        $this->assertSame(0, (int) $product->fresh()->sold_quantity);

        $this->put(route('invoices.update', $invoice), [
            'invoice_type' => 'sale',
            'invoice_updated_at' => $invoice->updated_at->timestamp,
            'paid' => 4,
            'items' => $items,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'invoice_type' => 'sale', 'total' => 4]);
        $this->assertDatabaseHas('stationeries', ['id' => $product->id, 'quantity' => 8, 'sold_quantity' => 4]);
        $this->assertDatabaseHas('cashbox_transactions', ['invoice_id' => $invoice->id, 'type' => 'income', 'amount' => 4]);
        $this->assertDatabaseMissing('cashbox_transactions', ['invoice_id' => $invoice->id, 'type' => 'expense']);
    }

    public function test_sale_return_can_be_edited_after_its_returned_stock_has_been_sold(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Currency::query()->create(['name' => 'USD', 'rate_to_lbp' => 1]);
        $product = Stationery::query()->create([
            'code' => 'RETURN-EDIT-USED-STOCK',
            'name' => 'Les Mots Enchantes EB2 - Cahier 1',
            'purchase_price' => 1,
            'sale_price' => 2,
            'quantity' => 0,
            'sold_quantity' => 10,
        ]);
        $items = [[
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'quantity' => 10,
            'sale_price' => 2,
            'purchase_price' => 1,
        ]];

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'sale_return',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 0,
            'items' => $items,
        ])->assertSessionHasNoErrors();
        $return = Invoice::query()->where('invoice_type', 'sale_return')->firstOrFail();

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'sale',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 20,
            'items' => $items,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('stationeries', ['id' => $product->id, 'quantity' => 0, 'sold_quantity' => 10]);

        $this->actingAs($admin)->put(route('invoices.update', $return), [
            'invoice_type' => 'sale_return',
            'invoice_updated_at' => $return->updated_at->timestamp,
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 0,
            'items' => $items,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('stationeries', ['id' => $product->id, 'quantity' => 0, 'sold_quantity' => 10]);
    }

    public function test_normal_user_can_select_a_selling_unit_on_a_sale_invoice(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
            'can_use_product_units' => false,
        ]);
        $customer = Customer::query()->create(['name' => 'Unit Customer']);
        Currency::query()->create(['name' => 'USD', 'rate_to_lbp' => 1]);
        $item = Stationery::query()->create([
            'code' => 'UNIT-SALE-1',
            'name' => 'Unit Sale Item',
            'purchase_price' => 1,
            'sale_price' => 2,
            'quantity' => 100,
            'sold_quantity' => 0,
        ]);
        ProductUnit::query()->create([
            'item_type' => 'stationery',
            'item_id' => $item->id,
            'name' => 'Box',
            'multiplier' => 10,
            'sale_price' => 18,
            'purchase_price' => 8,
            'can_sell' => true,
            'can_purchase' => false,
            'is_default_sale' => false,
            'is_default_purchase' => false,
        ]);

        $this->actingAs($user)->post(route('invoices.store'), [
            'invoice_type' => 'sale',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 18,
            'discount' => 0,
            'customer_id' => $customer->id,
            'items' => [[
                'item_type' => 'stationery',
                'item_id' => $item->id,
                'quantity' => 1,
                'unit_name' => 'Box',
                'unit_multiplier' => 10,
                'sale_price' => 18,
                'purchase_price' => 8,
            ]],
        ])->assertSessionDoesntHaveErrors();

        $this->assertDatabaseHas('invoice_items', [
            'item_id' => $item->id,
            'quantity' => 1,
            'unit_name' => 'Box',
            'unit_multiplier' => 10,
            'base_quantity' => 10,
        ]);
    }

    public function test_user_create_invoice_page_prefills_sale_and_system_cash_customer(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $cashCustomer = Customer::query()->create([
            'name' => 'Cash Customer',
            'is_system' => true,
        ]);

        Customer::query()->create([
            'name' => 'Regular Customer',
            'is_system' => false,
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $response = $this->actingAs($user)->get(route('invoices.create'));

        $response->assertOk();
        $response->assertViewHas('preferredInvoiceType', 'sale');
        $response->assertViewHas('preferredCustomerId', $cashCustomer->id);
        $response->assertSee('option value="sale" selected', false);
        $response->assertSee('option value="' . $cashCustomer->id . '" selected', false);
    }

    public function test_user_can_create_sale_invoice_and_stock_and_cashbox_are_updated(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Walk-in Customer',
            'email' => 'walkin@example.com',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-100',
            'name' => 'Blue Pen',
            'purchase_price' => 1.50,
            'sale_price' => 3.00,
            'quantity' => 10,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->post(route('invoices.store'), [
            'invoice_type' => 'sale',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 4.50,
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

        $invoice = Invoice::query()->first();

        $this->assertNotNull($invoice);
        $response->assertRedirect(route('invoices.print', $invoice));
        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'invoice_type' => 'sale',
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'total' => 6.00,
            'paid' => 4.50,
            'remaining' => 1.50,
        ]);
        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoice->id,
            'item_type' => 'stationery',
            'item_id' => $stationeryId,
            'quantity' => 2,
            'sale_price' => 3.00,
        ]);
        $this->assertDatabaseHas('cashbox_transactions', [
            'invoice_id' => $invoice->id,
            'customer_id' => $customer->id,
            'type' => 'income',
            'amount' => 4.50,
        ]);

        $stationery = Stationery::query()->findOrFail($stationeryId);
        $this->assertSame(8, $stationery->quantity);
        $this->assertSame(2, $stationery->sold_quantity);
    }

    public function test_sale_with_out_of_stock_requires_confirmation(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Walk-in Customer',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-101',
            'name' => 'Red Pen',
            'purchase_price' => 1.00,
            'sale_price' => 2.00,
            'quantity' => 1,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->from(route('invoices.create'))->post(route('invoices.store'), [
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
                    'quantity' => 2,
                    'sale_price' => 2.00,
                    'purchase_price' => 1.00,
                ],
            ],
        ]);

        $response->assertRedirect(route('invoices.create'));
        $response->assertSessionHasErrors('items');
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('cashbox_transactions', 0);
    }

    public function test_purchase_fulfilling_an_out_of_stock_sale_does_not_add_available_stock(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Waiting Customer',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-BACKORDER-1',
            'name' => 'Backordered Pen',
            'purchase_price' => 1.00,
            'sale_price' => 2.00,
            'quantity' => 0,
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
            'allow_out_of_stock' => true,
            'items' => [[
                'item_type' => 'stationery',
                'item_id' => $stationeryId,
                'quantity' => 1,
                'sale_price' => 2.00,
                'purchase_price' => 1.00,
            ]],
        ])->assertRedirect();

        $this->assertDatabaseHas('stationeries', [
            'id' => $stationeryId,
            'quantity' => -1,
            'sold_quantity' => 1,
        ]);

        $this->actingAs($user)->post(route('invoices.store'), [
            'invoice_type' => 'purchase',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 1.00,
            'discount' => 0,
            'items' => [[
                'item_type' => 'stationery',
                'item_id' => $stationeryId,
                'quantity' => 1,
                'sale_price' => 2.00,
                'purchase_price' => 1.00,
            ]],
        ])->assertRedirect();

        $this->assertDatabaseHas('stationeries', [
            'id' => $stationeryId,
            'quantity' => 0,
            'sold_quantity' => 1,
        ]);
        $this->assertDatabaseHas('out_of_stock_alerts', [
            'item_type' => 'stationery',
            'item_id' => $stationeryId,
            'pending_quantity' => 0,
        ]);
    }

    public function test_sale_mixed_received_amount_caps_paid_to_total_and_does_not_create_credit(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Mixed Tender Customer',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 90000,
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-MIX-1',
            'name' => 'Mixed Tender Pen',
            'purchase_price' => 1.50,
            'sale_price' => 10.00,
            'quantity' => 10,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->post(route('invoices.store'), [
            'invoice_type' => 'sale',
            'currency' => 'USD',
            'exchange_rate' => 90000,
            'received_usd' => 100,
            'received_lbp' => 0,
            'discount' => 0,
            'customer_id' => $customer->id,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $stationeryId,
                    'quantity' => 2,
                    'sale_price' => 10.00,
                    'purchase_price' => 1.50,
                ],
            ],
        ]);

        $invoice = Invoice::query()->firstOrFail();

        $response->assertRedirect(route('invoices.print', $invoice));
        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'total' => 20.00,
            'paid' => 20.00,
            'remaining' => 0.00,
        ]);
        $this->assertDatabaseHas('cashbox_transactions', [
            'invoice_id' => $invoice->id,
            'customer_id' => $customer->id,
            'type' => 'income',
            'amount' => 20.00,
        ]);
    }

    public function test_editing_sale_discount_keeps_received_amount_and_moves_difference_to_balance(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = Customer::query()->create(['name' => 'Discount Edit Customer']);
        Currency::query()->create(['name' => 'USD', 'rate_to_lbp' => 1]);
        $item = Stationery::query()->create([
            'code' => 'DISCOUNT-EDIT-1',
            'name' => 'Discount Edit Item',
            'purchase_price' => 5,
            'sale_price' => 10,
            'quantity' => 20,
            'sold_quantity' => 0,
        ]);
        $items = [[
            'item_type' => 'stationery',
            'item_id' => $item->id,
            'quantity' => 10,
            'sale_price' => 10,
            'purchase_price' => 5,
            'discount' => 0,
        ]];

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'sale',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'customer_id' => $customer->id,
            'paid' => 100,
            'discount' => 0,
            'items' => $items,
        ])->assertSessionHasNoErrors();

        $invoice = Invoice::query()->firstOrFail();

        $response = $this->actingAs($admin)->put(route('invoices.update', $invoice), [
            'invoice_type' => 'sale',
            'invoice_updated_at' => $invoice->updated_at->timestamp,
            'customer_id' => $customer->id,
            'received_usd' => 100,
            'received_lbp' => 0,
            'discount' => 10,
            'items' => $items,
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'total' => 90,
            'paid' => 100,
            'remaining' => -10,
        ]);
        $this->assertDatabaseHas('cashbox_transactions', [
            'invoice_id' => $invoice->id,
            'type' => 'income',
            'amount_usd' => 100,
        ]);
        $this->assertSame(-10.0, round((float) $customer->fresh()->credit_balance, 3));
        $this->assertSame(0.0, (float) $response->getSession()->get('invoice_payment_summary.change_usd'));
    }

    public function test_sale_invoice_can_be_reassigned_to_a_different_customer_when_edited(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $originalCustomer = Customer::query()->create([
            'name' => 'Original Customer',
        ]);

        $replacementCustomer = Customer::query()->create([
            'name' => 'Replacement Customer',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-REASSIGN-SALE',
            'name' => 'Reassign Sale Item',
            'purchase_price' => 2.00,
            'sale_price' => 5.00,
            'quantity' => 20,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'sale',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 10.00,
            'discount' => 0,
            'customer_id' => $originalCustomer->id,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $stationeryId,
                    'quantity' => 2,
                    'sale_price' => 5.00,
                    'purchase_price' => 2.00,
                ],
            ],
        ]);

        $invoice = Invoice::query()->where('invoice_type', 'sale')->firstOrFail();

        $response = $this->actingAs($admin)->put(route('invoices.update', $invoice), [
            'customer_id' => $replacementCustomer->id,
            'discount' => 0,
            'paid' => 10.00,
            'invoice_updated_at' => optional($invoice->updated_at)->timestamp,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $stationeryId,
                    'quantity' => 2,
                    'sale_price' => 5.00,
                    'purchase_price' => 2.00,
                ],
            ],
        ]);

        $response->assertRedirect(route('invoices.edit', $invoice));
        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'customer_id' => $replacementCustomer->id,
            'paid' => 10.00,
            'total' => 10.00,
        ]);
        $this->assertDatabaseHas('cashbox_transactions', [
            'invoice_id' => $invoice->id,
            'customer_id' => $replacementCustomer->id,
            'supplier_id' => null,
            'type' => 'income',
            'amount' => 10.00,
        ]);
        $this->assertDatabaseMissing('cashbox_transactions', [
            'invoice_id' => $invoice->id,
            'customer_id' => $originalCustomer->id,
        ]);
    }

    public function test_printed_invoice_shows_received_and_change_for_mixed_tender_sale(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Printed Mixed Tender Customer',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 90000,
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-MIX-PRINT',
            'name' => 'Printed Mixed Tender Pen',
            'purchase_price' => 1.50,
            'sale_price' => 10.00,
            'quantity' => 10,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->from(route('invoices.create'))->post(route('invoices.store'), [
            'invoice_type' => 'sale',
            'currency' => 'USD',
            'exchange_rate' => 90000,
            'received_usd' => 100,
            'received_lbp' => 0,
            'discount' => 0,
            'customer_id' => $customer->id,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $stationeryId,
                    'quantity' => 2,
                    'sale_price' => 10.00,
                    'purchase_price' => 1.50,
                ],
            ],
        ]);

        $invoice = Invoice::query()->firstOrFail();

        $response->assertRedirect(route('invoices.print', $invoice));

        $printResponse = $this->actingAs($user)
            ->withSession($response->getSession()->all())
            ->get(route('invoices.print', $invoice));

        $printResponse->assertOk();
        $printResponse->assertSee('Received USD');
        $printResponse->assertSee('100.00', false);
        $printResponse->assertSee('TOTAL USD');
        $printResponse->assertSee('20.00 USD', false);
        $printResponse->assertSee('TOTAL LBP');
        $printResponse->assertSee('1,800,000.00 LBP', false);
        $printResponse->assertSee('Applied USD');
        $printResponse->assertSee('20.00', false);
        $printResponse->assertSee('Change USD');
        $printResponse->assertSee('80.00', false);
    }

    public function test_printed_invoice_shows_subtotal_discount_and_final_total_without_double_discounting(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Discount Customer',
        ]);

        $invoice = Invoice::query()->create([
            'invoice_type' => 'sale',
            'customer_id' => $customer->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 10,
            'paid' => 9,
            'total' => 9,
            'remaining' => 0,
            'date' => now(),
            'user_id' => $user->id,
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-PRINT',
            'name' => 'Printed Pen',
            'purchase_price' => 1.00,
            'sale_price' => 5.00,
            'quantity' => 5,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('invoice_items')->insert([
            'invoice_id' => $invoice->id,
            'item_type' => 'stationery',
            'item_id' => $stationeryId,
            'quantity' => 2,
            'sale_price' => 5.00,
            'purchase_price' => 1.00,
            'subtotal' => 10.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('invoices.print', $invoice));

        $response->assertOk();
        $response->assertSee('Subtotal');
        $response->assertSee('10.00', false);
        $response->assertSee('Discount (10%)');
        $response->assertSee('-1.00', false);
        $response->assertSee('9.00 USD', false);
        $response->assertDontSee('8.10 USD', false);
    }

    public function test_invoice_profit_uses_discount_amount_not_discount_percent(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Profit Customer',
        ]);

        $invoice = Invoice::query()->create([
            'invoice_type' => 'sale',
            'customer_id' => $customer->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 10,
            'paid' => 9,
            'total' => 9,
            'remaining' => 0,
            'date' => now(),
            'user_id' => $user->id,
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-PROFIT',
            'name' => 'Profit Pen',
            'purchase_price' => 3.00,
            'sale_price' => 5.00,
            'quantity' => 5,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('invoice_items')->insert([
            'invoice_id' => $invoice->id,
            'item_type' => 'stationery',
            'item_id' => $stationeryId,
            'quantity' => 2,
            'sale_price' => 5.00,
            'purchase_price' => 3.00,
            'subtotal' => 10.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $invoice->load('items');

        $this->assertSame(4.0, (float) $invoice->gross_profit);
        $this->assertSame(1.0, (float) $invoice->discount_amount);
        $this->assertSame(3.0, (float) $invoice->profit);
    }
}
