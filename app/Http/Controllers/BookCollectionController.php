<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCollection;
use App\Models\BookSubcategory;
use App\Models\Stationery;
use App\Services\UnifiedProductMetadataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BookCollectionController extends Controller
{
    public function index(Request $request)
    {
        $collections = BookCollection::with('items.book')
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($x) => $x
                ->where('name', 'like', '%'.$request->search.'%')->orWhere('code', 'like', '%'.$request->search.'%')))
            ->orderBy('name')->paginate(30)->withQueryString();
        $books = Book::orderBy('title')->get(['id', 'code', 'title', 'quantity', 'sale_price', 'purchase_price']);
        $bookScannerData = $books->map(fn (Book $book) => [
            'id' => $book->id,
            'title' => $book->title,
            'code' => strtoupper(trim((string) $book->code)),
            'sale' => (float) ($book->sale_price ?? 0),
            'purchase' => (float) ($book->purchase_price ?? 0),
            'stock' => (int) $book->quantity,
        ])->values();
        $editing = $request->integer('edit') ? BookCollection::with('items.book')->findOrFail($request->integer('edit')) : null;
        $bookSubcategories = BookSubcategory::query()->orderBy('name')->get(['id', 'name']);
        $unifiedMetadata = app(UnifiedProductMetadataService::class)
            ->formData('book_collection', $editing?->id);
        return view('book-collections.index', compact('collections', 'books', 'bookScannerData', 'editing', 'bookSubcategories', 'unifiedMetadata'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        app(UnifiedProductMetadataService::class)->validateInput('book_collection', $data);
        DB::transaction(function () use ($data) {
            $collection = BookCollection::create(['name' => $data['name'], 'code' => $data['code'] ?: $this->generateCode(), 'description' => $data['description'] ?? null]);
            $this->syncItems($collection, $data['items']);
            app(UnifiedProductMetadataService::class)->sync($collection, $data);
        }, 5);
        return redirect()->route('book-collections.index')->with('success', 'Book collection created successfully.');
    }

    public function update(Request $request, BookCollection $bookCollection)
    {
        $data = $this->validated($request, $bookCollection);
        app(UnifiedProductMetadataService::class)->validateInput('book_collection', $data);
        DB::transaction(function () use ($data, $bookCollection) {
            $bookCollection->update(['name' => $data['name'], 'code' => $data['code'] ?: $bookCollection->code, 'description' => $data['description'] ?? null]);
            $this->syncItems($bookCollection, $data['items']);
            app(UnifiedProductMetadataService::class)->sync($bookCollection, $data);
        }, 5);
        return redirect()->route('book-collections.index')->with('success', 'Book collection updated successfully.');
    }

    public function destroy(BookCollection $bookCollection)
    {
        abort_if($bookCollection->invoiceItems()->exists(), 422, 'A collection used in invoices cannot be deleted.');
        $id = (int) $bookCollection->id;
        $bookCollection->delete();
        app(UnifiedProductMetadataService::class)->markLegacyDeleted('book_collection', $id);
        return back()->with('success', 'Book collection deleted.');
    }

    public function generateCode()
    {
        do { $code = 'COL'.random_int(100000, 999999); } while (BookCollection::where('code', $code)->exists() || Book::where('code', $code)->exists() || Stationery::where('code', $code)->exists());
        return request()->expectsJson() ? response()->json(['code' => $code]) : $code;
    }

    private function validated(Request $request, ?BookCollection $collection = null): array
    {
        $data = $request->validate(array_merge([
            'name' => 'required|string|max:255', 'description' => 'nullable|string|max:2000',
            'code' => ['nullable','string','max:255', Rule::unique('book_collections')->ignore($collection?->id)],
            'items' => 'required|array|min:2', 'items.*.book_id' => 'required|distinct|exists:books,id',
            'items.*.quantity' => 'required|integer|min:1|max:100000',
        ], app(UnifiedProductMetadataService::class)->validationRules('book_collection')));

        if (filled($data['code'] ?? null)
            && (Book::where('code', $data['code'])->exists() || Stationery::where('code', $data['code'])->exists())) {
            throw \Illuminate\Validation\ValidationException::withMessages(['code' => 'This code is already used by another product.']);
        }

        return $data;
    }

    private function syncItems(BookCollection $collection, array $items): void
    {
        $collection->items()->delete();
        $collection->items()->createMany(collect($items)->map(fn ($item) => ['book_id' => $item['book_id'], 'quantity' => $item['quantity']])->all());
    }
}
