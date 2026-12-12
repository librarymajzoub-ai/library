<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // ---------------- ADMIN ONLY ----------------
        Gate::define('manage-users', fn (User $user) => $user->isAdmin());
        Gate::define('manage-suppliers', fn (User $user) => $user->isAdmin());
        Gate::define('manage-customers', fn (User $user) => $user->isAdmin());
        Gate::define('manage-partners', fn (User $user) => $user->isAdmin());
        Gate::define('manage-cashbox', fn (User $user) => $user->isAdmin());
        Gate::define('manage-currency', fn (User $user) => $user->isAdmin());
        Gate::define('manage-reports', fn (User $user) => $user->isAdmin());
        Gate::define('manage-supplier-adjustments', fn (User $user) => $user->isAdmin());
        Gate::define('manage-books', fn (User $user) => $user->hasRole([User::ROLE_ADMIN]));
        Gate::define('manage-stationery', fn (User $user) => $user->hasRole([User::ROLE_ADMIN]));
        Gate::define('view-unified-catalog', fn (User $user) => $user->isAdmin());
        Gate::define('create-inventory-items', fn (User $user) => $user->isAdmin() || $user->can_create_inventory_items);
        Gate::define('receive-supplier-deliveries', fn (User $user) => $user->isAdmin() || $user->can_receive_supplier_deliveries);

        // ---------------- ADMIN + USER ----------------
        Gate::define('manage-invoices', fn (User $user) => $user->hasRole([User::ROLE_ADMIN, User::ROLE_USER]));
    }
}
