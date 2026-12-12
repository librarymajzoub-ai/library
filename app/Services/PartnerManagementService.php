<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Partner;
use App\Models\PartnerActivityLog;
use App\Models\PartnerLink;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PartnerManagementService
{
    public function create(array $data, ?User $actor = null): Partner
    {
        return DB::transaction(function () use ($data, $actor) {
            if (! empty($data['creation_token'])) {
                $existing = Partner::query()->where('creation_token', $data['creation_token'])->first();
                if ($existing) {
                    return $existing;
                }
            }

            $type = $data['account_type'];
            $isCustomer = in_array($type, ['customer', 'both'], true);
            $isSupplier = in_array($type, ['supplier', 'both'], true);

            $partner = Partner::query()->create([
                ...$this->contactData($data),
                'creation_token' => $data['creation_token'] ?? null,
                'is_customer' => $isCustomer,
                'is_supplier' => $isSupplier,
                'customer_role_active' => $isCustomer,
                'supplier_role_active' => $isSupplier,
                'is_active' => true,
                'notes' => $data['notes'] ?? null,
            ]);

            $customer = $isCustomer ? $this->createCustomer($data) : null;
            $supplier = $isSupplier ? $this->createSupplier($data) : null;

            $partner->link()->create([
                'customer_id' => $customer?->id,
                'supplier_id' => $supplier?->id,
            ]);

            $this->log($partner, 'created', 'Business partner created.', $actor, $customer, $supplier, [
                'account_type' => $type,
            ]);

            return $partner->fresh('link.customer', 'link.supplier');
        });
    }

    public function associate(array $data, ?User $actor = null): Partner
    {
        return DB::transaction(function () use ($data, $actor) {
            $customer = isset($data['customer_id'])
                ? Customer::query()->lockForUpdate()->findOrFail($data['customer_id'])
                : null;
            $supplier = isset($data['supplier_id'])
                ? Supplier::query()->lockForUpdate()->findOrFail($data['supplier_id'])
                : null;

            $customerLink = $customer
                ? PartnerLink::query()->where('customer_id', $customer->id)->lockForUpdate()->first()
                : null;
            $supplierLink = $supplier
                ? PartnerLink::query()->where('supplier_id', $supplier->id)->lockForUpdate()->first()
                : null;

            if ($customerLink && $supplierLink && $customerLink->partner_id === $supplierLink->partner_id) {
                $partner = $customerLink->partner()->lockForUpdate()->firstOrFail();
                $this->updateIdentity($partner, $data, true, true);
                $this->log($partner, 'association_confirmed', 'Existing customer and supplier association was confirmed.', $actor, $customer, $supplier);

                return $partner->fresh('link.customer', 'link.supplier');
            }

            if ($customerLink && $customerLink->supplier_id && (! $supplier || $customerLink->supplier_id !== $supplier->id)) {
                throw ValidationException::withMessages(['customer_id' => 'This customer is already associated with another supplier account. Unlink it first.']);
            }

            if ($supplierLink && $supplierLink->customer_id && (! $customer || $supplierLink->customer_id !== $customer->id)) {
                throw ValidationException::withMessages(['supplier_id' => 'This supplier is already associated with another customer account. Unlink it first.']);
            }

            if ($customerLink && $supplierLink && $customerLink->partner_id !== $supplierLink->partner_id) {
                $partner = $customerLink->partner()->lockForUpdate()->firstOrFail();
                $mergedPartner = $supplierLink->partner()->lockForUpdate()->firstOrFail();

                $supplierLink->delete();
                $customerLink->update(['supplier_id' => $supplier->id]);
                $mergedPartner->update([
                    'is_active' => false,
                    'is_customer' => false,
                    'is_supplier' => false,
                    'customer_role_active' => false,
                    'supplier_role_active' => false,
                    'notes' => trim(($mergedPartner->notes ? $mergedPartner->notes."\n" : '').'Merged into partner #'.$partner->id.'.'),
                ]);
                $this->log($mergedPartner, 'merged', 'Partner links moved to another partner.', $actor, null, $supplier, ['merged_into_partner_id' => $partner->id]);
            } elseif ($customerLink) {
                $partner = $customerLink->partner()->lockForUpdate()->firstOrFail();
                $customerLink->update(['supplier_id' => $supplier?->id]);
            } elseif ($supplierLink) {
                $partner = $supplierLink->partner()->lockForUpdate()->firstOrFail();
                $supplierLink->update(['customer_id' => $customer?->id]);
            } else {
                $partner = Partner::query()->create([
                    ...$this->identityFromLegacy($data, $customer, $supplier),
                    'is_customer' => (bool) $customer,
                    'is_supplier' => (bool) $supplier,
                    'customer_role_active' => (bool) $customer,
                    'supplier_role_active' => (bool) $supplier,
                    'is_active' => true,
                ]);
                $partner->link()->create([
                    'customer_id' => $customer?->id,
                    'supplier_id' => $supplier?->id,
                ]);
            }

            $this->updateIdentity($partner, $data, (bool) $customer, (bool) $supplier);
            $this->log($partner, 'associated', 'Legacy customer and supplier accounts associated.', $actor, $customer, $supplier);

            return $partner->fresh('link.customer', 'link.supplier');
        });
    }

    public function update(Partner $partner, array $data, ?User $actor = null): Partner
    {
        return DB::transaction(function () use ($partner, $data, $actor) {
            $partner = Partner::query()->lockForUpdate()->findOrFail($partner->id);
            $link = PartnerLink::query()->where('partner_id', $partner->id)->lockForUpdate()->firstOrFail();

            if (($data['add_customer_role'] ?? false) && ! $link->customer_id) {
                $customer = $this->createCustomer([...$data, 'name' => $partner->name]);
                $link->update(['customer_id' => $customer->id]);
                $partner->is_customer = true;
                $partner->customer_role_active = true;
                $this->log($partner, 'customer_role_added', 'Customer role and legacy customer account created.', $actor, $customer);
            }

            if (($data['add_supplier_role'] ?? false) && ! $link->supplier_id) {
                $supplier = $this->createSupplier([...$data, 'name' => $partner->name]);
                $link->update(['supplier_id' => $supplier->id]);
                $partner->is_supplier = true;
                $partner->supplier_role_active = true;
                $this->log($partner, 'supplier_role_added', 'Supplier role and legacy supplier account created.', $actor, null, $supplier);
            }

            $partner->fill([
                ...$this->contactData($data),
                'is_active' => (bool) ($data['is_active'] ?? false),
                'customer_role_active' => $link->customer_id ? (bool) ($data['customer_role_active'] ?? false) : false,
                'supplier_role_active' => $link->supplier_id ? (bool) ($data['supplier_role_active'] ?? false) : false,
                'notes' => $data['notes'] ?? null,
            ])->save();

            $this->log($partner, 'updated', 'Business partner identity or role status updated.', $actor, $link->customer, $link->supplier);

            return $partner->fresh('link.customer', 'link.supplier');
        });
    }

    public function unlinkRole(Partner $partner, string $role, ?User $actor = null): Partner
    {
        if (! in_array($role, ['customer', 'supplier'], true)) {
            throw ValidationException::withMessages(['role' => 'Invalid partner role.']);
        }

        return DB::transaction(function () use ($partner, $role, $actor) {
            $partner = Partner::query()->lockForUpdate()->findOrFail($partner->id);
            $link = PartnerLink::query()->where('partner_id', $partner->id)->lockForUpdate()->firstOrFail();

            if (! $link->customer_id || ! $link->supplier_id) {
                throw ValidationException::withMessages(['role' => 'Only a dual-role association can be split.']);
            }

            $customer = $link->customer;
            $supplier = $link->supplier;
            $legacy = $role === 'customer' ? $customer : $supplier;

            if ($role === 'customer') {
                $link->update(['customer_id' => null]);
                $partner->update(['is_customer' => false, 'customer_role_active' => false]);
            } else {
                $link->update(['supplier_id' => null]);
                $partner->update(['is_supplier' => false, 'supplier_role_active' => false]);
            }

            $standalone = Partner::query()->create([
                'name' => $legacy->name,
                'phone' => $legacy->phone,
                'email' => $legacy->email,
                'address' => $legacy->address,
                'is_customer' => $role === 'customer',
                'is_supplier' => $role === 'supplier',
                'customer_role_active' => $role === 'customer',
                'supplier_role_active' => $role === 'supplier',
                'is_active' => true,
                'notes' => 'Created by splitting an incorrect association from partner #'.$partner->id.'.',
            ]);

            $standalone->link()->create([
                'customer_id' => $role === 'customer' ? $customer->id : null,
                'supplier_id' => $role === 'supplier' ? $supplier->id : null,
            ]);

            $metadata = ['split_partner_id' => $standalone->id, 'role' => $role];
            $this->log($partner, 'disassociated', ucfirst($role).' account split from the partner.', $actor, $customer, $supplier, $metadata);
            $this->log($standalone, 'created_from_disassociation', 'Standalone partner created from a corrected association.', $actor, $role === 'customer' ? $customer : null, $role === 'supplier' ? $supplier : null, ['source_partner_id' => $partner->id]);

            return $partner->fresh('link.customer', 'link.supplier');
        });
    }

    public function createStandaloneForCustomer(Customer $customer, ?User $actor = null): Partner
    {
        return $this->associate(['customer_id' => $customer->id, 'name' => $customer->name], $actor);
    }

    public function createStandaloneForSupplier(Supplier $supplier, ?User $actor = null): Partner
    {
        return $this->associate(['supplier_id' => $supplier->id, 'name' => $supplier->name], $actor);
    }

    private function createCustomer(array $data): Customer
    {
        return Customer::query()->create([
            ...$this->contactData($data),
            'credit_balance' => 0,
            'customer_type' => 'customer',
        ]);
    }

    private function createSupplier(array $data): Supplier
    {
        return Supplier::query()->create([
            ...$this->contactData($data),
            'credit_balance' => 0,
        ]);
    }

    private function contactData(array $data): array
    {
        return [
            'name' => trim((string) $data['name']),
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
        ];
    }

    private function identityFromLegacy(array $data, ?Customer $customer, ?Supplier $supplier): array
    {
        $source = $customer ?: $supplier;

        return [
            'name' => trim((string) ($data['name'] ?? $source?->name)),
            'phone' => $data['phone'] ?? $customer?->phone ?? $supplier?->phone,
            'email' => $data['email'] ?? $customer?->email ?? $supplier?->email,
            'address' => $data['address'] ?? $customer?->address ?? $supplier?->address,
            'notes' => $data['notes'] ?? null,
        ];
    }

    private function updateIdentity(Partner $partner, array $data, bool $hasCustomer, bool $hasSupplier): void
    {
        $partner->fill([
            ...$this->identityFromLegacy($data, $partner->link?->customer, $partner->link?->supplier),
            'is_customer' => $hasCustomer || $partner->is_customer,
            'is_supplier' => $hasSupplier || $partner->is_supplier,
            'customer_role_active' => $hasCustomer || $partner->customer_role_active,
            'supplier_role_active' => $hasSupplier || $partner->supplier_role_active,
            'is_active' => true,
        ])->save();
    }

    private function log(
        Partner $partner,
        string $action,
        string $description,
        ?User $actor = null,
        ?Customer $customer = null,
        ?Supplier $supplier = null,
        array $metadata = []
    ): PartnerActivityLog {
        return $partner->activityLogs()->create([
            'user_id' => $actor?->id,
            'customer_id' => $customer?->id,
            'supplier_id' => $supplier?->id,
            'action' => $action,
            'description' => $description,
            'metadata' => $metadata ?: null,
        ]);
    }
}
