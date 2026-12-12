<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\InvoiceItem;
use App\Models\Book;
use App\Models\Stationery;
use App\Models\CashboxTransaction;
use App\Models\SaleAllocation;

class Invoice extends Model
{
    protected $fillable = [
        'invoice_type',
        'is_daily_sale',
        'daily_sale_date',
        'customer_id',
        'supplier_id',
        'total',
        'paid',
        'remaining',
        'discount',
        'payment_type',
        'date',
        'currency',
        'exchange_rate',
        'user_id', // ✅ add this
    ];

    protected $casts = [
        'is_daily_sale' => 'boolean',
        'daily_sale_date' => 'date',
    ];

    public function user() {
        return $this->belongsTo(User::class);
    }

    public function customer() { return $this->belongsTo(Customer::class); }
    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function items() { return $this->hasMany(InvoiceItem::class); }
    public function saleAllocations() { return $this->hasMany(SaleAllocation::class); }
    public function cashTransactions() { return $this->hasMany(CashboxTransaction::class); }
    public function supplierDiscountAdjustmentLines() { return $this->hasMany(SupplierDiscountAdjustmentLine::class, 'purchase_invoice_id'); }


    public function getGrossProfitAttribute(): float
    {
        if (! in_array($this->invoice_type, ['sale', 'sale_return'], true)) {
            return 0.0;
        }

        $this->loadMissing('saleAllocations', 'items');

        if ($this->saleAllocations->isNotEmpty()) {
            return (float) $this->saleAllocations->sum(function (SaleAllocation $allocation) {
                return (float) $allocation->quantity * (float) $allocation->sale_unit_price;
            }) - (float) $this->saleAllocations->sum(function (SaleAllocation $allocation) {
                return (float) $allocation->quantity * (float) $allocation->purchase_unit_cost;
            });
        }

        $profit = 0.0;

        foreach ($this->items as $item) {
            $unitCost = $item->purchase_price;

            // Keep historical profit stable by using the captured line-item cost only.
            $unitCost = $unitCost ?? 0;

            $profit += ((float) $item->sale_price - (float) $unitCost) * (int) $item->quantity;
        }

        return (float) $profit;
    }

    public function getDiscountAmountAttribute(): float
    {
        $discountAmount = $this->gross_total - (float) $this->total;

        return (float) max($discountAmount, 0);
    }

    public function getGrossTotalAttribute(): float
    {
        $this->loadMissing('items');

        $usePurchasePrice = in_array($this->invoice_type, ['purchase', 'purchase_return'], true);

        return (float) round($this->items->sum(function (InvoiceItem $item) use ($usePurchasePrice) {
            $unitPrice = $usePurchasePrice
                ? (float) ($item->purchase_price ?? 0)
                : (float) ($item->sale_price ?? 0);

            return (int) $item->quantity * $unitPrice;
        }), 3);
    }

    public function getLineSubtotalAttribute(): float
    {
        $this->loadMissing('items');

        return (float) round($this->items->sum(fn ($item) => (float) $item->subtotal), 3);
    }

    public function getItemDiscountAmountAttribute(): float
    {
        return (float) max($this->gross_total - $this->line_subtotal, 0);
    }

    public function getInvoiceLevelDiscountAmountAttribute(): float
    {
        return (float) max($this->line_subtotal - (float) $this->total, 0);
    }

    public function getProfitAttribute()
    {
        if (! in_array($this->invoice_type, ['sale', 'sale_return'], true)) {
            return 0.0;
        }

        $this->loadMissing('saleAllocations', 'items');

        if ($this->saleAllocations->isNotEmpty()) {
            $lineSubtotal = (float) $this->line_subtotal;
            $invoiceDiscountMultiplier = $lineSubtotal > 0 ? ((float) $this->total / $lineSubtotal) : 1.0;

            return (float) $this->saleAllocations->sum(function (SaleAllocation $allocation) use ($invoiceDiscountMultiplier) {
                $line = $this->items->firstWhere('id', $allocation->invoice_item_id);
                $grossLine = $line
                    ? (float) $line->quantity * (float) ($line->sale_price ?? 0)
                    : 0.0;
                $lineDiscountMultiplier = $grossLine > 0
                    ? max((float) $line->subtotal, 0) / $grossLine
                    : 1.0;
                $netSales = (float) $allocation->quantity
                    * (float) $allocation->sale_unit_price
                    * $lineDiscountMultiplier
                    * $invoiceDiscountMultiplier;
                $cost = (float) $allocation->quantity * (float) $allocation->purchase_unit_cost;

                return $netSales - $cost;
            });
        }

        return $this->gross_profit - $this->discount_amount;
    }
    protected static function booted()
    {
        static::saved(function ($invoice) {
            static::syncRelatedBalances($invoice);
        });

        static::deleted(function ($invoice) {
            static::syncRelatedBalances($invoice);
        });
    }

    protected static function syncRelatedBalances(self $invoice): void
    {
        $customerIds = array_filter(array_unique([
            $invoice->customer_id,
            $invoice->getOriginal('customer_id'),
        ]));

        foreach ($customerIds as $customerId) {
            Customer::syncCreditBalance($customerId);
        }

        $supplierIds = array_filter(array_unique([
            $invoice->supplier_id,
            $invoice->getOriginal('supplier_id'),
        ]));

        foreach ($supplierIds as $supplierId) {
            Supplier::syncCreditBalance($supplierId);
        }
    }

}
