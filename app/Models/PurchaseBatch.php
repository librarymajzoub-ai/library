<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseBatch extends Model
{
    protected $fillable = [
        'invoice_id',
        'invoice_item_id',
        'supplier_id',
        'item_type',
        'item_id',
        'quantity',
        'remaining_quantity',
        'unit_cost',
        'batch_date',
    ];

    protected $casts = [
        'batch_date' => 'datetime',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function invoiceItem()
    {
        return $this->belongsTo(InvoiceItem::class, 'invoice_item_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function discountAdjustmentImpacts()
    {
        return $this->hasMany(SupplierDiscountAdjustmentImpact::class, 'purchase_batch_id');
    }
}
