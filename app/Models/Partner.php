<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Partner extends Model
{
    protected $fillable = [
        'creation_token',
        'name',
        'phone',
        'email',
        'address',
        'is_customer',
        'is_supplier',
        'customer_role_active',
        'supplier_role_active',
        'is_active',
        'notes',
    ];

    protected $hidden = ['creation_token'];

    protected $casts = [
        'is_customer' => 'boolean',
        'is_supplier' => 'boolean',
        'customer_role_active' => 'boolean',
        'supplier_role_active' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function link()
    {
        return $this->hasOne(PartnerLink::class);
    }

    public function activityLogs()
    {
        return $this->hasMany(PartnerActivityLog::class)->latest();
    }

    public function getCustomerAttribute(): ?Customer
    {
        return $this->link?->customer;
    }

    public function getSupplierAttribute(): ?Supplier
    {
        return $this->link?->supplier;
    }

    public function getAccountsReceivableAttribute(): float
    {
        return (float) ($this->customer?->credit_balance ?? 0);
    }

    public function getAccountsPayableAttribute(): float
    {
        return (float) ($this->supplier?->credit_balance ?? 0);
    }

    public function getNetBalanceAttribute(): float
    {
        return round($this->accounts_receivable - $this->accounts_payable, 3);
    }

    public function getAccountTypeAttribute(): string
    {
        if ($this->is_customer && $this->is_supplier) {
            return 'Customer & Supplier';
        }

        if ($this->is_customer) {
            return 'Customer';
        }

        return $this->is_supplier ? 'Supplier' : 'Unlinked';
    }
}
