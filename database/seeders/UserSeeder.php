<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun awal admin dan koordinator kabupaten. Koordinator wilayah dibuat setelah desa/RT diisi.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = $this->make('admin', 'Administrator', null, Role::Admin);
        $this->make('082324327280', Role::Korkab->label(), $admin, Role::Korkab);
    }

    private function make(string $username, string $name, ?User $parent, Role $role): User
    {
        $user = User::updateOrCreate(['username' => $username], [
            'name' => $name,
            'no_hp' => str_starts_with($username, '08') ? $username : null,
            'password' => 'password',
            'parent_id' => $parent?->id,
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $user->syncRoles([$role->value]);

        return $user;
    }
}
