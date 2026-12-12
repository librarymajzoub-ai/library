<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCollection;
use App\Models\Product;
use App\Models\ProductLegacyKey;
use App\Models\Stationery;
use Illuminate\Database\Eloquent\Model;

class UnifiedProductResolver
{
    public function productForLegacy(string $legacyType, int $legacyId): ?Product
    {
        return Product::query()
            ->whereHas('legacyKey', fn ($query) => $query
                ->where('legacy_type', $legacyType)
                ->where('legacy_id', $legacyId))
            ->with(['legacyKey', 'classifications', 'publishers', 'brands', 'attributes'])
            ->first();
    }

    public function legacyRecord(Product|int $product): ?Model
    {
        $product = $product instanceof Product
            ? $product->loadMissing('legacyKey')
            : Product::query()->with('legacyKey')->find($product);

        if (! $product || ! $product->legacyKey || $product->is_historical_tombstone) {
            return null;
        }

        return match ($product->legacyKey->legacy_type) {
            Product::TYPE_BOOK => Book::query()->find($product->legacyKey->legacy_id),
            Product::TYPE_STATIONERY => Stationery::query()->find($product->legacyKey->legacy_id),
            Product::TYPE_BOOK_COLLECTION => BookCollection::query()
                ->with('items.book')
                ->find($product->legacyKey->legacy_id),
            default => null,
        };
    }

    public function mappingIsValid(ProductLegacyKey $legacyKey): bool
    {
        $product = $legacyKey->product;

        if (! $product || $product->product_type !== $legacyKey->legacy_type) {
            return false;
        }

        if ($product->is_historical_tombstone) {
            return ! $product->is_active && $this->legacyRecord($product) === null;
        }

        return $this->legacyRecord($product) !== null;
    }
}
