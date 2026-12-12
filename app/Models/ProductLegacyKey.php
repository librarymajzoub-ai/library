<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductLegacyKey extends Model
{
    protected $fillable = ['product_id', 'legacy_type', 'legacy_id'];

    protected $casts = [
        'legacy_id' => 'integer',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
