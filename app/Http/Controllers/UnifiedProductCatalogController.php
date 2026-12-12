<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductClassification;
use App\Models\Publisher;
use App\Services\UnifiedProductResolver;
use Illuminate\Http\Request;

class UnifiedProductCatalogController extends Controller
{
    public function index(Request $request, UnifiedProductResolver $resolver)
    {
        $status = in_array($request->input('status'), ['active', 'historical', 'all'], true)
            ? $request->input('status')
            : 'active';
        $type = in_array($request->input('type'), Product::SUPPORTED_TYPES, true)
            ? $request->input('type')
            : null;
        $classificationId = $request->integer('classification_id') ?: null;
        $classificationIds = $classificationId
            ? $this->classificationAndDescendantIds($classificationId)
            : [];
        $search = trim((string) $request->input('q', ''));

        $products = Product::query()
            ->with(['legacyKey', 'classifications.parent', 'publishers', 'brands', 'attributes'])
            ->when($status === 'active', fn ($query) => $query
                ->where('is_active', true)
                ->where('is_historical_tombstone', false))
            ->when($status === 'historical', fn ($query) => $query
                ->where('is_historical_tombstone', true))
            ->when($type, fn ($query) => $query->where('product_type', $type))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('display_name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($classificationIds !== [], fn ($query) => $query
                ->whereHas('classifications', fn ($classificationQuery) => $classificationQuery
                    ->whereIn('product_classifications.id', $classificationIds)))
            ->when($request->integer('publisher_id'), fn ($query, $publisherId) => $query
                ->whereHas('publishers', fn ($publisherQuery) => $publisherQuery
                    ->where('publishers.id', $publisherId)))
            ->when($request->integer('brand_id'), fn ($query, $brandId) => $query
                ->whereHas('brands', fn ($brandQuery) => $brandQuery
                    ->where('brands.id', $brandId)))
            ->orderBy('display_name')
            ->orderBy('id')
            ->paginate(40)
            ->withQueryString();

        $products->through(function (Product $product) use ($resolver) {
            $legacy = $resolver->legacyRecord($product);
            $nameColumn = $product->product_type === Product::TYPE_BOOK ? 'title' : 'name';

            return [
                'product' => $product,
                'legacy' => $legacy,
                'legacy_name' => $legacy?->{$nameColumn} ?? $product->display_name,
                'quantity' => $legacy?->quantity,
                'sale_price' => $legacy?->sale_price,
                'purchase_price' => $legacy?->purchase_price,
            ];
        });

        $classifications = ProductClassification::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->with(['children' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('position')
            ->orderBy('name')
            ->get();

        return view('products.catalog', [
            'products' => $products,
            'classifications' => $classifications,
            'publishers' => Publisher::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'status' => $status,
            'type' => $type,
            'search' => $search,
            'counts' => [
                'active' => Product::query()->where('is_active', true)->where('is_historical_tombstone', false)->count(),
                'historical' => Product::query()->where('is_historical_tombstone', true)->count(),
                'publishers' => Publisher::query()->where('is_active', true)->count(),
                'brands' => Brand::query()->where('is_active', true)->count(),
            ],
        ]);
    }

    private function classificationAndDescendantIds(int $classificationId): array
    {
        $classifications = ProductClassification::query()
            ->where('is_active', true)
            ->get(['id', 'parent_id'])
            ->groupBy('parent_id');
        $ids = [$classificationId];
        $pending = [$classificationId];

        while ($pending !== []) {
            $parentId = array_shift($pending);
            foreach ($classifications->get($parentId, collect()) as $child) {
                if (! in_array((int) $child->id, $ids, true)) {
                    $ids[] = (int) $child->id;
                    $pending[] = (int) $child->id;
                }
            }
        }

        return $ids;
    }
}
