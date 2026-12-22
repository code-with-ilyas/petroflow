<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'tenants.manage',
            'stations.view',
            'stations.manage',
            'sales.view',
            'sales.create',
            'sales.edit',
            'sales.reverse',
            'purchases.view',
            'purchases.create',
            'purchases.edit',
            'stock.view',
            'stock.manage',
            'employees.view',
            'employees.manage',
            'reports.view',
            'reports.export',
            'expenses.view',
            'expenses.manage',
            'daily_closing.view',
            'daily_closing.approve',
            'accounting.view',
            'accounting.manage',
            'settings.manage',
            'audit.view',
            'backup.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // 1. Super Admin
        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions($permissions);

        // 2. Business Owner
        $owner = Role::firstOrCreate(['name' => 'Business Owner', 'guard_name' => 'web']);
        $owner->syncPermissions(array_values(array_diff($permissions, ['tenants.manage'])));

        // 3. Station Manager
        $manager = Role::firstOrCreate(['name' => 'Station Manager', 'guard_name' => 'web']);
        $manager->syncPermissions([
            'stations.view',
            'sales.view', 'sales.create', 'sales.edit', 'sales.reverse',
            'purchases.view', 'purchases.create', 'purchases.edit',
            'stock.view', 'stock.manage',
            'employees.view', 'employees.manage',
            'reports.view', 'reports.export',
            'expenses.view', 'expenses.manage',
            'daily_closing.view', 'daily_closing.approve',
            'accounting.view',
            'settings.manage',
            'audit.view',
        ]);

        // 4. Accountant
        $accountant = Role::firstOrCreate(['name' => 'Accountant', 'guard_name' => 'web']);
        $accountant->syncPermissions([
            'stations.view',
            'sales.view',
            'purchases.view', 'purchases.create',
            'stock.view',
            'reports.view', 'reports.export',
            'expenses.view', 'expenses.manage',
            'daily_closing.view',
            'accounting.view', 'accounting.manage',
        ]);

        // 5. Cashier
        $cashier = Role::firstOrCreate(['name' => 'Cashier', 'guard_name' => 'web']);
        $cashier->syncPermissions([
            'sales.view', 'sales.create',
            'stock.view',
            'expenses.view', 'expenses.manage',
            'daily_closing.view',
        ]);

        // 6. Pump Operator
        $operator = Role::firstOrCreate(['name' => 'Pump Operator', 'guard_name' => 'web']);
        $operator->syncPermissions([
            'sales.view', 'sales.create',
            'stock.view',
        ]);
    }
}
