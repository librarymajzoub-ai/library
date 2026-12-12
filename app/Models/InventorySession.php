<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventorySession extends Model
{
    protected $fillable = [
        'user_id',
        'supplier_id',
        'date',
        'recorded_at',
        'source',
        'status',
        'approved_by',
        'approved_at',
        'import_file_name',
        'delivery_reference',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(InventoryItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

}
