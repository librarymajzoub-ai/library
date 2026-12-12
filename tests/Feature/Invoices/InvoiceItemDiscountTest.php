<?php

namespace Tests\Feature\Invoices;

use App\Models\Currency;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Stationery;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceItemDiscountTest extends TestCase
{
    use RefreshDatabase;

    public function test_sale_invoice_applies_line_discount_before_invoice_discount(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Discounted Customer',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $item = Stationery::query()->create([
            'code' => 'DISC-SALE',
            'name' => 'Discounted Pen',
            'purchase_price' => 4,
            'sale_price' => 10,
            'quantity' => 10,
            'sold_quantity' => 0,
        ]);

        $response = $this->actingAs($user)->post(route('invoices.store'), [
            'invoice_type' => 'sale',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 10,
            'paid' => 0,
            'customer_id' => $customer->id,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $item->id,
                    'quantity' => 2,
                    'discount' => 10,
                    'sale_price' => 10,
                    'purchase_price' => 4,
                ],
            ],
        ]);

        $invoice = Invoice::query()->with('items')->firstOrFail();

        $response->assertRedirect(route('invoices.create'));
        $this->assertSame(16.2, (float) $invoice->total);
        $this->assertSame(16.2, (float) $invoice->remaining);
        $this->assertSame(18.0, (float) $invoice->line_subtotal);
        $this->assertSame(20.0, (float) $invoice->gross_total);
        $this->assertSame(3.8, round((float) $invoice->discount_amount, 2));
        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoice->id,
            'item_id' => $item->id,
            'discount' => 10.00,
            'subtotal' => 18.00,
        ]);

        $printResponse = $this->actingAs($user)
            ->withSession($response->getSession()->all())
            ->get(route('invoices.print', $invoice));

        $printResponse->assertOk();
        $printResponse->assertSee('Item Discount');
        $printResponse->assertSee('Gross USD');
        $printResponse->assertSee('Discount (10%)');
        $printResponse->assertSee('16.20 USD', false);
    }

    public function test_purchase_invoice_applies_line_discount_to_subtotal_and_total(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Discount Supplier',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $item = Stationery::query()->create([
            'code' => 'DISC-BUY',
            'name' => 'Discounted Notebook',
            'purchase_price' => 8,
            'sale_price' => 12,
            'quantity' => 3,
            'sold_quantity' => 0,
        ]);

        $response = $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'purchase',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 5,
            'paid' => 0,
            'supplier_id' => $supplier->id,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $item->id,
                    'quantity' => 2,
                    'discount' => 25,
                    'sale_price' => 12,
                    'purchase_price' => 8,
                ],
            ],
        ]);

        $invoice = Invoice::query()->with('items')->firstOrFail();

        $response->assertRedirect(route('invoices.create'));
        $this->assertSame(11.4, (float) $invoice->total);
        $this->assertSame(12.0, (float) $invoice->line_subtotal);
        $this->assertSame(16.0, (float) $invoice->gross_total);
        $this->assertSame(5.7, round((float) $item->fresh()->purchase_price, 2));
        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoice->id,
            'item_id' => $item->id,
            'discount' => 25.00,
            'subtotal' => 12.00,
        ]);
    }
}
