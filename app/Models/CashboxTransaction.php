<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashboxTransaction extends Model
{
    protected $fillable = [
        'type',
        'invoice_id',
        'amount',
        'amount_usd',
        'currency',
        'reference',
        'description',
        'date',
        'customer_id',
        'supplier_id',
        'customer_balance_adjustment_id',
        'supplier_balance_adjustment_id',
    ];

    protected $casts = [
        'date' => 'datetime',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function scopeAffectsAccountBalance($query)
    {
        // Historical external payments already settled the account through
        // their adjustment. Their linked cash record must affect cash only.
        return $query->whereNull('customer_balance_adjustment_id')
            ->whereNull('supplier_balance_adjustment_id');
    }

    public function externalBalanceEntry()
    {
        if ($this->customer_balance_adjustment_id) {
            return CustomerBalanceAdjustment::findOrFail($this->customer_balance_adjustment_id);
        }

        return $this->supplier_balance_adjustment_id
            ? SupplierBalanceAdjustment::findOrFail($this->supplier_balance_adjustment_id)
            : null;
    }

    protected static function booted()
    {
        static::saving(function (self $transaction) {
            if ($transaction->invoice_id) {
                return;
            }

            if (($transaction->currency ?? 'USD') === 'USD' && ! $transaction->isDirty('amount_usd')) {
                $transaction->amount_usd = $transaction->amount;
            }
        });

        static::saved(function (self $transaction) {
            static::syncRelatedBalances($transaction);
        });

        static::deleted(function (self $transaction) {
            static::syncRelatedBalances($transaction);
        });
    }

    protected static function syncRelatedBalances(self $transaction): void
    {
        if ($transaction->invoice_id || $transaction->customer_balance_adjustment_id || $transaction->supplier_balance_adjustment_id) {
            return;
        }

        $customerIds = array_filter(array_unique([
            $transaction->customer_id,
            $transaction->getOriginal('customer_id'),
        ]));

        foreach ($customerIds as $customerId) {
            Customer::syncCreditBalance($customerId);
        }

        $supplierIds = array_filter(array_unique([
            $transaction->supplier_id,
            $transaction->getOriginal('supplier_id'),
        ]));

        foreach ($supplierIds as $supplierId) {
            Supplier::syncCreditBalance($supplierId);
        }
    }
}
