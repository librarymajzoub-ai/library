<?php

namespace Tests\Feature\Inventory;

use App\Models\Book;
use App\Models\BookSubcategory;
use App\Models\Stationery;
use App\Models\StationerySubcategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubcategoryCleanupFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_book_index_can_filter_products_needing_subcategory_cleanup(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $miscellaneous = BookSubcategory::query()->create([
            'name' => 'Miscellaneous',
        ]);

        $proper = BookSubcategory::query()->create([
            'name' => 'Novels',
        ]);

        Book::query()->create([
            'title' => 'Book Without Subcategory',
            'code' => 'BK-NULL',
            'quantity' => 3,
            'book_subcategory_id' => null,
        ]);

        Book::query()->create([
            'title' => 'Book In Miscellaneous',
            'code' => 'BK-MISC',
            'quantity' => 4,
            'book_subcategory_id' => $miscellaneous->id,
        ]);

        Book::query()->create([
            'title' => 'Book In Proper Category',
            'code' => 'BK-OK',
            'quantity' => 5,
            'book_subcategory_id' => $proper->id,
        ]);

        $response = $this->actingAs($admin)->get(route('books.index', [
            'subcategory' => '__uncategorized__',
        ]));

        $response->assertOk();
        $response->assertSee('Book Without Subcategory');
        $response->assertSee('Book In Miscellaneous');
        $response->assertDontSee('Book In Proper Category');
    }

    public function test_stationery_index_can_filter_products_needing_subcategory_cleanup(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $miscellaneous = StationerySubcategory::query()->create([
            'name' => 'Miscellaneous',
        ]);

        $proper = StationerySubcategory::query()->create([
            'name' => 'Office',
        ]);

        Stationery::query()->create([
            'name' => 'Stationery Without Subcategory',
            'code' => 'ST-NULL',
            'quantity' => 3,
            'stationery_subcategory_id' => null,
        ]);

        Stationery::query()->create([
            'name' => 'Stationery In Miscellaneous',
            'code' => 'ST-MISC',
            'quantity' => 4,
            'stationery_subcategory_id' => $miscellaneous->id,
        ]);

        Stationery::query()->create([
            'name' => 'Stationery In Proper Category',
            'code' => 'ST-OK',
            'quantity' => 5,
            'stationery_subcategory_id' => $proper->id,
        ]);

        $response = $this->actingAs($admin)->get(route('stationeries.index', [
            'subcategory' => '__uncategorized__',
        ]));

        $response->assertOk();
        $response->assertSee('Stationery Without Subcategory');
        $response->assertSee('Stationery In Miscellaneous');
        $response->assertDontSee('Stationery In Proper Category');
    }

    public function test_book_index_can_filter_books_without_a_cover(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        Book::query()->create([
            'title' => 'Book Without Cover', 'code' => 'BK-NO-COVER', 'quantity' => 1,
        ]);
        Book::query()->create([
            'title' => 'Book With Cover', 'code' => 'BK-COVER', 'quantity' => 1,
            'image_path' => 'products/books/example.jpg',
        ]);

        $response = $this->actingAs($admin)->get(route('books.index', ['image_status' => 'missing']));

        $response->assertOk();
        $response->assertSee('Book Without Cover');
        $response->assertDontSee('Book With Cover');
    }

    public function test_stationery_index_can_filter_products_without_an_image(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        Stationery::query()->create([
            'name' => 'Marker Without Image', 'code' => 'ST-NO-IMAGE', 'quantity' => 1,
        ]);
        Stationery::query()->create([
            'name' => 'Marker With Image', 'code' => 'ST-IMAGE', 'quantity' => 1,
            'image_path' => 'products/stationery/example.jpg',
        ]);

        $response = $this->actingAs($admin)->get(route('stationeries.index', ['image_status' => 'missing']));

        $response->assertOk();
        $response->assertSee('Marker Without Image');
        $response->assertDontSee('Marker With Image');
    }
}
