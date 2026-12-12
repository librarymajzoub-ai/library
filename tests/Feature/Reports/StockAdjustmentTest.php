<?php

namespace Tests\Feature\Reports;

use App\Models\Book;
use App\Models\BookSubcategory;
use App\Models\Customer;
use App\Models\ProductUnit;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockAdjustmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_subcategory_filter_loads_matching_products_for_physical_count(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $habib = BookSubcategory::query()->create(['name' => 'Habib']);
        $other = BookSubcategory::query()->create(['name' => 'Other']);

        Book::query()->create([
            'code' => 'HABIB-1', 'title' => 'Habib Book', 'book_subcategory_id' => $habib->id,
            'quantity' => 10, 'sold_quantity' => 0, 'purchase_price' => 2, 'sale_price' => 4,
        ]);
        Book::query()->create([
            'code' => 'OTHER-1', 'title' => 'Other Book', 'book_subcategory_id' => $other->id,
            'quantity' => 8, 'sold_quantity' => 0, 'purchase_price' => 2, 'sale_price' => 4,
        ]);

        $response = $this->actingAs($admin)->get(route('reports.stock-adjustments', [
            'subcategory_keys' => ['book:' . $habib->id],
        ]));

        $response->assertOk()->assertSee('Habib Book')->assertDontSee('Other Book');
        $this->assertSame(['Habib Book'], $response->viewData('allProducts')->pluck('title')->all());
    }

    public function test_positive_difference_opens_prefilled_purchase_invoice_without_changing_stock(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $supplier = Supplier::query()->create(['name' => 'Count Supplier']);
        $book = Book::query()->create([
            'code' => 'COUNT-UP', 'title' => 'Count Up Book', 'quantity' => 10,
            'sold_quantity' => 0, 'purchase_price' => 3, 'sale_price' => 6,
        ]);
        ProductUnit::query()->create([
            'item_type' => 'book', 'item_id' => $book->id, 'name' => 'Box', 'multiplier' => 12,
            'purchase_price' => 30, 'sale_price' => 60, 'can_sell' => true, 'can_purchase' => true,
            'is_default_sale' => true, 'is_default_purchase' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('reports.stock-adjustments.invoice'), [
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'lines' => [[
                'item_type' => 'book', 'item_id' => $book->id,
                'system_quantity' => 10, 'physical_quantity' => 14,
            ]],
        ]);

        $response->assertRedirect();
        $book->refresh();
        $this->assertSame(10, (int) $book->quantity);

        $draftResponse = $this->get($response->headers->get('Location'));
        $draftResponse->assertOk();
        $this->assertSame('purchase', $draftResponse->viewData('preferredInvoiceType'));
        $this->assertSame($supplier->id, $draftResponse->viewData('prefillSupplierId'));
        $draftItem = collect($draftResponse->viewData('inventoryDraft'))->first();
        $this->assertSame(4, (int) $draftItem['quantity']);
        $this->assertSame(6.0, $draftItem['purchase_price']);
        $this->assertSame('Piece', $draftItem['units'][0]['name']);
        $this->assertSame(1, $draftItem['units'][0]['multiplier']);
        $this->assertSame(6.0, $draftItem['units'][0]['purchase_price']);
        $draftResponse->assertSee('<div class="col-md-4 supplier-col" style="display:block;">', false);
        $draftResponse->assertSee('name="items[0][item_id]" value="' . $book->id . '"', false);
        $draftResponse->assertSee('name="items[0][quantity]" value="4"', false);
        $draftResponse->assertSee('name="items[0][purchase_price]" value="6.000"', false);
    }

    public function test_negative_difference_opens_prefilled_sale_invoice_without_changing_stock(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = Customer::query()->create(['name' => 'Count Customer']);
        $book = Book::query()->create([
            'code' => 'COUNT-DOWN', 'title' => 'Count Down Book', 'quantity' => 20,
            'sold_quantity' => 0, 'purchase_price' => 3, 'sale_price' => 6,
        ]);

        $response = $this->actingAs($admin)->post(route('reports.stock-adjustments.invoice'), [
            'invoice_type' => 'sale',
            'customer_id' => $customer->id,
            'lines' => [[
                'item_type' => 'book', 'item_id' => $book->id,
                'system_quantity' => 20, 'physical_quantity' => 14,
            ]],
        ]);

        $response->assertRedirect();
        $book->refresh();
        $this->assertSame(20, (int) $book->quantity);

        $draftResponse = $this->get($response->headers->get('Location'));
        $draftResponse->assertOk();
        $this->assertSame('sale', $draftResponse->viewData('preferredInvoiceType'));
        $this->assertSame($customer->id, $draftResponse->viewData('preferredCustomerId'));
        $this->assertSame(6, (int) collect($draftResponse->viewData('inventoryDraft'))->first()['quantity']);
        $draftResponse->assertSee('<div class="col-md-4 customer-col" style="display:block;">', false);
        $draftResponse->assertSee('name="items[0][item_id]" value="' . $book->id . '"', false);
        $draftResponse->assertSee('name="items[0][quantity]" value="6"', false);
    }

    public function test_counted_lines_json_payload_reaches_the_invoice_without_php_input_truncation(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $supplier = Supplier::query()->create(['name' => 'Payload Supplier']);
        $book = Book::query()->create([
            'code' => 'COUNT-PAYLOAD', 'title' => 'Payload Count Book', 'quantity' => 10,
            'sold_quantity' => 0, 'purchase_price' => 3, 'sale_price' => 6,
        ]);

        $response = $this->actingAs($admin)->post(route('reports.stock-adjustments.invoice'), [
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'lines_payload' => json_encode([[
                'item_type' => 'book', 'item_id' => $book->id,
                'system_quantity' => 10, 'physical_quantity' => 13,
            ]], JSON_THROW_ON_ERROR),
        ]);

        $response->assertRedirect();

        $draftResponse = $this->get($response->headers->get('Location'));
        $draftResponse->assertOk();
        $draftItem = collect($draftResponse->viewData('inventoryDraft'))->first();
        $this->assertSame($book->id, $draftItem['id']);
        $this->assertSame(3, (int) $draftItem['quantity']);
    }

    public function test_adjustment_rejects_wrong_invoice_direction_and_stale_stock(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $supplier = Supplier::query()->create(['name' => 'Count Supplier']);
        $book = Book::query()->create([
            'code' => 'COUNT-CHECK', 'title' => 'Checked Book', 'quantity' => 10,
            'sold_quantity' => 0, 'purchase_price' => 3, 'sale_price' => 6,
        ]);

        $wrongDirection = $this->actingAs($admin)->from(route('reports.stock-adjustments'))->post(route('reports.stock-adjustments.invoice'), [
            'invoice_type' => 'purchase', 'supplier_id' => $supplier->id,
            'lines' => [[
                'item_type' => 'book', 'item_id' => $book->id,
                'system_quantity' => 10, 'physical_quantity' => 8,
            ]],
        ]);
        $wrongDirection->assertRedirect(route('reports.stock-adjustments'))->assertSessionHasErrors('lines');

        $stale = $this->from(route('reports.stock-adjustments'))->post(route('reports.stock-adjustments.invoice'), [
            'invoice_type' => 'purchase', 'supplier_id' => $supplier->id,
            'lines' => [[
                'item_type' => 'book', 'item_id' => $book->id,
                'system_quantity' => 9, 'physical_quantity' => 14,
            ]],
        ]);
        $stale->assertRedirect(route('reports.stock-adjustments'))->assertSessionHasErrors('lines');
    }
}
