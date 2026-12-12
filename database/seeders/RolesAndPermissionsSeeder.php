<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'clients.manage',
            'users.manage',
            'connections.manage',
            'entitlements.manage',
            'dashboards.configure',
            'dashboard.financiero.view',
            'dashboard.impuestos.view',
            'dashboard.caja.view',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
        }

        Role::findOrCreate('super_admin')->syncPermissions($permissions);
        Role::findOrCreate('analyst')->syncPermissions([
            'clients.manage',
            'connections.manage',
            'entitlements.manage',
            'dashboards.configure',
            'dashboard.financiero.view',
            'dashboard.impuestos.view',
            'dashboard.caja.view',
        ]);
        Role::findOrCreate('client_admin')->syncPermissions([
            'users.manage',
            'dashboard.financiero.view',
            'dashboard.impuestos.view',
            'dashboard.caja.view',
        ]);
        Role::findOrCreate('client_viewer')->syncPermissions([
            'dashboard.financiero.view',
            'dashboard.impuestos.view',
            'dashboard.caja.view',
        ]);
        Role::findOrCreate('agent');
    }
}
