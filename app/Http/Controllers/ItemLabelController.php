<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCollection;
use App\Models\Stationery;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ItemLabelController extends Controller
{
    public function index()
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $search = trim((string) request('search', ''));

        $missingBooks = Book::with('subcategory')
            ->whereRaw("TRIM(COALESCE(code, '')) = ''")
            ->orderBy('title')
            ->get();

        $missingStationeries = Stationery::with('subcategory')
            ->whereRaw("TRIM(COALESCE(code, '')) = ''")
            ->orderBy('name')
            ->get();

        $generatedRefs = session('generated_item_labels', []);
        $generatedItems = $this->resolveLabelReferences($generatedRefs);
        $generatedLabelKeys = $generatedItems
            ->map(fn (array $item) => $item['type'] . ':' . $item['id'])
            ->values()
            ->all();
        $printableItems = $this->getPrintableItems('', $generatedLabelKeys);

        return view('item-labels.index', compact(
            'missingBooks',
            'missingStationeries',
            'generatedItems',
            'generatedLabelKeys',
            'printableItems',
            'search'
        ));
    }

    public function generateMissing()
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $generatedRefs = [];

        DB::transaction(function () use (&$generatedRefs) {
            $books = Book::whereRaw("TRIM(COALESCE(code, '')) = ''")->lockForUpdate()->get();
            foreach ($books as $book) {
                $book->code = $this->generateUniqueCode('BK');
                $book->code_assigned_at = now();
                $book->save();
                $generatedRefs[] = ['type' => 'book', 'id' => $book->id];
            }

            $stationeries = Stationery::whereRaw("TRIM(COALESCE(code, '')) = ''")->lockForUpdate()->get();
            foreach ($stationeries as $stationery) {
                $stationery->code = $this->generateUniqueCode('ST');
                $stationery->code_assigned_at = now();
                $stationery->save();
                $generatedRefs[] = ['type' => 'stationery', 'id' => $stationery->id];
            }
        });

        if (empty($generatedRefs)) {
            return redirect()
                ->route('item-labels.index')
                ->with('success', 'Every item already has a code. Nothing new was generated.');
        }

        session()->put('generated_item_labels', $generatedRefs);

        return redirect()
            ->route('item-labels.index')
            ->with('success', count($generatedRefs) . ' missing item codes were generated successfully.');
    }

    public function print(Request $request)
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $validated = $request->validate([
            'selection' => ['nullable', 'string'],
            'layout' => ['nullable', 'string', 'in:classic,card,xp-365b,xp-365b-2up,cm-5-8x4'],
            'content_mode' => ['nullable', 'string', 'in:barcode,price'],
            'custom_label' => ['nullable', 'boolean'],
            'custom_label_name' => ['nullable', 'string', 'max:160'],
            'custom_sale_price' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'custom_unit_name' => ['nullable', 'string', 'max:40'],
            'custom_copies' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        if ($request->boolean('custom_label')) {
            $customLabelName = trim((string) ($validated['custom_label_name'] ?? ''));
            $unitName = trim((string) ($validated['custom_unit_name'] ?? 'Pcs')) ?: 'Pcs';
            $salePrice = (float) ($validated['custom_sale_price'] ?? 0);
            $copies = max(1, (int) ($validated['custom_copies'] ?? 1));
            $customLabel = [
                'id' => null,
                'type' => 'custom',
                'name' => $customLabelName,
                'code' => '',
                'sale_price' => $salePrice,
                'unit_name' => $unitName,
                'unit_multiplier' => 1,
                'price_lines' => [[
                    'name' => $unitName,
                    'sale_price' => $salePrice,
                ]],
                'subcategory' => 'Custom Label',
                'quantity' => 0,
            ];

            return view('item-labels.print', [
                'labels' => collect(range(1, $copies))->map(fn () => $customLabel),
                'layout' => $validated['layout'] ?? 'classic',
                'contentMode' => 'price',
            ]);
        }

        $selection = json_decode($validated['selection'] ?? '[]', true);

        abort_unless(is_array($selection), 422, 'The selected labels payload is invalid.');

        $selectedLabels = collect($selection)
            ->map(function ($entry) {
                if (! is_array($entry)) {
                    return null;
                }

                $label = (string) ($entry['label'] ?? '');
                [$type, $id] = array_pad(explode(':', $label, 2), 2, null);

                return [
                    'label' => $label,
                    'type' => $type,
                    'id' => (int) $id,
                    'copies' => max(1, (int) ($entry['copies'] ?? 1)),
                    'unit_name' => trim((string) ($entry['unit_name'] ?? 'Pcs')) ?: 'Pcs',
                ];
            })
            ->filter(fn (?array $entry) => $entry !== null
                && in_array($entry['type'], ['book', 'stationery', 'book_collection'], true)
                && $entry['id'] > 0
            )
            ->values();

        abort_if($selectedLabels->isEmpty(), 422, 'No printable labels were selected.');

        $refs = $selectedLabels
            ->map(fn (array $entry) => [
                'type' => $entry['type'],
                'id' => $entry['id'],
            ])
            ->all();

        $items = $this->resolveLabelReferences($refs)->keyBy(fn (array $item) => $item['type'] . ':' . $item['id']);

        $labels = $selectedLabels
            ->map(function (array $entry) use ($items) {
                $item = $items->get($entry['label']);
                if (! $item) {
                    return null;
                }

                $item = $this->applySelectedUnit($item, $entry['unit_name']);

                return collect(range(1, $entry['copies']))
                    ->map(fn () => $item)
                    ->all();
            })
            ->filter()
            ->flatten(1)
            ->values();

        abort_if($labels->isEmpty(), 422, 'No printable labels were selected.');

        return view('item-labels.print', [
            'labels' => $labels,
            'layout' => $validated['layout'] ?? 'classic',
            'contentMode' => $validated['content_mode'] ?? 'barcode',
        ]);
    }

    protected function resolveLabelReferences(array $refs): Collection
    {
        $bookIds = collect($refs)
            ->where('type', 'book')
            ->pluck('id')
            ->filter()
            ->unique()
            ->values();

        $stationeryIds = collect($refs)
            ->where('type', 'stationery')
            ->pluck('id')
            ->filter()
            ->unique()
            ->values();

        $collectionIds = collect($refs)
            ->where('type', 'book_collection')
            ->pluck('id')
            ->filter()
            ->unique()
            ->values();

        $books = Book::with(['subcategory', 'units'])
            ->whereIn('id', $bookIds)
            ->get()
            ->map(fn (Book $book) => [
                'id' => $book->id,
                'type' => 'book',
                'name' => $book->title,
                'code' => $book->code,
                'sale_price' => $book->sale_price,
                'unit_name' => 'Pcs',
                'unit_multiplier' => 1,
                'units' => $this->labelUnitsPayload($book),
                'subcategory' => $book->subcategory->name ?? 'Book',
                'quantity' => (int) $book->quantity,
            ]);

        $stationeries = Stationery::with(['subcategory', 'units'])
            ->whereIn('id', $stationeryIds)
            ->get()
            ->map(fn (Stationery $stationery) => [
                'id' => $stationery->id,
                'type' => 'stationery',
                'name' => $stationery->name,
                'code' => $stationery->code,
                'sale_price' => $stationery->sale_price,
                'unit_name' => 'Pcs',
                'unit_multiplier' => 1,
                'units' => $this->labelUnitsPayload($stationery),
                'subcategory' => $stationery->subcategory->name ?? 'Stationery',
                'quantity' => (int) $stationery->quantity,
            ]);

        $collections = BookCollection::with('items.book')
            ->whereIn('id', $collectionIds)
            ->get()
            ->map(fn (BookCollection $collection) => $this->collectionLabelPayload($collection));

        return $books
            ->concat($stationeries)
            ->concat($collections)
            ->filter(fn (array $item) => filled(trim((string) $item['code'])));
    }

    protected function getPrintableItems(string $search = '', array $priorityKeys = []): Collection
    {
        $priorityOrder = collect($priorityKeys)
            ->values()
            ->flip()
            ->map(fn ($index) => (int) $index)
            ->all();

        $books = Book::with(['subcategory', 'units'])
            ->whereRaw("TRIM(COALESCE(code, '')) <> ''")
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('title', 'like', '%' . $search . '%')
                        ->orWhere('code', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('title')
            ->get()
            ->map(fn (Book $book) => [
                'id' => $book->id,
                'type' => 'book',
                'name' => $book->title,
                'code' => $book->code,
                'sale_price' => $book->sale_price,
                'unit_name' => 'Pcs',
                'unit_multiplier' => 1,
                'units' => $this->labelUnitsPayload($book),
                'subcategory' => $book->subcategory->name ?? 'Book',
                'quantity' => (int) $book->quantity,
            ]);

        $stationeries = Stationery::with(['subcategory', 'units'])
            ->whereRaw("TRIM(COALESCE(code, '')) <> ''")
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', '%' . $search . '%')
                        ->orWhere('code', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('name')
            ->get()
            ->map(fn (Stationery $stationery) => [
                'id' => $stationery->id,
                'type' => 'stationery',
                'name' => $stationery->name,
                'code' => $stationery->code,
                'sale_price' => $stationery->sale_price,
                'unit_name' => 'Pcs',
                'unit_multiplier' => 1,
                'units' => $this->labelUnitsPayload($stationery),
                'subcategory' => $stationery->subcategory->name ?? 'Stationery',
                'quantity' => (int) $stationery->quantity,
            ]);

        $collections = BookCollection::with('items.book')
            ->whereRaw("TRIM(COALESCE(code, '')) <> ''")
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', '%' . $search . '%')
                        ->orWhere('code', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('name')
            ->get()
            ->map(fn (BookCollection $collection) => $this->collectionLabelPayload($collection));

        return $books
            ->concat($stationeries)
            ->concat($collections)
            ->sort(function (array $left, array $right) use ($priorityOrder) {
                $leftKey = $left['type'] . ':' . $left['id'];
                $rightKey = $right['type'] . ':' . $right['id'];

                $leftPriority = $priorityOrder[$leftKey] ?? PHP_INT_MAX;
                $rightPriority = $priorityOrder[$rightKey] ?? PHP_INT_MAX;

                if ($leftPriority !== $rightPriority) {
                    return $leftPriority <=> $rightPriority;
                }

                $typeCompare = strcmp($left['type'], $right['type']);
                if ($typeCompare !== 0) {
                    return $typeCompare;
                }

                return strcasecmp($left['name'], $right['name']);
            })
            ->values();
    }

    protected function applySelectedUnit(array $item, string $selectedUnitName): array
    {
        $selectedUnitName = trim($selectedUnitName) ?: 'Pcs';
        $basePriceLine = [
            'name' => 'Pcs',
            'sale_price' => $item['sale_price'] ?? 0,
        ];

        if (strcasecmp($selectedUnitName, 'Pcs + Pack') === 0) {
            $packUnit = collect($item['units'] ?? [])
                ->first(fn (array $unit) => strcasecmp((string) ($unit['name'] ?? ''), 'Pack') === 0);

            if ($packUnit) {
                $item['unit_name'] = 'Pcs + Pack';
                $item['unit_multiplier'] = 1;
                $item['price_lines'] = [
                    $basePriceLine,
                    [
                        'name' => $packUnit['name'],
                        'sale_price' => $packUnit['sale_price'],
                    ],
                ];

                return $item;
            }
        }

        if ($this->isBasePieceUnit($selectedUnitName)) {
            $item['unit_name'] = 'Pcs';
            $item['unit_multiplier'] = 1;
            $item['price_lines'] = [$basePriceLine];

            return $item;
        }

        $unit = collect($item['units'] ?? [])
            ->first(fn (array $unit) => strcasecmp((string) ($unit['name'] ?? ''), $selectedUnitName) === 0);

        if (! $unit) {
            $item['unit_name'] = 'Pcs';
            $item['unit_multiplier'] = 1;
            $item['price_lines'] = [$basePriceLine];

            return $item;
        }

        $item['unit_name'] = $unit['name'];
        $item['unit_multiplier'] = max(1, (int) ($unit['multiplier'] ?? 1));
        $item['sale_price'] = $unit['sale_price'];
        $item['price_lines'] = [[
            'name' => $unit['name'],
            'sale_price' => $unit['sale_price'],
        ]];

        return $item;
    }

    protected function labelUnitsPayload(Book|Stationery $product): array
    {
        $baseSalePrice = (float) ($product->sale_price ?? 0);

        $units = [[
            'name' => 'Pcs',
            'multiplier' => 1,
            'sale_price' => $baseSalePrice,
        ]];

        foreach ($product->units->where('can_sell', true) as $unit) {
            if ($this->isBasePieceUnit((string) $unit->name)) {
                continue;
            }

            $units[] = [
                'name' => $unit->name,
                'multiplier' => max(1, (int) $unit->multiplier),
                'sale_price' => $unit->sale_price ?? ($baseSalePrice * max(1, (int) $unit->multiplier)),
            ];
        }

        return $units;
    }

    protected function collectionLabelPayload(BookCollection $collection): array
    {
        return [
            'id' => $collection->id,
            'type' => 'book_collection',
            'name' => $collection->name,
            'code' => $collection->code,
            'sale_price' => $collection->sale_price,
            'unit_name' => 'Pcs',
            'unit_multiplier' => 1,
            'units' => [[
                'name' => 'Pcs',
                'multiplier' => 1,
                'sale_price' => $collection->sale_price,
            ]],
            'subcategory' => 'Book Collection',
            'quantity' => $collection->quantity,
        ];
    }

    protected function isBasePieceUnit(string $unitName): bool
    {
        return in_array(strtolower(trim($unitName)), ['piece', 'pieces', 'pcs'], true);
    }

    protected function generateUniqueCode(string $prefix): string
    {
        do {
            $candidate = $prefix . random_int(10000000, 99999999);
        } while (
            Book::where('code', $candidate)->exists() ||
            Stationery::where('code', $candidate)->exists() ||
            BookCollection::where('code', $candidate)->exists()
        );

        return $candidate;
    }
}
