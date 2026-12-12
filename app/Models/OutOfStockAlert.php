<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OutOfStockAlert extends Model
{
    protected $fillable = [
        'item_type',
        'item_id',
        'pending_quantity',
        'last_shortage_quantity',
        'stock_before',
        'triggered_by_user_id',
        'customer_id',
        'last_invoice_id',
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    public function triggerUser()
    {
        return $this->belongsTo(User::class, 'triggered_by_user_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'last_invoice_id');
    }

    public function getItemNameAttribute(): string
    {
        $model = $this->item_type === 'book'
            ? Book::find($this->item_id)
            : Stationery::find($this->item_id);

        if (! $model) {
            return 'Unknown Item';
        }

        return $this->item_type === 'book'
            ? ($model->title ?? 'Unknown Book')
            : ($model->name ?? 'Unknown Stationery');
    }
}
