<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductUnit extends Model
{
    protected $fillable = [
        'item_type',
        'item_id',
        'name',
        'multiplier',
        'sale_price',
        'purchase_price',
        'can_sell',
        'can_purchase',
        'is_default_sale',
        'is_default_purchase',
    ];

    protected $casts = [
        'multiplier' => 'integer',
        'sale_price' => 'float',
        'purchase_price' => 'float',
        'can_sell' => 'boolean',
        'can_purchase' => 'boolean',
        'is_default_sale' => 'boolean',
        'is_default_purchase' => 'boolean',
    ];
}
