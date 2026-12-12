<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierTransaction extends Model
{
    protected $fillable = ['supplier_id','type','amount','date','notes'];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}
