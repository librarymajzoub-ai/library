<?php

namespace App\Http\Controllers;

use App\Models\InvoiceItem;
use Illuminate\Http\Request;
use App\Models\Book;
use App\Models\Stationery;
use Illuminate\Support\Collection;

class PriceComparisonController extends Controller
{
    // Search Books + Stationery
    public function search(Request $request)
    {
        $query = $request->search;

        $books = Book::where('title', 'like', "%$query%")
                     ->orWhere('code', 'like', "%$query%")
                     ->get(['id', 'code', 'title']);

        $stationeries = Stationery::where('name', 'like', "%$query%")
                                  ->orWhere('code', 'like', "%$query%")
                                  ->get(['id', 'code', 'name']);

        $items = $books->map(function ($b) {
            return [
                'unique_id' => 'book-' . $b->id,
                'id' => $b->id,
                'code' => $b->code,
                'title' => $b->title,
                'item_type' => 'book'
            ];
        })->merge($stationeries->map(function ($s) {
            return [
                'unique_id' => 'stationery-' . $s->id,
                'id' => $s->id,
                'code' => $s->code,
                'name' => $s->name,
                'item_type' => 'stationery'
            ];
        }));

        return response()->json($items);
    }

    public function priceHistory($productId, $itemType)
    {
        return response()->json(
            $this->buildPriceHistoryPayload($productId, $itemType, request()->integer('supplier_id') ?: null)
        );
    }

    private function buildPriceHistoryPayload($productId, $itemType, ?int $selectedSupplierId = null): array
    {
        $itemType = $this->normalizeItemType($itemType);
        $product = $itemType === 'book' ? Book::find($productId) : Stationery::find($productId);

        if (! $product) {
            $detectedType = $this->detectStoredItemType((int) $productId);
            if ($detectedType) {
                $itemType = $detectedType;
                $product = $itemType === 'book' ? Book::find($productId) : Stationery::find($productId);
            }
        }

        if (! $product) {
            return $this->emptyHistoryPayload((int) $productId, $itemType);
        }

        $items = InvoiceItem::with(['invoice.supplier'])
            ->where('item_id', $productId)
            ->where('item_type', $itemType)
            ->whereHas('invoice', function ($query) {
                $query->where('invoice_type', 'purchase');
            })
            ->get()
            ->filter(fn (InvoiceItem $item) => $item->invoice && $item->invoice->supplier && $item->purchase_price !== null)
            ->sortByDesc(function (InvoiceItem $item) {
                return optional($item->invoice->date)->timestamp ?? optional($item->created_at)->timestamp ?? 0;
            })
            ->values();

        if ($items->isEmpty() && ! empty($product->code)) {
            $normalizedCode = strtoupper(trim((string) $product->code));

            $items = InvoiceItem::with(['invoice.supplier', 'actualItem'])
                ->whereHas('invoice', function ($query) {
                    $query->where('invoice_type', 'purchase');
                })
                ->whereHasMorph('actualItem', [Book::class, Stationery::class], function ($query) use ($normalizedCode) {
                    $query->whereRaw('UPPER(TRIM(code)) = ?', [$normalizedCode]);
                })
                ->get()
                ->filter(fn (InvoiceItem $item) => $item->invoice && $item->invoice->supplier && $item->purchase_price !== null)
                ->sortByDesc(function (InvoiceItem $item) {
                    return optional($item->invoice->date)->timestamp ?? optional($item->created_at)->timestamp ?? 0;
                })
                ->values();
        }

        $suppliers = $items
            ->groupBy(fn (InvoiceItem $item) => (int) $item->invoice->supplier_id)
            ->map(function (Collection $group) {
                /** @var InvoiceItem $latest */
                $latest = $group->first();
                $supplier = $latest->invoice->supplier;
                $prices = $group->pluck('purchase_price')
                    ->map(fn ($price) => (float) $price)
                    ->filter(fn ($price) => $price >= 0)
                    ->values();

                return [
                    'supplier_id' => $supplier->id,
                    'supplier_name' => $supplier->name,
                    'latest_price' => $prices->first(),
                    'lowest_price' => $prices->min(),
                    'highest_price' => $prices->max(),
                    'last_purchased_at' => optional($latest->invoice->date ?? $latest->created_at)?->format('Y-m-d H:i'),
                ];
            })
            ->sortBy('supplier_name')
            ->values();

        $lowest = $suppliers->sortBy('latest_price')->first();
        $highest = $suppliers->sortByDesc('latest_price')->first();
        $selectedSupplier = $selectedSupplierId
            ? $suppliers->firstWhere('supplier_id', $selectedSupplierId)
            : null;

        return [
            'item_id' => (int) $productId,
            'item_type' => $itemType,
            'product_name' => $itemType === 'book' ? $product->title : $product->name,
            'debug' => [
                'product_code' => $product->code ?? null,
                'requested_type' => $itemType,
                'supplier_rows_count' => $suppliers->count(),
            ],
            'suppliers' => $suppliers->all(),
            'summary' => [
                'lowest' => $lowest,
                'highest' => $highest,
                'selected_supplier' => $selectedSupplier,
                'has_history' => $suppliers->isNotEmpty(),
            ],
        ];
    }

    private function normalizeItemType(string $itemType): string
    {
        $normalized = strtolower(trim($itemType));

        return match ($normalized) {
            'book', 'books', 'app\\models\\book' => 'book',
            'stationery', 'stationeries', 'app\\models\\stationery' => 'stationery',
            default => $normalized,
        };
    }

    private function detectStoredItemType(int $productId): ?string
    {
        $types = InvoiceItem::query()
            ->where('item_id', $productId)
            ->whereHas('invoice', function ($query) {
                $query->where('invoice_type', 'purchase');
            })
            ->distinct()
            ->pluck('item_type')
            ->map(fn ($type) => $this->normalizeItemType((string) $type))
            ->filter()
            ->unique()
            ->values();

        return $types->count() === 1 ? $types->first() : null;
    }

    private function emptyHistoryPayload(int $productId, string $itemType): array
    {
        return [
            'item_id' => $productId,
            'item_type' => $itemType,
            'debug' => [
                'product_code' => null,
                'requested_type' => $itemType,
                'supplier_rows_count' => 0,
            ],
            'suppliers' => [],
            'summary' => [
                'lowest' => null,
                'highest' => null,
                'selected_supplier' => null,
                'has_history' => false,
            ],
        ];
    }
}
