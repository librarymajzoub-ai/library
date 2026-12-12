<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookSubcategory;
use App\Models\BookSchool;
use App\Models\BookClass;
use App\Models\ProductClassification;
use App\Models\ProductLegacyKey;
use App\Models\ProductUnit;
use App\Models\Stationery;
use App\Services\UnifiedProductMetadataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

class BookController extends Controller
{
    private const SUBCATEGORY_FILTER_NEEDS_CLEANUP = '__uncategorized__';

    public function index(Request $request)
    {
        $query = Book::query()
            ->select(['id', 'title', 'image_path', 'code', 'code_assigned_at', 'quantity', 'sale_price', 'book_subcategory_id', 'school_names', 'grade_names'])
            ->with('subcategory:id,name');

        $duplicateBaseQuery = Book::query()
            ->selectRaw('LOWER(TRIM(title)) as normalized_title, COUNT(*) as duplicate_count')
            ->groupBy(DB::raw('LOWER(TRIM(title))'))
            ->having('duplicate_count', '>', 1);

        $duplicateTitles = collect();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                    ->orWhere('code', 'like', '%' . $request->search . '%')
                    ->orWhere('school_names', 'like', '%' . $request->search . '%')
                    ->orWhere('grade_names', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('school')) {
            $query->whereJsonContains('school_names', $request->school);
        }

        if ($request->filled('grade')) {
            $query->whereJsonContains('grade_names', $request->grade);
        }

        if ($request->filled('subcategory')) {
            if ($request->subcategory === self::SUBCATEGORY_FILTER_NEEDS_CLEANUP) {
                $query->where(function ($builder) {
                    $builder->whereNull('book_subcategory_id')
                        ->orWhereHas('subcategory', function ($subcategoryQuery) {
                            $subcategoryQuery->whereRaw("TRIM(COALESCE(name, '')) = ''")
                                ->orWhereRaw("LOWER(TRIM(name)) in ('misc', 'miscellaneous')");
                        });
                });
            } else {
                $query->where('book_subcategory_id', $request->subcategory);
            }
        }

        if (config('features.unified_product_catalog') && $request->filled('classification')) {
            $query->whereIn('books.id', ProductLegacyKey::query()
                ->select('legacy_id')
                ->where('legacy_type', 'book')
                ->whereHas('product.classifications', fn ($classificationQuery) => $classificationQuery
                    ->whereKey($request->integer('classification'))));
        }

        if ($request->filled('stock_level')) {
            match ($request->stock_level) {
                'out' => $query->where('quantity', '<=', 0),
                'low' => $query->whereBetween('quantity', [1, 9]),
                'available' => $query->where('quantity', '>', 0),
                'healthy' => $query->where('quantity', '>=', 10),
                default => null,
            };
        }

        if ($request->get('image_status') === 'missing') {
            $query->where(function ($builder) {
                $builder->whereNull('image_path')->orWhere('image_path', '');
            });
        } elseif ($request->get('image_status') === 'present') {
            $query->whereNotNull('image_path')->where('image_path', '!=', '');
        }

        if ($request->boolean('duplicates_only')) {
            $duplicateTitles = (clone $duplicateBaseQuery)->pluck('duplicate_count', 'normalized_title');

            if ($duplicateTitles->isEmpty()) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn(DB::raw('LOWER(TRIM(title))'), $duplicateTitles->keys()->all());
            }
        }

        match ($request->get('sort')) {
            'code_recent' => $query
                ->orderByRaw('code_assigned_at IS NULL')
                ->orderByDesc('code_assigned_at')
                ->orderBy('title', 'asc'),
            'title_desc' => $query->orderBy('title', 'desc'),
            default => $query->orderBy('title', 'asc'),
        };

