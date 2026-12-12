<?php

namespace Tests\Feature\Reports;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\SaleAllocation;
use App\Models\Stationery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_reports_index(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this->actingAs($admin)->get(route('reports.index'));

        $response->assertOk();
    }

    public function test_non_admin_cannot_open_reports_index(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $response = $this->actingAs($user)->get(route('reports.index'));

        $response->assertForbidden();
    }

    public function test_sales_report_shows_net_sales_after_returns(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Report Customer',
            'email' => 'report@example.com',
        ]);

        Invoice::query()->create([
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

        Invoice::query()->create([
            'invoice_type' => 'sale_return',
            'customer_id' => $customer->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 2,
            'total' => 2,
            'remaining' => 0,
            'date' => '2026-04-13 12:00:00',
            'user_id' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('reports.sales'));

        $response->assertOk();
        $response->assertSee('$8.00', false);
        $response->assertSee('Report Customer');
    }

    public function test_sales_report_filters_customer_totals_by_date_range(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $selectedCustomer = Customer::query()->create(['name' => 'Selected Sales Customer']);
        $otherCustomer = Customer::query()->create(['name' => 'Other Sales Customer']);

        foreach ([
            [$selectedCustomer, 'sale', 80, '2026-04-10 10:00:00'],
            [$selectedCustomer, 'sale_return', 15, '2026-04-12 10:00:00'],
            [$selectedCustomer, 'sale', 500, '2026-04-20 10:00:00'],
            [$otherCustomer, 'sale', 120, '2026-04-11 10:00:00'],
        ] as [$customer, $type, $total, $date]) {
            Invoice::query()->create([
                'invoice_type' => $type,
                'customer_id' => $customer->id,
                'payment_type' => 'cash',
                'currency' => 'USD',
                'exchange_rate' => 1,
                'discount' => 0,
                'paid' => $total,
                'total' => $total,
                'remaining' => 0,
                'date' => $date,
                'user_id' => $admin->id,
            ]);
        }

        $filters = [
            'customer_id' => $selectedCustomer->id,
            'from' => '2026-04-01',
            'to' => '2026-04-15',
        ];

        foreach (['reports.sales', 'reports.sales.print'] as $routeName) {
            $response = $this->actingAs($admin)->get(route($routeName, $filters));

            $response->assertOk();
            $response->assertViewHas('customerId', $selectedCustomer->id);
            $response->assertViewHas('totalSales', fn ($total) => abs((float) $total - 65.0) < 0.001);
            $response->assertViewHas('customerSales', function ($rows) use ($selectedCustomer) {
                return $rows->count() === 1
                    && (int) $rows->first()->id === $selectedCustomer->id
                    && abs((float) $rows->first()->total_sales - 65.0) < 0.001;
            });
        }
    }

    public function test_sales_report_shows_net_profit_after_discounts_and_gross_profit_separately(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Discount Profit Customer',
        ]);

        $invoice = Invoice::query()->create([
            'invoice_type' => 'sale',
            'customer_id' => $customer->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 10,
            'paid' => 90,
            'total' => 90,
            'remaining' => 0,
            'date' => '2026-04-13 10:00:00',
            'user_id' => $admin->id,
        ]);

        InvoiceItem::query()->create([
            'invoice_id' => $invoice->id,
            'item_type' => 'stationery',
            'item_id' => 1,
            'quantity' => 2,
            'sale_price' => 50,
            'purchase_price' => 35,
            'subtotal' => 100,
        ]);

        SaleAllocation::query()->create([
            'invoice_id' => $invoice->id,
            'item_type' => 'stationery',
            'item_id' => 1,
            'quantity' => 2,
            'sale_unit_price' => 50,
            'purchase_unit_cost' => 35,
            'profit_amount' => 30,
            'allocation_date' => '2026-04-13 10:00:00',
        ]);

        $response = $this->actingAs($admin)->get(route('reports.sales'));

        $response->assertOk();
        $response->assertSee('Net Profit');
        $response->assertSee('Gross Profit');
        $response->assertSee('$20.00', false);
        $response->assertSee('$30.00', false);
    }

    public function test_sales_report_product_profit_reflects_invoice_discount(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Tracked Customer',
        ]);

        $product = Stationery::query()->create([
            'code' => 'ST-NET',
            'name' => 'Tracked Item',
            'purchase_price' => 9,
            'sale_price' => 18,
            'quantity' => 5,
            'sold_quantity' => 0,
        ]);

        $invoice = Invoice::query()->create([
            'invoice_type' => 'sale',
            'customer_id' => $customer->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 16.67,
            'paid' => 15,
            'total' => 15,
            'remaining' => 0,
            'date' => '2026-04-13 10:00:00',
            'user_id' => $admin->id,
        ]);

        $invoiceItem = InvoiceItem::query()->create([
            'invoice_id' => $invoice->id,
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'quantity' => 1,
            'sale_price' => 18,
            'purchase_price' => 9,
            'subtotal' => 18,
        ]);

        SaleAllocation::query()->create([
            'invoice_id' => $invoice->id,
            'invoice_item_id' => $invoiceItem->id,
            'supplier_id' => null,
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'quantity' => 1,
            'sale_unit_price' => 18,
            'purchase_unit_cost' => 9,
            'profit_amount' => 9,
            'allocation_date' => '2026-04-13 10:00:00',
        ]);

        $response = $this->actingAs($admin)->get(route('reports.sales'));

        $response->assertOk();
        $response->assertSee('Tracked Net Profit');
        $response->assertSee('$6.00', false);
    }

    public function test_sales_report_applies_line_and_invoice_discounts_per_product(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Mixed Discount Customer',
        ]);

        $discountedProduct = Stationery::query()->create([
            'code' => 'ST-MIXED-DISCOUNT-A',
            'name' => 'Line Discounted Item',
            'purchase_price' => 20,
            'sale_price' => 100,
            'quantity' => 8,
            'sold_quantity' => 1,
        ]);
        $fullPriceProduct = Stationery::query()->create([
            'code' => 'ST-MIXED-DISCOUNT-B',
            'name' => 'Full Price Item',
            'purchase_price' => 20,
            'sale_price' => 100,
            'quantity' => 8,
            'sold_quantity' => 1,
        ]);

        $invoice = Invoice::query()->create([
            'invoice_type' => 'sale',
            'customer_id' => $customer->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 10,
            'paid' => 135,
            'total' => 135,
            'remaining' => 0,
            'date' => '2026-04-13 10:00:00',
            'user_id' => $admin->id,
        ]);

        $lineDiscountedItem = InvoiceItem::query()->create([
            'invoice_id' => $invoice->id,
            'item_type' => 'stationery',
            'item_id' => $discountedProduct->id,
            'quantity' => 1,
            'discount' => 50,
            'sale_price' => 100,
            'purchase_price' => 20,
            'subtotal' => 50,
        ]);
        $fullPriceItem = InvoiceItem::query()->create([
            'invoice_id' => $invoice->id,
            'item_type' => 'stationery',
            'item_id' => $fullPriceProduct->id,
            'quantity' => 1,
            'discount' => 0,
            'sale_price' => 100,
            'purchase_price' => 20,
            'subtotal' => 100,
        ]);

        foreach ([
            [
                'invoice_id' => $invoice->id,
                'invoice_item_id' => $lineDiscountedItem->id,
                'item_type' => 'stationery',
                'item_id' => $discountedProduct->id,
                'quantity' => 1,
                'sale_unit_price' => 100,
                'purchase_unit_cost' => 20,
                'profit_amount' => 80,
                'allocation_date' => '2026-04-13 10:00:00',
            ],
            [
                'invoice_id' => $invoice->id,
                'invoice_item_id' => $fullPriceItem->id,
                'item_type' => 'stationery',
                'item_id' => $fullPriceProduct->id,
                'quantity' => 1,
                'sale_unit_price' => 100,
                'purchase_unit_cost' => 20,
                'profit_amount' => 80,
                'allocation_date' => '2026-04-13 10:00:00',
            ],
        ] as $allocation) {
            SaleAllocation::query()->create($allocation);
        }

        $response = $this->actingAs($admin)->get(route('reports.sales'));

        $response->assertOk();
        $response->assertViewHas('productRows', function ($rows) use ($discountedProduct, $fullPriceProduct) {
            $discounted = $rows->firstWhere('product_key', 'stationery:' . $discountedProduct->id);
            $fullPrice = $rows->firstWhere('product_key', 'stationery:' . $fullPriceProduct->id);

            return $discounted
                && $fullPrice
                && abs((float) $discounted->sales_amount - 45.0) < 0.001
                && abs((float) $fullPrice->sales_amount - 90.0) < 0.001
                && abs((float) $discounted->net_profit - 25.0) < 0.001
                && abs((float) $fullPrice->net_profit - 70.0) < 0.001;
        });
    }

    public function test_sales_report_quantity_columns_use_stock_at_report_end_date(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Quantity Customer',
        ]);

        $product = Stationery::query()->create([
            'code' => 'ST-QTY',
            'name' => 'Quantity Item',
            'purchase_price' => 5,
            'sale_price' => 10,
            'quantity' => 99,
            'sold_quantity' => 2,
        ]);

        $earlierPurchaseInvoice = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 50,
            'total' => 50,
            'remaining' => 0,
            'date' => '2026-04-12 09:00:00',
            'user_id' => $admin->id,
        ]);

        InvoiceItem::query()->create([
            'invoice_id' => $earlierPurchaseInvoice->id,
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'quantity' => 10,
            'sale_price' => 10,
            'purchase_price' => 5,
            'subtotal' => 50,
        ]);

        $saleInvoice = Invoice::query()->create([
            'invoice_type' => 'sale',
            'customer_id' => $customer->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 20,
            'total' => 20,
            'remaining' => 0,
            'date' => '2026-04-13 10:00:00',
            'user_id' => $admin->id,
        ]);

        $saleItem = InvoiceItem::query()->create([
            'invoice_id' => $saleInvoice->id,
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'quantity' => 2,
            'sale_price' => 10,
            'purchase_price' => 5,
            'subtotal' => 20,
        ]);

        SaleAllocation::query()->create([
            'invoice_id' => $saleInvoice->id,
            'invoice_item_id' => $saleItem->id,
            'supplier_id' => null,
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'quantity' => 2,
            'sale_unit_price' => 10,
            'purchase_unit_cost' => 5,
            'profit_amount' => 10,
            'allocation_date' => '2026-04-13 10:00:00',
        ]);

        $laterPurchaseInvoice = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 15,
            'total' => 15,
            'remaining' => 0,
            'date' => '2026-04-20 09:00:00',
            'user_id' => $admin->id,
        ]);

        InvoiceItem::query()->create([
            'invoice_id' => $laterPurchaseInvoice->id,
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'quantity' => 5,
            'sale_price' => 10,
            'purchase_price' => 5,
            'subtotal' => 25,
        ]);

        $response = $this->actingAs($admin)->get(route('reports.sales', [
            'from' => '2026-04-13',
            'to' => '2026-04-13',
        ]));

        $response->assertOk();
        $response->assertSee('Purchased Qty');
        $response->assertSee('Remaining Stock');
        $response->assertSee('Quantity Item');
        $response->assertSee('data-purchased-qty="10"', false);
        $response->assertSee('data-ending-stock-qty="8"', false);
        $response->assertDontSee('data-purchased-qty="15"', false);
        $response->assertDontSee('data-ending-stock-qty="13"', false);
    }

    public function test_sales_report_groups_a_barcode_sales_by_customer(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $product = Stationery::query()->create([
            'code' => 'CUSTOMER-BARCODE',
            'name' => 'Customer Breakdown Item',
            'purchase_price' => 5,
            'sale_price' => 10,
            'quantity' => 5,
        ]);
        $firstCustomer = Customer::query()->create(['name' => 'First Barcode Customer']);
        $secondCustomer = Customer::query()->create(['name' => 'Second Barcode Customer']);

        foreach ([[$firstCustomer, 3], [$secondCustomer, 2]] as [$customer, $quantity]) {
            $invoice = Invoice::query()->create([
                'invoice_type' => 'sale',
                'customer_id' => $customer->id,
                'payment_type' => 'cash',
                'currency' => 'USD',
                'exchange_rate' => 1,
                'discount' => 0,
                'paid' => $quantity * 10,
                'total' => $quantity * 10,
                'remaining' => 0,
                'date' => '2026-04-13 10:00:00',
                'user_id' => $admin->id,
            ]);
            $item = InvoiceItem::query()->create([
                'invoice_id' => $invoice->id,
                'item_type' => 'stationery',
                'item_id' => $product->id,
                'quantity' => $quantity,
                'sale_price' => 10,
                'purchase_price' => 5,
                'subtotal' => $quantity * 10,
            ]);
            SaleAllocation::query()->create([
                'invoice_id' => $invoice->id,
                'invoice_item_id' => $item->id,
                'item_type' => 'stationery',
                'item_id' => $product->id,
                'quantity' => $quantity,
                'sale_unit_price' => 10,
                'purchase_unit_cost' => 5,
                'profit_amount' => $quantity * 5,
                'allocation_date' => '2026-04-13 10:00:00',
            ]);
        }

        $response = $this->actingAs($admin)->get(route('reports.sales', ['barcode' => 'CUSTOMER-BARCODE']));

        $response->assertOk();
        $response->assertSee('Barcode Sales by Customer');
        $response->assertSee('First Barcode Customer');
        $response->assertSee('Second Barcode Customer');
        $response->assertSee('$30.000', false);
        $response->assertSee('$20.000', false);
        $response->assertSee('$50.000', false);
        $response->assertSee('$25.000', false);
    }

    public function test_sales_report_print_can_hide_product_tracking(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $defaultResponse = $this->actingAs($admin)->get(route('reports.sales.print'));

        $defaultResponse->assertOk();
        $defaultResponse->assertSee('Product Tracking');

        $hiddenResponse = $this->actingAs($admin)->get(route('reports.sales.print', [
            'show_product_tracking' => 0,
        ]));

        $hiddenResponse->assertOk();
        $hiddenResponse->assertSee('Product Tracking: Hidden');
        $hiddenResponse->assertDontSee('<h3>Product Tracking</h3>', false);
    }
}
