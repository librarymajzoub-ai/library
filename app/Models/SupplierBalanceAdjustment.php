<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierBalanceAdjustment extends Model
{
    protected $fillable = [
        'supplier_id', 'user_id', 'entry_type', 'direction', 'amount',
        'reference', 'description', 'date',
    ];

    protected static function booted(): void
    {
        static::saved(fn (self $entry) => Supplier::syncCreditBalance($entry->supplier_id));
        static::deleted(fn (self $entry) => Supplier::syncCreditBalance($entry->supplier_id));
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
