<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierDiscountAdjustmentLine extends Model
{
    protected $fillable = [
        'supplier_discount_adjustment_id',
        'purchase_invoice_id',
        'invoice_item_id',
        'item_type',
        'item_id',
        'quantity',
        'original_unit_cost',
        'unit_discount_amount',
        'adjusted_unit_cost',
        'line_total_discount',
    ];

    protected $casts = [
        'original_unit_cost' => 'float',
        'unit_discount_amount' => 'float',
        'adjusted_unit_cost' => 'float',
        'line_total_discount' => 'float',
    ];

    public function adjustment()
    {
        return $this->belongsTo(SupplierDiscountAdjustment::class, 'supplier_discount_adjustment_id');
    }

    public function purchaseInvoice()
    {
        return $this->belongsTo(Invoice::class, 'purchase_invoice_id');
    }

    public function invoiceItem()
    {
        return $this->belongsTo(InvoiceItem::class, 'invoice_item_id');
    }

    public function actualItem()
    {
        return $this->morphTo(null, 'item_type', 'item_id');
    }

    public function impacts()
    {
        return $this->hasMany(SupplierDiscountAdjustmentImpact::class);
    }
}
