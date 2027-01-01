<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $guard = 'web';
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        // Central permission catalogue for all library modules.
        $permissions = [
            // Dashboard
            'dashboard.view',

            // Users (administration)
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'users.restore',
            'users.change-status',
            'users.reset-password',
            'users.assign-roles',
            'users.assign-permissions',

            // Own profile
            'profile.view-own',
            'profile.update-own',
            'profile.change-password',
            'profile.change-language',

            // Roles and permissions (administration)
            'roles.view',
            'roles.create',
            'roles.update',
            'roles.delete',
            'roles.assign-permissions',
            'permissions.view',

            // Books
            'books.view',
            'books.create',
            'books.update',
            'books.delete',
            'books.restore',
            'books.change-status',

            // Categories
            'categories.view',
            'categories.create',
            'categories.update',
            'categories.delete',
            'categories.restore',

            // Authors
            'authors.view',
            'authors.create',
            'authors.update',
            'authors.delete',
            'authors.restore',
            // Inventory
            'inventory.view',
            'inventory.adjust',

            // Loans / Borrowings (staff operations)
            'loans.view',
            'loans.approve',
            'loans.reject',
            'loans.send',
            'loans.mark-received',
            'loans.return',
            'loans.cancel',

            // Loans / Borrowings (own orders)
            'loans.view-own',
            'loans.create',
            'loans.cancel-own',
            'loans.mark-received-own',
            'loans.archive-own',

            // Payments (simulated)
            'payments.view',
            'payments.view-own',
            'payments.update-status',

            // Favorites
            'favorites.view-own',
            'favorites.create-own',
            'favorites.delete-own',

            // Notifications
            'notifications.view-own',
            'notifications.mark-read-own',
            'notifications.delete-own',

            // Reports
            'reports.view',
            'reports.export',
            'reports.view-own',
        ];

        // Shared capabilities for authenticated accounts.
        $commonPermissions = [
            'profile.view-own',
            'profile.update-own',
            'profile.change-password',
            'profile.change-language',
            'books.view',
            'categories.view',
            'authors.view',
            'notifications.view-own',
            'notifications.mark-read-own',
            'notifications.delete-own',
        ];

        $roles = [

            'admin' => $permissions,

            // Librarian operates the library, without access management.
            'librarian' => array_merge($commonPermissions, [
                'dashboard.view',
                'users.view',
                'books.create',
                'books.update',
                'books.change-status',
                'categories.create',
                'categories.update',
                'authors.create',
                'authors.update',
                'inventory.view',
                'inventory.adjust',
                'loans.view',
                'loans.approve',
                'loans.reject',
                'loans.send',
                'loans.mark-received',
                'loans.return',
                'loans.cancel',
                'payments.view',
                'payments.update-status',
                'reports.view',
                'reports.export',
            ]),

            // Member can access their own resources and borrow books.
            'member' => array_merge($commonPermissions, [
                'loans.view-own',
                'loans.create',
                'loans.cancel-own',
                'loans.mark-received-own',
                'loans.archive-own',
                'payments.view-own',
                'favorites.view-own',
                'favorites.create-own',
                'favorites.delete-own',
                'reports.view-own',
            ]),
        ];

        try {
            DB::transaction(function () use ($guard, $permissions, $roles, $registrar): void {
                foreach ($permissions as $permission) {
                    Permission::findOrCreate($permission, $guard);
                }

                $registrar->forgetCachedPermissions();

                foreach ($roles as $roleName => $rolePermissions) {
                    $role = Role::findOrCreate($roleName, $guard);
                    if ($role->wasRecentlyCreated) {
                        $role->givePermissionTo($rolePermissions);
                    }
                }
            });
        } finally {
            $registrar->forgetCachedPermissions();
        }
    }
}
