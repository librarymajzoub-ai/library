<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ProductClassification;
use App\Models\ProductLegacyKey;
use App\Models\Stationery;
use App\Models\ProductUnit;
use App\Models\StationerySubcategory;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Services\UnifiedProductMetadataService;

class StationeryController extends Controller
{
    private const SUBCATEGORY_FILTER_NEEDS_CLEANUP = '__uncategorized__';

    // ================= INDEX =================
    public function index(Request $request)
    {
        $query = Stationery::query()
            ->select(['id', 'name', 'image_path', 'code', 'code_assigned_at', 'quantity', 'sale_price', 'purchase_price', 'stationery_subcategory_id'])
            ->with('subcategory:id,name');

        $duplicateBaseQuery = Stationery::query()
            ->selectRaw('LOWER(TRIM(name)) as normalized_name, COUNT(*) as duplicate_count')
            ->groupBy(DB::raw('LOWER(TRIM(name))'))
            ->having('duplicate_count', '>', 1);

        $duplicateNames = collect();

        // Search by name or code.
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('code', 'like', '%' . $request->search . '%');
            });
        }

        // Filter by subcategory.
        if ($request->filled('subcategory')) {
            if ($request->subcategory === self::SUBCATEGORY_FILTER_NEEDS_CLEANUP) {
                $query->where(function ($builder) {
                    $builder->whereNull('stationery_subcategory_id')
                        ->orWhereHas('subcategory', function ($subcategoryQuery) {
                            $subcategoryQuery->whereRaw("TRIM(COALESCE(name, '')) = ''")
                                ->orWhereRaw("LOWER(TRIM(name)) in ('misc', 'miscellaneous')");
                        });
                });
            } else {
                $query->where('stationery_subcategory_id', $request->subcategory);
            }
        }

        if (config('features.unified_product_catalog') && $request->filled('classification')) {
            $query->whereIn('stationeries.id', ProductLegacyKey::query()
                ->select('legacy_id')
                ->where('legacy_type', 'stationery')
                ->whereHas('product.classifications', fn ($classificationQuery) => $classificationQuery
                    ->whereKey($request->integer('classification'))));
        }

        // Filter by stock level buckets used in the inventory table.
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
            $duplicateNames = (clone $duplicateBaseQuery)->pluck('duplicate_count', 'normalized_name');

            if ($duplicateNames->isEmpty()) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn(DB::raw('LOWER(TRIM(name))'), $duplicateNames->keys()->all());
            }
        }

        match ($request->get('sort')) {
            'code_recent' => $query
                ->orderByRaw('code_assigned_at IS NULL')
                ->orderByDesc('code_assigned_at')
                ->orderBy('name', 'asc'),
            'name_desc' => $query->orderBy('name', 'desc'),
            default => $query->orderBy('name', 'asc'),
        };

        $stationeries = $query->paginate(50)->withQueryString();
        $subcategories = StationerySubcategory::orderBy('name')->get(['id', 'name']);
        $stationeryClassifications = config('features.unified_product_catalog')
            ? ProductClassification::query()
                ->where('scope', 'stationery')
                ->whereNotNull('parent_id')
                ->where('is_active', true)
                ->orderBy('position')
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

        $stationeries = $this->attachInventoryMetrics($stationeries);

        $unifiedStationeryMetadata = collect();
        if (config('features.unified_product_catalog') && $stationeries->count() > 0) {
            $unifiedStationeryMetadata = ProductLegacyKey::query()
                ->where('legacy_type', 'stationery')
                ->whereIn('legacy_id', $stationeries->getCollection()->pluck('id'))
                ->with([
                    'product.classifications' => fn ($classificationQuery) => $classificationQuery
                        ->whereNotNull('parent_id')
                        ->where('is_active', true)
                        ->orderBy('position')
                        ->orderBy('name'),
                    'product.brands' => fn ($brandQuery) => $brandQuery->orderBy('name'),
                ])
                ->get()
                ->keyBy('legacy_id');
        }

        $currentPageNormalizedNames = $stationeries->getCollection()
            ->pluck('name')
            ->map(fn (?string $name) => filled($name) ? mb_strtolower(trim($name)) : null)
            ->filter()
            ->unique()
            ->values();

        $duplicateLookup = $currentPageNormalizedNames->isEmpty()
            ? collect()
            : Stationery::query()
                ->selectRaw('LOWER(TRIM(name)) as normalized_name, COUNT(*) as duplicate_count')
                ->whereIn(DB::raw('LOWER(TRIM(name))'), $currentPageNormalizedNames->all())
                ->groupBy(DB::raw('LOWER(TRIM(name))'))
                ->having('duplicate_count', '>', 1)
                ->pluck('duplicate_count', 'normalized_name');

        $duplicateGroupCount = $request->boolean('duplicates_only')
            ? $duplicateNames->count()
            : null;

        return view('stationeries.index', compact(
            'stationeries',
            'subcategories',
            'stationeryClassifications',
            'duplicateLookup',
            'duplicateGroupCount',
            'unifiedStationeryMetadata'
        ));
    }

    private function attachInventoryMetrics(LengthAwarePaginator $stationeries): LengthAwarePaginator
    {
        $ids = $stationeries->getCollection()->pluck('id')->all();

        if ($ids === []) {
            return $stationeries;
        }

        $inventoryMetrics = DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->where('invoice_items.item_type', 'stationery')
            ->whereIn('invoice_items.item_id', $ids)
            ->whereIn('invoices.invoice_type', ['purchase', 'purchase_return', 'sale', 'sale_return'])
            ->select(
                'invoice_items.item_id',
                DB::raw("
                    SUM(
                        CASE
                            WHEN invoices.invoice_type = 'purchase' THEN COALESCE(NULLIF(invoice_items.base_quantity, 0), invoice_items.quantity * COALESCE(NULLIF(invoice_items.unit_multiplier, 0), 1))
                            WHEN invoices.invoice_type = 'purchase_return' THEN -COALESCE(NULLIF(invoice_items.base_quantity, 0), invoice_items.quantity * COALESCE(NULLIF(invoice_items.unit_multiplier, 0), 1))
                            ELSE 0
                        END
                    ) as purchased_quantity
                "),
                DB::raw("
                    SUM(
                        CASE
                            WHEN invoices.invoice_type = 'purchase' THEN COALESCE(NULLIF(invoice_items.base_quantity, 0), invoice_items.quantity * COALESCE(NULLIF(invoice_items.unit_multiplier, 0), 1))
                            WHEN invoices.invoice_type = 'purchase_return' THEN -COALESCE(NULLIF(invoice_items.base_quantity, 0), invoice_items.quantity * COALESCE(NULLIF(invoice_items.unit_multiplier, 0), 1))
                            WHEN invoices.invoice_type = 'sale' THEN -COALESCE(NULLIF(invoice_items.base_quantity, 0), invoice_items.quantity * COALESCE(NULLIF(invoice_items.unit_multiplier, 0), 1))
                            WHEN invoices.invoice_type = 'sale_return' THEN COALESCE(NULLIF(invoice_items.base_quantity, 0), invoice_items.quantity * COALESCE(NULLIF(invoice_items.unit_multiplier, 0), 1))
                            ELSE 0
                        END
                    ) as current_stock
                ")
            )
            ->groupBy('invoice_items.item_id')
            ->get()
            ->keyBy('item_id');

        $stationeries->setCollection(
            $stationeries->getCollection()->map(function ($stationery) use ($inventoryMetrics) {
                $metrics = $inventoryMetrics->get($stationery->id);
                $stationery->purchased_quantity = (int) ($metrics->purchased_quantity ?? 0);
                $stationery->current_stock = (int) ($metrics->current_stock ?? 0);

                return $stationery;
            })
        );

        return $stationeries;
    }


    // ================= CREATE =================
    public function create()
    {
        $subcategories = StationerySubcategory::all(); // fetch all subcategories
        $unifiedMetadata = app(UnifiedProductMetadataService::class)->formData('stationery');
        return view('stationeries.create', compact('subcategories', 'unifiedMetadata'));
    }

    // ================= STORE =================
    public function store(Request $request)
    {
        $metadata = app(UnifiedProductMetadataService::class);
        $request->validate(array_merge([
            'code' => ['nullable', 'string', 'max:255', Rule::unique('stationeries', 'code')->whereNotNull('code')],
            'name' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'stationery_subcategory_id' => 'nullable|exists:stationery_subcategories,id',
            'sale_price' => 'nullable|numeric|min:0',
            'quantity' => 'required|integer|min:0',
        ], $metadata->validationRules('stationery')));
        $metadata->validateInput('stationery', $request->all());

        $code = filled($request->code) ? trim($request->code) : null;

        DB::transaction(function () use ($request, $metadata, $code) {
            $stationery = Stationery::create([
                'code' => $code,
                'code_assigned_at' => $code ? now() : null,
                'name' => $request->name,
                'image_path' => $request->hasFile('image') ? $request->file('image')->store('products/stationery', 'public') : null,
                'stationery_subcategory_id' => $request->stationery_subcategory_id,
                'sale_price' => $request->sale_price ?? null,
                'quantity' => $request->quantity,
                'purchase_price' => null, // only from purchase invoice
            ]);

            if ($request->user()?->canUseProductUnits()) {
                $this->syncProductUnits($request, $stationery, 'stationery');
            }
            $metadata->sync($stationery, $request->all());
        }, 3);

        return $this->redirectToIndexWithFilters($request, 'stationeries.index')
            ->with('success', 'Stationery added successfully.');
    }

    // ================= EDIT =================
    public function edit($id)
    {
        $stationery = Stationery::with('units')->findOrFail($id);
        $subcategories = StationerySubcategory::all(); // fetch subcategories for select dropdown
        $unifiedMetadata = app(UnifiedProductMetadataService::class)->formData('stationery', (int) $stationery->id);
        return view('stationeries.edit', compact('stationery', 'subcategories', 'unifiedMetadata'));
    }

    // ================= UPDATE =================
    public function update(Request $request, $id)
    {
        $stationery = Stationery::findOrFail($id);
        $metadata = app(UnifiedProductMetadataService::class);

        $request->validate(array_merge([
            'code' => ['nullable', 'string', 'max:255', Rule::unique('stationeries', 'code')->ignore($stationery->id)->whereNotNull('code')],
            'name' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'remove_image' => 'nullable|boolean',
            'stationery_subcategory_id' => 'nullable|exists:stationery_subcategories,id',
            'sale_price' => 'nullable|numeric|min:0',
            'quantity' => 'required|integer|min:0',
        ], $metadata->validationRules('stationery')));
        $metadata->validateInput('stationery', $request->all());

        $newCode = filled($request->code) ? trim($request->code) : null;
        $hadCode = filled($stationery->code);

        DB::transaction(function () use ($request, $metadata, $stationery, $newCode, $hadCode) {
            $imagePath = $stationery->image_path;
            if ($request->boolean('remove_image')) {
                if ($imagePath) Storage::disk('public')->delete($imagePath);
                $imagePath = null;
            }
            if ($request->hasFile('image')) {
                if ($imagePath) Storage::disk('public')->delete($imagePath);
                $imagePath = $request->file('image')->store('products/stationery', 'public');
            }
            $stationery->update([
                'code' => $newCode,
                'code_assigned_at' => $newCode
                    ? ($hadCode ? $stationery->code_assigned_at : now())
                    : null,
                'name' => $request->name,
                'image_path' => $imagePath,
                'stationery_subcategory_id' => $request->stationery_subcategory_id,
                'sale_price' => $request->sale_price ?? $stationery->sale_price,
                'quantity' => $request->quantity,
            ]);

            if ($request->user()?->canUseProductUnits()) {
                $this->syncProductUnits($request, $stationery, 'stationery');
            }
            $metadata->sync($stationery, $request->all());
        }, 3);

        return $this->redirectToIndexWithFilters($request, 'stationeries.index')
            ->with('success', 'Stationery updated successfully.');
    }

    // ================= DESTROY =================
    public function destroy(Request $request, $id)
    {
        $stationery = Stationery::findOrFail($id);
        DB::transaction(function () use ($stationery, $id) {
            $stationery->delete();
            app(UnifiedProductMetadataService::class)->markLegacyDeleted('stationery', (int) $id);
        }, 3);
        return $this->redirectToIndexWithFilters($request, 'stationeries.index')
            ->with('success', 'Stationery deleted successfully.');
    }

    private function syncProductUnits(Request $request, Stationery $stationery, string $itemType): void
    {
        ProductUnit::query()
            ->where('item_type', $itemType)
            ->where('item_id', $stationery->id)
            ->delete();

        ProductUnit::create([
            'item_type' => $itemType,
            'item_id' => $stationery->id,
            'name' => 'Piece',
            'multiplier' => 1,
            'sale_price' => $stationery->sale_price,
            'purchase_price' => $stationery->purchase_price,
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
                'item_id' => $stationery->id,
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

    // ================= AJAX CODE CHECK =================
    public function checkCode($code)
    {
        $item = Stationery::where('code', $code)->first();

        // Return a consistent JSON structure
        if ($item) {
            return response()->json([
                'exists' => true,
                'id' => $item->id,
                'name' => $item->name,
                'sale_price' => $item->sale_price,
                'quantity' => $item->quantity,
                'stationery_subcategory_id' => $item->stationery_subcategory_id,
            ]);
        }

        return response()->json([
            'exists' => false,
        ]);
    }
}
