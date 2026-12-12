<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductClassification extends Model
{
    protected $fillable = [
        'parent_id',
        'scope',
        'code',
        'name',
        'source_type',
        'source_id',
        'position',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('name');
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_classification_assignments')
            ->withPivot(['assignment_source', 'is_primary'])
            ->withTimestamps();
    }
}
