<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCollection;
use App\Models\BookSubcategory;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductClassification;
use App\Models\ProductLegacyKey;
use App\Models\Stationery;
use App\Models\StationerySubcategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;

class UnifiedProductRegistry
{
    private const STANDARD_BOOK_CLASSIFICATIONS = [
        'book_type.novels' => 'Novels',
        'book_type.school_books' => 'School Books',
        'book_type.children' => "Children's Books",
        'book_type.reference' => 'Reference Books',
        'book_type.non_fiction' => 'Non-Fiction',
        'book_type.dictionaries' => 'Dictionaries & Encyclopedias',
        'book_type.religious' => 'Religious Books',
        'book_type.comics' => 'Comics & Graphic Novels',
        'book_type.activity' => 'Activity & Coloring Books',
        'book_type.exam_preparation' => 'Exam Preparation',
        'book_type.other' => 'Other Books',
    ];

    private const REFERENCE_TABLES = [
        'invoice_items',
        'inventory_items',
        'product_units',
        'purchase_batches',
        'sale_allocations',
        'out_of_stock_alerts',
        'supplier_discount_adjustment_lines',
        'supplier_discount_adjustment_impacts',
    ];

    public function sync(int $chunkSize = 500): array
    {
        $this->ensureSchemaIsReady();
        $classifications = $this->syncClassificationHierarchy();
        $counts = array_fill_keys(Product::SUPPORTED_TYPES, 0);

        Book::query()
            ->select([
                'id', 'title', 'code', 'book_subcategory_id', 'school_names', 'grade_names',
            ])
            ->orderBy('id')
            ->chunkById($chunkSize, function ($books) use (&$counts, $classifications): void {
                foreach ($books as $book) {
                    $product = $this->syncIdentity(
                        Product::TYPE_BOOK,
                        (int) $book->id,
                        (string) $book->title,
                        $book->code,
                        true,
                        false
                    );

                    $this->syncLegacyClassification($product, $classifications['root'][Product::TYPE_BOOK]);
                    $this->syncLegacyPublisher(
                        $product,
                        $classifications['book_publisher'][$book->book_subcategory_id] ?? null
                    );
                    $this->syncBookAttributes($product, $book);
                    $counts[Product::TYPE_BOOK]++;
                }
            });

        Stationery::query()
            ->select(['id', 'name', 'code', 'stationery_subcategory_id'])
            ->orderBy('id')
            ->chunkById($chunkSize, function ($items) use (&$counts, $classifications): void {
                foreach ($items as $item) {
                    $classificationId = $item->stationery_subcategory_id
                        ? ($classifications['stationery_subcategory'][$item->stationery_subcategory_id]
                            ?? $classifications['root'][Product::TYPE_STATIONERY])
                        : $classifications['root'][Product::TYPE_STATIONERY];

                    $product = $this->syncIdentity(
                        Product::TYPE_STATIONERY,
                        (int) $item->id,
                        (string) $item->name,
                        $item->code,
                        true,
                        false
                    );

                    $this->syncLegacyClassification($product, $classificationId);
                    $counts[Product::TYPE_STATIONERY]++;
                }
            });

        BookCollection::query()
            ->select(['id', 'name', 'code'])
            ->orderBy('id')
            ->chunkById($chunkSize, function ($collections) use (&$counts, $classifications): void {
                foreach ($collections as $collection) {
                    $product = $this->syncIdentity(
                        Product::TYPE_BOOK_COLLECTION,
                        (int) $collection->id,
                        (string) $collection->name,
                        $collection->code,
                        true,
                        false
                    );

                    $this->syncLegacyClassification(
                        $product,
                        $classifications['root'][Product::TYPE_BOOK_COLLECTION]
                    );
                    $counts[Product::TYPE_BOOK_COLLECTION]++;
                }
            });

        $tombstones = $this->syncHistoricalTombstones($classifications['root']);
        $validation = $this->validate();

        return [
            'synced' => $counts,
            'tombstones' => $tombstones,
            'validation' => $validation,
        ];
    }

