<?php

namespace Tests\Feature\Books;

use App\Models\Book;
use App\Models\BookSubcategory;
use App\Models\User;
use App\Services\BookImportSessionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BookDesktopImportTest extends TestCase
{
    use RefreshDatabase;

    protected function makePdfUpload(): UploadedFile
    {
        $pdfContent = Pdf::loadHTML(<<<HTML
            <html>
                <body>
                    <div>Barcode Description Price</div>
                    <div>9789953000001 ظƒطھط§ط¨ ط§ظ„ط±ظٹط§ط¶ظٹط§طھ 12.50</div>
                </body>
            </html>
        HTML)->output();

        return UploadedFile::fake()->createWithContent('arabic-books.pdf', $pdfContent);
    }

    public function test_admin_can_create_a_desktop_import_session(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this->actingAs($admin)->post(route('books.import-sessions.store'), [
            'pdf_file' => $this->makePdfUpload(),
        ]);

        $response->assertRedirect();

        $this->assertNotNull(app(BookImportSessionService::class)->get(
            basename(parse_url($response->headers->get('Location'), PHP_URL_PATH))
        ));
    }

    public function test_admin_can_confirm_preview_rows_and_upsert_books(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $subcategory = BookSubcategory::create([
            'name' => 'School',
        ]);

        Book::create([
            'code' => '9789953000001',
            'title' => 'Old Title',
            'sale_price' => 3.00,
            'quantity' => 1,
        ]);

        $session = app(BookImportSessionService::class)->createFromUpload($this->makePdfUpload());

        $response = $this->actingAs($admin)->post(route('books.import.confirm', $session['token']), [
            'book_subcategory_id' => $subcategory->id,
            'rows' => [
                [
                    'barcode' => '9789953000001',
                    'title' => 'ظƒطھط§ط¨ ط§ظ„ط±ظٹط§ط¶ظٹط§طھ',
                    'description' => 'ط§ظ„طµظپ ط§ظ„ط«ط§ظ„ط«',
                    'price' => '12.50',
                    'quantity' => 4,
                ],
                [
                    'barcode' => '9789953000002',
                    'title' => 'ط§ظ„ط¹ظ„ظˆظ…',
                    'description' => 'ظ†ط³ط®ط© ط¹ط±ط¨ظٹط©',
                    'price' => '8.25',
                    'quantity' => 0,
                ],
            ],
        ]);

        $response->assertRedirect(route('books.index'));

        $this->assertDatabaseHas('books', [
            'code' => '9789953000001',
            'title' => 'ظƒطھط§ط¨ ط§ظ„ط±ظٹط§ط¶ظٹط§طھ',
            'description' => 'ط§ظ„طµظپ ط§ظ„ط«ط§ظ„ط«',
            'sale_price' => 12.50,
            'quantity' => 4,
            'book_subcategory_id' => $subcategory->id,
        ]);

        $this->assertDatabaseHas('books', [
            'code' => '9789953000002',
            'title' => 'ط§ظ„ط¹ظ„ظˆظ…',
            'description' => 'ظ†ط³ط®ط© ط¹ط±ط¨ظٹط©',
            'sale_price' => 8.25,
            'quantity' => 0,
            'book_subcategory_id' => $subcategory->id,
        ]);
    }

    public function test_admin_can_confirm_preview_rows_with_blank_price(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
        $subcategory = BookSubcategory::create([
            'name' => 'School',
        ]);

        $session = app(BookImportSessionService::class)->createFromUpload($this->makePdfUpload());

        $response = $this->actingAs($admin)->post(route('books.import.confirm', $session['token']), [
            'book_subcategory_id' => $subcategory->id,
            'rows' => [
                [
                    'barcode' => '9789953000099',
                    'title' => 'Blank Price Book',
                    'description' => '',
                    'price' => '',
                    'quantity' => 2,
                ],
            ],
        ]);

        $response->assertRedirect(route('books.index'));

        $this->assertDatabaseHas('books', [
            'code' => '9789953000099',
            'title' => 'Blank Price Book',
            'sale_price' => null,
            'quantity' => 2,
            'book_subcategory_id' => $subcategory->id,
        ]);
    }
}
