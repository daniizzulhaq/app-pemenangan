<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Rt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        $hp = '08'.fake()->unique()->numerify('##########');

        return [
            'name' => fake()->name(),
            'username' => $hp,
            'no_hp' => $hp,
            'password' => static::$password ??= Hash::make('password'),
            'must_change_password' => false,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function mustChangePassword(): static
    {
        return $this->state(fn () => ['must_change_password' => true]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    /** Pasang role setelah user dibuat. */
    public function role(Role $role): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole($role->value));
    }

    public function admin(): static
    {
        return $this->role(Role::Admin);
    }

    public function korkab(): static
    {
        return $this->role(Role::Korkab);
    }

    public function korcam(?int $kecamatanId = null): static
    {
        return $this->state(fn () => ['kecamatan_id' => $kecamatanId])->role(Role::Korcam);
    }

    public function kordes(\App\Models\Desa $desa): static
    {
        return $this->state(fn () => [
            'kecamatan_id' => $desa->kecamatan_id,
            'desa_id' => $desa->id,
        ])->role(Role::Kordes);
    }

    public function korte(Rt $rt): static
    {
        $rt->loadMissing('desa');

        return $this->state(fn () => [
            'kecamatan_id' => $rt->desa->kecamatan_id,
            'desa_id' => $rt->desa_id,
            'rt_id' => $rt->id,
        ])->role(Role::Korte);
    }
}
