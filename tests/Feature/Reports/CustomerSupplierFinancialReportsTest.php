<?php

namespace Tests\Feature\Reports;

use App\Models\CashboxTransaction;
use App\Models\Customer;
use App\Models\CustomerBalanceAdjustment;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PurchaseBatch;
use App\Models\SaleAllocation;
use App\Models\Stationery;
use App\Models\Supplier;
use App\Models\SupplierDiscountAdjustment;
use App\Models\SupplierDiscountAdjustmentImpact;
use App\Models\SupplierDiscountAdjustmentLine;
use App\Models\User;
use App\Models\StationerySubcategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerSupplierFinancialReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_statements_carry_opening_balances_through_filtered_and_empty_periods(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin);

        foreach (['customers' => Customer::class, 'suppliers' => Supplier::class] as $route => $model) {
            $account = $model::query()->create(['name' => 'Statement Account']);
            foreach ([['2026-04-01', 100], ['2026-04-10', 25]] as [$date, $amount]) {
                $account->balanceAdjustments()->create([
                    'user_id' => $admin->id, 'entry_type' => 'manual_debit',
                    'direction' => 'debit', 'amount' => $amount, 'date' => $date,
                    'description' => 'Statement entry',
                ]);
            }

            foreach ([['2026-04-10', 100, 1], ['2026-04-11', 125, 0]] as [$from, $opening, $count]) {
                $response = $this->get(route($route.'.print', [
                    $account->id, 'from' => $from, 'to' => '2026-04-15',
                    'sections_selected' => 1, 'sections' => ['balance_activity'],
                ]))->assertOk();

                $response->assertViewHas('statementOpeningBalance', $opening)
                    ->assertSee('Account Statement')->assertSee('Opening Balance')
                    ->assertSee('Totals / Closing Balance')->assertSee('125.000')
                    ->assertSee('<th scope="col">Type</th>', false)
                    ->assertDontSee('<h3>Summary</h3>', false);
                $this->assertCount($count, $response->viewData('balanceFlow'));
            }
        }
    }

    public function test_customer_print_balance_matches_overview_when_customer_has_expenses(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = Customer::query()->create(['name' => 'Print Balance Customer']);
        $customer->balanceAdjustments()->create([
            'user_id' => $admin->id, 'entry_type' => 'external_sale',
            'direction' => 'debit', 'amount' => 100, 'date' => '2026-04-13',
            'description' => 'External sale',
        ]);
        foreach (['income' => 30, 'expense' => 12] as $type => $amount) {
            CashboxTransaction::query()->create([
                'customer_id' => $customer->id, 'type' => $type,
                'amount' => $amount, 'amount_usd' => $amount, 'currency' => 'USD',
                'description' => 'Customer cash movement', 'date' => '2026-04-13',
            ]);
        }

        $this->actingAs($admin);
        foreach ([[], ['from' => '2026-04-13', 'to' => '2026-04-13']] as $dates) {
            $overview = $this->get(route('customers.show', ['customer' => $customer->id] + $dates))->assertOk();
            $statement = $this->get(route('customers.print', ['customer' => $customer->id] + $dates))->assertOk();
            $filters = ['customer_id' => $customer->id, 'from_date' => $dates['from'] ?? null, 'to_date' => $dates['to'] ?? null];
            $report = $this->get(route('reports.customers', $filters))->assertOk();
            $print = $this->get(route('reports.customers.print', $filters))->assertOk();

            $this->assertEquals(70, $overview->viewData('summary')['balance']);
            $this->assertEquals(70, $statement->viewData('summary')['balance']);
            $this->assertEquals(70, $report->viewData('totalBalance'));
            $this->assertEquals(70, $print->viewData('customerSales')->first()->outstanding);
        }
    }

    public function test_supplier_print_balance_matches_overview_with_manual_entries_and_date_filters(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $supplier = Supplier::query()->create(['name' => 'Print Balance Supplier']);
        foreach ([['debit', 100, '2026-04-13'], ['credit', 25, '2026-04-13'], ['debit', 50, '2026-04-20']] as [$direction, $amount, $date]) {
            $supplier->balanceAdjustments()->create([
                'user_id' => $admin->id, 'entry_type' => 'manual_'.$direction,
                'direction' => $direction, 'amount' => $amount, 'date' => $date,
                'description' => 'Manual balance entry',
            ]);
        }
        CashboxTransaction::query()->create([
            'supplier_id' => $supplier->id, 'type' => 'expense',
            'amount' => 10, 'amount_usd' => 10, 'currency' => 'USD',
            'description' => 'Supplier payment', 'date' => '2026-04-13',
        ]);

        $this->actingAs($admin);
        foreach ([[[], 115], [['from' => '2026-04-13', 'to' => '2026-04-13'], 65]] as [$dates, $expected]) {
            $overview = $this->get(route('suppliers.show', ['supplier' => $supplier->id] + $dates))->assertOk();
            $statement = $this->get(route('suppliers.print', ['supplier' => $supplier->id] + $dates))->assertOk();
            $report = $this->get(route('reports.suppliers', ['supplier_id' => $supplier->id] + $dates))->assertOk();
            $print = $this->get(route('reports.suppliers.print', ['supplier_id' => $supplier->id] + $dates))->assertOk();

            $report->assertDontSee('FIFO');
            $print->assertDontSee('FIFO');

            $this->assertEquals($expected, $overview->viewData('summary')['balance']);
            $this->assertEquals($expected, $statement->viewData('summary')['balance']);
            $this->assertEquals($expected, $report->viewData('supplierBalances')->first()->balance);
            $this->assertEquals($expected, $print->viewData('supplierBalances')->first()->balance);
        }
    }

    public function test_subcategory_filter_keeps_outstanding_at_supplier_scope_on_screen_and_print(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $supplier = Supplier::query()->create(['name' => 'Filtered Balance Supplier']);
        $selected = StationerySubcategory::query()->create(['name' => 'Selected Category']);
        $other = StationerySubcategory::query()->create(['name' => 'Other Category']);

        foreach ([$selected, $other] as $index => $category) {
            $product = Stationery::query()->create([
                'name' => $category->name, 'code' => 'BALANCE-'.$index,
                'stationery_subcategory_id' => $category->id,
                'quantity' => 1, 'sale_price' => 100, 'purchase_price' => 100,
            ]);
            $invoice = Invoice::query()->create([
                'invoice_type' => 'purchase', 'supplier_id' => $supplier->id,
                'payment_type' => 'cash', 'currency' => 'USD', 'exchange_rate' => 1,
                'discount' => 0, 'paid' => 0, 'total' => 100, 'remaining' => 100,
                'date' => '2026-04-12 10:00:00', 'user_id' => $admin->id,
            ]);
            $invoice->items()->create([
                'item_type' => 'stationery', 'item_id' => $product->id,
                'quantity' => 1, 'sale_price' => 100, 'purchase_price' => 100,
                'subtotal' => 100,
            ]);
        }

        CashboxTransaction::query()->create([
            'supplier_id' => $supplier->id, 'type' => 'expense',
            'amount' => 150, 'amount_usd' => 150, 'currency' => 'USD',
            'date' => '2026-04-12 12:00:00', 'description' => 'Supplier payment',
        ]);

        foreach (['reports.suppliers', 'reports.suppliers.print'] as $route) {
            foreach ([[], [$selected->id], [$other->id], [$selected->id, $other->id]] as $categories) {
                $response = $this->actingAs($admin)->get(route($route, [
                    'supplier_ids' => [$supplier->id],
                    'stationery_subcategory_ids' => $categories,
                    'from' => '2026-04-12', 'to' => '2026-04-12',
                ]));
                $response->assertOk();
                $summary = $response->viewData('summary');
                $this->assertEquals(50, $summary['total_balance']);
                $this->assertEquals(count($categories) === 1 ? 100 : 200, $summary['total_purchases']);
                $response->assertSee('Covers all subcategories');
            }
        }
    }

    public function test_fully_paid_purchase_invoice_is_visible_in_supplier_balance_activity(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $supplier = Supplier::query()->create(['name' => 'Al Charek']);

        $invoice = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 75,
            'total' => 75,
            'remaining' => 0,
            'date' => '2026-08-19 10:00:00',
            'user_id' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('suppliers.show', $supplier));

        $response->assertOk();
        $response->assertSee('Invoice #' . $invoice->id);
        $response->assertSee('Purchase Invoice');
        $response->assertSee('Invoice Payment');

        $flow = $response->viewData('balanceFlow');
        $this->assertCount(2, $flow);
        $this->assertSame(0.0, round((float) $flow->first()['balance_after'], 3));
    }

    public function test_customer_report_includes_direct_cash_and_returns_in_balances(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $customer = Customer::query()->create([
            'name' => 'Report Customer',
            'email' => 'customer-report@example.com',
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
            'remaining' => 20,
            'date' => '2026-04-13 11:00:00',
            'user_id' => $admin->id,
        ]);

        CashboxTransaction::query()->create([
            'type' => 'income',
            'amount' => 15,
            'currency' => 'USD',
            'amount_usd' => 15,
            'description' => 'Direct payment',
            'date' => '2026-04-13 12:00:00',
            'customer_id' => $customer->id,
        ]);

        $response = $this->actingAs($admin)->get(route('reports.customers'));

        $response->assertOk();
        $response->assertSee('Report Customer');
        $response->assertSee('80.00', false);
        $response->assertSee('55.00', false);
        $response->assertSee('25.00', false);
    }

    public function test_customer_report_and_print_include_balance_adjustments_and_date_filters(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = Customer::query()->create(['name' => 'Adjusted Customer']);
        Invoice::query()->create([
            'invoice_type' => 'sale', 'customer_id' => $customer->id,
            'payment_type' => 'on_account', 'currency' => 'USD', 'exchange_rate' => 1,
            'discount' => 0, 'paid' => 0, 'total' => 100, 'remaining' => 100,
            'date' => '2026-04-13 10:00:00', 'user_id' => $admin->id,
        ]);
        Invoice::query()->create([
            'invoice_type' => 'sale', 'customer_id' => $customer->id,
            'payment_type' => 'on_account', 'currency' => 'USD', 'exchange_rate' => 1,
            'discount' => 0, 'paid' => 0, 'total' => 500, 'remaining' => 500,
            'date' => '2026-04-20 10:00:00', 'user_id' => $admin->id,
        ]);
        CustomerBalanceAdjustment::query()->create([
            'customer_id' => $customer->id, 'user_id' => $admin->id,
            'entry_type' => 'external_sale', 'direction' => 'debit', 'amount' => 25,
            'description' => 'External sale',
            'date' => '2026-04-13',
        ]);

        $parameters = ['from_date' => '2026-04-13', 'to_date' => '2026-04-13'];
        $response = $this->actingAs($admin)->get(route('reports.customers', $parameters));
        $printResponse = $this->actingAs($admin)->get(route('reports.customers.print', $parameters));

        $response->assertOk();
        $this->assertSame(125.0, round((float) $response->viewData('totalBalance'), 3));
        $printResponse->assertOk();
        $this->assertSame(100.0, round((float) $printResponse->viewData('totalSales'), 3));
        $this->assertSame(125.0, round((float) $printResponse->viewData('customerSales')->first()->outstanding, 3));
    }

    public function test_supplier_report_includes_returns_and_direct_supplier_cash(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Report Supplier',
            'email' => 'supplier-report@example.com',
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
            'user_id' => $admin->id,
        ]);

        Invoice::query()->create([
            'invoice_type' => 'purchase_return',
            'supplier_id' => $supplier->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 0,
            'total' => 20,
            'remaining' => 5,
            'date' => '2026-04-13 11:00:00',
            'user_id' => $admin->id,
        ]);

        CashboxTransaction::query()->create([
            'type' => 'expense',
            'amount' => 10,
            'currency' => 'USD',
            'amount_usd' => 10,
            'description' => 'Direct supplier payment',
            'date' => '2026-04-13 12:00:00',
            'supplier_id' => $supplier->id,
        ]);

        $response = $this->actingAs($admin)->get(route('reports.suppliers'));

        $response->assertOk();
        $response->assertSee('Report Supplier');
        $response->assertSee('$80.00', false);
        $response->assertSee('$65.00', false);
    }

    public function test_supplier_overview_income_refund_settles_supplier_credit_back_toward_zero(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Overview Supplier',
        ]);

        Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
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

        SupplierDiscountAdjustment::query()->create([
            'supplier_id' => $supplier->id,
            'user_id' => $admin->id,
            'adjustment_type' => 'discount',
            'reference' => 'CR-OV-REFUND',
            'total_amount' => 15,
            'date' => '2026-04-13 11:00:00',
        ]);

        CashboxTransaction::query()->create([
            'type' => 'income',
            'amount' => 15,
            'currency' => 'USD',
            'amount_usd' => 15,
            'description' => 'Supplier refund',
            'date' => '2026-04-13 12:00:00',
            'supplier_id' => $supplier->id,
        ]);

        $response = $this->actingAs($admin)->get(route('suppliers.show', $supplier));

        $response->assertOk();
        $response->assertSee('Direct Cash Transactions');
        $response->assertSee('Supplier refund');
        $response->assertSee('Income');
        $response->assertSee('-15.00', false);
        $response->assertSee('15.00', false);
        $response->assertSee('0.00', false);
    }

    public function test_financial_report_shows_sales_purchases_and_cash_totals(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $customer = Customer::query()->create(['name' => 'Financial Customer']);
        $supplier = Supplier::query()->create(['name' => 'Financial Supplier']);

        Invoice::query()->create([
            'invoice_type' => 'sale',
            'customer_id' => $customer->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 50,
            'total' => 100,
            'remaining' => 50,
            'date' => '2026-04-13 09:00:00',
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
            'date' => '2026-04-13 10:00:00',
            'user_id' => $admin->id,
        ]);

        Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 30,
            'total' => 80,
            'remaining' => 50,
            'date' => '2026-04-13 11:00:00',
            'user_id' => $admin->id,
        ]);

        Invoice::query()->create([
            'invoice_type' => 'purchase_return',
            'supplier_id' => $supplier->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 0,
            'total' => 30,
            'remaining' => 0,
            'date' => '2026-04-13 12:00:00',
            'user_id' => $admin->id,
        ]);

        CashboxTransaction::query()->create([
            'type' => 'income',
            'amount' => 40,
            'currency' => 'USD',
            'amount_usd' => 40,
            'description' => 'Cash in',
            'date' => '2026-04-13 13:00:00',
        ]);

        CashboxTransaction::query()->create([
            'type' => 'expense',
            'amount' => 15,
            'currency' => 'USD',
            'amount_usd' => 15,
            'description' => 'Cash out',
            'date' => '2026-04-13 14:00:00',
        ]);

        $response = $this->actingAs($admin)->get(route('reports.financial'));

        $response->assertOk();
        $response->assertSee('$80.00', false);
        $response->assertSee('$50.00', false);
        $response->assertSee('$40.00', false);
        $response->assertSee('$15.00', false);
        $response->assertSee('$25.00', false);
    }

    public function test_financial_report_filters_invoice_totals_by_business_date_not_created_at(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $customer = Customer::query()->create(['name' => 'Date Filter Customer']);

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
            'date' => '2026-04-13 09:00:00',
            'user_id' => $admin->id,
            'created_at' => '2026-04-01 09:00:00',
            'updated_at' => '2026-04-01 09:00:00',
        ]);

        InvoiceItem::query()->create([
            'invoice_id' => $invoice->id,
            'item_type' => 'stationery',
            'item_id' => 1,
            'quantity' => 1,
            'sale_price' => 100,
            'purchase_price' => 60,
            'subtotal' => 100,
        ]);

        $response = $this->actingAs($admin)->get(route('reports.financial', [
            'from' => '2026-04-13',
            'to' => '2026-04-13',
        ]));

        $response->assertOk();
        $response->assertSee('$90.00', false);
        $response->assertSee('$10.00', false);
        $response->assertSee('10.0%', false);
    }

    public function test_supplier_report_profit_reflects_discounted_sale_value(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Discount Supplier',
        ]);

        $customer = Customer::query()->create([
            'name' => 'Discount Buyer',
        ]);

        $product = Stationery::query()->create([
            'code' => 'ST-SUP',
            'name' => 'Supplier Profit Item',
            'purchase_price' => 9,
            'sale_price' => 18,
            'quantity' => 1,
            'sold_quantity' => 1,
        ]);

        $purchaseInvoice = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 9,
            'total' => 9,
            'remaining' => 0,
            'date' => '2026-04-12 10:00:00',
            'user_id' => $admin->id,
        ]);

        PurchaseBatch::query()->create([
            'invoice_id' => $purchaseInvoice->id,
            'supplier_id' => $supplier->id,
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'quantity' => 1,
            'remaining_quantity' => 0,
            'unit_cost' => 9,
            'batch_date' => '2026-04-12 10:00:00',
        ]);

        $saleInvoice = Invoice::query()->create([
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

        $saleItem = InvoiceItem::query()->create([
            'invoice_id' => $saleInvoice->id,
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'quantity' => 1,
            'sale_price' => 18,
            'purchase_price' => 9,
            'subtotal' => 18,
        ]);

        SaleAllocation::query()->create([
            'invoice_id' => $saleInvoice->id,
            'invoice_item_id' => $saleItem->id,
            'supplier_id' => $supplier->id,
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'quantity' => 1,
            'sale_unit_price' => 18,
            'purchase_unit_cost' => 9,
            'profit_amount' => 9,
            'allocation_date' => '2026-04-13 10:00:00',
        ]);

        $response = $this->actingAs($admin)->get(route('reports.suppliers'));

        $response->assertOk();
        $response->assertSee('Discount Supplier');
        $response->assertSee('$6.00', false);
    }

    public function test_supplier_report_does_not_show_realized_profit_for_discount_when_nothing_was_sold(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'No Sale Supplier',
        ]);

        $product = Stationery::query()->create([
            'code' => 'ST-NOSALE',
            'name' => 'No Sale Item',
            'purchase_price' => 10,
            'sale_price' => 16,
            'quantity' => 10,
            'sold_quantity' => 0,
        ]);

        $purchaseInvoice = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 0,
            'total' => 100,
            'remaining' => 100,
            'date' => '2026-04-12 10:00:00',
            'user_id' => $admin->id,
        ]);

        $purchaseItem = InvoiceItem::query()->create([
            'invoice_id' => $purchaseInvoice->id,
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'quantity' => 10,
            'sale_price' => 16,
            'purchase_price' => 10,
            'subtotal' => 100,
        ]);

        $batch = PurchaseBatch::query()->create([
            'invoice_id' => $purchaseInvoice->id,
            'invoice_item_id' => $purchaseItem->id,
            'supplier_id' => $supplier->id,
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'quantity' => 10,
            'remaining_quantity' => 10,
            'unit_cost' => 8,
            'batch_date' => '2026-04-12 10:00:00',
        ]);

        $adjustment = SupplierDiscountAdjustment::query()->create([
            'supplier_id' => $supplier->id,
            'user_id' => $admin->id,
            'adjustment_type' => 'discount',
            'total_amount' => 20,
            'date' => '2026-04-13 10:00:00',
        ]);

        $adjustmentLine = SupplierDiscountAdjustmentLine::query()->create([
            'supplier_discount_adjustment_id' => $adjustment->id,
            'purchase_invoice_id' => $purchaseInvoice->id,
            'invoice_item_id' => $purchaseItem->id,
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'quantity' => 10,
            'original_unit_cost' => 10,
            'unit_discount_amount' => 2,
            'adjusted_unit_cost' => 8,
            'line_total_discount' => 20,
        ]);

        SupplierDiscountAdjustmentImpact::query()->create([
            'supplier_discount_adjustment_id' => $adjustment->id,
            'supplier_discount_adjustment_line_id' => $adjustmentLine->id,
            'supplier_id' => $supplier->id,
            'purchase_invoice_id' => $purchaseInvoice->id,
            'invoice_item_id' => $purchaseItem->id,
            'purchase_batch_id' => $batch->id,
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'affected_sold_quantity' => 0,
            'affected_remaining_quantity' => 10,
            'unit_cost_delta' => 2,
            'realized_cogs_delta' => 0,
            'inventory_value_delta' => 20,
            'impact_date' => '2026-04-13 10:00:00',
        ]);

        $response = $this->actingAs($admin)->get(route('reports.suppliers'));

        $response->assertOk();
        $response->assertSee('No Sale Supplier');
        $response->assertSee('Stock Impact: $20.00', false);
        $response->assertSee('Sold Correction: $0.00', false);
        $response->assertSee('Realized Profit: $0.00', false);
    }

    public function test_supplier_report_product_avg_cost_does_not_double_count_discount_adjustment_impacts(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Single Adjustment Supplier',
        ]);

        $product = Stationery::query()->create([
            'code' => 'ST-DOUBLE-ADJ',
            'name' => 'Adjusted Once Item',
            'purchase_price' => 8,
            'sale_price' => 16,
            'quantity' => 0,
            'sold_quantity' => 1,
        ]);

        $purchaseInvoice = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 0,
            'total' => 8,
            'remaining' => 8,
            'date' => '2026-05-02 10:00:00',
            'user_id' => $admin->id,
        ]);

        $purchaseItem = InvoiceItem::query()->create([
            'invoice_id' => $purchaseInvoice->id,
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'quantity' => 1,
            'sale_price' => 16,
            'purchase_price' => 8,
            'subtotal' => 8,
        ]);

        $batch = PurchaseBatch::query()->create([
            'invoice_id' => $purchaseInvoice->id,
            'invoice_item_id' => $purchaseItem->id,
            'supplier_id' => $supplier->id,
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'quantity' => 1,
            'remaining_quantity' => 0,
            'unit_cost' => 6.4,
            'batch_date' => '2026-05-02 10:00:00',
        ]);

        $adjustment = SupplierDiscountAdjustment::query()->create([
            'supplier_id' => $supplier->id,
            'user_id' => $admin->id,
            'adjustment_type' => 'discount',
            'total_amount' => 1.6,
            'date' => '2026-05-02 11:00:00',
        ]);

        $adjustmentLine = SupplierDiscountAdjustmentLine::query()->create([
            'supplier_discount_adjustment_id' => $adjustment->id,
            'purchase_invoice_id' => $purchaseInvoice->id,
            'invoice_item_id' => $purchaseItem->id,
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'quantity' => 1,
            'original_unit_cost' => 8,
            'unit_discount_amount' => 1.6,
            'adjusted_unit_cost' => 6.4,
            'line_total_discount' => 1.6,
        ]);

        SupplierDiscountAdjustmentImpact::query()->create([
            'supplier_discount_adjustment_id' => $adjustment->id,
            'supplier_discount_adjustment_line_id' => $adjustmentLine->id,
            'supplier_id' => $supplier->id,
            'purchase_invoice_id' => $purchaseInvoice->id,
            'invoice_item_id' => $purchaseItem->id,
            'purchase_batch_id' => $batch->id,
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'affected_sold_quantity' => 0,
            'affected_remaining_quantity' => 1,
            'unit_cost_delta' => 1.6,
            'realized_cogs_delta' => 0,
            'inventory_value_delta' => 1.6,
            'impact_date' => '2026-05-02 11:00:00',
        ]);

        $saleInvoice = Invoice::query()->create([
            'invoice_type' => 'sale',
            'customer_id' => \App\Models\Customer::query()->create(['name' => 'Report Buyer'])->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 16,
            'total' => 16,
            'remaining' => 0,
            'date' => '2026-05-03 10:00:00',
            'user_id' => $admin->id,
        ]);

        $saleItem = InvoiceItem::query()->create([
            'invoice_id' => $saleInvoice->id,
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'quantity' => 1,
            'sale_price' => 16,
            'purchase_price' => 0,
            'subtotal' => 16,
        ]);

        SaleAllocation::query()->create([
            'invoice_id' => $saleInvoice->id,
            'invoice_item_id' => $saleItem->id,
            'purchase_batch_id' => $batch->id,
            'supplier_id' => $supplier->id,
            'item_type' => 'stationery',
            'item_id' => $product->id,
            'quantity' => 1,
            'sale_unit_price' => 16,
            'purchase_unit_cost' => 6.4,
            'profit_amount' => 9.6,
            'allocation_date' => '2026-05-03 10:00:00',
        ]);

        $response = $this->actingAs($admin)->get(route('reports.suppliers'));

        $response->assertOk();
        $response->assertSee('Adjusted Once Item');
        $response->assertSee('$6.40', false);
        $response->assertDontSee('$4.80', false);
    }

    public function test_purchase_calculations_report_can_filter_by_stationery_subcategory(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Subcategory Filter Supplier',
        ]);

        $bagsSubcategory = StationerySubcategory::query()->create([
            'name' => 'Bags',
        ]);

        $pensSubcategory = StationerySubcategory::query()->create([
            'name' => 'Pens',
        ]);

        $bag = Stationery::query()->create([
            'code' => 'ST-BAG-01',
            'name' => 'Locker Bag',
            'purchase_price' => 18.8,
            'sale_price' => 25,
            'quantity' => 7,
            'sold_quantity' => 0,
            'stationery_subcategory_id' => $bagsSubcategory->id,
        ]);

        $pen = Stationery::query()->create([
            'code' => 'ST-PEN-01',
            'name' => 'School Pen',
            'purchase_price' => 2.5,
            'sale_price' => 4,
            'quantity' => 5,
            'sold_quantity' => 0,
            'stationery_subcategory_id' => $pensSubcategory->id,
        ]);

        $purchaseInvoice = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 0,
            'total' => 144.1,
            'remaining' => 144.1,
            'date' => '2026-04-12 10:00:00',
            'user_id' => $admin->id,
        ]);

        PurchaseBatch::query()->create([
            'invoice_id' => $purchaseInvoice->id,
            'supplier_id' => $supplier->id,
            'item_type' => 'stationery',
            'item_id' => $bag->id,
            'quantity' => 7,
            'remaining_quantity' => 7,
            'unit_cost' => 18.8,
            'batch_date' => '2026-04-12 10:00:00',
        ]);

        PurchaseBatch::query()->create([
            'invoice_id' => $purchaseInvoice->id,
            'supplier_id' => $supplier->id,
            'item_type' => 'stationery',
            'item_id' => $pen->id,
            'quantity' => 5,
            'remaining_quantity' => 5,
            'unit_cost' => 2.5,
            'batch_date' => '2026-04-12 10:00:00',
        ]);

        $response = $this->actingAs($admin)->get(route('reports.purchases.calculations', [
            'stationery_subcategory_id' => $bagsSubcategory->id,
        ]));

        $response->assertOk();
        $response->assertSee('Locker Bag');
        $response->assertDontSee('School Pen');
        $response->assertSee('$131.60', false);
        $this->assertEquals(144.1, $response->viewData('summary')['total_balance']);
        $response->assertSee('Supplier balance (all subcategories)');
    }

    public function test_supplier_show_balance_includes_supplier_discount_adjustments(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Adjusted Overview Supplier',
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
            'user_id' => $admin->id,
        ]);

        SupplierDiscountAdjustment::query()->create([
            'supplier_id' => $supplier->id,
            'user_id' => $admin->id,
            'adjustment_type' => 'discount',
            'reference' => 'CR-OV-01',
            'total_amount' => 15,
            'date' => '2026-04-13 12:00:00',
        ]);

        $response = $this->actingAs($admin)->get(route('suppliers.show', $supplier));

        $response->assertOk();
        $response->assertSee('Supplier Rebates');
        $response->assertSee('15.00', false);
        $response->assertSee('65.00', false);
    }

    public function test_supplier_show_filtered_balance_stays_consistent_with_cashbox_and_adjustments(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Reliable Supplier',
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
            'created_at' => '2026-04-13 10:00:00',
            'updated_at' => '2026-04-13 10:00:00',
            'user_id' => $admin->id,
        ]);

        SupplierDiscountAdjustment::query()->create([
            'supplier_id' => $supplier->id,
            'user_id' => $admin->id,
            'adjustment_type' => 'discount',
            'reference' => 'CR-REL-01',
            'total_amount' => 15,
            'date' => '2026-04-13 12:00:00',
        ]);

        CashboxTransaction::query()->create([
            'type' => 'expense',
            'amount' => 10,
            'currency' => 'USD',
            'amount_usd' => 10,
            'description' => 'Supplier payment',
            'date' => '2026-04-13 13:00:00',
            'supplier_id' => $supplier->id,
        ]);

        CashboxTransaction::query()->create([
            'type' => 'income',
            'amount' => 5,
            'currency' => 'USD',
            'amount_usd' => 5,
            'description' => 'Supplier refund',
            'date' => '2026-04-13 14:00:00',
            'supplier_id' => $supplier->id,
        ]);

        SupplierDiscountAdjustment::query()->create([
            'supplier_id' => $supplier->id,
            'user_id' => $admin->id,
            'adjustment_type' => 'discount',
            'reference' => 'CR-REL-OLD',
            'total_amount' => 99,
            'date' => '2026-04-10 12:00:00',
        ]);

        $response = $this->actingAs($admin)->get(route('suppliers.show', [
            'supplier' => $supplier->id,
            'from' => '2026-04-13',
            'to' => '2026-04-13',
        ]));

        $response->assertOk();
        $response->assertSee('Supplier Rebates');
        $response->assertSee('15.00', false);
        $response->assertSee('Remaining In Period');
        $response->assertSee('60.00', false);
        $response->assertSee('Supplier payment');
        $response->assertSee('Supplier refund');
    }

    public function test_supplier_report_income_refund_settles_discount_credit_back_to_zero(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Refunded Discount Supplier',
        ]);

        Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 100,
            'total' => 100,
            'remaining' => 0,
            'date' => '2026-04-13 10:00:00',
            'created_at' => '2026-04-01 10:00:00',
            'updated_at' => '2026-04-01 10:00:00',
            'user_id' => $admin->id,
        ]);

        SupplierDiscountAdjustment::query()->create([
            'supplier_id' => $supplier->id,
            'user_id' => $admin->id,
            'adjustment_type' => 'discount',
            'reference' => 'CR-RPT-01',
            'total_amount' => 443,
            'date' => '2026-04-13 12:00:00',
        ]);

        CashboxTransaction::query()->create([
            'type' => 'income',
            'amount' => 443,
            'currency' => 'USD',
            'amount_usd' => 443,
            'description' => 'Discount refund',
            'date' => '2026-04-13 13:00:00',
            'supplier_id' => $supplier->id,
        ]);

        $response = $this->actingAs($admin)->get(route('reports.suppliers', [
            'supplier_id' => $supplier->id,
            'from' => '2026-04-13',
            'to' => '2026-04-13',
        ]));

        $response->assertOk();
        $response->assertSee('Refunded Discount Supplier');
        $response->assertSee('Purchases: $100.00', false);
        $response->assertSee('Rebates: $443.00', false);
        $response->assertSee('Balance: $0.00', false);
    }
}
