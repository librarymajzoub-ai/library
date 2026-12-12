<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductClassification;
use App\Models\Publisher;
use App\Services\UnifiedProductMetadataService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductTaxonomyController extends Controller
{
    public function index()
    {
        return view('products.taxonomy', [
            'classifications' => ProductClassification::query()
                ->whereNotNull('parent_id')
                ->where(fn ($query) => $query
                    ->whereNull('source_type')
                    ->orWhere('source_type', '!=', 'book_subcategory'))
                ->withCount(['children', 'products'])
                ->with('parent:id,name')
                ->orderBy('scope')
                ->orderBy('parent_id')
                ->orderBy('position')
                ->orderBy('name')
                ->get(),
            'classificationParents' => ProductClassification::query()
                ->where('is_active', true)
                ->where(fn ($query) => $query
                    ->whereNull('parent_id')
                    ->orWhere('scope', Product::TYPE_STATIONERY))
                ->orderBy('scope')
                ->orderBy('name')
                ->get(),
            'publishers' => Publisher::query()->withCount('products')->orderBy('name')->get(),
            'brands' => Brand::query()->withCount('products')->orderBy('name')->get(),
        ]);
    }

    public function storeClassification(Request $request)
    {
        $data = $request->validate([
            'scope' => ['required', Rule::in(Product::SUPPORTED_TYPES)],
            'parent_id' => ['required', 'integer', 'exists:product_classifications,id'],
            'name' => ['required', 'string', 'max:255'],
        ]);
        $parent = ProductClassification::query()->whereKey($data['parent_id'])->where('is_active', true)->firstOrFail();

        if ($parent->scope !== $data['scope']) {
            throw ValidationException::withMessages(['parent_id' => 'The parent must use the same product scope.']);
        }

        if (in_array($data['scope'], [Product::TYPE_BOOK, Product::TYPE_BOOK_COLLECTION], true)
            && $parent->parent_id !== null) {
            throw ValidationException::withMessages([
                'parent_id' => 'Book and collection classifications must remain direct children of their catalog root.',
            ]);
        }

        ProductClassification::query()->create([
            'parent_id' => $parent->id,
            'scope' => $data['scope'],
            'code' => 'manual.'.$data['scope'].'.'.Str::slug($data['name']).'.'.Str::lower(Str::random(8)),
            'name' => trim($data['name']),
            'position' => 1000,
            'is_active' => true,
        ]);

        return back()->with('success', 'Classification created.');
    }

    public function updateClassification(Request $request, ProductClassification $classification)
    {
        $this->ensureManualClassification($classification);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $classification->update([
            'name' => trim($data['name']),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Classification updated.');
    }

    public function destroyClassification(ProductClassification $classification)
    {
        $this->ensureManualClassification($classification);
        abort_if($classification->children()->exists(), 422, 'Move or remove child classifications first.');
        abort_if($classification->products()->exists(), 422, 'This classification is assigned to products.');
        $classification->delete();

        return back()->with('success', 'Classification deleted.');
    }

    public function storePublisher(Request $request, UnifiedProductMetadataService $metadata)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);
        $normalized = $metadata->normalize($data['name']);
        if (Publisher::query()->where('normalized_name', $normalized)->exists()) {
            throw ValidationException::withMessages(['name' => 'Publisher already exists.']);
        }
        Publisher::query()->create([
            'name' => trim($data['name']),
            'normalized_name' => $normalized,
            'is_active' => true,
        ]);

        return back()->with('success', 'Publisher created.');
    }

    public function updatePublisher(Request $request, Publisher $publisher, UnifiedProductMetadataService $metadata)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $normalized = $metadata->normalize($data['name']);
        if (Publisher::query()->where('normalized_name', $normalized)->whereKeyNot($publisher->id)->exists()) {
            throw ValidationException::withMessages(['name' => 'Publisher already exists.']);
        }
        $publisher->update([
            'name' => trim($data['name']),
            'normalized_name' => $normalized,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Publisher updated.');
    }

    public function destroyPublisher(Publisher $publisher)
    {
        abort_if($publisher->products()->exists(), 422, 'This publisher is assigned to products.');
        $publisher->delete();

        return back()->with('success', 'Publisher deleted.');
    }

    public function storeBrand(Request $request, UnifiedProductMetadataService $metadata)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);
        $normalized = $metadata->normalize($data['name']);
        if (Brand::query()->where('normalized_name', $normalized)->exists()) {
            throw ValidationException::withMessages(['name' => 'Brand already exists.']);
        }
        Brand::query()->create([
            'name' => trim($data['name']),
            'normalized_name' => $normalized,
            'is_active' => true,
        ]);

        return back()->with('success', 'Brand created.');
    }

    public function updateBrand(Request $request, Brand $brand, UnifiedProductMetadataService $metadata)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $normalized = $metadata->normalize($data['name']);
        if (Brand::query()->where('normalized_name', $normalized)->whereKeyNot($brand->id)->exists()) {
            throw ValidationException::withMessages(['name' => 'Brand already exists.']);
        }
        $brand->update([
            'name' => trim($data['name']),
            'normalized_name' => $normalized,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Brand updated.');
    }

    public function destroyBrand(Brand $brand)
    {
        abort_if($brand->products()->exists(), 422, 'This brand is assigned to products.');
        $brand->delete();

        return back()->with('success', 'Brand deleted.');
    }

    private function ensureManualClassification(ProductClassification $classification): void
    {
        abort_unless(str_starts_with($classification->code, 'manual.'), 422, 'Legacy and root classifications are read-only.');
    }
}
