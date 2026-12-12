<?php

namespace Tests\Feature\Books;

use App\Models\Book;
use App\Models\BookSubcategory;
use App\Models\User;
use App\Services\BookImportSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

class BookImportTest extends TestCase
{
    use RefreshDatabase;

    private function makeXlsxUpload(array $rows, string $filename = 'books.xlsx'): UploadedFile
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'book-import-xlsx');
        $zip = new ZipArchive();
        $zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $sharedStrings = [];
        $sharedIndex = [];
        $sheetRows = [];

        foreach ($rows as $rowNumber => $row) {
            $cells = [];

            foreach ($row as $columnIndex => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $cellReference = $this->columnIndexToLetters($columnIndex) . ($rowNumber + 1);

                if (is_numeric($value)) {
                    $cells[] = '<c r="' . $cellReference . '"><v>' . $value . '</v></c>';
                    continue;
                }

                $stringValue = (string) $value;
                if (! array_key_exists($stringValue, $sharedIndex)) {
                    $sharedIndex[$stringValue] = count($sharedStrings);
                    $sharedStrings[] = $stringValue;
                }

                $cells[] = '<c r="' . $cellReference . '" t="s"><v>' . $sharedIndex[$stringValue] . '</v></c>';
            }

            $sheetRows[] = '<row r="' . ($rowNumber + 1) . '">' . implode('', $cells) . '</row>';
        }

        $sharedStringsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . count($sharedStrings) . '" uniqueCount="' . count($sharedStrings) . '">'
            . collect($sharedStrings)->map(fn (string $value) => '<si><t>' . htmlspecialchars($value, ENT_XML1) . '</t></si>')->implode('')
            . '</sst>';

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            . implode('', $sheetRows)
            . '</sheetData></worksheet>';

        $zip->addFromString('xl/sharedStrings.xml', $sharedStringsXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $binary = file_get_contents($tempPath);
        @unlink($tempPath);

        return UploadedFile::fake()->createWithContent($filename, $binary ?: '');
    }

    private function columnIndexToLetters(int $columnIndex): string
    {
        $letters = '';
        $value = $columnIndex + 1;

        while ($value > 0) {
            $remainder = ($value - 1) % 26;
            $letters = chr(65 + $remainder) . $letters;
            $value = intdiv($value - 1, 26);
        }

        return $letters;
    }

    public function test_admin_can_import_books_from_csv_and_update_existing_codes(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $subcategory = BookSubcategory::create([
            'name' => 'School',
        ]);

        Book::create([
            'code' => '9780001',
            'title' => 'Old Title',
            'book_subcategory_id' => null,
            'sale_price' => 5.00,
            'quantity' => 1,
        ]);

        $file = UploadedFile::fake()->createWithContent(
            'books.csv',
            implode("\n", [
                'barcode,description,price,quantity,subcategory',
                '9780001,Updated Title,7.50,4,School',
                '9780002,New Book,9.99,3,School',
            ])
        );

        $response = $this->actingAs($admin)->post(route('books.import'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect(route('books.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('books', [
            'code' => '9780001',
            'title' => 'Updated Title',
            'sale_price' => 7.50,
            'quantity' => 4,
            'book_subcategory_id' => $subcategory->id,
        ]);

        $this->assertDatabaseHas('books', [
            'code' => '9780002',
            'title' => 'New Book',
            'sale_price' => 9.99,
            'quantity' => 3,
            'book_subcategory_id' => $subcategory->id,
        ]);
    }

    public function test_book_import_rounds_sale_prices_to_two_decimal_places(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $file = UploadedFile::fake()->createWithContent(
            'books.csv',
            implode("\n", [
                'barcode,title,price,quantity',
                '9780003,Rounded Price,7.567,1',
            ])
        );

        $this->actingAs($admin)->post(route('books.import'), [
            'import_file' => $file,
        ])->assertRedirect(route('books.index'));

        $this->assertDatabaseHas('books', [
            'code' => '9780003',
            'sale_price' => 7.57,
        ]);
    }

    public function test_admin_can_import_books_from_xlsx_without_series_column_values(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('ZipArchive is required for XLSX import tests.');
        }

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $file = $this->makeXlsxUpload([
            ['isbn', 'title', 'series', 'sale price'],
            ['9781111', 'Chemistry Basics', '', 12.75],
            ['9782222', 'Physics Basics', '', 15.50],
        ]);

        $response = $this->actingAs($admin)->post(route('books.import'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect(route('books.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('books', [
            'code' => '9781111',
            'title' => 'Chemistry Basics',
            'sale_price' => 12.75,
            'quantity' => 0,
        ]);

        $this->assertDatabaseHas('books', [
            'code' => '9782222',
            'title' => 'Physics Basics',
            'sale_price' => 15.50,
            'quantity' => 0,
        ]);
    }

    public function test_admin_can_import_books_from_xlsx_with_isbn_barcode_header_variant(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('ZipArchive is required for XLSX import tests.');
        }

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $file = $this->makeXlsxUpload([
            ['ISBN (Barcode)', 'Book', 'Series', 'Sale Price'],
            ['9783333', 'Biology Basics', '', 18.25],
        ], 'books-header-variant.xlsx');

        $response = $this->actingAs($admin)->post(route('books.import'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect(route('books.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('books', [
            'code' => '9783333',
            'title' => 'Biology Basics',
            'sale_price' => 18.25,
            'quantity' => 0,
        ]);
    }

    public function test_admin_can_import_books_when_title_header_is_misspelled_tile(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('ZipArchive is required for XLSX import tests.');
        }

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $file = $this->makeXlsxUpload([
            ['Tile', 'Barcode', 'Sale price'],
            ['Math et recherche PS3', '9789953976068', 12],
        ], 'book-1.xlsx');

        $this->actingAs($admin)->post(route('books.import'), [
            'import_file' => $file,
        ])->assertRedirect(route('books.index'));

        $this->assertDatabaseHas('books', [
            'code' => '9789953976068',
            'title' => 'Math et recherche PS3',
            'sale_price' => 12.00,
        ]);
    }

    public function test_admin_can_upload_spreadsheet_to_review_before_importing(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('ZipArchive is required for XLSX import tests.');
        }

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $file = $this->makeXlsxUpload([
            ['ISBN (Barcode)', 'Title', 'Series', 'Sale Price'],
            ['9784444', 'Grammar Basics', '', 21.00],
        ], 'review-books.xlsx');

        $response = $this->actingAs($admin)->post(route('books.import-sessions.spreadsheet'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect();

        $token = basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
        $session = app(BookImportSessionService::class)->get($token);

        $this->assertNotNull($session);
        $this->assertSame('spreadsheet', $session['source_type'] ?? null);
        $this->assertSame('ready', $session['status'] ?? null);
        $this->assertCount(1, $session['rows'] ?? []);
        $this->assertSame('9784444', $session['rows'][0]['barcode'] ?? null);
        $this->assertSame('Grammar Basics', $session['rows'][0]['title'] ?? null);
    }

    public function test_admin_can_upload_and_confirm_spreadsheet_rows_with_empty_barcodes(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('ZipArchive is required for XLSX import tests.');
        }

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $file = $this->makeXlsxUpload([
            ['Title', 'Sale Price', 'Barcode'],
            ['Je Joue et je decouvre GS T.1', 9.21, ''],
            ['Je Joue et je decouvre GS T.2', 5.31, ''],
        ], 'khoury.xlsx');

        $upload = $this->actingAs($admin)->post(route('books.import-sessions.spreadsheet'), [
            'import_file' => $file,
        ]);

        $upload->assertRedirect();
        $location = $upload->headers->get('Location');
        $token = basename((string) parse_url($location, PHP_URL_PATH));
        $subcategory = BookSubcategory::query()->create(['name' => 'Imported']);

        $this->actingAs($admin)->post(route('books.import.confirm', $token), [
            'book_subcategory_id' => $subcategory->id,
            'rows_payload' => json_encode([
                ['barcode' => '', 'title' => 'Je Joue et je decouvre GS T.1', 'description' => '', 'price' => '9.21', 'quantity' => ''],
                ['barcode' => '', 'title' => 'Je Joue et je decouvre GS T.2', 'description' => '', 'price' => '5.31', 'quantity' => ''],
            ]),
        ])->assertRedirect(route('books.index'));

        $this->assertDatabaseHas('books', [
            'title' => 'Je Joue et je decouvre GS T.1',
            'code' => null,
            'sale_price' => 9.21,
        ]);
        $this->assertDatabaseHas('books', [
            'title' => 'Je Joue et je decouvre GS T.2',
            'code' => null,
            'sale_price' => 5.31,
        ]);
    }

    public function test_admin_can_import_isbn_series_title_prix_excel_shape(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('ZipArchive is required for XLSX import tests.');
        }

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $file = $this->makeXlsxUpload([
            ['ISBN', 'serie', 'title', 'prix'],
            ['9786666', 'Collection A', 'Grammar', 13.50],
            ['9787777', '', 'Reading', 9.25],
        ], 'isbn-serie-prix.xlsx');

        $response = $this->actingAs($admin)->post(route('books.import-sessions.spreadsheet'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect();

        $token = basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
        $session = app(BookImportSessionService::class)->get($token);

        $this->assertNotNull($session);
        $this->assertCount(2, $session['rows'] ?? []);
        $this->assertSame('9786666', $session['rows'][0]['barcode'] ?? null);
        $this->assertSame('Collection A Grammar', $session['rows'][0]['title'] ?? null);
        $this->assertSame(13.5, $session['rows'][0]['price'] ?? null);
        $this->assertSame('9787777', $session['rows'][1]['barcode'] ?? null);
        $this->assertSame('Reading', $session['rows'][1]['title'] ?? null);
        $this->assertSame(9.25, $session['rows'][1]['price'] ?? null);
    }

    public function test_admin_can_import_price_from_prix_2026_header_variant(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('ZipArchive is required for XLSX import tests.');
        }

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $file = $this->makeXlsxUpload([
            ['ISBN', 'serie', 'title', 'prix 2026'],
            ['9789999', 'Collection C', 'Science', 19.75],
        ], 'prix-2026.xlsx');

        $response = $this->actingAs($admin)->post(route('books.import-sessions.spreadsheet'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect();

        $token = basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
        $session = app(BookImportSessionService::class)->get($token);

        $this->assertNotNull($session);
        $this->assertCount(1, $session['rows'] ?? []);
        $this->assertSame(19.75, $session['rows'][0]['price'] ?? null);
    }

    public function test_admin_can_upload_spreadsheet_when_header_is_not_in_first_row(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('ZipArchive is required for XLSX import tests.');
        }

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $file = $this->makeXlsxUpload([
            ['Supplier Price List May 2026'],
            ['ISBN (Barcode)', 'Title', 'Series', 'Sale Price'],
            ['9785555', 'Reading Basics', '', 11.50],
        ], 'offset-header.xlsx');

        $response = $this->actingAs($admin)->post(route('books.import-sessions.spreadsheet'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect();

        $token = basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
        $session = app(BookImportSessionService::class)->get($token);

        $this->assertNotNull($session);
        $this->assertCount(1, $session['rows'] ?? []);
        $this->assertSame('9785555', $session['rows'][0]['barcode'] ?? null);
        $this->assertSame('Reading Basics', $session['rows'][0]['title'] ?? null);
    }

    public function test_old_xls_upload_returns_clear_conversion_message(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $file = UploadedFile::fake()->createWithContent('legacy-books.xls', 'legacy excel binary');

        $response = $this->actingAs($admin)
            ->from(route('books.index'))
            ->post(route('books.import-sessions.spreadsheet'), [
                'import_file' => $file,
            ]);

        $response->assertRedirect(route('books.index'));
        $response->assertSessionHasErrors([
            'import_file' => 'Old Excel .xls files are not supported yet. Please open the file in Excel and save it as .xlsx, then upload it again.',
        ]);
    }
}
