<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Customer extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'address', 'credit_balance', 'is_system', 'customer_type'];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    public function isEmployee(): bool
    {
        return $this->customer_type === 'employee';
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function partnerLink()
    {
        return $this->hasOne(PartnerLink::class);
    }

    public function getPartnerDisplayNameAttribute(): string
    {
        if (! Schema::hasTable('partners') || ! Schema::hasTable('partner_links')) {
            return $this->name;
        }

        return $this->partnerLink?->partner?->name ?: $this->name;
    }

    public function cashTransactions()
    {
        return $this->hasMany(CashboxTransaction::class)
            ->whereNull('invoice_id')->affectsAccountBalance()
            ->where('type', 'income');
    }

    public function balanceAdjustments()
    {
        return $this->hasMany(CustomerBalanceAdjustment::class);
    }

    // ✅ FINAL BALANCE
    public function getCreditBalanceAttribute()
    {
        return $this->attributes['credit_balance'] ?? 0;
    }

    public static function syncCreditBalance(?int $customerId): void
    {
        if (! $customerId) {
            return;
        }

        $customer = static::query()->find($customerId);

        if (! $customer) {
            return;
        }

        $invoiceBalance = (float) Invoice::query()
            ->where('customer_id', $customerId)
            ->selectRaw("
                COALESCE(SUM(
                    CASE
                        WHEN invoice_type = 'sale' THEN remaining
                        WHEN invoice_type = 'sale_return' THEN -remaining
                        ELSE 0
                    END
                ), 0) as balance
            ")
            ->value('balance');

        $directCashBalance = Schema::hasTable('cashbox_transactions')
            ? (float) CashboxTransaction::query()
                ->whereNull('invoice_id')->affectsAccountBalance()
                ->where('customer_id', $customerId)
                ->where('type', 'income')
                ->selectRaw("
                    COALESCE(SUM(
                        CASE
                            WHEN type = 'income' THEN COALESCE(amount_usd, amount, 0)
                            ELSE -COALESCE(amount_usd, amount, 0)
                        END
                    ), 0) as balance
                ")
                ->value('balance')
            : 0.0;

        $manualBalanceChange = Schema::hasTable('customer_balance_adjustments')
            ? (float) CustomerBalanceAdjustment::query()
                ->where('customer_id', $customerId)
                ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'debit' THEN amount ELSE -amount END), 0) as balance")
                ->value('balance')
            : 0.0;

        $customer->forceFill([
            'credit_balance' => $invoiceBalance - $directCashBalance + $manualBalanceChange,
        ])->saveQuietly();
    }
}
