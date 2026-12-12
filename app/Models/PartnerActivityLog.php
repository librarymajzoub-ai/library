<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PartnerActivityLog extends Model
{
    protected $fillable = [
        'partner_id',
        'user_id',
        'customer_id',
        'supplier_id',
        'action',
        'description',
        'metadata',
    ];

    protected $casts = ['metadata' => 'array'];

    public function partner()
    {
        return $this->belongsTo(Partner::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
