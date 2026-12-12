<?php

namespace Tests\Feature\Invoices;

use App\Models\CashboxTransaction;
use App\Models\Book;
use App\Models\BookSubcategory;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PurchaseBatch;
use App\Models\SaleAllocation;
use App\Models\Stationery;
use App\Models\StationerySubcategory;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryCostingService;
use App\Services\ReceiptPrinterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class PurchaseFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_costing_reverses_selling_units_in_base_units(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $supplier = Supplier::query()->create(['name' => 'Unit Return Supplier']);
        $customer = Customer::query()->create(['name' => 'Unit Return Customer']);
        $item = Stationery::query()->create([
            'code' => 'UNIT-RETURN-COSTING', 'name' => 'Unit Return Costing Item',
            'purchase_price' => 10, 'sale_price' => 120, 'quantity' => 6,
        ]);

        $purchase = Invoice::query()->create([
            'invoice_type' => 'purchase', 'supplier_id' => $supplier->id,
            'total' => 120, 'paid' => 120, 'remaining' => 0,
            'payment_type' => 'cash', 'date' => '2026-01-01 09:00:00', 'user_id' => $admin->id,
        ]);
        $purchase->items()->create([
            'item_type' => 'stationery', 'item_id' => $item->id,
            'quantity' => 12, 'unit_multiplier' => 1, 'base_quantity' => 12,
            'purchase_price' => 10, 'sale_price' => 120, 'subtotal' => 120,
        ]);

        $sale = Invoice::query()->create([
            'invoice_type' => 'sale', 'customer_id' => $customer->id,
            'total' => 120, 'paid' => 120, 'remaining' => 0,
            'payment_type' => 'cash', 'date' => '2026-01-02 09:00:00', 'user_id' => $admin->id,
        ]);
        $sale->items()->create([
            'item_type' => 'stationery', 'item_id' => $item->id,
            'quantity' => 1, 'unit_multiplier' => 6, 'base_quantity' => 6,
            'purchase_price' => 10, 'sale_price' => 120, 'subtotal' => 120,
        ]);

        $return = Invoice::query()->create([
            'invoice_type' => 'sale_return', 'customer_id' => $customer->id,
            'total' => 120, 'paid' => 120, 'remaining' => 0,
            'payment_type' => 'cash', 'date' => '2026-01-03 09:00:00', 'user_id' => $admin->id,
        ]);
        $return->items()->create([
            'item_type' => 'stationery', 'item_id' => $item->id,
            'quantity' => 1, 'unit_multiplier' => 6, 'base_quantity' => 6,
            'purchase_price' => 10, 'sale_price' => 120, 'subtotal' => 120,
        ]);

        app(InventoryCostingService::class)->rebuild();

        $this->assertSame(12, (int) PurchaseBatch::query()->where('invoice_id', $purchase->id)->value('remaining_quantity'));
        $this->assertSame(6, (int) SaleAllocation::query()->where('invoice_id', $sale->id)->sum('quantity'));
        $this->assertSame(-6, (int) SaleAllocation::query()->where('invoice_id', $return->id)->sum('quantity'));
    }

    public function test_purchase_creation_and_edit_keep_piece_sale_price_current(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $supplier = Supplier::query()->create(['name' => 'Price Sync Supplier']);
        Currency::query()->create(['name' => 'USD', 'rate_to_lbp' => 1]);

        foreach (['book' => \App\Models\Book::class, 'stationery' => Stationery::class] as $type => $model) {
            $product = $model::query()->create([
                $type === 'book' ? 'title' : 'name' => 'Price Sync Item',
                'code' => 'PRICE-SYNC-'.$type,
                'sale_price' => 32.9, 'purchase_price' => 26.32,
                'quantity' => 0, 'sold_quantity' => 0,
            ]);
            $piece = \App\Models\ProductUnit::query()->create([
                'item_type' => $type, 'item_id' => $product->id,
                'name' => 'Piece', 'multiplier' => 1,
                'sale_price' => 32.9, 'purchase_price' => 26.32,
                'can_sell' => true, 'can_purchase' => true,
                'is_default_sale' => true, 'is_default_purchase' => true,
            ]);
            $line = [
                'item_type' => $type, 'item_id' => $product->id,
                'quantity' => 5, 'sale_price' => 12, 'purchase_price' => 6.66,
                'unit_name' => 'Piece', 'unit_multiplier' => 1,
            ];
            $this->actingAs($admin)->post(route('invoices.store'), [
                'invoice_type' => 'purchase', 'currency' => 'USD', 'exchange_rate' => 1,
                'paid' => 0, 'discount' => 0, 'supplier_id' => $supplier->id,
                'items' => [$line],
            ])->assertSessionHasNoErrors();
            $this->assertSame(12.0, $piece->fresh()->sale_price);

            $invoice = Invoice::query()->latest('id')->firstOrFail();
            $line['sale_price'] = 8.88;
            $this->put(route('invoices.update', $invoice), [
                'paid' => 0, 'discount' => 0, 'items' => [$line],
            ])->assertSessionHasNoErrors();

            $this->assertSame(8.88, (float) $product->fresh()->sale_price);
            $this->assertSame(8.88, $piece->fresh()->sale_price);
            $this->get(route('invoices.create'))->assertOk()->assertViewHas(
                $type === 'book' ? 'books' : 'stationeries',
                fn ($products) => $products->firstWhere('id', $product->id)->units->firstWhere('name', 'Piece')->sale_price === 8.88
            );
        }
    }

    public function test_admin_invoice_create_page_exposes_missing_item_modal_for_purchase_entry(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        BookSubcategory::query()->create([
            'name' => 'School',
        ]);

        StationerySubcategory::query()->create([
            'name' => 'Office',
        ]);

        $response = $this->actingAs($admin)->get(route('invoices.create'));

        $response->assertOk();
        $response->assertSee('Create Missing Item');
        $response->assertSee('Create Item And Add To Invoice');
        $response->assertSee('id="createItemCode" class="inv-input" placeholder="Scan, type, or leave empty to generate later" data-barcode-input', false);
        $response->assertSee('School');
        $response->assertSee('Office');
    }

    public function test_admin_can_create_purchase_invoice_and_stock_increases(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'School Supplier',
            'email' => 'school-supplier@example.com',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-200',
            'name' => 'Notebook',
            'purchase_price' => 2.00,
            'sale_price' => 3.50,
            'quantity' => 5,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'purchase',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 5.00,
            'discount' => 0,
            'supplier_id' => $supplier->id,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $stationeryId,
                    'quantity' => 3,
                    'sale_price' => 3.50,
                    'purchase_price' => 2.00,
                ],
            ],
        ]);

        $invoice = Invoice::query()->first();

        $this->assertNotNull($invoice);
        $response->assertRedirect(route('invoices.print', $invoice));
        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'payment_type' => 'cash',
            'total' => 6.00,
            'paid' => 5.00,
            'remaining' => 1.00,
        ]);
        $this->assertDatabaseHas('cashbox_transactions', [
            'invoice_id' => $invoice->id,
            'supplier_id' => $supplier->id,
            'type' => 'expense',
            'amount' => 5.00,
        ]);

        $stationery = Stationery::query()->findOrFail($stationeryId);
        $this->assertSame(8, $stationery->quantity);
    }

    public function test_purchase_discount_sets_inventory_cost_to_net_unit_cost(): void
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

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-DISCOUNT-COST',
            'name' => 'Discounted Purchase Item',
            'purchase_price' => 15.00,
            'sale_price' => 30.00,
            'quantity' => 0,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'purchase',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 12.00,
            'discount' => 20,
            'supplier_id' => $supplier->id,
            'items' => [[
                'item_type' => 'stationery',
                'item_id' => $stationeryId,
                'quantity' => 1,
                'sale_price' => 30.00,
                'purchase_price' => 15.00,
            ]],
        ]);

        $invoice = Invoice::query()->firstOrFail();

        $response->assertRedirect(route('invoices.print', $invoice));
        $this->assertSame(12.0, round((float) $invoice->total, 2));
        $this->assertSame(12.0, round((float) Stationery::query()->findOrFail($stationeryId)->purchase_price, 2));

        app(InventoryCostingService::class)->rebuild();

        $batch = PurchaseBatch::query()->where('invoice_id', $invoice->id)->firstOrFail();
        $this->assertSame(12.0, round((float) $batch->unit_cost, 2));
        $this->assertSame(12.0, round((float) Stationery::query()->findOrFail($stationeryId)->purchase_price, 2));
    }

    public function test_purchase_price_uses_weighted_average_net_cost_for_remaining_stock(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Average Supplier',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-AVG-COST',
            'name' => 'Average Cost Item',
            'purchase_price' => 12.00,
            'sale_price' => 24.00,
            'quantity' => 0,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'purchase',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 180.00,
            'discount' => 0,
            'supplier_id' => $supplier->id,
            'items' => [[
                'item_type' => 'stationery',
                'item_id' => $stationeryId,
                'quantity' => 15,
                'sale_price' => 24.00,
                'purchase_price' => 12.00,
            ]],
        ]);

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'purchase',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 96.00,
            'discount' => 20,
            'supplier_id' => $supplier->id,
            'items' => [[
                'item_type' => 'stationery',
                'item_id' => $stationeryId,
                'quantity' => 10,
                'sale_price' => 24.00,
                'purchase_price' => 12.00,
            ]],
        ]);

        app(InventoryCostingService::class)->rebuild();

        $this->assertSame(11.04, round((float) Stationery::query()->findOrFail($stationeryId)->purchase_price, 2));
    }

    public function test_purchase_invoice_can_be_reassigned_to_a_different_supplier_without_duplicating_stock(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $originalSupplier = Supplier::query()->create([
            'name' => 'Original Supplier',
        ]);

        $replacementSupplier = Supplier::query()->create([
            'name' => 'Replacement Supplier',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-REASSIGN-PURCHASE',
            'name' => 'Reassign Purchase Item',
            'purchase_price' => 2.00,
            'sale_price' => 3.50,
            'quantity' => 5,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'purchase',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 5.00,
            'discount' => 0,
            'supplier_id' => $originalSupplier->id,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $stationeryId,
                    'quantity' => 3,
                    'sale_price' => 3.50,
                    'purchase_price' => 2.00,
                ],
            ],
        ]);

        $invoice = Invoice::query()->where('invoice_type', 'purchase')->firstOrFail();

        $response = $this->actingAs($admin)->put(route('invoices.update', $invoice), [
            'supplier_id' => $replacementSupplier->id,
            'discount' => 0,
            'paid' => 5.00,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $stationeryId,
                    'quantity' => 3,
                    'sale_price' => 3.50,
                    'purchase_price' => 2.00,
                ],
            ],
        ]);

        $response->assertRedirect(route('invoices.edit', $invoice));
        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'supplier_id' => $replacementSupplier->id,
            'paid' => 5.00,
            'total' => 6.00,
        ]);
        $this->assertDatabaseHas('cashbox_transactions', [
            'invoice_id' => $invoice->id,
            'supplier_id' => $replacementSupplier->id,
            'customer_id' => null,
            'type' => 'expense',
            'amount' => 5.00,
        ]);
        $this->assertDatabaseMissing('cashbox_transactions', [
            'invoice_id' => $invoice->id,
            'supplier_id' => $originalSupplier->id,
        ]);

        $stationery = Stationery::query()->findOrFail($stationeryId);
        $this->assertSame(8, $stationery->quantity);
    }

    public function test_purchase_report_shows_net_after_purchase_return(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Net Supplier',
            'email' => 'net-supplier@example.com',
        ]);

        Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 8,
            'total' => 10,
            'remaining' => 2,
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
            'paid' => 1,
            'total' => 4,
            'remaining' => 0,
            'date' => '2026-04-13 12:00:00',
            'user_id' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('reports.purchases.calculations'));

        $response->assertOk();
        $response->assertSee('Net Supplier');
        $response->assertSee('$6.00', false);
        $response->assertSee('$0.00', false);
        $response->assertSee('$2.00', false);
    }

    public function test_purchase_calculations_show_returned_net_and_actual_stock_without_waiting_for_batches(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $supplier = Supplier::query()->create(['name' => 'Immediate Report Supplier']);
        $book = Book::query()->create([
            'code' => '9786144351901',
            'title' => 'Immediate Return Book',
            'supplier_id' => $supplier->id,
            'purchase_price' => 13.6,
            'sale_price' => 17,
            'quantity' => 8,
            'sold_quantity' => 75,
        ]);

        foreach ([
            ['type' => 'purchase', 'quantity' => 90, 'total' => 1224],
            ['type' => 'purchase_return', 'quantity' => 7, 'total' => 95.2],
        ] as $index => $movement) {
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
                'date' => '2026-10-15 ' . (10 + $index) . ':00:00',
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

        $response = $this->actingAs($admin)->get(route('reports.purchases.calculations', [
            'supplier_ids' => [$supplier->id],
        ]));

        $response->assertOk();
        $supplierRow = $response->viewData('supplierBalances')->first();
        $product = $supplierRow->products->firstWhere('code', '9786144351901');
        $this->assertNotNull($product);
        $this->assertSame(90, $product->purchased_quantity);
        $this->assertSame(7, $product->returned_quantity);
        $this->assertSame(83, $product->net_purchased_quantity);
        $this->assertSame(8, $product->current_stock);
        $this->assertSame(83, $supplierRow->item_count);
        $this->assertSame(1128.8, round($product->purchase_amount, 3));
    }

    public function test_purchase_return_can_be_assigned_to_a_different_supplier(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplierX = Supplier::query()->create(['name' => 'Supplier X']);
        $supplierY = Supplier::query()->create(['name' => 'Supplier Y']);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $itemId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-201',
            'name' => 'Return Test Item',
            'purchase_price' => 7.00,
            'sale_price' => 10.00,
            'quantity' => 0,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'purchase',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 0,
            'discount' => 0,
            'supplier_id' => $supplierY->id,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $itemId,
                    'quantity' => 10,
                    'sale_price' => 10.00,
                    'purchase_price' => 7.00,
                ],
            ],
        ]);

        $this->assertSame(10, (int) PurchaseBatch::query()->where('supplier_id', $supplierY->id)->sum('remaining_quantity'));

        $response = $this->actingAs($admin)
            ->from(route('invoices.create'))
            ->post(route('invoices.store'), [
                'invoice_type' => 'purchase_return',
                'currency' => 'USD',
                'exchange_rate' => 1,
                'paid' => 0,
                'discount' => 0,
                'supplier_id' => $supplierX->id,
                'items' => [
                    [
                        'item_type' => 'stationery',
                        'item_id' => $itemId,
                        'quantity' => -7,
                        'sale_price' => 10.00,
                        'purchase_price' => 7.00,
                    ],
                ],
            ]);

        $response->assertSessionDoesntHaveErrors();
        $this->assertDatabaseCount('invoices', 2);
        $this->assertDatabaseHas('invoices', [
            'invoice_type' => 'purchase_return',
            'supplier_id' => $supplierX->id,
        ]);
        $this->assertDatabaseHas('stationeries', [
            'id' => $itemId,
            'quantity' => 3,
        ]);
        $this->assertDatabaseHas('invoice_items', [
            'item_id' => $itemId,
            'quantity' => 7,
        ]);
    }

    public function test_purchase_return_can_be_updated_when_it_used_all_remaining_supplier_stock(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $supplier = Supplier::query()->create(['name' => 'Return Supplier']);
        Currency::query()->create(['name' => 'USD', 'rate_to_lbp' => 1]);

        $itemId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-RETURN-EDIT',
            'name' => 'Editable Return Item',
            'purchase_price' => 7.00,
            'sale_price' => 10.00,
            'quantity' => 0,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $line = [[
            'item_type' => 'stationery',
            'item_id' => $itemId,
            'quantity' => 10,
            'sale_price' => 10.00,
            'purchase_price' => 7.00,
        ]];

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'purchase',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 0,
            'discount' => 0,
            'supplier_id' => $supplier->id,
            'items' => $line,
        ]);

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'purchase_return',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 0,
            'discount' => 0,
            'supplier_id' => $supplier->id,
            'items' => $line,
        ]);

        $return = Invoice::query()->where('invoice_type', 'purchase_return')->firstOrFail();
        $this->assertSame(0, (int) PurchaseBatch::query()
            ->where('supplier_id', $supplier->id)
            ->sum('remaining_quantity'));

        $response = $this->actingAs($admin)->put(route('invoices.update', $return), [
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 0,
            'discount' => 0,
            'supplier_id' => $supplier->id,
            'items' => $line,
        ]);

        $response->assertSessionDoesntHaveErrors('items');
        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $return->id,
            'item_id' => $itemId,
            'base_quantity' => 10,
        ]);
    }

    public function test_supplier_print_balance_stays_on_the_correct_supplier_after_another_supplier_return(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $supplierX = Supplier::query()->create(['name' => 'Supplier X']);
        $supplierY = Supplier::query()->create(['name' => 'Supplier Y']);

        $itemA = DB::table('stationeries')->insertGetId([
            'code' => 'ST-202',
            'name' => 'Item A',
            'purchase_price' => 1.00,
            'sale_price' => 2.00,
            'quantity' => 0,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $itemB = DB::table('stationeries')->insertGetId([
            'code' => 'ST-203',
            'name' => 'Item B',
            'purchase_price' => 1.00,
            'sale_price' => 2.00,
            'quantity' => 0,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $itemZ = DB::table('stationeries')->insertGetId([
            'code' => 'ST-204',
            'name' => 'Item Z',
            'purchase_price' => 1.00,
            'sale_price' => 2.00,
            'quantity' => 0,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'purchase',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 0,
            'discount' => 0,
            'supplier_id' => $supplierX->id,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $itemA,
                    'quantity' => 20,
                    'sale_price' => 2.00,
                    'purchase_price' => 1.00,
                ],
            ],
        ]);

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'purchase',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 0,
            'discount' => 0,
            'supplier_id' => $supplierX->id,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $itemB,
                    'quantity' => 20,
                    'sale_price' => 2.00,
                    'purchase_price' => 1.00,
                ],
            ],
        ]);

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'purchase',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 0,
            'discount' => 0,
            'supplier_id' => $supplierY->id,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $itemZ,
                    'quantity' => 7,
                    'sale_price' => 2.00,
                    'purchase_price' => 1.00,
                ],
            ],
        ]);

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'purchase_return',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 0,
            'discount' => 0,
            'supplier_id' => $supplierY->id,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $itemZ,
                    'quantity' => 7,
                    'sale_price' => 2.00,
                    'purchase_price' => 1.00,
                ],
            ],
        ]);

        $secondInvoiceForX = Invoice::query()
            ->where('supplier_id', $supplierX->id)
            ->where('invoice_type', 'purchase')
            ->orderByDesc('id')
            ->firstOrFail();

        $printResponse = $this->actingAs($admin)->get(route('invoices.print', $secondInvoiceForX));
        $reportResponse = $this->actingAs($admin)->get(route('reports.suppliers'));

        $printResponse->assertOk();
        $printResponse->assertSee('Supplier Credit:');
        $printResponse->assertSee('40.00', false);
        $reportResponse->assertOk();
        $reportResponse->assertSee('Supplier X');
        $reportResponse->assertSee('$40.00', false);

        $this->assertSame(40.0, (float) $supplierX->fresh()->credit_balance);
        $this->assertSame(0.0, (float) $supplierY->fresh()->credit_balance);
    }

    public function test_purchase_invoice_can_be_edited_after_partial_stock_usage_when_reduction_stays_within_unused_quantity(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $customer = \App\Models\Customer::query()->create([
            'name' => 'Purchase Edit Customer',
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Editable Purchase Supplier',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $itemId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-EDIT-PURCHASE',
            'name' => 'Editable Purchase Item',
            'purchase_price' => 2.00,
            'sale_price' => 4.00,
            'quantity' => 0,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'purchase',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 10.00,
            'discount' => 0,
            'supplier_id' => $supplier->id,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $itemId,
                    'quantity' => 10,
                    'sale_price' => 4.00,
                    'purchase_price' => 2.00,
                ],
            ],
        ]);

        $purchaseInvoice = Invoice::query()->where('invoice_type', 'purchase')->firstOrFail();

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'sale',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 16.00,
            'discount' => 0,
            'customer_id' => $customer->id,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $itemId,
                    'quantity' => 4,
                    'sale_price' => 4.00,
                    'purchase_price' => 2.00,
                ],
            ],
        ]);

        $response = $this->actingAs($admin)->put(route('invoices.update', $purchaseInvoice), [
            'discount' => 0,
            'paid' => 12.00,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $itemId,
                    'quantity' => 8,
                    'sale_price' => 4.00,
                    'purchase_price' => 3.00,
                ],
            ],
        ]);

        $response->assertRedirect(route('invoices.print', $purchaseInvoice));
        $this->assertDatabaseHas('invoices', [
            'id' => $purchaseInvoice->id,
            'total' => 24.00,
            'paid' => 12.00,
            'remaining' => 12.00,
        ]);
        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $purchaseInvoice->id,
            'item_type' => 'stationery',
            'item_id' => $itemId,
            'quantity' => 8,
            'purchase_price' => 3.00,
        ]);

        $product = DB::table('stationeries')->where('id', $itemId)->first();
        $this->assertSame(4, (int) $product->quantity);
        $this->assertSame(4, (int) $product->sold_quantity);
    }

    public function test_purchase_invoice_edit_is_blocked_when_reduction_exceeds_unused_stock(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $customer = \App\Models\Customer::query()->create([
            'name' => 'Blocked Purchase Edit Customer',
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Blocked Purchase Supplier',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $itemId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-BLOCK-PURCHASE',
            'name' => 'Blocked Purchase Item',
            'purchase_price' => 2.00,
            'sale_price' => 4.00,
            'quantity' => 0,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'purchase',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 0,
            'discount' => 0,
            'supplier_id' => $supplier->id,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $itemId,
                    'quantity' => 10,
                    'sale_price' => 4.00,
                    'purchase_price' => 2.00,
                ],
            ],
        ]);

        $purchaseInvoice = Invoice::query()->where('invoice_type', 'purchase')->firstOrFail();

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'sale',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 16.00,
            'discount' => 0,
            'customer_id' => $customer->id,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $itemId,
                    'quantity' => 4,
                    'sale_price' => 4.00,
                    'purchase_price' => 2.00,
                ],
            ],
        ]);

        $response = $this->actingAs($admin)
            ->from(route('invoices.edit', $purchaseInvoice))
            ->put(route('invoices.update', $purchaseInvoice), [
                'discount' => 0,
                'paid' => 0,
                'items' => [
                    [
                        'item_type' => 'stationery',
                        'item_id' => $itemId,
                        'quantity' => 3,
                        'sale_price' => 4.00,
                        'purchase_price' => 2.00,
                    ],
                ],
            ]);

        $response->assertRedirect(route('invoices.edit', $purchaseInvoice));
        $response->assertSessionHasErrors('items.0.quantity');

        $product = DB::table('stationeries')->where('id', $itemId)->first();
        $this->assertSame(6, (int) $product->quantity);
        $this->assertSame(4, (int) $product->sold_quantity);
    }

    public function test_purchase_invoice_deletion_reverses_stock_even_when_purchased_units_were_sold(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Deleted Purchase Supplier',
        ]);

        $item = Stationery::query()->create([
            'code' => 'ST-DELETE-PURCHASE',
            'name' => 'Deleted Purchase Item',
            'purchase_price' => 2.00,
            'sale_price' => 4.00,
            'quantity' => 2,
            'sold_quantity' => 8,
        ]);

        $purchaseInvoice = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'total' => 20,
            'paid' => 0,
            'remaining' => 20,
            'payment_type' => 'on_account',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'date' => '2026-10-30 15:48:45',
            'user_id' => $admin->id,
        ]);

        $purchaseInvoice->items()->create([
            'item_type' => 'stationery',
            'item_id' => $item->id,
            'quantity' => 10,
            'unit_name' => 'Piece',
            'unit_multiplier' => 1,
            'base_quantity' => 10,
            'purchase_price' => 2.00,
            'sale_price' => 4.00,
            'subtotal' => 20,
        ]);

        $response = $this->actingAs($admin)->delete(route('invoices.destroy', $purchaseInvoice));

        $response->assertRedirect(route('invoices.index'));
        $response->assertSessionHas('success', 'Invoice deleted successfully.');
        $this->assertDatabaseMissing('invoices', ['id' => $purchaseInvoice->id]);
        $this->assertDatabaseMissing('invoice_items', ['invoice_id' => $purchaseInvoice->id]);
        $this->assertSame(-8, (int) $item->fresh()->quantity);
        $this->assertSame(8, (int) $item->fresh()->sold_quantity);
    }

    public function test_direct_print_endpoint_sends_invoice_to_configured_network_printer(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Printer Supplier',
        ]);

        $invoice = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 0,
            'total' => 20,
            'remaining' => 20,
            'date' => '2026-04-13 10:00:00',
            'user_id' => $admin->id,
        ]);

        $called = false;
        $this->app->instance(ReceiptPrinterService::class, new class($called) extends ReceiptPrinterService {
            public function __construct(private bool &$calledRef)
            {
            }

            public function printInvoice(Invoice $invoice): void
            {
                $this->calledRef = true;
            }
        });

        $response = $this->actingAs($admin)->post(route('invoices.direct-print', $invoice));

        $response->assertRedirect(route('invoices.print', $invoice));
        $response->assertSessionHas('success');
        $this->assertTrue($called);
    }

    public function test_direct_print_endpoint_reports_connection_errors(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Printer Supplier',
        ]);

        $invoice = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 0,
            'total' => 20,
            'remaining' => 20,
            'date' => '2026-04-13 10:00:00',
            'user_id' => $admin->id,
        ]);

        $this->app->instance(ReceiptPrinterService::class, new class extends ReceiptPrinterService {
            public function printInvoice(Invoice $invoice): void
            {
                throw new RuntimeException('Connection refused');
            }
        });

        $response = $this->actingAs($admin)->post(route('invoices.direct-print', $invoice));

        $response->assertRedirect(route('invoices.print', $invoice));
        $response->assertSessionHas('error');
    }

    public function test_receipt_printer_formats_supplier_credit_using_current_outstanding_balance(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Receipt Supplier',
            'credit_balance' => -886,
        ]);

        $invoice = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 0,
            'total' => 20,
            'remaining' => 20,
            'date' => '2026-04-13 10:00:00',
            'user_id' => $admin->id,
        ]);

        $service = new ReceiptPrinterService();
        $method = new \ReflectionMethod(ReceiptPrinterService::class, 'formatInvoice');
        $method->setAccessible(true);

        $formattedReceipt = $method->invoke($service, $invoice);

        $this->assertStringContainsString('Supplier Cr.', $formattedReceipt);
        $this->assertStringContainsString('20.00', $formattedReceipt);
        $this->assertStringNotContainsString('-886.00', $formattedReceipt);
    }

    public function test_printed_invoice_shows_supplier_credit_as_amount_owed_to_us_when_balance_is_negative(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Credit Memo Supplier',
        ]);

        $invoice = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 0,
            'total' => 20,
            'remaining' => 20,
            'date' => '2026-04-13 10:00:00',
            'user_id' => $admin->id,
        ]);

        CashboxTransaction::query()->create([
            'type' => 'expense',
            'amount' => 906,
            'description' => 'Supplier over-settlement',
            'supplier_id' => $supplier->id,
            'invoice_id' => null,
            'currency' => 'USD',
            'exchange_rate' => 1,
            'date' => '2026-04-13 11:00:00',
        ]);

        $response = $this->actingAs($admin)->get(route('invoices.print', $invoice));

        $response->assertOk();
        $response->assertSee('Supplier Owes Us:');
        $response->assertSee('886.00', false);
        $response->assertDontSee('-886.00', false);
    }

    public function test_receipt_printer_formats_negative_supplier_balance_as_amount_owed_to_us(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Negative Receipt Supplier',
        ]);

        $invoice = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 0,
            'total' => 20,
            'remaining' => 20,
            'date' => '2026-04-13 10:00:00',
            'user_id' => $admin->id,
        ]);

        CashboxTransaction::query()->create([
            'type' => 'expense',
            'amount' => 906,
            'description' => 'Supplier over-settlement',
            'supplier_id' => $supplier->id,
            'invoice_id' => null,
            'currency' => 'USD',
            'exchange_rate' => 1,
            'date' => '2026-04-13 11:00:00',
        ]);

        $service = new ReceiptPrinterService();
        $method = new \ReflectionMethod(ReceiptPrinterService::class, 'formatInvoice');
        $method->setAccessible(true);

        $formattedReceipt = $method->invoke($service, $invoice);

        $this->assertStringContainsString('Supp. Owes Us', $formattedReceipt);
        $this->assertStringContainsString('886.00', $formattedReceipt);
        $this->assertStringNotContainsString('-886.00', $formattedReceipt);
    }

    public function test_printed_invoice_uses_same_zero_supplier_balance_as_supplier_show_after_refund_income(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Zero Balance Supplier',
        ]);

        $invoice = Invoice::query()->create([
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

        \App\Models\SupplierDiscountAdjustment::query()->create([
            'supplier_id' => $supplier->id,
            'user_id' => $admin->id,
            'adjustment_type' => 'discount',
            'reference' => 'CR-ZERO-01',
            'total_amount' => 15,
            'date' => '2026-04-13 11:00:00',
        ]);

        CashboxTransaction::query()->create([
            'type' => 'income',
            'amount' => 15,
            'currency' => 'USD',
            'exchange_rate' => 1,
            'description' => 'Supplier refund',
            'date' => '2026-04-13 12:00:00',
            'supplier_id' => $supplier->id,
        ]);

        $supplierShowResponse = $this->actingAs($admin)->get(route('suppliers.show', $supplier));
        $printResponse = $this->actingAs($admin)->get(route('invoices.print', $invoice));

        $supplierShowResponse->assertOk();
        $supplierShowResponse->assertSee('0.00', false);
        $printResponse->assertOk();
        $printResponse->assertSee('Supplier Credit:');
        $printResponse->assertSee('0.00', false);
        $printResponse->assertDontSee('-15.00', false);
    }
}
