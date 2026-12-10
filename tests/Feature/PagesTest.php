<?php

use App\Enums\Role;
use App\Models\Anggota;

/*
 * Smoke test: semua halaman utama tampil tanpa error untuk tiap role,
 * sekaligus memastikan tidak ada lazy loading (N+1) karena preventLazyLoading aktif.
 */

beforeEach(function () {
    $this->w = wilayah();
    $this->users = [
        'admin' => akun(Role::Admin),
        'korkab' => akun(Role::Korkab),
        'korcam' => akun(Role::Korcam, $this->w['kecA']),
        'kordes' => akun(Role::Kordes, $this->w['desaA1']),
        'korte' => akun(Role::Korte, $this->w['rtA1_1'], ['no_hp' => '081100000004']),
    ];

    $anggotaUser = akun(Role::Anggota, $this->w['rtA1_1'], ['parent_id' => $this->users['korte']->id]);
    $this->users['anggota'] = $anggotaUser;

    $this->anggota = Anggota::factory()->inRt($this->w['rtA1_1'])->inputBy($this->users['korte'])
        ->create(['user_id' => $anggotaUser->id, 'nama' => 'Siti Pendukung', 'nik' => $anggotaUser->username]);
    Anggota::factory()->count(3)->inRt($this->w['rtA1_2'])->inputBy($this->users['kordes'])->create();
    Anggota::factory()->count(2)->inRt($this->w['rtB1_1'])->inputBy($this->users['korkab'])->create();
});

it('dashboard koordinator tampil dengan rekap sesuai tingkat', function (string $role, string $judul) {
    $this->actingAs($this->users[$role])->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Total Anggota')
        ->assertSee($judul)
        ->assertSee('Koordinator Paling Aktif');
})->with([
    ['admin', 'Rekap per Kecamatan'],
    ['korkab', 'Rekap per Kecamatan'],
    ['korcam', 'Rekap per Desa'],
    ['kordes', 'Rekap per RT/TPS'],
    ['korte', 'Rekap per Penginput'],
]);

it('menghitung kartu dashboard sesuai cakupan', function () {
    $response = $this->actingAs($this->users['korkab'])->get(route('dashboard'));
    expect($response->viewData('stats')['total'])->toBe(6);

    $response = $this->actingAs($this->users['kordes'])->get(route('dashboard'));
    expect($response->viewData('stats'))->total->toBe(4)->hari_ini->toBe(4)->koordinator->toBe(1);
});

it('drill-down dashboard dari kabupaten ke kecamatan, desa, RT', function () {
    $korkab = $this->users['korkab'];

    $this->actingAs($korkab)->get(route('dashboard', ['kecamatan_id' => $this->w['kecA']->id]))
        ->assertOk()->assertSee('Rekap per Desa')->assertSee('Desa A1');

    $this->actingAs($korkab)->get(route('dashboard', ['desa_id' => $this->w['desaA1']->id]))
        ->assertOk()->assertSee('Rekap per RT/TPS')->assertSee('RT A1-2');

    $response = $this->actingAs($korkab)->get(route('dashboard', ['rt_id' => $this->w['rtA1_2']->id]));
    $response->assertOk()->assertSee('Rekap per Penginput');
    expect($response->viewData('stats')['total'])->toBe(3);
});

it('koordinator tidak bisa drill-down ke wilayah di luar cakupannya', function () {
    $response = $this->actingAs($this->users['korcam'])->get(route('dashboard', ['kecamatan_id' => $this->w['kecB']->id]));

    $response->assertOk();
    expect($response->viewData('focus')['kecamatan_id'])->toBe($this->w['kecA']->id)
        ->and($response->viewData('stats')['total'])->toBe(4);
});

it('halaman anggota & akun tampil untuk koordinator', function (string $role) {
    $user = $this->users[$role];
    $this->actingAs($user);

    $this->get(route('anggota.index'))->assertOk();
    $this->get(route('anggota.create'))->assertOk();
    $this->get(route('anggota.show', $this->anggota))->assertOk()->assertSee('Siti Pendukung');
    $this->get(route('anggota.edit', $this->anggota))->assertOk();

    if ($role !== 'korte') {
        $this->get(route('akun.index'))->assertOk();
        $this->get(route('akun.create'))->assertStatus(in_array($role, ['admin', 'korkab'], true) ? 200 : 403);
        $this->get(route('akun.show', $this->users['korte']))->assertOk();
        $this->get(route('akun.edit', $this->users['korte']))->assertOk();
    }
})->with(['admin', 'korkab', 'korcam', 'kordes', 'korte']);

it('form input korte menampilkan wilayah otomatis tanpa dropdown', function () {
    $this->actingAs($this->users['korte'])->get(route('anggota.create'))
        ->assertOk()
        ->assertSee('Otomatis sesuai wilayah akun Anda.')
        ->assertSee('RT A1-1')
        ->assertDontSee('name="rt_id"', false)
        ->assertSee('inputmode="numeric"', false);
});

it('halaman admin: wilayah dan log aktivitas', function () {
    $this->actingAs($this->users['admin']);

    foreach (['admin.wilayah.kecamatan.index', 'admin.wilayah.desa.index', 'admin.wilayah.rt.index', 'admin.wilayah.import', 'activity-log'] as $route) {
        $this->get(route($route))->assertOk();
    }
});

describe('halaman anggota', function () {
    it('anggota diarahkan ke data dirinya dan melihat korte-nya', function () {
        $anggota = $this->users['anggota'];

        $this->actingAs($anggota)->get(route('dashboard'))->assertRedirect(route('profil'));

        $this->actingAs($anggota)->get(route('profil'))
            ->assertOk()
            ->assertSee('Siti Pendukung')
            ->assertSee($anggota->username) // NIK lengkap
            ->assertSee($this->users['korte']->name)
            ->assertSee('081100000004');
    });

    it('anggota tidak bisa membuka halaman koordinator', function () {
        $this->actingAs($this->users['anggota']);

        $this->get(route('anggota.index'))->assertForbidden();
        $this->get(route('anggota.create'))->assertForbidden();
        $this->get(route('akun.index'))->assertForbidden();
        $this->get(route('anggota.export'))->assertForbidden();
        $this->get(route('anggota.show', $this->anggota))->assertOk(); // data dirinya sendiri
    });

    it('anggota bisa membuka halaman ganti password', function () {
        $this->actingAs($this->users['anggota'])->get(route('password.change'))->assertOk();
    });

    it('koordinator tidak bisa membuka halaman profil anggota', function () {
        $this->actingAs($this->users['korte'])->get(route('profil'))->assertForbidden();
    });
});

it('tamu diarahkan ke login', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('login'))->assertOk()->assertSee('Masuk')->assertSee('images/logo.jpg', false);
});