    public function syncLegacyModel(Book|Stationery|BookCollection $legacy): Product
    {
        $this->ensureSchemaIsReady();
        $classifications = $this->syncClassificationHierarchy();

        if ($legacy instanceof Book) {
            $product = $this->syncIdentity(
                Product::TYPE_BOOK,
                (int) $legacy->id,
                (string) $legacy->title,
                $legacy->code,
                true,
                false
            );
            $this->syncLegacyClassification($product, $classifications['root'][Product::TYPE_BOOK]);
            $this->syncLegacyPublisher(
                $product,
                $classifications['book_publisher'][$legacy->book_subcategory_id] ?? null
            );
            $this->syncBookAttributes($product, $legacy);

            return $product;
        }

        if ($legacy instanceof Stationery) {
            $product = $this->syncIdentity(
                Product::TYPE_STATIONERY,
                (int) $legacy->id,
                (string) $legacy->name,
                $legacy->code,
                true,
                false
            );
            $classificationId = $legacy->stationery_subcategory_id
                ? ($classifications['stationery_subcategory'][$legacy->stationery_subcategory_id]
                    ?? $classifications['root'][Product::TYPE_STATIONERY])
                : $classifications['root'][Product::TYPE_STATIONERY];
            $this->syncLegacyClassification($product, $classificationId);

            return $product;
        }

        $product = $this->syncIdentity(
            Product::TYPE_BOOK_COLLECTION,
            (int) $legacy->id,
            (string) $legacy->name,
            $legacy->code,
            true,
            false
        );
        $this->syncLegacyClassification(
            $product,
            $classifications['root'][Product::TYPE_BOOK_COLLECTION]
        );

        return $product;
    }

    public function validate(): array
    {
        $this->ensureSchemaIsReady();
        $errors = [];
        $sourceCounts = [
            Product::TYPE_BOOK => Book::query()->count(),
            Product::TYPE_STATIONERY => Stationery::query()->count(),
            Product::TYPE_BOOK_COLLECTION => BookCollection::query()->count(),
        ];
        $mappedActiveCounts = [];

        foreach ($sourceCounts as $type => $sourceCount) {
            $mappedActiveCounts[$type] = ProductLegacyKey::query()
                ->join('products', 'products.id', '=', 'product_legacy_keys.product_id')
                ->where('product_legacy_keys.legacy_type', $type)
                ->where('products.product_type', $type)
                ->where('products.is_historical_tombstone', false)
                ->count();

            if ($mappedActiveCounts[$type] !== $sourceCount) {
                $errors[] = "{$type}: expected {$sourceCount} active mappings, found {$mappedActiveCounts[$type]}.";
            }
        }

        $wrongTypeMappings = ProductLegacyKey::query()
            ->join('products', 'products.id', '=', 'product_legacy_keys.product_id')
            ->whereColumn('products.product_type', '!=', 'product_legacy_keys.legacy_type')
            ->count();

        if ($wrongTypeMappings > 0) {
            $errors[] = "{$wrongTypeMappings} legacy mappings point to a product of another type.";
        }

        $unmappedProducts = Product::query()->doesntHave('legacyKey')->count();
        if ($unmappedProducts > 0) {
            $errors[] = "{$unmappedProducts} products have no legacy identity mapping.";
        }

        $unclassifiedProducts = Product::query()
            ->whereDoesntHave('classifications', fn ($query) => $query
                ->where('product_classification_assignments.assignment_source', 'legacy'))
            ->count();
        if ($unclassifiedProducts > 0) {
            $errors[] = "{$unclassifiedProducts} products have no legacy classification assignment.";
        }

        $missingReferences = $this->missingLegacyReferences();
        $missingTombstoneMappings = 0;
        foreach ($missingReferences as $reference) {
            $mapped = ProductLegacyKey::query()
                ->where('legacy_type', $reference['legacy_type'])
                ->where('legacy_id', $reference['legacy_id'])
                ->whereHas('product', fn ($query) => $query
                    ->where('is_historical_tombstone', true)
                    ->where('is_active', false))
                ->exists();

            if (! $mapped) {
                $missingTombstoneMappings++;
            }
        }

        if ($missingTombstoneMappings > 0) {
            $errors[] = "{$missingTombstoneMappings} missing historical identities lack inactive tombstones.";
        }

        return [
            'valid' => $errors === [],
            'errors' => $errors,
            'source_counts' => $sourceCounts,
            'mapped_active_counts' => $mappedActiveCounts,
            'product_count' => Product::query()->count(),
            'mapping_count' => ProductLegacyKey::query()->count(),
            'tombstone_count' => Product::query()->where('is_historical_tombstone', true)->count(),
            'missing_reference_count' => count($missingReferences),
            'unmapped_product_count' => $unmappedProducts,
            'unclassified_product_count' => $unclassifiedProducts,
            'wrong_type_mapping_count' => $wrongTypeMappings,
        ];
    }

