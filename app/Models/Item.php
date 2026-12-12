<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    protected $fillable = ['code','name','type','quantity','purchase_price','sale_price','reorder_level'];

    // An item can be in many invoice items
    public function invoiceItems()
    {
        return $this->hasMany(InvoiceItem::class);
    }
    public function supplier()
{
    return $this->belongsTo(Supplier::class);
}
}
