<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminNotificationDismissal extends Model
{
    protected $fillable = [
        'user_id',
        'notification_key',
        'notification_type',
        'source_id',
    ];
}
