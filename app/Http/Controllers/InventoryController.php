<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Book;
use App\Models\BookSubcategory;
use App\Models\InventoryItem;
use App\Models\InventorySession;
use App\Models\Stationery;
use App\Models\StationerySubcategory;
use App\Models\Supplier;
use App\Models\User;
use App\Services\UnifiedProductMetadataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $sessionQuery = InventorySession::with(['items.user', 'user', 'approver', 'supplier'])->latest();
        $selectedUserId = null;
        $selectedStatus = $request->string('approval_status')->toString();

        if (Auth::user()->role !== 'admin') {
            $sessionQuery->where('user_id', Auth::id());
            $selectedStatus = in_array($selectedStatus, ['approved', 'pending_approval'], true) ? $selectedStatus : '';
        } else {
            $selectedUserId = $request->integer('user_id') ?: null;

            if ($selectedUserId) {
                $sessionQuery->where('user_id', $selectedUserId);
            }
        }

        if (in_array($selectedStatus, ['approved', 'pending_approval'], true)) {
            $sessionQuery->where('status', $selectedStatus);
        }

        $sessions = $sessionQuery->get()->each(function (InventorySession $session) {
            $this->decorateSessionItems($session);
        });
        $sessionGroups = $sessions
            ->groupBy(function (InventorySession $session) {
                $sessionDate = $session->recorded_at
                    ?? $session->created_at
                    ?? ($session->date ? Carbon::parse($session->date) : null);

                return $sessionDate?->toDateString() ?? 'undated';
            })
            ->map(function ($group, string $dateKey) {
                $displayDate = $dateKey === 'undated'
                    ? 'Undated Sessions'
                    : Carbon::parse($dateKey)->format('F d, Y');

                return (object) [
                    'key' => $dateKey,
                    'label' => $displayDate,
                    'count' => $group->count(),
                    'sessions' => $group->values(),
                ];
            })
            ->values();
        $bookSubcategories = BookSubcategory::orderBy('name')->get(['id', 'name']);
        $stationerySubcategories = StationerySubcategory::orderBy('name')->get(['id', 'name']);
        $suppliers = Supplier::orderBy('name')->get(['id', 'name']);
        $sessionUsers = Auth::user()->role === 'admin'
            ? User::orderBy('name')->get(['id', 'name'])
            : collect();
        $canCreateInventoryItems = Auth::user()->can('create-inventory-items');
        $canReceiveSupplierDeliveries = Auth::user()->can('receive-supplier-deliveries');

        return view('inventory.index', compact(
            'sessions',
            'sessionGroups',
            'bookSubcategories',
            'stationerySubcategories',
            'suppliers',
            'sessionUsers',
            'selectedUserId',
            'selectedStatus',
            'canCreateInventoryItems',
            'canReceiveSupplierDeliveries'
        ));
    }

    public function show(InventorySession $session)
    {
        if (Auth::user()->role !== 'admin' && $session->user_id !== Auth::id()) {
            abort(403);
        }

        $session->load(['items.user', 'user', 'approver', 'supplier']);
        $this->decorateSessionItems($session);

        return view('inventory.show', compact('session'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'items' => 'required|array',
            'items.*.id' => 'required',
            'items.*.type' => 'required|in:book,stationery',
            'items.*.quantity' => 'required|integer|min:0',
            'items.*.sale_price' => 'nullable|numeric|min:0',
            'items.*.purchase_price' => 'nullable|numeric|min:0',
        ]);

        $isAdmin = Auth::user()->role === 'admin';

        $session = InventorySession::create([
            'user_id' => Auth::id(),
            'date' => $request->date,
            'recorded_at' => now(),
            'source' => 'manual_count',
            'status' => $isAdmin ? 'approved' : 'pending_approval',
            'approved_by' => $isAdmin ? Auth::id() : null,
            'approved_at' => $isAdmin ? now() : null,
        ]);

        foreach ($request->items as $item) {
            InventoryItem::create([
                'inventory_session_id' => $session->id,
                'user_id' => Auth::id(),
                'item_type' => $item['type'],
                'item_id' => $item['id'],
                'quantity' => $item['quantity'],
                'sale_price' => $item['sale_price'] !== null && $item['sale_price'] !== '' ? $item['sale_price'] : null,
                'purchase_price' => $item['purchase_price'] !== null && $item['purchase_price'] !== '' ? $item['purchase_price'] : null,
            ]);
        }

        if ($isAdmin) {
            return redirect()
                ->route('invoices.create', ['inventory_session_id' => $session->id])
                ->with('success', 'Inventory request approved and sent to a purchase invoice draft.');
        }

        return $this->redirectToIndexWithFilters($request, 'inventory.index')
            ->with('success', 'Inventory request sent to admin for approval.');
    }

    public function uploadImport(Request $request)
    {
        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,csv,txt|max:10240',
            'date' => 'nullable|date',
        ]);

        $rows = $this->parseImportFile($request->file('import_file'));
        $resolvedItems = $this->resolveImportedItems($rows);
        $isAdmin = Auth::user()->role === 'admin';

        $session = DB::transaction(function () use ($request, $resolvedItems, $isAdmin) {
            $date = $request->date ?? now()->toDateString();

            $session = InventorySession::create([
                'user_id' => Auth::id(),
                'date' => $date,
                'recorded_at' => now(),
                'source' => 'excel_import',
                'status' => $isAdmin ? 'approved' : 'pending_approval',
                'approved_by' => $isAdmin ? Auth::id() : null,
                'approved_at' => $isAdmin ? now() : null,
                'import_file_name' => $request->file('import_file')->getClientOriginalName(),
            ]);

            foreach ($resolvedItems as $item) {
                InventoryItem::create([
                    'inventory_session_id' => $session->id,
                    'user_id' => Auth::id(),
                    'item_type' => $item['item_type'],
                    'item_id' => $item['item_id'],
                    'quantity' => $item['quantity'],
                ]);
            }

            return $session;
        });

        if ($isAdmin) {
            return redirect()
                ->route('invoices.create', ['inventory_session_id' => $session->id])
                ->with('success', 'Import approved and sent to a purchase invoice draft.');
        }

        return $this->redirectToIndexWithFilters($request, 'inventory.index')
            ->with('success', 'Import uploaded successfully and is waiting for admin approval.');
    }

    public function approveImport(Request $request, InventorySession $session)
    {
        abort_unless(Auth::user()->role === 'admin', 403);
        abort_unless(in_array($session->source, ['excel_import', 'manual_count', 'supplier_delivery'], true), 422);

        if ($session->status !== 'approved') {
            $session->update([
                'status' => 'approved',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);
        }

        return $this->redirectToRouteWithQuery('invoices.create', ['inventory_session_id' => $session->id], $request->query())
            ->with('success', 'Inventory request approved. Complete the purchase invoice details now.');
    }

    public function storeSupplierDelivery(Request $request)
    {
        abort_unless($request->user()->can('receive-supplier-deliveries'), 403);

        $request->validate([
            'date' => 'required|date',
            'supplier_id' => 'required|exists:suppliers,id',
            'delivery_reference' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required',
            'items.*.type' => 'required|in:book,stationery',
            'items.*.quantity' => 'required|integer|min:0',
            'items.*.sale_price' => 'nullable|numeric|min:0',
            'items.*.purchase_price' => 'nullable|numeric|min:0',
        ]);

        $isAdmin = Auth::user()->role === 'admin';

        $session = InventorySession::create([
            'user_id' => Auth::id(),
            'supplier_id' => $request->supplier_id,
            'date' => $request->date,
            'recorded_at' => now(),
            'source' => 'supplier_delivery',
            'status' => $isAdmin ? 'approved' : 'pending_approval',
            'approved_by' => $isAdmin ? Auth::id() : null,
            'approved_at' => $isAdmin ? now() : null,
            'delivery_reference' => trim((string) $request->delivery_reference) ?: null,
        ]);

        foreach ($request->items as $item) {
            InventoryItem::create([
                'inventory_session_id' => $session->id,
                'user_id' => Auth::id(),
                'item_type' => $item['type'],
                'item_id' => $item['id'],
                'quantity' => $item['quantity'],
                'sale_price' => $item['sale_price'] !== null && $item['sale_price'] !== '' ? $item['sale_price'] : null,
                'purchase_price' => $item['purchase_price'] !== null && $item['purchase_price'] !== '' ? $item['purchase_price'] : null,
            ]);
        }

        if ($isAdmin) {
            return redirect()
                ->route('invoices.create', ['inventory_session_id' => $session->id])
                ->with('success', 'Supplier delivery verified and sent to a purchase invoice draft.');
        }

        return $this->redirectToIndexWithFilters($request, 'inventory.index')
            ->with('success', 'Supplier delivery check sent to admin for approval.');
    }

    public function searchProducts(Request $request)
    {
        $query = trim((string) $request->query('query', ''));
        if ($query === '') {
            return response()->json([]);
        }

        $tokens = $this->tokenizeProductSearch($query);
        if ($tokens === []) {
            return response()->json([]);
        }

        $booksQuery = Book::query()->select(['id', 'title as name', 'image_path', 'code', 'sale_price', 'purchase_price']);
        $this->applyProductSearchConstraints($booksQuery, 'title', $tokens);
        $books = $booksQuery->limit(50)->get();

        $stationeriesQuery = Stationery::query()->select(['id', 'name', 'image_path', 'code', 'sale_price', 'purchase_price']);
        $this->applyProductSearchConstraints($stationeriesQuery, 'name', $tokens);
        $stationeries = $stationeriesQuery->limit(50)->get();

        $booksArray = $books->map(fn ($book) => [
            'id' => $book->id,
            'type' => 'book',
            'name' => $book->name,
            'code' => $book->code,
            'image_url' => $book->image_path ? Storage::disk('public')->url($book->image_path) : null,
            'sale_price' => $book->sale_price,
            'purchase_price' => $book->purchase_price,
        ])->toArray();

        $stationeriesArray = $stationeries->map(fn ($stationery) => [
            'id' => $stationery->id,
            'type' => 'stationery',
            'name' => $stationery->name,
            'code' => $stationery->code,
            'image_url' => $stationery->image_path ? Storage::disk('public')->url($stationery->image_path) : null,
            'sale_price' => $stationery->sale_price,
            'purchase_price' => $stationery->purchase_price,
        ])->toArray();

        $results = $this->rankProductSearchResults(collect(array_merge($booksArray, $stationeriesArray)), $query)
            ->unique(fn (array $item) => $item['type'] . ':' . $item['id'])
            ->values()
            ->take(20);

        return response()->json($results);
    }

    public function print(InventorySession $session)
    {
        if (Auth::user()->role !== 'admin' && $session->user_id !== Auth::id()) {
            abort(403);
        }

        $session->load(['items.user', 'user', 'approver', 'supplier']);
        $this->decorateSessionItems($session);

        return view('inventory.print', compact('session'));
    }

    public function destroy(Request $request, InventorySession $session)
    {
        $this->authorizeInventoryDeletion($session);

        $session->delete();

        return $this->redirectToIndexWithFilters($request, 'inventory.index')
            ->with('success', 'Inventory session deleted successfully.');
    }

    public function destroySelected(Request $request)
    {
        $validated = $request->validate([
            'session_ids' => 'required|array|min:1',
            'session_ids.*' => 'integer|exists:inventory_sessions,id',
        ]);

        $query = InventorySession::whereIn('id', $validated['session_ids']);

        if (Auth::user()->role !== 'admin') {
            $query->where('user_id', Auth::id());
        }

        $deletedCount = (clone $query)->count();
        $query->delete();

        return $this->redirectToIndexWithFilters($request, 'inventory.index')
            ->with('success', $deletedCount . ' inventory session(s) deleted successfully.');
    }

    public function destroyAll(Request $request)
    {
        $query = InventorySession::query();

        if (Auth::user()->role !== 'admin') {
            $query->where('user_id', Auth::id());
        }

        $deletedCount = (clone $query)->count();
        $query->delete();

        return $this->redirectToIndexWithFilters($request, 'inventory.index')
            ->with('success', $deletedCount . ' inventory session(s) deleted successfully.');
    }

    public function createMissingProduct(Request $request)
    {
        abort_unless($request->user()->can('create-inventory-items'), 403);

        $validated = $request->validate([
            'type' => 'required|in:book,stationery',
            'code' => 'nullable|string|max:255',
            'name' => 'required|string|max:255',
            'subcategory_id' => 'nullable|integer',
            'description' => 'nullable|string|max:2000',
            'antoine_image_url' => 'nullable|url|max:2048',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'sale_price' => 'nullable|numeric|min:0|max:9999999.999',
            'purchase_price' => 'nullable|numeric|min:0|max:9999999.999',
        ]);

        $code = $this->normalizeCode($validated['code'] ?? '');

        if ($code !== '' && $this->catalogCodeExists($code)) {
            return response()->json([
                'message' => 'This code already exists in the catalog.',
            ], 422);
        }

        if ($validated['type'] === 'book') {
            $request->validate([
                'subcategory_id' => 'nullable|exists:book_subcategories,id',
            ]);

            $book = Book::create([
                'code' => $code !== '' ? $code : null,
                'code_assigned_at' => $code !== '' ? now() : null,
                'title' => trim($validated['name']),
                'description' => filled($validated['description'] ?? null) ? trim($validated['description']) : null,
                'image_path' => $request->hasFile('image')
                    ? $request->file('image')->store('products/books', 'public')
                    : $this->downloadAntoineImage($validated['antoine_image_url'] ?? null),
                'book_subcategory_id' => $validated['subcategory_id'] ?? null,
                'sale_price' => $validated['sale_price'] ?? null,
                'purchase_price' => $validated['purchase_price'] ?? null,
                'quantity' => 0,
            ]);
            app(UnifiedProductMetadataService::class)->refreshIdentity($book);

            return response()->json([
                'id' => $book->id,
                'type' => 'book',
                'name' => $book->title,
                'image_url' => $book->image_path ? Storage::disk('public')->url($book->image_path) : null,
                'code' => $book->code,
                'sale_price' => $book->sale_price,
                'purchase_price' => $book->purchase_price,
                'remaining_stock' => 0,
                'units' => [[
                    'name' => 'Piece',
                    'multiplier' => 1,
                    'sale_price' => null,
                    'purchase_price' => null,
                    'can_sell' => true,
                    'can_purchase' => true,
                    'is_default_sale' => true,
                    'is_default_purchase' => true,
                ]],
            ]);
        }

        $request->validate([
            'subcategory_id' => 'nullable|exists:stationery_subcategories,id',
        ]);

        $stationery = Stationery::create([
            'code' => $code !== '' ? $code : null,
            'code_assigned_at' => $code !== '' ? now() : null,
            'name' => trim($validated['name']),
            'image_path' => $request->hasFile('image')
                ? $request->file('image')->store('products/stationery', 'public')
                : $this->downloadAntoineImage($validated['antoine_image_url'] ?? null),
            'stationery_subcategory_id' => $validated['subcategory_id'] ?? null,
            'sale_price' => null,
            'purchase_price' => null,
            'quantity' => 0,
        ]);
        app(UnifiedProductMetadataService::class)->refreshIdentity($stationery);

        return response()->json([
            'id' => $stationery->id,
            'type' => 'stationery',
            'name' => $stationery->name,
            'image_url' => $stationery->image_path ? Storage::disk('public')->url($stationery->image_path) : null,
            'code' => $stationery->code,
            'sale_price' => null,
            'purchase_price' => null,
            'remaining_stock' => 0,
            'units' => [[
                'name' => 'Piece',
                'multiplier' => 1,
                'sale_price' => null,
                'purchase_price' => null,
                'can_sell' => true,
                'can_purchase' => true,
                'is_default_sale' => true,
                'is_default_purchase' => true,
            ]],
        ]);
    }

    private function downloadAntoineImage(?string $url): ?string
    {
        if (! filled($url)) return null;
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (! ($host === 'antoineonline.com'
            || str_ends_with($host, '.antoineonline.com')
            || $host === 'antoineonline-images-production.s3.eu-west-1.amazonaws.com')) {
            abort(422, 'Choose an image returned by Antoine.');
        }

        $response = Http::timeout(20)->connectTimeout(8)->get($url);
        $mime = strtolower((string) $response->header('Content-Type'));
        $extension = match (true) {
            str_contains($mime, 'image/jpeg') => 'jpg',
            str_contains($mime, 'image/png') => 'png',
            str_contains($mime, 'image/webp') => 'webp',
            default => null,
        };
        if (! $response->successful() || ! $extension || strlen($response->body()) > 5 * 1024 * 1024) {
            abort(422, 'The Antoine cover could not be downloaded or is unsupported.');
        }

        $path = 'products/books/'.uniqid('antoine_', true).'.'.$extension;
        Storage::disk('public')->put($path, $response->body());
        return $path;
    }

    protected function parseImportFile($file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        return match ($extension) {
            'csv', 'txt' => $this->parseCsvFile($file->getRealPath()),
            'xlsx' => $this->parseXlsxFile($file->getRealPath()),
            default => throw ValidationException::withMessages([
                'import_file' => 'Only .xlsx and .csv files are supported for inventory import.',
            ]),
        };
    }

    protected function parseCsvFile(string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            throw ValidationException::withMessages([
                'import_file' => 'The uploaded CSV file could not be opened.',
            ]);
        }

        $rows = [];
        while (($data = fgetcsv($handle)) !== false) {
            $rows[] = $data;
        }
        fclose($handle);

        return $this->extractRowsFromTable($rows);
    }

    protected function parseXlsxFile(string $path): array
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

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if (! $sheetXml) {
            throw ValidationException::withMessages([
                'import_file' => 'The Excel file does not contain a readable first sheet.',
            ]);
        }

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
                $rows[] = array_values($row);
            }
        }

        return $this->extractRowsFromTable($rows);
    }

    protected function extractRowsFromTable(array $rows): array
    {
        if (count($rows) < 2) {
            throw ValidationException::withMessages([
                'import_file' => 'The import file must include a header row and at least one item row.',
            ]);
        }

        $headers = array_map(fn ($header) => $this->normalizeHeader($header), $rows[0]);
        $codeIndex = $this->findHeaderIndex($headers, ['code', 'item_code', 'barcode']);
        $quantityIndex = $this->findHeaderIndex($headers, ['quantity', 'qty', 'count']);

        if ($codeIndex === null || $quantityIndex === null) {
            throw ValidationException::withMessages([
                'import_file' => 'The file must contain code and quantity columns.',
            ]);
        }

        $items = [];
        foreach (array_slice($rows, 1) as $lineNumber => $row) {
            $code = $this->normalizeCode($row[$codeIndex] ?? '');
            $quantity = (int) ($row[$quantityIndex] ?? 0);

            if ($code === '' && $quantity === 0) {
                continue;
            }

            if ($code === '' || $quantity <= 0) {
                throw ValidationException::withMessages([
                    'import_file' => 'Invalid import row near line ' . ($lineNumber + 2) . '. Each row needs a code and a quantity greater than zero.',
                ]);
            }

            $items[] = [
                'code' => $code,
                'quantity' => $quantity,
            ];
        }

        if ($items === []) {
            throw ValidationException::withMessages([
                'import_file' => 'No valid item rows were found in the uploaded file.',
            ]);
        }

        return $items;
    }

    protected function resolveImportedItems(array $rows): array
    {
        $catalog = [];
        $duplicates = [];

        foreach (Book::with('subcategory')->whereNotNull('code')->get() as $book) {
            $code = $this->normalizeCode($book->code);
            if ($code === '') {
                continue;
            }

            if (isset($catalog[$code])) {
                $duplicates[] = $code;
                continue;
            }

            $catalog[$code] = [
                'item_id' => $book->id,
                'item_type' => 'book',
                'name' => $book->title,
                'code' => $code,
            ];
        }

        foreach (Stationery::with('subcategory')->whereNotNull('code')->get() as $stationery) {
            $code = $this->normalizeCode($stationery->code);
            if ($code === '') {
                continue;
            }

            if (isset($catalog[$code])) {
                $duplicates[] = $code;
                continue;
            }

            $catalog[$code] = [
                'item_id' => $stationery->id,
                'item_type' => 'stationery',
                'name' => $stationery->name,
                'code' => $code,
            ];
        }

        if ($duplicates !== []) {
            throw ValidationException::withMessages([
                'import_file' => 'Duplicate item codes were found across your catalog: ' . implode(', ', array_unique($duplicates)) . '.',
            ]);
        }

        $aggregated = [];
        $missingCodes = [];

        foreach ($rows as $row) {
            $code = $row['code'];
            if (! isset($catalog[$code])) {
                $missingCodes[] = $code;
                continue;
            }

            $matched = $catalog[$code];
            $key = $matched['item_type'] . ':' . $matched['item_id'];

            if (! isset($aggregated[$key])) {
                $aggregated[$key] = $matched + ['quantity' => 0];
            }

            $aggregated[$key]['quantity'] += (int) $row['quantity'];
        }

        if ($missingCodes !== []) {
            throw ValidationException::withMessages([
                'import_file' => 'These codes do not exist in the system: ' . implode(', ', array_unique($missingCodes)) . '.',
            ]);
        }

        return array_values($aggregated);
    }

    protected function normalizeHeader($value): string
    {
        $header = strtolower(trim((string) $value));
        $header = preg_replace('/[^a-z0-9]+/', '_', $header);
        return trim($header, '_');
    }

    protected function normalizeCode($value): string
    {
        return strtoupper(trim((string) $value));
    }

    protected function catalogCodeExists(string $code): bool
    {
        return Book::whereRaw('UPPER(TRIM(code)) = ?', [$code])->exists()
            || Stationery::whereRaw('UPPER(TRIM(code)) = ?', [$code])->exists();
    }

    protected function decorateSessionItems(InventorySession $session): void
    {
        $bookIds = $session->items
            ->where('item_type', 'book')
            ->pluck('item_id')
            ->filter()
            ->unique()
            ->values();

        $stationeryIds = $session->items
            ->where('item_type', 'stationery')
            ->pluck('item_id')
            ->filter()
            ->unique()
            ->values();

        $books = Book::whereIn('id', $bookIds)
            ->get(['id', 'title', 'code'])
            ->keyBy('id');

        $stationeries = Stationery::whereIn('id', $stationeryIds)
            ->get(['id', 'name', 'code'])
            ->keyBy('id');

        $session->items->transform(function (InventoryItem $item) use ($books, $stationeries) {
            $product = $item->item_type === 'book'
                ? $books->get($item->item_id)
                : $stationeries->get($item->item_id);

            $item->setAttribute('display_name', $product?->title ?? $product?->name ?? 'Deleted Item');
            $item->setAttribute('display_code', $product?->code ?? 'N/A');

            return $item;
        });
    }

    protected function authorizeInventoryDeletion(InventorySession $session): void
    {
        if (Auth::user()->role !== 'admin' && $session->user_id !== Auth::id()) {
            abort(403);
        }
    }

    protected function findHeaderIndex(array $headers, array $accepted): ?int
    {
        foreach ($headers as $index => $header) {
            if (in_array($header, $accepted, true)) {
                return $index;
            }
        }

        return null;
    }

    protected function columnLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;

        foreach (str_split($letters) as $char) {
            $index = ($index * 26) + (ord($char) - 64);
        }

        return max($index - 1, 0);
    }
}
