<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCollection;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductClassification;
use App\Models\ProductLegacyKey;
use App\Models\Publisher;
use App\Models\Stationery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class UnifiedProductMetadataService
{
    public const BOOK_ATTRIBUTE_KEYS = ['author', 'language', 'isbn', 'subject', 'edition'];

    public function __construct(private readonly UnifiedProductRegistry $registry) {}

    public function enabled(): bool
    {
        return (bool) config('features.unified_product_catalog', false)
            && Schema::hasTable('products')
            && Schema::hasTable('product_legacy_keys')
            && Schema::hasTable('product_classifications');
    }

    public function validationRules(string $type): array
    {
        if (! $this->enabled()) {
            return [];
        }

        $rules = [
            'unified_classification_ids' => ['nullable', 'array'],
            'unified_classification_ids.*' => ['integer', 'distinct', 'exists:product_classifications,id'],
        ];

        if (in_array($type, [Product::TYPE_BOOK, Product::TYPE_BOOK_COLLECTION], true)) {
            $rules['unified_publisher_id'] = ['nullable', 'integer', 'exists:publishers,id'];
        }

        if ($type === Product::TYPE_STATIONERY) {
            $rules['unified_brand_id'] = ['nullable', 'integer', 'exists:brands,id'];
        }

        if ($type === Product::TYPE_BOOK) {
            foreach (self::BOOK_ATTRIBUTE_KEYS as $key) {
                $rules['unified_attributes.'.$key] = ['nullable', 'string', 'max:255'];
            }
        }

        return $rules;
    }

    public function formData(string $type, ?int $legacyId = null): array
    {
        if (! $this->enabled()) {
            return ['enabled' => false];
        }

        $product = $legacyId === null ? null : ProductLegacyKey::query()
            ->where('legacy_type', $type)
            ->where('legacy_id', $legacyId)
            ->with(['product.classifications', 'product.publishers', 'product.brands', 'product.attributes'])
            ->first()?->product;

        return [
            'enabled' => true,
            'type' => $type,
            'classifications' => ProductClassification::query()
                ->where('scope', $type)
                ->where('is_active', true)
                ->whereNotNull('parent_id')
                ->with('parent:id,name')
                ->orderBy('position')
                ->orderBy('name')
                ->get(),
            'publishers' => in_array($type, [Product::TYPE_BOOK, Product::TYPE_BOOK_COLLECTION], true)
                ? Publisher::query()->where('is_active', true)->orderBy('name')->get()
                : collect(),
            'brands' => $type === Product::TYPE_STATIONERY
                ? Brand::query()->where('is_active', true)->orderBy('name')->get()
                : collect(),
            'selected_classification_ids' => $product?->classifications
                ->filter(fn ($classification) => $classification->pivot->assignment_source === 'manual')
                ->pluck('id')->map(fn ($id) => (int) $id)->values()->all() ?? [],
            'selected_publisher_id' => $product?->publishers->first()?->id,
            'selected_brand_id' => $product?->brands->first()?->id,
            'attributes' => $product?->attributes
                ->where('attribute_source', 'manual')
                ->pluck('attribute_value', 'attribute_key')->all() ?? [],
        ];
    }

    public function sync(Book|Stationery|BookCollection $legacy, array $input): ?Product
    {
        if (! $this->enabled()) {
            return null;
        }

        $type = match (true) {
            $legacy instanceof Book => Product::TYPE_BOOK,
            $legacy instanceof Stationery => Product::TYPE_STATIONERY,
            default => Product::TYPE_BOOK_COLLECTION,
        };
        $this->validateInput($type, $input);
        $classificationIds = collect($input['unified_classification_ids'] ?? [])
            ->map(fn ($id) => (int) $id)->filter()->unique()->values();

        $validClassificationIds = ProductClassification::query()
            ->where('scope', $type)
            ->where('is_active', true)
            ->whereIn('id', $classificationIds)
            ->pluck('id');

        return DB::transaction(function () use ($legacy, $input, $type, $validClassificationIds) {
            $product = $this->registry->syncLegacyModel($legacy);

            DB::table('product_classification_assignments')
                ->where('product_id', $product->id)
                ->where('assignment_source', 'manual')
                ->delete();

            foreach ($validClassificationIds as $classificationId) {
                $alreadyAssigned = DB::table('product_classification_assignments')
                    ->where('product_id', $product->id)
                    ->where('product_classification_id', $classificationId)
                    ->exists();

                if (! $alreadyAssigned) {
                    DB::table('product_classification_assignments')->insert([
                        'product_id' => $product->id,
                        'product_classification_id' => $classificationId,
                        'assignment_source' => 'manual',
                        'is_primary' => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            if (in_array($type, [Product::TYPE_BOOK, Product::TYPE_BOOK_COLLECTION], true)) {
                $publisherId = filled($input['unified_publisher_id'] ?? null)
                    ? (int) $input['unified_publisher_id']
                    : null;
                if ($publisherId) {
                    $product->publishers()->sync([$publisherId => ['is_primary' => true]]);
                } elseif (! $legacy instanceof Book || ! $legacy->book_subcategory_id) {
                    $product->publishers()->sync([]);
                }
            }

            if ($type === Product::TYPE_STATIONERY) {
                $brandId = filled($input['unified_brand_id'] ?? null)
                    ? (int) $input['unified_brand_id']
                    : null;
                $product->brands()->sync($brandId ? [$brandId => ['is_primary' => true]] : []);
            }

            if ($type === Product::TYPE_BOOK) {
                ProductAttribute::query()
                    ->where('product_id', $product->id)
                    ->where('attribute_source', 'manual')
                    ->whereIn('attribute_key', self::BOOK_ATTRIBUTE_KEYS)
                    ->delete();

                foreach (self::BOOK_ATTRIBUTE_KEYS as $position => $key) {
                    $value = trim((string) data_get($input, 'unified_attributes.'.$key, ''));
                    if ($value === '') {
                        continue;
                    }

                    ProductAttribute::query()->create([
                        'product_id' => $product->id,
                        'attribute_key' => $key,
                        'attribute_value' => $value,
                        'normalized_value' => $this->normalize($value),
                        'attribute_source' => 'manual',
                        'position' => $position,
                    ]);
                }
            }

            return $product->refresh();
        }, 3);
    }

    public function refreshIdentity(Book|Stationery|BookCollection $legacy): ?Product
    {
        return $this->enabled() ? $this->registry->syncLegacyModel($legacy) : null;
    }

    public function validateInput(string $type, array $input): void
    {
        if (! $this->enabled()) {
            return;
        }

        $classificationIds = collect($input['unified_classification_ids'] ?? [])
            ->map(fn ($id) => (int) $id)->filter()->unique()->values();
        $validCount = ProductClassification::query()
            ->where('scope', $type)
            ->where('is_active', true)
            ->whereIn('id', $classificationIds)
            ->count();

        if ($validCount !== $classificationIds->count()) {
            throw ValidationException::withMessages([
                'unified_classification_ids' => 'One or more classifications do not apply to this product type.',
            ]);
        }

        if (filled($input['unified_publisher_id'] ?? null)
            && ! Publisher::query()->whereKey($input['unified_publisher_id'])->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['unified_publisher_id' => 'Select an active publisher.']);
        }

        if (filled($input['unified_brand_id'] ?? null)
            && ! Brand::query()->whereKey($input['unified_brand_id'])->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['unified_brand_id' => 'Select an active brand.']);
        }
    }

    public function markLegacyDeleted(string $type, int $legacyId): void
    {
        if (! $this->enabled()) {
            return;
        }

        ProductLegacyKey::query()
            ->where('legacy_type', $type)
            ->where('legacy_id', $legacyId)
            ->first()?->product?->update([
                'is_active' => false,
                'is_historical_tombstone' => true,
            ]);
    }

    public function normalize(string $value): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value));
    }
}
