<?php

namespace Database\Seeders;

use App\Enums\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /** Permission => role yang mendapatkannya secara default. */
    public const PERMISSIONS = [
        'export anggota' => [Role::Admin, Role::Korkab],
        'manage wilayah' => [Role::Admin],
        'view activity log' => [Role::Admin, Role::Korkab],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Role::cases() as $role) {
            RoleModel::findOrCreate($role->value, 'web');
        }

        foreach (self::PERMISSIONS as $permission => $roles) {
            Permission::findOrCreate($permission, 'web');

            foreach ($roles as $role) {
                RoleModel::findByName($role->value, 'web')->givePermissionTo($permission);
            }
        }
    }
}