    private function ensureSchemaIsReady(): void
    {
        foreach ([
            'products',
            'product_legacy_keys',
            'product_classifications',
            'product_classification_assignments',
            'publishers',
            'product_publisher',
            'brands',
            'brand_product',
            'product_attributes',
        ] as $table) {
            if (! Schema::hasTable($table)) {
                throw new LogicException("Unified product schema is incomplete; missing table [{$table}].");
            }
        }
    }

    private function syncClassificationHierarchy(): array
    {
        ProductClassification::query()
            ->whereIn('source_type', ['book_subcategory', 'stationery_subcategory'])
            ->update(['is_active' => false]);

        $roots = [];
        foreach ([
            Product::TYPE_BOOK => ['catalog.books', 'Books'],
            Product::TYPE_STATIONERY => ['catalog.stationery', 'Stationery'],
            Product::TYPE_BOOK_COLLECTION => ['catalog.book_collections', 'Book Collections'],
        ] as $type => [$code, $name]) {
            $root = ProductClassification::query()->updateOrCreate(
                ['code' => $code],
                [
                    'parent_id' => null,
                    'scope' => $type,
                    'name' => $name,
                    'source_type' => null,
                    'source_id' => null,
                    'position' => 0,
                    'is_active' => true,
                ]
            );
            $roots[$type] = $root->id;
        }

        foreach (self::STANDARD_BOOK_CLASSIFICATIONS as $code => $name) {
            ProductClassification::query()->updateOrCreate(
                ['code' => $code],
                [
                    'parent_id' => $roots[Product::TYPE_BOOK],
                    'scope' => Product::TYPE_BOOK,
                    'name' => $name,
                    'source_type' => null,
                    'source_id' => null,
                    'position' => 100,
                    'is_active' => true,
                ]
            );
        }

        $bookPublishers = [];
        foreach (BookSubcategory::query()->orderBy('id')->get(['id', 'name']) as $subcategory) {
            ProductClassification::query()->updateOrCreate(
                ['code' => 'book_subcategory:'.$subcategory->id],
                [
                    'parent_id' => $roots[Product::TYPE_BOOK],
                    'scope' => Product::TYPE_BOOK,
                    'name' => $subcategory->name,
                    'source_type' => 'book_subcategory',
                    'source_id' => $subcategory->id,
                    'position' => $subcategory->id,
                    'is_active' => false,
                ]
            );

            $name = trim((string) $subcategory->name);
            if ($name !== '') {
                $publisher = \App\Models\Publisher::query()->updateOrCreate(
                    ['normalized_name' => $this->normalizeText($name)],
                    ['name' => $name, 'is_active' => true]
                );
                $bookPublishers[$subcategory->id] = $publisher->id;
            }
        }

        $stationerySubcategories = [];
        foreach (StationerySubcategory::query()->orderBy('id')->get(['id', 'name']) as $subcategory) {
            $classification = ProductClassification::query()->updateOrCreate(
                ['code' => 'stationery_subcategory:'.$subcategory->id],
                [
                    'parent_id' => $roots[Product::TYPE_STATIONERY],
                    'scope' => Product::TYPE_STATIONERY,
                    'name' => $subcategory->name,
                    'source_type' => 'stationery_subcategory',
                    'source_id' => $subcategory->id,
                    'position' => $subcategory->id,
                    'is_active' => true,
                ]
            );
            $stationerySubcategories[$subcategory->id] = $classification->id;
        }

        return [
            'root' => $roots,
            'book_publisher' => $bookPublishers,
            'stationery_subcategory' => $stationerySubcategories,
        ];
    }

    private function syncIdentity(
        string $type,
        int $legacyId,
        string $displayName,
        ?string $code,
        bool $active,
        bool $tombstone
    ): Product {
        if (! in_array($type, Product::SUPPORTED_TYPES, true)) {
            throw new LogicException("Unsupported legacy product type [{$type}].");
        }

        return DB::transaction(function () use ($type, $legacyId, $displayName, $code, $active, $tombstone) {
            $legacyKey = ProductLegacyKey::query()
                ->where('legacy_type', $type)
                ->where('legacy_id', $legacyId)
                ->lockForUpdate()
                ->first();

            if ($legacyKey) {
                $product = Product::query()->lockForUpdate()->findOrFail($legacyKey->product_id);
                if ($product->product_type !== $type) {
                    throw new LogicException(
                        "Legacy identity {$type}:{$legacyId} is mapped to {$product->product_type}:{$product->id}."
                    );
                }

                $product->update([
                    'display_name' => $displayName,
                    'code' => $this->normalizedCode($code),
                    'is_active' => $active,
                    'is_historical_tombstone' => $tombstone,
                ]);

                return $product;
            }

            $product = Product::query()->create([
                'product_type' => $type,
                'display_name' => $displayName,
                'code' => $this->normalizedCode($code),
                'is_active' => $active,
                'is_historical_tombstone' => $tombstone,
            ]);

            ProductLegacyKey::query()->create([
                'product_id' => $product->id,
                'legacy_type' => $type,
                'legacy_id' => $legacyId,
            ]);

            return $product;
        }, 3);
    }

