<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierDiscountAdjustment extends Model
{
    protected $fillable = [
        'supplier_id',
        'user_id',
        'adjustment_type',
        'reversed_adjustment_id',
        'reference',
        'notes',
        'total_amount',
        'date',
    ];

    protected $casts = [
        'date' => 'datetime',
        'total_amount' => 'float',
    ];

    public const TYPE_DISCOUNT = 'discount';
    public const TYPE_REVERSAL = 'reversal';

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lines()
    {
        return $this->hasMany(SupplierDiscountAdjustmentLine::class);
    }

    public function reversedAdjustment()
    {
        return $this->belongsTo(self::class, 'reversed_adjustment_id');
    }

    public function reversalAdjustments()
    {
        return $this->hasMany(self::class, 'reversed_adjustment_id');
    }

    public function impacts()
    {
        return $this->hasMany(SupplierDiscountAdjustmentImpact::class);
    }

    protected static function booted()
    {
        static::saved(function (self $adjustment) {
            Supplier::syncCreditBalance($adjustment->supplier_id);
        });

        static::deleted(function (self $adjustment) {
            Supplier::syncCreditBalance($adjustment->supplier_id);
        });
    }
}
