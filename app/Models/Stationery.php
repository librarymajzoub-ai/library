<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Stationery extends Model
{
    // ✅ Include subcategory_id in fillable
    protected $fillable = [
        'code',
        'code_assigned_at',
        'name',
        'image_path',
        'purchase_price',
        'sale_price',
        'quantity',
        'sold_quantity',
        'stationery_subcategory_id'
    ];

    protected $casts = [
        'code_assigned_at' => 'datetime',
    ];

    public function invoiceItems()
    {
        return $this->morphMany(InvoiceItem::class, 'item');
    }

    public function units()
    {
        return $this->hasMany(ProductUnit::class, 'item_id')
            ->where('item_type', 'stationery')
            ->orderBy('multiplier')
            ->orderBy('name');
    }

    public function subcategory()
    {
        return $this->belongsTo(StationerySubcategory::class, 'stationery_subcategory_id');
    }
public function supplier()
{
    return $this->belongsTo(Supplier::class);
}

}
