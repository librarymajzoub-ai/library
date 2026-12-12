<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PartnerLink extends Model
{
    protected $fillable = ['partner_id', 'customer_id', 'supplier_id'];

    public function partner()
    {
        return $this->belongsTo(Partner::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}
