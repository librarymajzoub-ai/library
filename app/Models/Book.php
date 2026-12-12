<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    protected $fillable = [
        'code',
        'code_assigned_at',
        'title',
        'description',
        'image_path',
        'school_names',
        'grade_names',
        'book_subcategory_id',
        'purchase_price',
        'sale_price',
        'sold_quantity',
        'quantity',
    ];

    protected $casts = [
        'code_assigned_at' => 'datetime',
        'school_names' => 'array',
        'grade_names' => 'array',
    ];

    public function subcategory()
    {
        return $this->belongsTo(BookSubcategory::class, 'book_subcategory_id');
    }

    public function invoiceItems()
    {
        return $this->morphMany(InvoiceItem::class, 'item');
    }

    public function units()
    {
        return $this->hasMany(ProductUnit::class, 'item_id')
            ->where('item_type', 'book')
            ->orderBy('multiplier')
            ->orderBy('name');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}
