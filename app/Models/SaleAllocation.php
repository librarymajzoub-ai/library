<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleAllocation extends Model
{
    protected $fillable = [
        'invoice_id',
        'invoice_item_id',
        'purchase_batch_id',
        'supplier_id',
        'item_type',
        'item_id',
        'quantity',
        'sale_unit_price',
        'purchase_unit_cost',
        'profit_amount',
        'allocation_date',
    ];

    protected $casts = [
        'allocation_date' => 'datetime',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function invoiceItem()
    {
        return $this->belongsTo(InvoiceItem::class, 'invoice_item_id');
    }

    public function purchaseBatch()
    {
        return $this->belongsTo(PurchaseBatch::class, 'purchase_batch_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}
