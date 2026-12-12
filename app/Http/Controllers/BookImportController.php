<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookSubcategory;
use App\Services\BookImportSessionService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;
use ZipArchive;

class BookImportController extends Controller
{
    public function __construct(
        private readonly BookImportSessionService $sessions
    ) {
    }

    public function storeSession(Request $request)
    {
        $request->validate([
            'pdf_file' => 'required|file|mimes:pdf|max:20480',
        ]);

        $session = $this->sessions->createFromUpload($request->file('pdf_file'));

        return redirect()->route('books.import.review', ['token' => $session['token']])
            ->with('success', 'PDF uploaded. Open the desktop importer to extract Arabic titles, barcodes, and prices.');
    }

    public function importCsv(Request $request)
    {
        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,xls,csv,txt|max:10240',
        ]);

        $rows = $this->parseImportFile($request->file('import_file'));

        foreach ($rows as $row) {
            $this->upsertImportedBook($row);
        }

        return redirect()->route('books.index')
            ->with('success', 'Books imported successfully.');
    }

    public function storeSpreadsheetSession(Request $request)
    {
        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,xls,csv,txt|max:10240',
        ]);

        $rows = $this->parseImportFile($request->file('import_file'));
        $session = $this->sessions->createFromSpreadsheetUpload($request->file('import_file'), $rows);

        return redirect()->route('books.import.review', ['token' => $session['token']])
            ->with('success', 'Spreadsheet uploaded. Review and organize the books before sending them into the project.');
    }

    public function importPdf(Request $request)
    {
        $request->validate([
            'pdf_file' => 'required|file|mimes:pdf|max:20480',
        ]);

        $rows = $this->extractRowsFromPdf($request->file('pdf_file')->getRealPath());

        foreach ($rows as $row) {
            $this->upsertImportedBook($row);
        }

        return redirect()->route('books.index')
            ->with('success', 'Books imported successfully from PDF.');
    }

    public function convertPdf(Request $request)
    {
        $request->validate([
            'pdf_file' => 'required|file|mimes:pdf|max:20480',
        ]);

        $rows = $this->extractRowsFromPdf($request->file('pdf_file')->getRealPath(), requireBarcode: false);
        $content = $this->buildXlsxContent($rows);

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename=books-import.xlsx',
        ]);
    }

    public function review(string $token)
    {
        $session = $this->sessions->get($token);
        abort_if(! $session, 404);

        $isPdfSession = ($session['source_type'] ?? 'pdf') === 'pdf';

        $subcategories = BookSubcategory::orderBy('name')->get(['id', 'name']);

        return view('books.import-review', [
            'sessionData' => $session,
            'subcategories' => $subcategories,
            'token' => $token,
            'desktopLaunchUrl' => $isPdfSession ? $this->sessions->protocolLaunchUrl($token) : null,
            'stateFilePath' => $isPdfSession ? $this->sessions->stateAbsolutePath($token) : null,
        ]);
    }

    public function launchDesktop(string $token)
    {
        $session = $this->sessions->get($token);
        abort_if(! $session, 404);

        $python = $this->resolvePythonBinary();
        if ($python === null) {
            return back()->withErrors([
                'desktop_importer' => 'Python launcher was not found. Run the local setup script first.',
            ]);
        }

        $script = base_path('tools/book_importer/book_importer_app.py');
        if (! is_file($script)) {
            return back()->withErrors([
                'desktop_importer' => 'Desktop importer app file is missing.',
            ]);
        }

        $configPath = $this->sessions->desktopConfigAbsolutePath();
        if (! is_file($configPath)) {
            @mkdir(dirname($configPath), 0777, true);
            file_put_contents($configPath, json_encode([
                'tesseract_path' => config('services.desktop_book_importer.tesseract_path'),
                'poppler_path' => config('services.desktop_book_importer.poppler_path'),
                'default_language' => 'ara+eng',
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        }

        $arguments = [
            $script,
            '--input', $this->sessions->sourcePdfAbsolutePath($token),
            '--state', $this->sessions->stateAbsolutePath($token),
            '--config', $configPath,
            '--session', $token,
        ];

        $process = new Process([
            'powershell',
            '-NoProfile',
            '-ExecutionPolicy',
            'Bypass',
            '-Command',
            $this->buildPowerShellLaunchCommand($python, $arguments),
        ]);

        $process->run();

        if (! $process->isSuccessful()) {
            $this->sessions->updateStatus($token, 'failed', [
                'error' => trim($process->getErrorOutput() ?: $process->getOutput()),
            ]);

            return back()->withErrors([
                'desktop_importer' => 'The desktop importer could not be opened from Laravel.',
            ]);
        }

        $this->sessions->updateStatus($token, 'desktop-opened', [
            'error' => null,
        ]);

        return back()->with('success', 'Desktop importer opened. Finish extraction there, then refresh this page for review.');
    }

    public function confirm(Request $request, string $token)
    {
        $session = $this->sessions->get($token);
        abort_if(! $session, 404);

        $rows = $this->extractReviewRows($request);
        $batchSubcategoryId = $request->input('book_subcategory_id');

        $validator = Validator::make([
            'rows' => $rows,
            'book_subcategory_id' => $batchSubcategoryId,
        ], [
            'rows' => 'required|array|min:1',
            'rows.*.barcode' => ['nullable', 'string', 'max:255'],
            'rows.*.title' => ['required', 'string', 'max:255'],
            'rows.*.description' => ['nullable', 'string'],
            'rows.*.price' => ['nullable', 'numeric', 'min:0'],
            'rows.*.quantity' => ['nullable', 'integer', 'min:0'],
            'book_subcategory_id' => ['required', Rule::exists('book_subcategories', 'id')],
        ]);

        $validator->after(function ($validator) use ($rows) {
            $barcodes = collect($rows)
                ->pluck('barcode')
                ->map(fn ($barcode) => trim((string) $barcode))
                ->filter();

            $duplicates = $barcodes->duplicates()->unique()->values();
            if ($duplicates->isNotEmpty()) {
                $validator->errors()->add('rows', 'Duplicate barcodes detected in the preview: ' . $duplicates->implode(', '));
            }
        });

        $validated = $validator->validate();

        DB::transaction(function () use ($validated, $token) {
            foreach ($validated['rows'] as $row) {
                $price = Arr::get($row, 'price');

                $payload = [
                    'title' => trim($row['title']),
                    'description' => filled($row['description'] ?? null) ? trim($row['description']) : null,
                    'book_subcategory_id' => (int) $validated['book_subcategory_id'],
                    'sale_price' => $price === null || $price === '' ? null : round((float) $price, 3),
                ];

                // A catalog import often contains metadata only. Do not reset
                // stock unless a quantity was actually supplied by the user.
                if (array_key_exists('quantity', $row) && $row['quantity'] !== '' && $row['quantity'] !== null) {
                    $payload['quantity'] = (int) $row['quantity'];
                }

                $barcode = trim((string) ($row['barcode'] ?? ''));

                if ($barcode === '') {
                    Book::create(array_merge($payload, ['code' => null]));
                } else {
                    Book::updateOrCreate(['code' => $barcode], $payload);
                }
            }

            $this->sessions->updateStatus($token, 'imported', [
                'rows' => $validated['rows'],
                'error' => null,
            ]);
        });

        return redirect()->route('books.index')
            ->with('success', 'Books imported successfully from the desktop extraction preview.');
    }

    private function extractReviewRows(Request $request): array
    {
        $payload = $request->input('rows_payload');
        if (is_string($payload) && trim($payload) !== '') {
            $decoded = json_decode($payload, true);

            return is_array($decoded) ? $decoded : [];
        }

        $rows = $request->input('rows', []);

        return is_array($rows) ? $rows : [];
    }

    private function resolvePythonBinary(): ?string
    {
        $configured = config('services.desktop_book_importer.python_bin');
        $candidates = array_filter([
            $configured,
            'C:\\Python313\\pythonw.exe',
            'C:\\Python313\\python.exe',
            getenv('LOCALAPPDATA') ? getenv('LOCALAPPDATA') . '\\Programs\\Python\\Python313\\pythonw.exe' : null,
            getenv('LOCALAPPDATA') ? getenv('LOCALAPPDATA') . '\\Programs\\Python\\Python313\\python.exe' : null,
            'pythonw',
            'python',
        ]);

        foreach ($candidates as $candidate) {
            if (in_array($candidate, ['python', 'pythonw'], true)) {
                return $candidate;
            }

            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function buildPowerShellLaunchCommand(string $python, array $arguments): string
    {
        $quotedArguments = implode(', ', array_map([$this, 'quoteForPowerShell'], $arguments));

        return 'Start-Process -FilePath ' . $this->quoteForPowerShell($python)
            . ' -ArgumentList @(' . $quotedArguments . ')'
            . ' -WorkingDirectory ' . $this->quoteForPowerShell(base_path());
    }

    private function quoteForPowerShell(string $value): string
    {
        return "'" . str_replace("'", "''", $value) . "'";
    }

    private function parseImportFile($file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        return match ($extension) {
            'csv', 'txt' => $this->parseDelimitedImportFile($file->getRealPath()),
            'xlsx' => $this->parseXlsxImportFile($file->getRealPath()),
            'xls' => throw ValidationException::withMessages([
                'import_file' => 'Old Excel .xls files are not supported yet. Please open the file in Excel and save it as .xlsx, then upload it again.',
            ]),
            default => throw ValidationException::withMessages([
                'import_file' => 'Only Excel (.xlsx), CSV, and TXT files are supported for book import.',
            ]),
        };
    }

    private function parseDelimitedImportFile(string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            throw ValidationException::withMessages([
                'import_file' => 'The uploaded import file could not be opened.',
            ]);
        }

        $table = [];
        while (($row = fgetcsv($handle)) !== false) {
            $table[] = $row;
        }
        fclose($handle);

        return $this->parseTableRows($table);
    }

    private function parseXlsxImportFile(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw ValidationException::withMessages([
                'import_file' => 'Excel import needs the PHP zip extension. For now, please upload the file as CSV or enable php_zip.',
            ]);
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw ValidationException::withMessages([
                'import_file' => 'The uploaded Excel file could not be opened.',
            ]);
        }

        $sharedStrings = [];
        $sharedStringsXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedStringsXml) {
            $sharedXml = simplexml_load_string($sharedStringsXml);
            $sharedNodes = $sharedXml ? $sharedXml->xpath('//*[local-name()="si"]') : [];
            foreach ($sharedNodes as $node) {
                $texts = $node->xpath('.//*[local-name()="t"]') ?: [];
                $sharedStrings[] = collect($texts)->map(fn ($text) => (string) $text)->implode('');
            }
        }

        $worksheetFiles = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (is_string($name) && preg_match('#^xl/worksheets/[^/]+\.xml$#i', $name)) {
                $worksheetFiles[] = $name;
            }
        }

        sort($worksheetFiles, SORT_NATURAL | SORT_FLAG_CASE);

        $tables = [];
        foreach ($worksheetFiles as $worksheetFile) {
            $sheetXml = $zip->getFromName($worksheetFile);
            if (! $sheetXml) {
                continue;
            }

            $table = $this->extractWorksheetRows($sheetXml, $sharedStrings);
            if ($table !== []) {
                $tables[] = $table;
            }
        }

        $zip->close();

        if ($tables === []) {
            throw ValidationException::withMessages([
                'import_file' => 'The Excel file does not contain a readable first sheet.',
            ]);
        }

        $lastException = null;

        foreach ($tables as $table) {
            try {
                return $this->parseTableRows($table);
            } catch (ValidationException $exception) {
                $messages = $exception->errors()['import_file'] ?? [];
                $primaryMessage = is_array($messages) ? ($messages[0] ?? null) : null;

                if ($primaryMessage === 'The import file must include barcode and description/title columns.') {
                    $lastException = $exception;
                    continue;
                }

                throw $exception;
            }
        }

        throw $lastException ?? ValidationException::withMessages([
            'import_file' => 'The import file must include barcode and description/title columns.',
        ]);
    }

    private function extractWorksheetRows(string $sheetXml, array $sharedStrings): array
    {
        $sheet = simplexml_load_string($sheetXml);
        $rowNodes = $sheet ? $sheet->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') : [];
        $rows = [];

        foreach ($rowNodes as $rowNode) {
            $row = [];
            $cellNodes = $rowNode->xpath('./*[local-name()="c"]') ?: [];

            foreach ($cellNodes as $cell) {
                $reference = (string) $cell['r'];
                $column = preg_replace('/\d+/', '', $reference);
                $columnIndex = $this->columnLettersToIndex($column);
                $type = (string) $cell['t'];
                $valueNodes = $cell->xpath('./*[local-name()="v"]') ?: [];
                $value = isset($valueNodes[0]) ? (string) $valueNodes[0] : '';

                if ($type === 's') {
                    $value = $sharedStrings[(int) $value] ?? '';
                } elseif ($type === 'inlineStr') {
                    $textNodes = $cell->xpath('./*[local-name()="is"]/*[local-name()="t"]') ?: [];
                    $value = collect($textNodes)->map(fn ($text) => (string) $text)->implode('');
                }

                $row[$columnIndex] = trim((string) $value);
            }

            if ($row !== []) {
                ksort($row);
                $rows[] = $this->expandSpreadsheetRow($row);
            }
        }

        return $rows;
    }

    private function expandSpreadsheetRow(array $row): array
    {
        $maxIndex = max(array_keys($row));
        $denseRow = array_fill(0, $maxIndex + 1, '');

        foreach ($row as $index => $value) {
            $denseRow[$index] = $value;
        }

        return $denseRow;
    }

    private function parseTableRows(array $table): array
    {
        if (count($table) < 2) {
            throw ValidationException::withMessages([
                'import_file' => 'The import file must include a header row and at least one data row.',
            ]);
        }

        $headerRowIndex = $this->detectHeaderRowIndex($table);
        if ($headerRowIndex === null) {
            throw ValidationException::withMessages([
                'import_file' => 'The import file must include barcode and description/title columns.',
            ]);
        }

        $headers = collect($table[$headerRowIndex])->map(fn ($header) => $this->normalizeHeader((string) $header));
        $barcodeIndex = $this->findHeaderIndex($headers, ['barcode', 'code', 'isbn', 'isbn13', 'isbn_13', 'isbn_barcode', 'item_code', 'ean', 'باركود', 'رمز']);
        $titleIndex = $this->findHeaderIndex($headers, ['title', 'tile', 'titre', 'book_title', 'name', 'book', 'item_name', 'product_name', 'عنوان', 'اسم', 'كتاب']);
        $seriesIndex = $this->findHeaderIndex($headers, ['series', 'serie', 'série', 'book_series', 'series_name']);
        $descriptionIndex = $this->findHeaderIndex($headers, ['description', 'description_title', 'desc', 'details', 'وصف', 'بيان']);
        $priceIndex = $this->findHeaderIndex($headers, ['price', 'sale_price', 'sale price', 'amount', 'prix', 'prix_2026', 'سعر', 'السعر', 'ثمن']);
        $quantityIndex = $this->findHeaderIndex($headers, ['quantity', 'qty', 'count', 'كمية', 'عدد']);
        $subcategoryIndex = $this->findHeaderIndex($headers, ['subcategory', 'category', 'group', 'classification']);

        return collect(array_slice($table, $headerRowIndex + 1))
            ->map(function (array $row) use ($barcodeIndex, $titleIndex, $seriesIndex, $descriptionIndex, $priceIndex, $quantityIndex, $subcategoryIndex) {
                $description = $descriptionIndex !== null ? trim((string) ($row[$descriptionIndex] ?? '')) : null;
                $title = $titleIndex !== null ? trim((string) ($row[$titleIndex] ?? '')) : '';
                $series = $seriesIndex !== null ? trim((string) ($row[$seriesIndex] ?? '')) : '';
                $combinedTitle = trim(implode(' ', array_filter([$series, $title], fn ($value) => $value !== '')));

                return [
                    'barcode' => trim((string) ($row[$barcodeIndex] ?? '')),
                    'title' => $combinedTitle !== '' ? $combinedTitle : ($title !== '' ? $title : (string) $description),
                    'description' => $description,
                    'price' => $priceIndex !== null ? $this->normalizePrice($row[$priceIndex] ?? null) : null,
                    'quantity' => $quantityIndex !== null ? max(0, (int) ($row[$quantityIndex] ?? 0)) : null,
                    'subcategory' => $subcategoryIndex !== null ? trim((string) ($row[$subcategoryIndex] ?? '')) : null,
                ];
            })
            ->filter(fn (array $row) => filled($row['title']))
            ->values()
            ->all();
    }

    private function detectHeaderRowIndex(array $table): ?int
    {
        $maxRowsToScan = min(count($table), 10);

        for ($index = 0; $index < $maxRowsToScan; $index++) {
            $headers = collect($table[$index] ?? [])->map(fn ($header) => $this->normalizeHeader((string) $header));
            $barcodeIndex = $this->findHeaderIndex($headers, ['barcode', 'code', 'isbn', 'isbn13', 'isbn_13', 'isbn_barcode', 'item_code', 'ean', 'باركود', 'رمز']);
            $titleIndex = $this->findHeaderIndex($headers, ['title', 'tile', 'titre', 'book_title', 'name', 'book', 'item_name', 'product_name', 'عنوان', 'اسم', 'كتاب']);
            $descriptionIndex = $this->findHeaderIndex($headers, ['description', 'description_title', 'desc', 'details', 'وصف', 'بيان']);

            if ($barcodeIndex !== null && ($titleIndex !== null || $descriptionIndex !== null)) {
                return $index;
            }
        }

        return null;
    }

    private function extractRowsFromPdf(string $path, bool $requireBarcode = true): array
    {
        $python = $this->resolvePythonBinary();
        if ($python === null) {
            throw ValidationException::withMessages([
                'pdf_file' => 'Python is required for PDF extraction.',
            ]);
        }

        $script = base_path('tools/book_importer/extract_book_rows.py');
        $configPath = $this->sessions->desktopConfigAbsolutePath();
        $process = new Process([
            str_ends_with(strtolower($python), 'pythonw.exe') ? str_replace('pythonw.exe', 'python.exe', $python) : $python,
            $script,
            '--input',
            $path,
            '--config',
            $configPath,
        ]);
        $process->run();

        if (! $process->isSuccessful()) {
            throw ValidationException::withMessages([
                'pdf_file' => trim($process->getErrorOutput() ?: $process->getOutput()) ?: 'PDF extraction failed.',
            ]);
        }

        $payload = json_decode($process->getOutput(), true);
        if (! is_array($payload) || ! is_array($payload['rows'] ?? null)) {
            throw ValidationException::withMessages([
                'pdf_file' => 'The PDF extractor did not return readable rows.',
            ]);
        }

        return collect($payload['rows'])
            ->map(fn (array $row) => [
                'barcode' => trim((string) ($row['barcode'] ?? '')),
                'title' => trim((string) ($row['title'] ?? $row['description'] ?? '')),
                'description' => filled($row['description'] ?? null) ? trim((string) $row['description']) : null,
                'price' => $this->normalizePrice($row['price'] ?? null),
                'quantity' => array_key_exists('quantity', $row) ? max(0, (int) $row['quantity']) : null,
                'subcategory' => null,
            ])
            ->filter(fn (array $row) => filled($row['title']) && (! $requireBarcode || filled($row['barcode'])))
            ->values()
            ->all();
    }

    private function buildXlsxContent(array $rows): string
    {
        $headers = ['barcode', 'title', 'description', 'price', 'quantity', 'subcategory'];
        $sheetRows = array_merge([$headers], array_map(fn (array $row) => [
            $row['barcode'] ?? '',
            $row['title'] ?? '',
            $row['description'] ?? '',
            $row['price'] ?? '',
            $row['quantity'] ?? '',
            $row['subcategory'] ?? '',
        ], $rows));

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($sheetRows as $rowIndex => $row) {
            $excelRow = $rowIndex + 1;
            $sheetXml .= '<row r="' . $excelRow . '">';

            foreach (array_values($row) as $columnIndex => $value) {
                $cell = $this->excelColumnName($columnIndex + 1) . $excelRow;

                if (is_numeric($value) && $value !== '') {
                    $sheetXml .= '<c r="' . $cell . '"><v>' . htmlspecialchars((string) $value, ENT_XML1) . '</v></c>';
                    continue;
                }

                $sheetXml .= '<c r="' . $cell . '" t="inlineStr"><is><t>'
                    . htmlspecialchars((string) $value, ENT_XML1)
                    . '</t></is></c>';
            }

            $sheetXml .= '</row>';
        }

        $sheetXml .= '</sheetData></worksheet>';

        $tempPath = tempnam(sys_get_temp_dir(), 'books-import-');
        $zip = new ZipArchive();
        $zip->open($tempPath, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Books" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $content = (string) file_get_contents($tempPath);
        @unlink($tempPath);

        return $content;
    }

    private function excelColumnName(int $column): string
    {
        $name = '';

        while ($column > 0) {
            $column--;
            $name = chr(65 + ($column % 26)) . $name;
            $column = intdiv($column, 26);
        }

        return $name;
    }

    private function upsertImportedBook(array $row): void
    {
        $subcategoryId = null;

        if (filled($row['subcategory'] ?? null)) {
            $subcategoryId = BookSubcategory::firstOrCreate([
                'name' => trim((string) $row['subcategory']),
            ])->id;
        }

        $payload = [
            'title' => trim((string) $row['title']),
            'description' => filled($row['description'] ?? null) ? trim((string) $row['description']) : null,
            'book_subcategory_id' => $subcategoryId,
            'sale_price' => isset($row['price']) && $row['price'] !== null
                ? round((float) $row['price'], 3)
                : null,
        ];

        if (array_key_exists('quantity', $row) && $row['quantity'] !== '' && $row['quantity'] !== null) {
            $payload['quantity'] = (int) $row['quantity'];
        }

        $barcode = trim((string) ($row['barcode'] ?? ''));

        if ($barcode === '') {
            Book::create(array_merge($payload, ['code' => null]));
        } else {
            Book::updateOrCreate(['code' => $barcode], $payload);
        }
    }

    private function normalizeHeader(string $value): string
    {
        $header = strtolower(trim($value));
        $header = preg_replace('/[^\p{L}\p{N}]+/u', '_', $header);

        return trim((string) $header, '_');
    }

    private function findHeaderIndex(Collection $headers, array $aliases): ?int
    {
        $aliases = collect($aliases)
            ->map(fn ($alias) => $this->normalizeHeader($alias))
            ->filter()
            ->values();

        $index = $headers->search(fn ($header) => $aliases->contains($header));

        return $index === false ? null : $index;
    }

    private function normalizePrice(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        $normalized = preg_replace('/[^0-9.,]/', '', str_replace('ظ ', '0', str_replace('ظ،', '1', str_replace('ظ¢', '2', str_replace('ظ£', '3', str_replace('ظ¤', '4', str_replace('ظ¥', '5', str_replace('ظ¦', '6', str_replace('ظ§', '7', str_replace('ظ¨', '8', str_replace('ظ©', '9', (string) $value)))))))))));
        if (! is_string($normalized) || trim($normalized) === '') {
            return null;
        }

        return round((float) str_replace(',', '.', $normalized), 3);
    }

    private function columnLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;

        foreach (str_split($letters) as $char) {
            $index = ($index * 26) + (ord($char) - 64);
        }

        return $index - 1;
    }
}
