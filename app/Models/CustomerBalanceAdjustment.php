<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerBalanceAdjustment extends Model
{
    protected $fillable = [
        'customer_id', 'user_id', 'entry_type', 'direction', 'amount',
        'reference', 'description', 'date',
    ];

    protected $casts = [
        'amount' => 'float',
        'date' => 'date',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected static function booted()
    {
        static::saved(fn (self $entry) => Customer::syncCreditBalance($entry->customer_id));
        static::deleted(fn (self $entry) => Customer::syncCreditBalance($entry->customer_id));
    }
}
