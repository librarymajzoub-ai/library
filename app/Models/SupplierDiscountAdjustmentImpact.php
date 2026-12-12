<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierDiscountAdjustmentImpact extends Model
{
    protected $fillable = [
        'supplier_discount_adjustment_id',
        'supplier_discount_adjustment_line_id',
        'supplier_id',
        'purchase_invoice_id',
        'invoice_item_id',
        'purchase_batch_id',
        'item_type',
        'item_id',
        'affected_sold_quantity',
        'affected_remaining_quantity',
        'unit_cost_delta',
        'realized_cogs_delta',
        'inventory_value_delta',
        'impact_date',
    ];

    protected $casts = [
        'impact_date' => 'datetime',
        'unit_cost_delta' => 'float',
        'realized_cogs_delta' => 'float',
        'inventory_value_delta' => 'float',
    ];

    public function adjustment()
    {
        return $this->belongsTo(SupplierDiscountAdjustment::class, 'supplier_discount_adjustment_id');
    }

    public function line()
    {
        return $this->belongsTo(SupplierDiscountAdjustmentLine::class, 'supplier_discount_adjustment_line_id');
    }

    public function purchaseInvoice()
    {
        return $this->belongsTo(Invoice::class, 'purchase_invoice_id');
    }

    public function invoiceItem()
    {
        return $this->belongsTo(InvoiceItem::class, 'invoice_item_id');
    }

    public function purchaseBatch()
    {
        return $this->belongsTo(PurchaseBatch::class, 'purchase_batch_id');
    }
}
