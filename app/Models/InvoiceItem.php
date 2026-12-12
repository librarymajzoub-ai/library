<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    protected $fillable = [
        'invoice_id',
        'item_id',
        'item_type',
        'quantity',
        'unit_name',
        'unit_multiplier',
        'base_quantity',
        'discount',
        'sale_price',
        'purchase_price',
        'subtotal',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_multiplier' => 'integer',
        'base_quantity' => 'integer',
        'discount' => 'float',
        'sale_price' => 'float',
        'purchase_price' => 'float',
        'subtotal' => 'float',
    ];

    public function purchaseInvoice() { return $this->belongsTo(Invoice::class,'purchase_invoice_id'); }
    public function invoice() { return $this->belongsTo(\App\Models\Invoice::class); }
    public function supplierDiscountAdjustmentLines() { return $this->hasMany(SupplierDiscountAdjustmentLine::class); }

    public function actualItem() { return $this->morphTo(null, 'item_type', 'item_id'); }

    public function getSubtotalAttribute($value)
    {
        if ($value !== null) {
            return (float) $value;
        }

        $grossSubtotal = (int) $this->quantity * $this->resolveActiveUnitPrice();
        $discountAmount = $grossSubtotal * ((float) ($this->discount ?? 0) / 100);

        return (float) round(max($grossSubtotal - $discountAmount, 0), 3);
    }

    public function getLineDiscountAmountAttribute(): float
    {
        $grossSubtotal = (int) $this->quantity * $this->resolveActiveUnitPrice();

        return (float) round($grossSubtotal * ((float) ($this->discount ?? 0) / 100), 3);
    }

    private function resolveActiveUnitPrice(): float
    {
        $invoiceType = $this->relationLoaded('invoice')
            ? (string) ($this->invoice?->invoice_type ?? '')
            : '';

        if ($invoiceType === '' && $this->invoice_id) {
            $invoiceType = (string) ($this->invoice()->value('invoice_type') ?? '');
        }

        if (in_array($invoiceType, ['purchase', 'purchase_return'], true)) {
            return (float) ($this->purchase_price ?? 0);
        }

        return (float) ($this->sale_price ?: $this->purchase_price ?: 0);
    }
}
