<?php

namespace Tests\Feature\PriceComparison;

use App\Models\Book;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Supplier;
use App\Models\Stationery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_price_history_returns_supplier_price_summary(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplierA = Supplier::query()->create(['name' => 'Supplier A']);
        $supplierB = Supplier::query()->create(['name' => 'Supplier B']);

        $book = Book::query()->create([
            'code' => 'BK-PRICE',
            'title' => 'History Book',
            'purchase_price' => 4,
            'sale_price' => 6,
            'quantity' => 0,
            'sold_quantity' => 0,
        ]);

        $purchaseA = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplierA->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 0,
            'total' => 20,
            'remaining' => 20,
            'date' => '2026-04-13 09:00:00',
            'user_id' => $user->id,
        ]);

        $purchaseB = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplierB->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 0,
            'total' => 15,
            'remaining' => 15,
            'date' => '2026-04-13 10:00:00',
            'user_id' => $user->id,
        ]);

        InvoiceItem::query()->create([
            'invoice_id' => $purchaseA->id,
            'item_type' => 'book',
            'item_id' => $book->id,
            'quantity' => 5,
            'purchase_price' => 4,
            'sale_price' => 6,
        ]);

        InvoiceItem::query()->create([
            'invoice_id' => $purchaseB->id,
            'item_type' => 'book',
            'item_id' => $book->id,
            'quantity' => 5,
            'purchase_price' => 3,
            'sale_price' => 6,
        ]);

        $response = $this->actingAs($user)->get(route('price-comparison.history', [
            'itemId' => $book->id,
            'itemType' => 'book',
        ]));

        $response->assertOk();
        $response->assertJsonPath('summary.has_history', true);
        $response->assertJsonPath('summary.lowest.latest_price', 3);
        $response->assertJsonPath('summary.highest.latest_price', 4);
    }

    public function test_new_stationery_does_not_use_book_history_with_the_same_id(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create(['name' => 'Book Supplier']);
        $book = Book::query()->create([
            'code' => 'BOOK-COLLISION',
            'title' => 'Existing Book',
            'purchase_price' => 0.35,
            'sale_price' => 1,
            'quantity' => 0,
            'sold_quantity' => 0,
        ]);
        $stationery = Stationery::query()->create([
            'code' => 'NEW-STATIONERY',
            'name' => 'New Stationery',
            'purchase_price' => null,
            'sale_price' => null,
            'quantity' => 0,
        ]);

        $this->assertSame($book->id, $stationery->id);

        $purchase = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplier->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 0,
            'total' => 0.35,
            'remaining' => 0.35,
            'date' => '2026-04-13 09:00:00',
            'user_id' => $user->id,
        ]);

        InvoiceItem::query()->create([
            'invoice_id' => $purchase->id,
            'item_type' => 'book',
            'item_id' => $book->id,
            'quantity' => 1,
            'purchase_price' => 0.35,
            'sale_price' => 1,
        ]);

        $response = $this->actingAs($user)->get(route('price-comparison.history', [
            'itemId' => $stationery->id,
            'itemType' => 'stationery',
        ]));

        $response->assertOk();
        $response->assertJsonPath('item_type', 'stationery');
        $response->assertJsonPath('summary.has_history', false);
        $response->assertJsonCount(0, 'suppliers');
    }
}
