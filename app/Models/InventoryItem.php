<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    protected $fillable = ['inventory_session_id', 'user_id', 'item_type', 'item_id', 'quantity', 'sale_price', 'purchase_price'];

    protected $casts = [
        'sale_price' => 'decimal:3',
        'purchase_price' => 'decimal:3',
    ];

    public function session()
    {
        return $this->belongsTo(InventorySession::class);
    }
    public function user()
{
    return $this->belongsTo(User::class, 'user_id');
}
}