        $books = $query->paginate(50)->withQueryString();
        $subcategories = BookSubcategory::orderBy('name')->get(['id', 'name']);
        $bookClassifications = config('features.unified_product_catalog')
            ? ProductClassification::query()
                ->where('scope', 'book')
                ->whereNotNull('parent_id')
                ->where('is_active', true)
                ->whereNull('source_type')
                ->orderBy('position')
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();
        $educationFilters = Book::query()->get(['school_names', 'grade_names']);
        $schools = BookSchool::query()->orderBy('name')->pluck('name')
            ->merge($educationFilters->pluck('school_names')->flatten()->filter())->unique()->sort()->values();
        $grades = BookClass::query()->orderBy('name')->pluck('name')
            ->merge($educationFilters->pluck('grade_names')->flatten()->filter())->unique()->sort()->values();

        $currentPageNormalizedTitles = $books->getCollection()
            ->pluck('title')
            ->map(fn (?string $title) => filled($title) ? mb_strtolower(trim($title)) : null)
            ->filter()
            ->unique()
            ->values();

        $duplicateLookup = $currentPageNormalizedTitles->isEmpty()
            ? collect()
            : Book::query()
                ->selectRaw('LOWER(TRIM(title)) as normalized_title, COUNT(*) as duplicate_count')
                ->whereIn(DB::raw('LOWER(TRIM(title))'), $currentPageNormalizedTitles->all())
                ->groupBy(DB::raw('LOWER(TRIM(title))'))
                ->having('duplicate_count', '>', 1)
                ->pluck('duplicate_count', 'normalized_title');

        $duplicateGroupCount = $request->boolean('duplicates_only')
            ? $duplicateTitles->count()
            : null;

        $unifiedBookMetadata = collect();
        if (config('features.unified_product_catalog') && $books->count() > 0) {
            $unifiedBookMetadata = ProductLegacyKey::query()
                ->where('legacy_type', 'book')
                ->whereIn('legacy_id', $books->getCollection()->pluck('id'))
                ->with([
                    'product.classifications' => fn ($classificationQuery) => $classificationQuery
                        ->whereNotNull('parent_id')
                        ->where('is_active', true)
                        ->orderBy('position')
                        ->orderBy('name'),
                    'product.publishers' => fn ($publisherQuery) => $publisherQuery->orderBy('name'),
                ])
                ->get()
                ->keyBy('legacy_id');
        }

