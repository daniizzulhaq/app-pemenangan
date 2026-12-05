<?php

use App\Enums\Role;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Rt;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => $this->seed(RolePermissionSeeder::class))
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Helper
|--------------------------------------------------------------------------
*/

/**
 * Struktur wilayah uji:
 *   Kec A: Desa A1 (RT A1-1, RT A1-2), Desa A2 (RT A2-1)
 *   Kec B: Desa B1 (RT B1-1)
 *
 * @return array<string, Kecamatan|Desa|Rt>
 */
function wilayah(): array
{
    $kecA = Kecamatan::create(['nama' => 'Kec A']);
    $kecB = Kecamatan::create(['nama' => 'Kec B']);
    $desaA1 = Desa::create(['kecamatan_id' => $kecA->id, 'nama' => 'Desa A1']);
    $desaA2 = Desa::create(['kecamatan_id' => $kecA->id, 'nama' => 'Desa A2']);
    $desaB1 = Desa::create(['kecamatan_id' => $kecB->id, 'nama' => 'Desa B1']);

    return [
        'kecA' => $kecA,
        'kecB' => $kecB,
        'desaA1' => $desaA1,
        'desaA2' => $desaA2,
        'desaB1' => $desaB1,
        'rtA1_1' => Rt::create(['desa_id' => $desaA1->id, 'nama' => 'RT A1-1']),
        'rtA1_2' => Rt::create(['desa_id' => $desaA1->id, 'nama' => 'RT A1-2']),
        'rtA2_1' => Rt::create(['desa_id' => $desaA2->id, 'nama' => 'RT A2-1']),
        'rtB1_1' => Rt::create(['desa_id' => $desaB1->id, 'nama' => 'RT B1-1']),
    ];
}

/** Buat akun dengan role & wilayah (Kecamatan untuk korcam, Desa untuk kordes, Rt untuk korte/anggota). */
function akun(Role $role, Kecamatan|Desa|Rt|null $lokasi = null, array $attributes = []): User
{
    $factory = User::factory();

    $factory = match (true) {
        $lokasi instanceof Rt => $factory->state([
            'kecamatan_id' => $lokasi->desa()->value('kecamatan_id'),
            'desa_id' => $lokasi->desa_id,
            'rt_id' => $lokasi->id,
        ]),
        $lokasi instanceof Desa => $factory->state(['kecamatan_id' => $lokasi->kecamatan_id, 'desa_id' => $lokasi->id]),
        $lokasi instanceof Kecamatan => $factory->state(['kecamatan_id' => $lokasi->id]),
        default => $factory,
    };

    return $factory->role($role)->create($attributes)->load('roles');
}
