<?php

namespace Tests\Feature\Reports;

use App\Models\Book;
use App\Models\BookSubcategory;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\StationerySubcategory;
use App\Models\Supplier;
use App\Models\SaleAllocation;
use App\Models\User;
use App\Services\BarcodeReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StockReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_filter_preserves_actual_stock_and_negative_quantities(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $supplier = Supplier::query()->create(['name' => 'Negative Stock Supplier']);
        $other = Supplier::query()->create(['name' => 'Other Supplier']);

        foreach (['books' => 'title', 'stationeries' => 'name'] as $table => $nameColumn) {
            foreach ([-3, 0, 5] as $quantity) {
                DB::table($table)->insert([
                    'code' => $table . '-' . $quantity,
                    $nameColumn => $table . ' stock ' . $quantity,
                    'supplier_id' => $supplier->id,
                    'quantity' => $quantity, 'sold_quantity' => 0,
                    'purchase_price' => 1, 'sale_price' => 2,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            DB::table($table)->insert([
                'code' => $table . '-other', $nameColumn => 'Excluded item',
                'supplier_id' => $other->id, 'quantity' => -9, 'sold_quantity' => 0,
                'purchase_price' => 1, 'sale_price' => 2,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        foreach (['reports.stocks', 'reports.stocks.print'] as $route) {
            foreach ([['supplier_id' => $supplier->id], ['supplier_name' => 'Negative Stock']] as $supplierFilter) {
                foreach ([
                    '' => [-3, -3, 0, 0, 5, 5],
                    'negative_stock' => [-3, -3],
                    'out_of_stock' => [-3, -3, 0, 0],
                    'in_stock' => [5, 5],
                ] as $status => $expected) {
                    $response = $this->actingAs($admin)->get(route($route, $supplierFilter + ['stock_status' => $status]));
                    $response->assertOk()->assertDontSee('Excluded item');
                    $actual = $response->viewData('allProducts')->pluck('remaining_stock')->sort()->values()->all();
                    $this->assertSame($expected, $actual);
                    $this->assertSame(array_sum($expected), $response->viewData('totals')['stock']);
                }
            }
        }
    }

    public function test_supplier_name_filters_stock_report_and_print(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $supplier = Supplier::query()->create(['name' => 'Cedar Supplies']);
        $other = Supplier::query()->create(['name' => 'Other Supplies']);
        foreach ([$supplier, $other] as $index => $owner) {
            DB::table('books')->insert([
                'code' => 'SUP-' . $index, 'title' => 'Supplier Book ' . $index,
                'supplier_id' => $owner->id, 'purchase_price' => 2, 'sale_price' => 4,
                'quantity' => 3, 'sold_quantity' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('stationeries')->insert([
                'code' => 'PEN-' . $index, 'name' => 'Supplier Pen ' . $index,
                'supplier_id' => $owner->id, 'purchase_price' => 1, 'sale_price' => 2,
                'quantity' => 3, 'sold_quantity' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        foreach (['reports.stocks', 'reports.stocks.print'] as $route) {
            $response = $this->actingAs($admin)->get(route($route, ['supplier_name' => 'Cedar']));
            $response->assertOk()->assertSee('Supplier Book 0')->assertSee('Supplier Pen 0')
                ->assertDontSee('Supplier Book 1')->assertDontSee('Supplier Pen 1');
            $this->assertSame(6, $response->viewData('totals')['stock']);
            $empty = $this->get(route($route, ['supplier_name' => 'No matching supplier']));
            $empty->assertOk();
            $this->assertCount(0, $empty->viewData('allProducts'));
        }
    }

    public function test_stock_report_shows_purchased_sold_and_remaining_values(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Stock Supplier',
        ]);

        $customer = Customer::query()->create([
            'name' => 'Stock Customer',
        ]);

        $bookId = DB::table('books')->insertGetId([
            'code' => 'BK-900',
            'title' => 'Stock Book',
            'purchase_price' => 5,
            'sale_price' => 8,
            'quantity' => 7,
            'sold_quantity' => 0,
            'supplier_id' => $supplier->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $book = Book::query()->findOrFail($bookId);

        $purchase = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 0,
            'total' => 50,
            'remaining' => 50,
            'date' => '2026-04-13 09:00:00',
            'user_id' => $admin->id,
        ]);

        $sale = Invoice::query()->create([
            'invoice_type' => 'sale',
            'customer_id' => $customer->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 24,
            'total' => 24,
            'remaining' => 0,
            'date' => '2026-04-13 10:00:00',
            'user_id' => $admin->id,
        ]);

        InvoiceItem::query()->create([
            'invoice_id' => $purchase->id,
            'item_type' => 'book',
            'item_id' => $book->id,
            'quantity' => 10,
            'purchase_price' => 5,
            'sale_price' => 8,
        ]);

        InvoiceItem::query()->create([
            'invoice_id' => $sale->id,
            'item_type' => 'book',
            'item_id' => $book->id,
            'quantity' => 3,
            'purchase_price' => 5,
            'sale_price' => 8,
        ]);

        $response = $this->actingAs($admin)->get(route('reports.stocks'));


        $response->assertOk();
        $response->assertSee('Stock Book');
        $response->assertSee('$50.00', false);
        $response->assertSee('$24.00', false);
        $response->assertSee('7', false);
        $response->assertSee('Remaining Cost');
        $response->assertSee('$35.000', false);

        $printResponse = $this->actingAs($admin)->get(route('reports.stocks.print'));

        $printResponse->assertOk();
        $printResponse->assertSee('Remaining Cost');
        $printResponse->assertSee('$35.000', false);
    }

    public function test_stock_report_supports_multiple_categories_subcategories_and_out_of_stock_filter(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $bookCategory = BookSubcategory::query()->create(['name' => 'Selected Books']);
        $stationeryCategory = StationerySubcategory::query()->create(['name' => 'Selected Stationery']);

        DB::table('books')->insert([
            ['code' => 'OUT-BOOK', 'title' => 'Out Book', 'purchase_price' => 2, 'sale_price' => 4, 'quantity' => 0, 'sold_quantity' => 0, 'book_subcategory_id' => $bookCategory->id, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'IN-BOOK', 'title' => 'In Stock Book', 'purchase_price' => 2, 'sale_price' => 4, 'quantity' => 3, 'sold_quantity' => 0, 'book_subcategory_id' => $bookCategory->id, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('stationeries')->insert([
            'code' => 'OUT-PEN', 'name' => 'Negative Stock Pen', 'purchase_price' => 1, 'sale_price' => 2, 'quantity' => -2, 'sold_quantity' => 0, 'stationery_subcategory_id' => $stationeryCategory->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('reports.stocks', [
            'types' => ['book', 'stationery'],
            'subcategory_keys' => ['book:' . $bookCategory->id, 'stationery:' . $stationeryCategory->id],
            'stock_status' => 'out_of_stock',
        ]));

        $response->assertOk();
        $response->assertSee('Out Book');
        $response->assertSee('Negative Stock Pen');
        $response->assertDontSee('In Stock Book');

        $minusOnlyResponse = $this->actingAs($admin)->get(route('reports.stocks', [
            'types' => ['book', 'stationery'],
            'subcategory_keys' => ['book:' . $bookCategory->id, 'stationery:' . $stationeryCategory->id],
            'stock_status' => 'negative_stock',
        ]));

        $minusOnlyResponse->assertOk();
        $minusOnlyResponse->assertSee('Negative Stock Pen');
        $minusOnlyResponse->assertDontSee('Out Book');
        $minusOnlyResponse->assertDontSee('In Stock Book');
    }

    public function test_stock_report_uses_base_units_and_invoice_level_discount(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = Customer::query()->create(['name' => 'Unit Customer']);
        $book = Book::query()->create([
            'code' => 'UNIT-REPORT',
            'title' => 'Unit Report Book',
            'purchase_price' => 5,
            'sale_price' => 10,
            'quantity' => 20,
            'sold_quantity' => 24,
        ]);
        $sale = Invoice::query()->create([
            'invoice_type' => 'sale',
            'customer_id' => $customer->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 60,
            'paid' => 180,
            'total' => 180,
            'remaining' => 0,
            'date' => '2026-04-13 10:00:00',
            'user_id' => $admin->id,
        ]);
        InvoiceItem::query()->create([
            'invoice_id' => $sale->id,
            'item_type' => 'book',
            'item_id' => $book->id,
            'quantity' => 2,
            'unit_name' => 'Dozen',
            'unit_multiplier' => 12,
            'base_quantity' => 24,
            'purchase_price' => 60,
            'sale_price' => 120,
            'price' => 120,
            'subtotal' => 240,
        ]);

        $response = $this->actingAs($admin)->get(route('reports.stocks', ['codes' => 'UNIT-REPORT']));


        $response->assertOk();
        $row = $response->viewData('allProducts')->first();
        $this->assertSame(24, $row['sales']);
        $this->assertSame(180.0, round($row['total_sales_amount'], 3));
    }

    public function test_stock_and_barcode_reports_apply_line_and_invoice_discounts_together(): void
    {
        $admin = User::query()->create(['name' => 'Discount Report Admin', 'email' => 'discount-report@example.com', 'password' => bcrypt('password'), 'role' => User::ROLE_ADMIN]);
        $customer = Customer::query()->create(['name' => 'Discount Report Customer']);
        $supplier = Supplier::query()->create(['name' => 'Discount Report Supplier']);
        $discounted = Book::query()->create([
            'code' => 'DISCOUNT-STOCK-1', 'title' => 'Discounted Stock Book',
            'purchase_price' => 20, 'sale_price' => 100, 'quantity' => 0,
        ]);
        $fullPrice = Book::query()->create([
            'code' => 'DISCOUNT-STOCK-2', 'title' => 'Full Price Stock Book',
            'purchase_price' => 20, 'sale_price' => 100, 'quantity' => 0,
        ]);
        $invoice = Invoice::query()->create([
            'invoice_type' => 'sale', 'customer_id' => $customer->id,
            'total' => 135, 'paid' => 135, 'remaining' => 0,
            'payment_type' => 'cash', 'date' => now(), 'user_id' => $admin->id,
        ]);
        $discountedLine = InvoiceItem::query()->create([
            'invoice_id' => $invoice->id, 'item_type' => 'book', 'item_id' => $discounted->id,
            'quantity' => 1, 'unit_multiplier' => 1, 'base_quantity' => 1,
            'sale_price' => 100, 'purchase_price' => 20, 'discount' => 50, 'subtotal' => 50,
        ]);
        InvoiceItem::query()->create([
            'invoice_id' => $invoice->id, 'item_type' => 'book', 'item_id' => $fullPrice->id,
            'quantity' => 1, 'unit_multiplier' => 1, 'base_quantity' => 1,
            'sale_price' => 100, 'purchase_price' => 20, 'discount' => 0, 'subtotal' => 100,
        ]);
        SaleAllocation::query()->create([
            'invoice_id' => $invoice->id, 'invoice_item_id' => $discountedLine->id,
            'supplier_id' => $supplier->id, 'item_type' => 'book', 'item_id' => $discounted->id,
            'quantity' => 1, 'sale_unit_price' => 100, 'purchase_unit_cost' => 20,
            'profit_amount' => 80, 'allocation_date' => $invoice->date,
        ]);

        $response = $this->actingAs($admin)->get(route('reports.stocks', ['codes' => 'DISCOUNT-STOCK-1,DISCOUNT-STOCK-2']));
        $rows = $response->viewData('allProducts')->keyBy('code');

        $this->assertSame(45.0, round($rows['DISCOUNT-STOCK-1']['total_sales_amount'], 3));
        $this->assertSame(90.0, round($rows['DISCOUNT-STOCK-2']['total_sales_amount'], 3));

        $calculation = app(BarcodeReportService::class)->calculate('DISCOUNT-STOCK-1');
        $this->assertSame(45.0, round($calculation['totals']['sales_amount'], 3));
    }

    public function test_purchase_returns_are_shown_and_subtracted_from_stock_report_totals(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $supplier = Supplier::query()->create(['name' => 'Returns Supplier']);
        $book = Book::query()->create([
            'code' => '9786144351901',
            'title' => 'Returned Stock Book',
            'supplier_id' => $supplier->id,
            'purchase_price' => 13.6,
            'sale_price' => 17,
            'quantity' => 8,
            'sold_quantity' => 75,
        ]);

        foreach ([
            ['type' => 'purchase', 'quantity' => 90, 'total' => 1224, 'date' => '2026-10-14 10:00:00'],
            ['type' => 'purchase_return', 'quantity' => 7, 'total' => 95.2, 'date' => '2026-10-15 10:00:00'],
        ] as $movement) {
            $invoice = Invoice::query()->create([
                'invoice_type' => $movement['type'],
                'supplier_id' => $supplier->id,
                'payment_type' => 'cash',
                'currency' => 'USD',
                'exchange_rate' => 1,
                'discount' => 0,
                'paid' => 0,
                'total' => $movement['total'],
                'remaining' => $movement['total'],
                'date' => $movement['date'],
                'user_id' => $admin->id,
            ]);
            InvoiceItem::query()->create([
                'invoice_id' => $invoice->id,
                'item_type' => 'book',
                'item_id' => $book->id,
                'quantity' => $movement['quantity'],
                'unit_multiplier' => 1,
                'base_quantity' => $movement['quantity'],
                'purchase_price' => 13.6,
                'sale_price' => 17,
                'subtotal' => $movement['total'],
            ]);
        }

        $response = $this->actingAs($admin)->get(route('reports.stocks', ['codes' => '9786144351901']));

        $response->assertOk();
        $row = $response->viewData('allProducts')->first();
        $this->assertSame(90, $row['quantity']);
        $this->assertSame(7, $row['returned_quantity']);
        $this->assertSame(83, $row['net_quantity']);
        $this->assertSame(8, $row['remaining_stock']);
        $this->assertSame(1128.8, round($row['total_purchase'], 3));
        $this->assertSame(108.8, round($row['remaining_amount'], 3));
    }

    public function test_barcode_calculation_groups_purchase_movements_by_supplier(): void
    {
        $firstSupplier = Supplier::query()->create(['name' => 'First Barcode Supplier']);
        $secondSupplier = Supplier::query()->create(['name' => 'Second Barcode Supplier']);
        $book = Book::query()->create([
            'code' => 'BARCODE-CALC-1', 'title' => 'Barcode Calculation Book',
            'quantity' => 12, 'purchase_price' => 5, 'sale_price' => 8,
        ]);

        foreach ([
            [$firstSupplier, 'purchase', 10, 50],
            [$firstSupplier, 'purchase_return', 2, 10],
            [$secondSupplier, 'purchase', 4, 20],
        ] as [$supplier, $type, $quantity, $total]) {
            $invoice = Invoice::query()->create([
                'invoice_type' => $type, 'supplier_id' => $supplier->id,
                'payment_type' => 'cash', 'currency' => 'USD', 'exchange_rate' => 1,
                'discount' => 0, 'paid' => 0, 'total' => $total, 'remaining' => $total,
                'date' => '2026-10-15 10:00:00',
            ]);
            InvoiceItem::query()->create([
                'invoice_id' => $invoice->id, 'item_type' => 'book', 'item_id' => $book->id,
                'quantity' => $quantity, 'base_quantity' => $quantity, 'unit_multiplier' => 1,
                'purchase_price' => 5, 'sale_price' => 8, 'subtotal' => $total,
            ]);
        }

        $calculation = app(BarcodeReportService::class)->calculate('BARCODE-CALC-1');

        $this->assertFalse($calculation['not_found']);
        $this->assertSame(14, $calculation['totals']['purchased_quantity']);
        $this->assertSame(2, $calculation['totals']['returned_quantity']);
        $this->assertSame(12, $calculation['totals']['net_purchased_quantity']);
        $this->assertSame(2, $calculation['suppliers']->count());
        $this->assertSame(8, $calculation['suppliers']->firstWhere('supplier', 'First Barcode Supplier')->net_purchased_quantity);
    }
}