        return view('books.index', compact(
            'books',
            'subcategories',
            'bookClassifications',
            'schools',
            'grades',
            'duplicateLookup',
            'duplicateGroupCount',
            'unifiedBookMetadata'
        ));
    }

    public function create()
    {
        $subcategories = BookSubcategory::all();

        $schools = BookSchool::query()->orderBy('name')->get(['id', 'name']);
        $classes = BookClass::query()->orderBy('name')->get(['id', 'name']);
        $unifiedMetadata = app(UnifiedProductMetadataService::class)->formData('book');

        return view('books.create', compact('subcategories', 'schools', 'classes', 'unifiedMetadata'));
    }

    public function store(Request $request)
    {
        $metadata = app(UnifiedProductMetadataService::class);
        $request->validate(array_merge([
            'code' => ['nullable', 'string', 'max:255', Rule::unique('books', 'code')->whereNotNull('code')],
            'title' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'antoine_image_url' => 'nullable|url|max:2048',
            'description' => 'nullable|string',
            'school_names' => 'nullable|array',
            'school_names.*' => 'string|max:255',
            'grade_names' => 'nullable|array',
            'grade_names.*' => 'string|max:255',
            'book_subcategory_id' => 'nullable|exists:book_subcategories,id',
            'sale_price' => 'nullable|numeric|min:0',
            'quantity' => 'required|integer|min:0',
        ], $metadata->validationRules('book')));
        $metadata->validateInput('book', $request->all());

        $code = filled($request->code) ? trim($request->code) : null;

        DB::transaction(function () use ($request, $metadata, $code) {
            $book = Book::create([
                'code' => $code,
                'code_assigned_at' => $code ? now() : null,
                'title' => $request->title,
                'image_path' => $request->hasFile('image')
                    ? $request->file('image')->store('products/books', 'public')
                    : $this->downloadAntoineImage($request->input('antoine_image_url')),
                'description' => filled($request->description) ? trim($request->description) : null,
                'school_names' => $this->educationValues($request->school_names),
                'grade_names' => $this->educationValues($request->grade_names),
                'book_subcategory_id' => $request->book_subcategory_id,
                'sale_price' => $request->sale_price ?? null,
                'quantity' => $request->quantity,
            ]);

            if ($request->user()?->canUseProductUnits()) {
                $this->syncProductUnits($request, $book, 'book');
            }
            $metadata->sync($book, $request->all());
        }, 3);

        return $this->redirectToIndexWithFilters($request, 'books.index')
            ->with('success', 'Book added successfully.');
    }

    public function edit($id)
    {
        $book = Book::with('units')->findOrFail($id);
        $subcategories = BookSubcategory::query()
            ->orderByRaw('LOWER(name)')
            ->orderBy('name')
            ->get();
        $schools = BookSchool::query()->orderBy('name')->get(['id', 'name']);
        $classes = BookClass::query()->orderBy('name')->get(['id', 'name']);
        $unifiedMetadata = app(UnifiedProductMetadataService::class)->formData('book', (int) $book->id);

        return view('books.edit', compact('book', 'subcategories', 'schools', 'classes', 'unifiedMetadata'));
    }

    public function update(Request $request, $id)
    {
        $book = Book::findOrFail($id);
        $metadata = app(UnifiedProductMetadataService::class);

        $request->validate(array_merge([
            'code' => ['nullable', 'string', 'max:255', Rule::unique('books', 'code')->ignore($book->id)->whereNotNull('code')],
            'title' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'antoine_image_url' => 'nullable|url|max:2048',
            'remove_image' => 'nullable|boolean',
            'description' => 'nullable|string',
            'school_names' => 'nullable|array',
            'school_names.*' => 'string|max:255',
            'grade_names' => 'nullable|array',
            'grade_names.*' => 'string|max:255',
            'book_subcategory_id' => 'nullable|exists:book_subcategories,id',
            'sale_price' => 'nullable|numeric|min:0',
        ], $metadata->validationRules('book')));
        $metadata->validateInput('book', $request->all());

        $newCode = filled($request->code) ? trim($request->code) : null;
        $hadCode = filled($book->code);

        DB::transaction(function () use ($request, $metadata, $book, $newCode, $hadCode) {
            $imagePath = $book->image_path;
            if ($request->boolean('remove_image')) {
                if ($imagePath) Storage::disk('public')->delete($imagePath);
                $imagePath = null;
            }
            if ($request->hasFile('image')) {
                if ($imagePath) Storage::disk('public')->delete($imagePath);
                $imagePath = $request->file('image')->store('products/books', 'public');
            } elseif (filled($request->input('antoine_image_url'))) {
                $newImagePath = $this->downloadAntoineImage($request->input('antoine_image_url'));
                if ($imagePath) Storage::disk('public')->delete($imagePath);
                $imagePath = $newImagePath;
            }
            $book->update([
                'code' => $newCode,
                'code_assigned_at' => $newCode
                    ? ($hadCode ? $book->code_assigned_at : now())
                    : null,
                'title' => $request->title,
                'image_path' => $imagePath,
                'description' => filled($request->description) ? trim($request->description) : null,
                'school_names' => $this->educationValues($request->school_names),
                'grade_names' => $this->educationValues($request->grade_names),
                'book_subcategory_id' => $request->book_subcategory_id,
                'sale_price' => $request->sale_price ?? $book->sale_price,
            ]);

            if ($request->user()?->canUseProductUnits()) {
                $this->syncProductUnits($request, $book, 'book');
            }
            $metadata->sync($book, $request->all());
        }, 3);

        return $this->redirectToIndexWithFilters($request, 'books.index')
            ->with('success', 'Book updated successfully.');
    }

    public function destroy(Request $request, $id)
    {
        $book = Book::findOrFail($id);
        DB::transaction(function () use ($book, $id) {
            $book->delete();
            app(UnifiedProductMetadataService::class)->markLegacyDeleted('book', (int) $id);
        }, 3);

        return $this->redirectToIndexWithFilters($request, 'books.index')
            ->with('success', 'Book deleted successfully.');
    }

    public function generateBarcode(Request $request, Book $book)
    {
        $generatedCode = null;

        DB::transaction(function () use ($book, &$generatedCode) {
            $lockedBook = Book::query()->lockForUpdate()->findOrFail($book->id);

            if (filled(trim((string) $lockedBook->code))) {
                return;
            }

            do {
                $generatedCode = 'BK' . random_int(10000000, 99999999);
            } while (
                Book::query()->where('code', $generatedCode)->exists()
                || Stationery::query()->where('code', $generatedCode)->exists()
            );

            $lockedBook->update([
                'code' => $generatedCode,
                'code_assigned_at' => now(),
            ]);
            app(UnifiedProductMetadataService::class)->refreshIdentity($lockedBook);
        });

        if ($generatedCode === null) {
            return $this->redirectToIndexWithFilters($request, 'books.index')
                ->with('success', 'This book already has a barcode, so it was not changed.');
        }

        return $this->redirectToIndexWithFilters($request, 'books.index')
            ->with('success', "Barcode {$generatedCode} generated for {$book->title}.");
    }

    private function downloadAntoineImage(?string $url): ?string
    {
        if (! filled($url)) return null;

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (! $this->isTrustedAntoineImageHost($host)) {
            abort(422, 'Choose a cover image returned by Antoine.');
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

    private function isTrustedAntoineImageHost(string $host): bool
    {
        return $host === 'antoineonline.com'
            || str_ends_with($host, '.antoineonline.com')
            || $host === 'antoineonline-images-production.s3.eu-west-1.amazonaws.com';
    }

    private function syncProductUnits(Request $request, Book $book, string $itemType): void
    {
        ProductUnit::query()
            ->where('item_type', $itemType)
            ->where('item_id', $book->id)
            ->delete();

        ProductUnit::create([
            'item_type' => $itemType,
            'item_id' => $book->id,
            'name' => 'Piece',
            'multiplier' => 1,
            'sale_price' => $book->sale_price,
            'purchase_price' => $book->purchase_price,
            'can_sell' => true,
            'can_purchase' => true,
            'is_default_sale' => true,
            'is_default_purchase' => true,
        ]);

        foreach ($request->input('units', []) as $unit) {
            $name = trim((string) ($unit['name'] ?? ''));
            $multiplier = (int) ($unit['multiplier'] ?? 0);

            if ($name === '' || strcasecmp($name, 'Piece') === 0 || $multiplier <= 1) {
                continue;
            }

            ProductUnit::create([
                'item_type' => $itemType,
                'item_id' => $book->id,
                'name' => $name,
                'multiplier' => $multiplier,
                'sale_price' => $unit['sale_price'] ?? null,
                'purchase_price' => $unit['purchase_price'] ?? null,
                'can_sell' => ! empty($unit['can_sell']),
                'can_purchase' => ! empty($unit['can_purchase']),
                'is_default_sale' => ! empty($unit['is_default_sale']),
                'is_default_purchase' => ! empty($unit['is_default_purchase']),
            ]);
        }
    }

    private function educationValues(array|string|null $value): ?array
    {
        $values = collect(is_array($value) ? $value : explode(',', (string) $value))
            ->map(fn (string $item) => trim($item))
            ->filter()
            ->unique(fn (string $item) => mb_strtolower($item))
            ->values()
            ->all();

        return $values ?: null;
    }
}
