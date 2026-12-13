<?php

namespace Tests\Feature\Books;

use App\Models\Book;
use App\Models\BookClass;
use App\Models\BookList;
use App\Models\BookSchool;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookListTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_update_a_school_book_list(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $school = BookSchool::query()->create(['name' => 'Cedar School']);
        $class = BookClass::query()->create(['name' => 'Grade 3']);
        $firstBook = Book::query()->create(['title' => 'Math', 'quantity' => 10]);
        $secondBook = Book::query()->create(['title' => 'Science', 'quantity' => 10]);

        $response = $this->actingAs($admin)->post(route('book-lists.store'), [
            'book_school_id' => $school->id,
            'book_class_id' => $class->id,
            'book_ids' => [$firstBook->id, $secondBook->id],
        ]);

        $list = BookList::query()->firstOrFail();
        $response->assertRedirect(route('book-lists.index'));
        $this->assertCount(2, $list->items);

        $response = $this->actingAs($admin)->put(route('book-lists.update', $list), [
            'book_school_id' => $school->id,
            'book_class_id' => $class->id,
            'book_ids' => [$secondBook->id],
        ]);

        $response->assertRedirect(route('book-lists.index', ['book_list' => $list->id]));
        $this->assertDatabaseMissing('book_list_items', ['book_list_id' => $list->id, 'book_id' => $firstBook->id]);
        $this->assertDatabaseHas('book_list_items', ['book_list_id' => $list->id, 'book_id' => $secondBook->id]);

        $this->actingAs($admin)->get(route('book-lists.index'))
            ->assertOk()
            ->assertSee('Cedar School')
            ->assertSee('Science');

        $this->actingAs($admin)->get(route('book-lists.print', $list))
            ->assertOk()
            ->assertSee('School Book List')
            ->assertSee('Science');
    }

    public function test_invoice_users_can_load_book_list_items(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $school = BookSchool::query()->create(['name' => 'Cedar School']);
        $class = BookClass::query()->create(['name' => 'Grade 3']);
        $book = Book::query()->create(['title' => 'Math', 'quantity' => 10, 'sale_price' => 12.5]);
        $list = BookList::query()->create([
            'book_school_id' => $school->id,
            'book_class_id' => $class->id,
        ]);
        $list->items()->create(['book_id' => $book->id, 'quantity' => 1, 'sort_order' => 0]);

        $response = $this->actingAs($user)->getJson(route('book-lists.items', $list));

        $response->assertOk()
            ->assertJsonPath('school', 'Cedar School')
            ->assertJsonPath('class', 'Grade 3')
            ->assertJsonPath('items.0.id', $book->id)
            ->assertJsonPath('items.0.quantity', 1);
    }
}
