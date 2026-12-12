<?php

namespace Tests\Feature\Search;

use App\Models\Book;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Stationery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_search_returns_all_multi_word_name_matches(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        Book::create([
            'code' => 'BK-A4',
            'title' => 'Unibook A4',
            'sale_price' => 4.50,
            'purchase_price' => 3.00,
            'quantity' => 8,
        ]);

        Stationery::create([
            'code' => 'ST-A5',
            'name' => 'Unibook A5',
            'sale_price' => 3.50,
            'purchase_price' => 2.00,
            'quantity' => 6,
        ]);

        Book::create([
            'code' => 'BK-B5',
            'title' => 'Unibook B5',
            'sale_price' => 4.00,
            'purchase_price' => 2.50,
            'quantity' => 5,
        ]);

        $response = $this->actingAs($admin)->getJson('/inventory/search-products?query=unibook%20a');

        $response->assertOk();
        $response->assertJsonCount(2);
        $response->assertJsonPath('0.name', 'Unibook A4');
        $response->assertJsonPath('1.name', 'Unibook A5');
    }

    public function test_inventory_search_matches_arabic_name_variants_without_hamza(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        Stationery::create([
            'code' => 'AR-ST-1',
            'name' => 'أقلام مدرسة',
            'sale_price' => 3.50,
            'purchase_price' => 2.00,
            'quantity' => 6,
        ]);

        $response = $this->actingAs($admin)->getJson('/inventory/search-products?query=اقلام مدرسه');

        $response->assertOk();
        $response->assertJsonCount(1);
        $response->assertJsonPath('0.name', 'أقلام مدرسة');
    }

    public function test_shared_product_search_tracks_multi_word_queries_in_any_word_order(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        Book::create([
            'code' => 'BK-A4',
            'title' => 'Unibook A4',
            'sale_price' => 4.50,
            'purchase_price' => 3.00,
            'quantity' => 8,
        ]);

        Stationery::create([
            'code' => 'ST-A5',
            'name' => 'Unibook A5',
            'sale_price' => 3.50,
            'purchase_price' => 2.00,
            'quantity' => 6,
        ]);

        Stationery::create([
            'code' => 'ST-B5',
            'name' => 'Unibook B5',
            'sale_price' => 3.50,
            'purchase_price' => 2.00,
            'quantity' => 6,
        ]);

        $response = $this->actingAs($admin)->getJson('/products/search?search=a%20unibook');

        $response->assertOk();
        $response->assertJsonCount(2);
        $response->assertJsonPath('0.name', 'Unibook A4');
        $response->assertJsonPath('1.name', 'Unibook A5');
    }

    public function test_invoice_product_search_route_returns_matches(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        Book::create([
            'code' => 'BK-A4',
            'title' => 'Unibook A4',
            'sale_price' => 4.50,
            'purchase_price' => 3.00,
            'quantity' => 8,
        ]);

        Stationery::create([
            'code' => 'ST-A5',
            'name' => 'Unibook A5',
            'sale_price' => 3.50,
            'purchase_price' => 2.00,
            'quantity' => 6,
        ]);

        $response = $this->actingAs($admin)->getJson(route('invoices.products.search', [
            'query' => 'a unibook',
        ]));

        $response->assertOk();
        $response->assertJsonCount(2);
        $response->assertJsonPath('0.name', 'Unibook A4');
        $response->assertJsonPath('1.name', 'Unibook A5');
    }

    public function test_invoice_product_search_treats_reader_shortened_generated_codes_as_exact_matches(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        Book::create([
            'code' => 'BK87654321',
            'title' => 'Scanner Book',
            'sale_price' => 4.50,
            'purchase_price' => 3.00,
            'quantity' => 8,
        ]);

        Stationery::create([
            'code' => 'ST12345678',
            'name' => 'Scanner Pen',
            'sale_price' => 1.50,
            'purchase_price' => 1.00,
            'quantity' => 12,
        ]);

        $this->actingAs($admin)
            ->getJson(route('invoices.products.search', ['query' => 'K87654321']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.code', 'BK87654321')
            ->assertJsonPath('0.is_exact_barcode_match', true);

        $this->actingAs($admin)
            ->getJson(route('invoices.products.search', ['query' => 'T12345678']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.code', 'ST12345678')
            ->assertJsonPath('0.is_exact_barcode_match', true);
    }

    public function test_invoice_product_search_matches_persian_yeh_with_arabic_yeh(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        Book::create([
            'code' => '9786144005118',
            'title' => 'صیفي فرحي',
            'sale_price' => 4.50,
            'purchase_price' => 3.00,
            'quantity' => 8,
        ]);

        $response = $this->actingAs($admin)->getJson(route('invoices.products.search', [
            'query' => 'صيفي',
        ]));

        $response->assertOk();
        $response->assertJsonCount(1);
        $response->assertJsonPath('0.name', 'صیفي فرحي');
    }

    public function test_invoice_product_search_uses_current_stationery_sale_price_after_manual_update(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $stationery = Stationery::create([
            'code' => 'ST-PEN-01',
            'name' => 'Blue Pen',
            'sale_price' => 7.25,
            'purchase_price' => 3.00,
            'quantity' => 12,
        ]);

        $purchaseInvoice = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 6,
            'total' => 6,
            'remaining' => 0,
            'date' => now(),
            'user_id' => $admin->id,
        ]);

        InvoiceItem::query()->create([
            'invoice_id' => $purchaseInvoice->id,
            'item_type' => 'stationery',
            'item_id' => $stationery->id,
            'quantity' => 1,
            'sale_price' => 7.25,
            'purchase_price' => 6.00,
        ]);

        // Simulate the user editing the stationery sale price after purchase history exists.
        $stationery->update([
            'sale_price' => 7.25,
        ]);

        $response = $this->actingAs($admin)->getJson(route('invoices.products.search', [
            'query' => 'blue pen',
        ]));

        $response->assertOk();
        $response->assertJsonCount(1);
        $response->assertJsonPath('0.name', 'Blue Pen');
        $response->assertJsonPath('0.sale_price', 7.25);
    }
}
