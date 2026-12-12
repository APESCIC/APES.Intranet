<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Rota\RotaPermissions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RotaPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        foreach ([
            'operations.rota.view' => RotaPermissions::VIEW,
            'operations.rota.manage' => RotaPermissions::MANAGE,
            'operations.rota.manage_all' => RotaPermissions::MANAGE_ALL,
        ] as $from => $to) {
            $existing = Permission::query()->where('name', $from)->where('guard_name', 'web')->first();
            if ($existing !== null && $from !== $to) {
                $existing->update(['name' => $to]);
            }
        }

        foreach (array_keys(RotaPermissions::permissions()) as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $registrar->forgetCachedPermissions();

        foreach (RotaPermissions::grants() as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            foreach ($permissions as $permission) {
                if (! $role->hasPermissionTo($permission)) {
                    $role->givePermissionTo($permission);
                }
            }
        }

        $registrar->forgetCachedPermissions();
    }
}
