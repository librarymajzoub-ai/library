<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Supplier extends Model
{
    protected $fillable = [
        'name', 'email', 'phone', 'address', 'credit_balance',
    ];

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

    public function transactions()
    {
        return $this->hasMany(SupplierTransaction::class);
    }

    public function discountAdjustments()
    {
        return $this->hasMany(SupplierDiscountAdjustment::class);
    }

    public function balanceAdjustments()
    {
        return $this->hasMany(SupplierBalanceAdjustment::class);
    }

    public function purchases()
    {
        return $this->hasMany(Invoice::class)
            ->where('invoice_type', 'purchase');
    }

    public function expenseTransactions()
    {
        return $this->hasMany(CashboxTransaction::class)
            ->whereNull('invoice_id')->affectsAccountBalance()
            ->where('type', 'expense');
    }

    public function cashTransactions()
    {
        return $this->hasMany(CashboxTransaction::class)
            ->whereNull('invoice_id')->affectsAccountBalance();
    }

    // ✅ FIXED CREDIT BALANCE (IMPORTANT)
    public function getCreditBalanceAttribute()
    {
        return $this->attributes['credit_balance'] ?? 0;
    }

    public static function syncCreditBalance(?int $supplierId): void
    {
        if (! $supplierId) {
            return;
        }

        $supplier = static::query()->find($supplierId);

        if (! $supplier) {
            return;
        }

        $invoiceBalance = (float) Invoice::query()
            ->where('supplier_id', $supplierId)
            ->selectRaw("
                COALESCE(SUM(
                    CASE
                        WHEN invoice_type = 'purchase' THEN remaining
                        WHEN invoice_type = 'purchase_return' THEN -remaining
                        ELSE 0
                    END
                ), 0) as balance
            ")
            ->value('balance');

        $adjustmentCredits = Schema::hasTable('supplier_discount_adjustments')
            ? (float) SupplierDiscountAdjustment::query()
                ->where('supplier_id', $supplierId)
                ->sum('total_amount')
            : 0.0;

        $manualBalanceChange = Schema::hasTable('supplier_balance_adjustments')
            ? (float) SupplierBalanceAdjustment::query()
                ->where('supplier_id', $supplierId)
                ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'debit' THEN amount ELSE -amount END), 0) as balance")
                ->value('balance')
            : 0.0;

        $directCashSettlements = (float) CashboxTransaction::query()
            ->whereNull('invoice_id')->affectsAccountBalance()
            ->where('supplier_id', $supplierId)
            ->selectRaw("
                COALESCE(SUM(
                    CASE
                        WHEN type = 'expense' THEN COALESCE(amount_usd, amount, 0)
                        ELSE -COALESCE(amount_usd, amount, 0)
                    END
                ), 0) as balance
            ")
            ->value('balance');

        $supplier->forceFill([
            'credit_balance' => $invoiceBalance - $adjustmentCredits - $directCashSettlements + $manualBalanceChange,
        ])->saveQuietly();
    }
}