    private function syncLegacyClassification(Product $product, int $classificationId): void
    {
        DB::table('product_classification_assignments')
            ->where('product_id', $product->id)
            ->where('assignment_source', 'legacy')
            ->where('product_classification_id', '!=', $classificationId)
            ->delete();

        DB::table('product_classification_assignments')->updateOrInsert(
            [
                'product_id' => $product->id,
                'product_classification_id' => $classificationId,
            ],
            [
                'assignment_source' => 'legacy',
                'is_primary' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    private function syncLegacyPublisher(Product $product, ?int $publisherId): void
    {
        if ($publisherId === null || $product->publishers()->exists()) {
            return;
        }

        $product->publishers()->attach($publisherId, ['is_primary' => true]);
    }

    private function syncBookAttributes(Product $product, Book $book): void
    {
        ProductAttribute::query()
            ->where('product_id', $product->id)
            ->where('attribute_source', 'legacy')
            ->whereIn('attribute_key', ['school', 'grade'])
            ->delete();

        foreach ([
            'school' => $book->school_names ?? [],
            'grade' => $book->grade_names ?? [],
        ] as $key => $values) {
            foreach (array_values(array_unique(array_filter((array) $values))) as $position => $value) {
                $value = trim((string) $value);
                if ($value === '') {
                    continue;
                }

                ProductAttribute::query()->create([
                    'product_id' => $product->id,
                    'attribute_key' => $key,
                    'attribute_value' => $value,
                    'normalized_value' => $this->normalizeText($value),
                    'attribute_source' => 'legacy',
                    'position' => $position,
                ]);
            }
        }
    }

    private function syncHistoricalTombstones(array $rootClassifications): array
    {
        $counts = array_fill_keys(Product::SUPPORTED_TYPES, 0);

        foreach ($this->missingLegacyReferences() as $reference) {
            $type = $reference['legacy_type'];
            $legacyId = $reference['legacy_id'];
            $label = match ($type) {
                Product::TYPE_BOOK => "Historical Book #{$legacyId}",
                Product::TYPE_STATIONERY => "Historical Stationery #{$legacyId}",
                default => "Historical Book Collection #{$legacyId}",
            };

            $product = $this->syncIdentity($type, $legacyId, $label, null, false, true);
            $this->syncLegacyClassification($product, $rootClassifications[$type]);
            $counts[$type]++;
        }

        return $counts;
    }

    private function missingLegacyReferences(): array
    {
        $references = collect();

        foreach (self::REFERENCE_TABLES as $table) {
            if (! Schema::hasTable($table)
                || ! Schema::hasColumn($table, 'item_type')
                || ! Schema::hasColumn($table, 'item_id')) {
                continue;
            }

            $rows = DB::table($table)
                ->select(['item_type', 'item_id'])
                ->whereIn('item_type', Product::SUPPORTED_TYPES)
                ->distinct()
                ->get();

            foreach ($rows as $row) {
                $references->put($row->item_type.':'.$row->item_id, [
                    'legacy_type' => (string) $row->item_type,
                    'legacy_id' => (int) $row->item_id,
                ]);
            }
        }

        $existing = [
            Product::TYPE_BOOK => Book::query()->pluck('id')->mapWithKeys(fn ($id) => [(int) $id => true]),
            Product::TYPE_STATIONERY => Stationery::query()->pluck('id')->mapWithKeys(fn ($id) => [(int) $id => true]),
            Product::TYPE_BOOK_COLLECTION => BookCollection::query()->pluck('id')->mapWithKeys(fn ($id) => [(int) $id => true]),
        ];

        return $references
            ->reject(fn (array $reference) => isset(
                $existing[$reference['legacy_type']][$reference['legacy_id']]
            ))
            ->sortBy(fn (array $reference) => $reference['legacy_type'].':'.str_pad((string) $reference['legacy_id'], 20, '0', STR_PAD_LEFT))
            ->values()
            ->all();
    }

    private function normalizedCode(?string $code): ?string
    {
        $code = trim((string) $code);

        return $code === '' ? null : $code;
    }

    private function normalizeText(string $value): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value));
    }
}
