<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductAttribute extends Model
{
    protected $fillable = [
        'product_id',
        'attribute_key',
        'attribute_value',
        'normalized_value',
        'attribute_source',
        'position',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
