<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MissingProductImageTask extends Model
{
    protected $fillable = [
        'user_id',
        'product_type',
        'product_id',
        'image_url',
        'source_path',
        'status',
        'error_message',
    ];
}
