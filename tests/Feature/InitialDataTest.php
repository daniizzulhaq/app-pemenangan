<?php

use App\Enums\Role;
use App\Models\Anggota;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Rt;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WilayahSeeder;
use Spatie\Permission\Models\Role as PermissionRole;

it('menyiapkan kecamatan dan desa Pemalang serta akun awal tanpa anggota dummy', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(WilayahSeeder::class);

    $pemalang = [
        'Ampelgading', 'Bantarbolang', 'Belik', 'Bodeh', 'Comal', 'Moga', 'Pemalang',
        'Petarukan', 'Pulosari', 'Randudongkal', 'Taman', 'Ulujami', 'Warungpring', 'Watukumpul',
    ];

    expect(Kecamatan::whereIn('nama', $pemalang)->count())->toBe(14)
        ->and(Anggota::withTrashed()->count())->toBe(0)
        ->and(User::role(Role::Anggota->value)->count())->toBe(0)
        ->and(Kecamatan::count())->toBe(14)
        ->and(Desa::count())->toBe(223)
        ->and(Rt::count())->toBe(0)
        ->and(User::count())->toBe(2)
        ->and(PermissionRole::count())->toBe(6);

    foreach ([Role::Admin, Role::Korkab] as $role) {
        expect(User::role($role->value)->count())->toBe(1);
    }

    $jumlahDesa = [
        'Ampelgading' => 16, 'Bantarbolang' => 17, 'Belik' => 13, 'Bodeh' => 19,
        'Comal' => 18, 'Moga' => 10, 'Pemalang' => 20, 'Petarukan' => 20,
        'Pulosari' => 12, 'Randudongkal' => 18, 'Taman' => 21, 'Ulujami' => 18,
        'Warungpring' => 6, 'Watukumpul' => 15,
    ];
    foreach ($jumlahDesa as $nama => $jumlah) {
        expect(Kecamatan::where('nama', $nama)->firstOrFail()->desas()->count())->toBe($jumlah);
    }

    // Nama yang sama di dua kecamatan merupakan dua desa berbeda.
    expect(Desa::where('nama', 'Kuta')->count())->toBe(2);
    $this->assertDatabaseHas('desas', [
        'nama' => 'Sodong Basari',
        'kecamatan_id' => Kecamatan::where('nama', 'Belik')->value('id'),
    ]);
});

it('menampilkan desa sesuai kecamatan yang dipilih pada dropdown wilayah', function () {
    $this->seed(WilayahSeeder::class);
    $admin = akun(Role::Admin);

    $belik = Kecamatan::where('nama', 'Belik')->firstOrFail();
    $this->actingAs($admin)->getJson(route('opsi-wilayah.desa', ['kecamatan_id' => $belik->id]))
        ->assertOk()->assertJsonCount(13)
        ->assertJsonFragment(['nama' => 'Sodong Basari'])
        ->assertJsonMissing(['nama' => 'Banyumudal']);

    $moga = Kecamatan::where('nama', 'Moga')->firstOrFail();
    $this->getJson(route('opsi-wilayah.desa', ['kecamatan_id' => $moga->id]))
        ->assertOk()->assertJsonCount(10)
        ->assertJsonFragment(['nama' => 'Wangkelang'])
        ->assertJsonMissing(['nama' => 'Sodong Basari']);
});

it('melengkapi wilayah tanpa mengganti ID desa atau menghapus data manual', function () {
    $belik = Kecamatan::create(['nama' => 'Belik']);
    $sikasur = $belik->desas()->create(['nama' => 'Sikasur']);
    $rt = $sikasur->rts()->create(['nama' => 'RT 01 / RW 01']);
    $tambahan = $belik->desas()->create(['nama' => 'Desa Tambahan Admin']);

    $this->seed(WilayahSeeder::class);
    $this->seed(WilayahSeeder::class);

    expect($belik->desas()->where('nama', 'Sikasur')->sole()->id)->toBe($sikasur->id)
        ->and($rt->fresh()->desa_id)->toBe($sikasur->id)
        ->and($tambahan->fresh()->nama)->toBe('Desa Tambahan Admin')
        ->and(Desa::count())->toBe(224);
});
