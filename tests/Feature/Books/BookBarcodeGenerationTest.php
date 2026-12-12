<?php

namespace Tests\Feature\Books;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookBarcodeGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_generate_a_barcode_for_a_book_without_one(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $book = Book::query()->create([
            'title' => 'Imported Without Barcode',
            'code' => null,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($admin)->post(route('books.generate-barcode', $book));

        $response->assertRedirect(route('books.index'));
        $book->refresh();
        $this->assertMatchesRegularExpression('/^BK\d{8}$/', $book->code);
        $this->assertNotNull($book->code_assigned_at);
    }

    public function test_generate_barcode_does_not_replace_an_existing_barcode(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $book = Book::query()->create([
            'title' => 'Already Coded',
            'code' => '9781234567890',
            'code_assigned_at' => now()->subDay(),
            'quantity' => 1,
        ]);

        $this->actingAs($admin)
            ->post(route('books.generate-barcode', $book))
            ->assertRedirect(route('books.index'));

        $this->assertSame('9781234567890', $book->fresh()->code);
    }

    public function test_books_page_only_shows_generate_button_for_missing_barcodes(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $missing = Book::query()->create(['title' => 'Missing Code', 'code' => null, 'quantity' => 1]);
        $coded = Book::query()->create(['title' => 'Existing Code', 'code' => 'BOOK-123', 'quantity' => 1]);

        $response = $this->actingAs($admin)->get(route('books.index'));

        $response->assertOk();
        $response->assertSee(route('books.generate-barcode', $missing), false);
        $response->assertDontSee(route('books.generate-barcode', $coded), false);
    }

    public function test_importers_are_shown_below_the_registry(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)->get(route('books.index'));

        $response->assertOk();
        $response->assertSeeInOrder([
            'No book records found matching your current selection.',
            'ARABIC PDF IMPORTER',
            'DIRECT EXCEL IMPORT',
        ]);
    }
}
