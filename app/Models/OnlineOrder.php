<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OnlineOrder extends Model
{
    protected $fillable = [
        'order_number',
        'customer_name',
        'email',
        'phone',
        'address',
        'notes',
        'status',
        'total',
    ];

    protected $casts = ['total' => 'decimal:3'];

    public function items()
    {
        return $this->hasMany(OnlineOrderItem::class);
    }
}
