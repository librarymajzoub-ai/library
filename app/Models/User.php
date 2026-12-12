<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // ---------------- ROLE CONSTANTS ----------------
    public const ROLE_ADMIN = 'admin';
    public const ROLE_USER  = 'user';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'profile_image',
        'can_create_inventory_items',
        'can_receive_supplier_deliveries',
        'can_use_product_units',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'can_create_inventory_items' => 'boolean',
        'can_receive_supplier_deliveries' => 'boolean',
        'can_use_product_units' => 'boolean',
    ];

    // ---------------- ROLE CHECKS ----------------
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function canUseProductUnits(): bool
    {
        return $this->isAdmin() || (bool) $this->can_use_product_units;
    }

    /**
     * Check if user has a role or multiple roles
     *
     * @param string|array $roles
     * @return bool
     */
    public function hasRole($roles): bool
    {
        return in_array($this->role, (array) $roles);
    }

    // ---------------- RELATIONSHIPS ----------------
    public function invoices()
    {
        return $this->hasMany(\App\Models\Invoice::class, 'user_id');
        // Ensure 'user_id' is the actual foreign key in your invoices table
    }

    public function getProfileImageUrlAttribute(): ?string
    {
        if (! $this->profile_image) {
            return null;
        }

        return Storage::disk('public')->url($this->profile_image);
    }
}
