<?php

namespace Tests\Feature\Books;

use App\Models\Book;
use App\Models\BookSubcategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_form_lists_subcategories_alphabetically(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $book = Book::query()->create([
            'title' => 'Test Book',
            'quantity' => 1,
        ]);

        foreach (['Zulu', 'alpha', 'Mike'] as $name) {
            BookSubcategory::query()->create(['name' => $name]);
        }

        $response = $this->actingAs($admin)->get(route('books.edit', $book));

        $response->assertOk();
        $response->assertSeeInOrder(['alpha', 'Mike', 'Zulu']);
    }

    public function test_book_with_negative_stock_can_be_assigned_a_subcategory(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $book = Book::query()->create([
            'code' => '9781785569883',
            'title' => 'Negative Stock Book',
            'sale_price' => 9.35,
            'quantity' => -1,
        ]);
        $subcategory = BookSubcategory::query()->create(['name' => 'Mathematics']);

        $response = $this->actingAs($admin)->put(route('books.update', $book), [
            'code' => $book->code,
            'title' => $book->title,
            'book_subcategory_id' => $subcategory->id,
            'sale_price' => $book->sale_price,
            'quantity' => $book->quantity,
        ]);

        $response->assertRedirect(route('books.index'));
        $response->assertSessionHasNoErrors();
        $this->assertSame($subcategory->id, $book->fresh()->book_subcategory_id);
        $this->assertSame(-1, $book->fresh()->quantity);
    }
}
