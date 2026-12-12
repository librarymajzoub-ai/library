<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    public const TYPE_BOOK = 'book';

    public const TYPE_STATIONERY = 'stationery';

    public const TYPE_BOOK_COLLECTION = 'book_collection';

    public const SUPPORTED_TYPES = [
        self::TYPE_BOOK,
        self::TYPE_STATIONERY,
        self::TYPE_BOOK_COLLECTION,
    ];

    protected $fillable = [
        'product_type',
        'display_name',
        'code',
        'is_active',
        'is_historical_tombstone',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_historical_tombstone' => 'boolean',
    ];

    public function legacyKey()
    {
        return $this->hasOne(ProductLegacyKey::class);
    }

    public function classifications()
    {
        return $this->belongsToMany(
            ProductClassification::class,
            'product_classification_assignments'
        )->withPivot(['assignment_source', 'is_primary'])->withTimestamps();
    }

    public function attributes()
    {
        return $this->hasMany(ProductAttribute::class);
    }

    public function publishers()
    {
        return $this->belongsToMany(Publisher::class)
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function brands()
    {
        return $this->belongsToMany(Brand::class)
            ->withPivot('is_primary')
            ->withTimestamps();
    }
}
