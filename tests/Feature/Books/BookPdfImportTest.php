<?php

namespace Tests\Feature\Books;

use App\Models\Book;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BookPdfImportTest extends TestCase
{
    use RefreshDatabase;

    protected function makePdfUpload(): UploadedFile
    {
        $pdfContent = Pdf::loadHTML(<<<HTML
            <html>
                <body>
                    <div>Supplier Invoice</div>
                    <div>Barcode Description Price</div>
                    <div>9780000000001 Algebra Basics $12.50</div>
                    <div>9780000000002 Reading Skills $8.25</div>
                    <div>Total $20.75</div>
                </body>
            </html>
        HTML)->output();

        return UploadedFile::fake()->createWithContent('books.pdf', $pdfContent);
    }

    public function test_admin_can_import_books_from_text_based_pdf(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this->actingAs($admin)->post(route('books.import-pdf'), [
            'pdf_file' => $this->makePdfUpload(),
        ]);

        $response->assertRedirect(route('books.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('books', [
            'code' => '9780000000001',
            'title' => 'Algebra Basics',
            'sale_price' => 12.50,
            'quantity' => 0,
        ]);

        $this->assertDatabaseHas('books', [
            'code' => '9780000000002',
            'title' => 'Reading Skills',
            'sale_price' => 8.25,
            'quantity' => 0,
        ]);
    }

    public function test_admin_can_convert_pdf_to_xlsx_download(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this->actingAs($admin)->post(route('books.convert-pdf'), [
            'pdf_file' => $this->makePdfUpload(),
            'format' => 'xlsx',
        ]);

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('attachment;', $response->headers->get('content-disposition', ''));
    }

}
