<?php

namespace Tests\Feature\Invoices;

use App\Models\Currency;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PurchaseBatch;
use App\Models\SaleAllocation;
use App\Models\Stationery;
use App\Models\Supplier;
use App\Models\SupplierDiscountAdjustment;
use App\Models\StationerySubcategory;
use App\Models\User;
use App\Services\InventoryCostingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SupplierDiscountAdjustmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_discount_adjustment_updates_supplier_balance_inventory_value_and_future_sale_costs(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Adjustment Supplier',
            'email' => 'adjustment-supplier@example.com',
        ]);

        $customer = Customer::query()->create([
            'name' => 'Adjustment Customer',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $itemId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-ADJ-01',
            'name' => 'Adjusted Marker',
            'purchase_price' => 10.00,
            'sale_price' => 15.00,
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
            'items' => [[
                'item_type' => 'stationery',
                'item_id' => $itemId,
                'quantity' => 10,
                'sale_price' => 15.00,
                'purchase_price' => 10.00,
            ]],
        ]);

        Invoice::query()
            ->where('invoice_type', 'purchase')
            ->update(['date' => '2026-05-01 09:00:00']);

        app(InventoryCostingService::class)->rebuild();

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'sale',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 60,
            'discount' => 0,
            'customer_id' => $customer->id,
            'items' => [[
                'item_type' => 'stationery',
                'item_id' => $itemId,
                'quantity' => 4,
                'sale_price' => 15.00,
                'purchase_price' => 10.00,
            ]],
        ]);

        Invoice::query()
            ->where('invoice_type', 'sale')
            ->update(['date' => '2026-05-01 12:00:00']);

        app(InventoryCostingService::class)->rebuild();

        $purchaseInvoice = Invoice::query()->where('invoice_type', 'purchase')->firstOrFail();
        $purchaseInvoiceItem = $purchaseInvoice->items()->firstOrFail();

        $response = $this->actingAs($admin)->post(route('supplier-discount-adjustments.store'), [
            'supplier_id' => $supplier->id,
            'date' => '2026-05-02',
            'reference' => 'CR-200',
            'notes' => 'Supplier granted a later discount.',
            'lines' => [
                $purchaseInvoiceItem->id => [
                    'selected' => '1',
                    'new_unit_cost' => '8.0000',
                ],
            ],
        ]);

        $response->assertRedirect(route('supplier-discount-adjustments.index', ['supplier_id' => $supplier->id]));

        $adjustment = SupplierDiscountAdjustment::query()->with('lines', 'impacts')->firstOrFail();
        $batch = PurchaseBatch::query()->where('invoice_item_id', $purchaseInvoiceItem->id)->firstOrFail();

        $this->assertSame(20.0, round((float) $adjustment->total_amount, 2));
        $this->assertSame(8.0, round((float) $batch->unit_cost, 2));
        $this->assertSame(6, (int) $batch->remaining_quantity);
        $this->assertSame(8.0, round((float) Stationery::query()->findOrFail($itemId)->purchase_price, 2));
        $this->assertDatabaseHas('supplier_discount_adjustment_impacts', [
            'supplier_discount_adjustment_id' => $adjustment->id,
            'invoice_item_id' => $purchaseInvoiceItem->id,
            'affected_sold_quantity' => 4,
            'affected_remaining_quantity' => 6,
        ]);

        $impact = $adjustment->impacts()->firstOrFail();
        $this->assertSame(8.0, round((float) $impact->realized_cogs_delta, 2));
        $this->assertSame(12.0, round((float) $impact->inventory_value_delta, 2));
        $this->assertSame(80.0, round((float) $supplier->fresh()->credit_balance, 2));

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'sale',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 30,
            'discount' => 0,
            'customer_id' => $customer->id,
            'items' => [[
                'item_type' => 'stationery',
                'item_id' => $itemId,
                'quantity' => 2,
                'sale_price' => 15.00,
                'purchase_price' => 8.00,
            ]],
        ]);

        Invoice::query()
            ->where('invoice_type', 'sale')
            ->latest('id')
            ->firstOrFail()
            ->update(['date' => '2026-05-03 10:00:00']);

        app(InventoryCostingService::class)->rebuild();

        $latestSale = Invoice::query()->where('invoice_type', 'sale')->latest('id')->firstOrFail();
        $latestAllocation = SaleAllocation::query()
            ->where('invoice_id', $latestSale->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(8.0, round((float) $latestAllocation->purchase_unit_cost, 2));
    }

    public function test_purchase_invoice_with_supplier_discount_adjustment_cannot_be_updated(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Locked Supplier',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $itemId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-LOCK-01',
            'name' => 'Locked Purchase Item',
            'purchase_price' => 4.00,
            'sale_price' => 6.00,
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
            'items' => [[
                'item_type' => 'stationery',
                'item_id' => $itemId,
                'quantity' => 5,
                'sale_price' => 6.00,
                'purchase_price' => 4.00,
            ]],
        ]);

        app(InventoryCostingService::class)->rebuild();

        $purchaseInvoice = Invoice::query()->where('invoice_type', 'purchase')->firstOrFail();
        $purchaseInvoiceItem = $purchaseInvoice->items()->firstOrFail();

        $this->actingAs($admin)->post(route('supplier-discount-adjustments.store'), [
            'supplier_id' => $supplier->id,
            'date' => '2026-05-02',
            'lines' => [
                $purchaseInvoiceItem->id => [
                    'selected' => '1',
                    'new_unit_cost' => '3.5000',
                ],
            ],
        ]);

        $response = $this->actingAs($admin)
            ->from(route('invoices.index'))
            ->put(route('invoices.update', $purchaseInvoice), [
                'discount' => 0,
                'paid' => 0,
                'items' => [[
                    'item_type' => 'stationery',
                    'item_id' => $itemId,
                    'quantity' => 5,
                    'sale_price' => 6.00,
                    'purchase_price' => 4.00,
                ]],
            ]);

        $response->assertRedirect(route('invoices.index'));
        $response->assertSessionHasErrors('invoice');
    }

    public function test_supplier_adjustment_can_be_reversed_and_replaced_with_a_new_discount(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Revision Supplier',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $itemId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-REV-01',
            'name' => 'Revision Marker',
            'purchase_price' => 10.00,
            'sale_price' => 14.00,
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
            'items' => [[
                'item_type' => 'stationery',
                'item_id' => $itemId,
                'quantity' => 10,
                'sale_price' => 14.00,
                'purchase_price' => 10.00,
            ]],
        ]);

        Invoice::query()
            ->where('invoice_type', 'purchase')
            ->update(['date' => '2026-05-01 09:00:00']);

        app(InventoryCostingService::class)->rebuild();

        $purchaseInvoice = Invoice::query()->where('invoice_type', 'purchase')->firstOrFail();
        $purchaseInvoiceItem = $purchaseInvoice->items()->firstOrFail();

        $this->actingAs($admin)->post(route('supplier-discount-adjustments.store'), [
            'supplier_id' => $supplier->id,
            'date' => '2026-05-02',
            'reference' => 'CR-300',
            'notes' => 'First supplier discount.',
            'lines' => [
                $purchaseInvoiceItem->id => [
                    'selected' => '1',
                    'new_unit_cost' => '8.0000',
                ],
            ],
        ])->assertRedirect(route('supplier-discount-adjustments.index', ['supplier_id' => $supplier->id]));

        $originalAdjustment = SupplierDiscountAdjustment::query()->firstOrFail();

        $this->actingAs($admin)
            ->get(route('supplier-discount-adjustments.index', [
                'supplier_id' => $supplier->id,
                'reverse_adjustment_id' => $originalAdjustment->id,
            ]))
            ->assertOk()
            ->assertSee('Reverse Adjustment #' . $originalAdjustment->id);

        $this->actingAs($admin)->post(route('supplier-discount-adjustments.store'), [
            'supplier_id' => $supplier->id,
            'date' => '2026-05-03',
            'reverse_adjustment_id' => $originalAdjustment->id,
            'reference' => 'REV-CR-300',
            'notes' => 'The first discount was wrong.',
        ])->assertRedirect(route('supplier-discount-adjustments.index', ['supplier_id' => $supplier->id]));

        $reversal = SupplierDiscountAdjustment::query()
            ->where('adjustment_type', SupplierDiscountAdjustment::TYPE_REVERSAL)
            ->firstOrFail();

        $this->assertSame($originalAdjustment->id, (int) $reversal->reversed_adjustment_id);
        $this->assertSame(-20.0, round((float) $reversal->total_amount, 2));

        $this->actingAs($admin)->post(route('supplier-discount-adjustments.store'), [
            'supplier_id' => $supplier->id,
            'date' => '2026-05-04',
            'reference' => 'CR-301',
            'notes' => 'Corrected supplier discount.',
            'lines' => [
                $purchaseInvoiceItem->id => [
                    'selected' => '1',
                    'new_unit_cost' => '7.5000',
                ],
            ],
        ])->assertRedirect(route('supplier-discount-adjustments.index', ['supplier_id' => $supplier->id]));

        app(InventoryCostingService::class)->rebuild();

        $batch = PurchaseBatch::query()->where('invoice_item_id', $purchaseInvoiceItem->id)->firstOrFail();

        $this->assertSame(7.5, round((float) $batch->unit_cost, 2));
        $this->assertSame(75.0, round((float) $supplier->fresh()->credit_balance, 2));

        $duplicateReversal = $this->actingAs($admin)->from(route('supplier-discount-adjustments.index', ['supplier_id' => $supplier->id]))
            ->post(route('supplier-discount-adjustments.store'), [
                'supplier_id' => $supplier->id,
                'date' => '2026-05-05',
                'reverse_adjustment_id' => $originalAdjustment->id,
                'reference' => 'REV-CR-300-2',
                'notes' => 'Should be blocked.',
            ]);

        $duplicateReversal->assertSessionHasErrors('reverse_adjustment_id');
    }

    public function test_supplier_adjustment_page_can_filter_purchase_lines_by_subcategory(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Filtered Supplier',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $pensSubcategory = StationerySubcategory::query()->create([
            'name' => 'Pens',
        ]);

        $paperSubcategory = StationerySubcategory::query()->create([
            'name' => 'Paper',
        ]);

        $penItemId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-FLT-01',
            'name' => 'Blue Pen',
            'purchase_price' => 2.00,
            'sale_price' => 3.00,
            'quantity' => 0,
            'sold_quantity' => 0,
            'stationery_subcategory_id' => $pensSubcategory->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $paperItemId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-FLT-02',
            'name' => 'Printer Paper',
            'purchase_price' => 5.00,
            'sale_price' => 7.00,
            'quantity' => 0,
            'sold_quantity' => 0,
            'stationery_subcategory_id' => $paperSubcategory->id,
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
                    'item_id' => $penItemId,
                    'quantity' => 4,
                    'sale_price' => 3.00,
                    'purchase_price' => 2.00,
                ],
                [
                    'item_type' => 'stationery',
                    'item_id' => $paperItemId,
                    'quantity' => 6,
                    'sale_price' => 7.00,
                    'purchase_price' => 5.00,
                ],
            ],
        ]);

        $this->actingAs($admin)
            ->get(route('supplier-discount-adjustments.index', [
                'supplier_id' => $supplier->id,
                'stationery_subcategory_id' => $pensSubcategory->id,
            ]))
            ->assertOk()
            ->assertSee('Blue Pen')
            ->assertDontSee('Printer Paper');
    }

    public function test_same_day_supplier_discount_is_applied_after_purchase_for_remaining_stock(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Same Day Supplier',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $itemId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-SAMEDAY-01',
            'name' => 'Same Day Bag',
            'purchase_price' => 23.50,
            'sale_price' => 35.00,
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
            'items' => [[
                'item_type' => 'stationery',
                'item_id' => $itemId,
                'quantity' => 7,
                'sale_price' => 35.00,
                'purchase_price' => 23.50,
            ]],
        ]);

        $purchaseInvoice = Invoice::query()->where('invoice_type', 'purchase')->firstOrFail();
        $purchaseInvoice->update(['date' => '2026-05-02 13:00:00']);
        $purchaseInvoiceItem = $purchaseInvoice->items()->firstOrFail();

        $this->actingAs($admin)->post(route('supplier-discount-adjustments.store'), [
            'supplier_id' => $supplier->id,
            'date' => '2026-05-02',
            'reference' => 'CR-SAME-DAY',
            'notes' => 'Same day discount after purchase.',
            'lines' => [
                $purchaseInvoiceItem->id => [
                    'selected' => '1',
                    'new_unit_cost' => '18.8000',
                ],
            ],
        ])->assertRedirect(route('supplier-discount-adjustments.index', ['supplier_id' => $supplier->id]));

        app(InventoryCostingService::class)->rebuild();

        $adjustment = SupplierDiscountAdjustment::query()->with('impacts')->firstOrFail();
        $impact = $adjustment->impacts()->firstOrFail();
        $batch = PurchaseBatch::query()->where('invoice_item_id', $purchaseInvoiceItem->id)->firstOrFail();

        $this->assertSame(0.0, round((float) $impact->realized_cogs_delta, 2));
        $this->assertSame(32.9, round((float) $impact->inventory_value_delta, 2));
        $this->assertSame(7, (int) $batch->remaining_quantity);
        $this->assertSame(18.8, round((float) $batch->unit_cost, 2));
    }
}
