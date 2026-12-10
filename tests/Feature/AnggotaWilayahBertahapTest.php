<?php

use App\Enums\Role;
use App\Models\Anggota;

beforeEach(function () {
    $this->w = wilayah();
    $this->korkab = akun(Role::Korkab);
    $this->korcam = akun(Role::Korcam, $this->w['kecA']);
    $this->kordes = akun(Role::Kordes, $this->w['desaA1']);
});

function dataAnggotaBertahap(array $extra = []): array
{
    return $extra + ['nik' => '3327010101900001', 'nama' => 'Pendukung Bertahap', 'alamat' => 'Alamat Pemalang'];
}

it('kolom wilayah pada form input dan filter mengikuti jenjang koordinator', function (string $actor, bool $desa, bool $rt) {
    $this->actingAs($this->{$actor});
    foreach (['anggota.create', 'anggota.index'] as $route) {
        $response = $this->get(route($route))->assertOk()->assertSee('name="kecamatan_id"', false);
        $desa ? $response->assertSee('name="desa_id"', false) : $response->assertDontSee('name="desa_id"', false);
        $rt ? $response->assertSee('name="rt_id"', false) : $response->assertDontSee('name="rt_id"', false);
    }
})->with([
    ['korkab', false, false],
    ['korcam', true, false],
    ['kordes', true, true],
]);

it('form buat akun korkab menampilkan pilihan korcam, kordes, dan korte beserta wilayahnya', function () {
    $this->actingAs($this->korkab)->get(route('akun.create'))->assertOk()
        ->assertSee('name="role"', false)
        ->assertSee('Koordinator Kecamatan')->assertSee('Koordinator Desa')->assertSee('Koordinator RT/TPS')
        ->assertSee('name="kecamatan_id"', false)->assertSee('name="desa_id"', false)->assertSee('name="rt_id"', false);
});

it('Korkab menyimpan kecamatan tanpa desa atau RT meskipun kolom tersembunyi dikirim', function () {
    $this->actingAs($this->korkab)->post(route('anggota.store'), dataAnggotaBertahap([
        'kecamatan_id' => $this->w['kecA']->id,
        'desa_id' => $this->w['desaB1']->id,
        'rt_id' => $this->w['rtB1_1']->id,
    ]))->assertRedirect(route('kredensial'));

    $anggota = Anggota::sole();
    expect($anggota->kecamatan_id)->toBe($this->w['kecA']->id)
        ->and($anggota->desa_id)->toBeNull()->and($anggota->rt_id)->toBeNull()
        ->and($anggota->user->kecamatan_id)->toBe($this->w['kecA']->id)
        ->and($anggota->user->desa_id)->toBeNull()->and($anggota->user->rt_id)->toBeNull();

    $owner = $anggota->user;
    $owner->update(['must_change_password' => false]);
    $this->actingAs($owner)->get(route('profil'))->assertOk()->assertSee('Belum ditentukan')->assertSee('Koordinator Kabupaten');
});

it('Korcam menyimpan desa tanpa RT dan tetap dibatasi kecamatannya', function () {
    $this->actingAs($this->korcam)->post(route('anggota.store'), dataAnggotaBertahap([
        'desa_id' => $this->w['desaB1']->id,
    ]))->assertSessionHasErrors('desa_id');

    $this->post(route('anggota.store'), dataAnggotaBertahap([
        'desa_id' => $this->w['desaA1']->id, 'rt_id' => $this->w['rtB1_1']->id,
    ]))->assertRedirect(route('kredensial'));

    $anggota = Anggota::sole();
    expect($anggota->kecamatan_id)->toBe($this->w['kecA']->id)
        ->and($anggota->desa_id)->toBe($this->w['desaA1']->id)
        ->and($anggota->rt_id)->toBeNull()->and($anggota->user->rt_id)->toBeNull();
});

it('anggota dilengkapi dari kecamatan ke desa lalu RT dan rincian tidak terhapus saat atasan mengedit', function () {
    $this->actingAs($this->korkab)->post(route('anggota.store'), dataAnggotaBertahap([
        'kecamatan_id' => $this->w['kecA']->id,
    ]))->assertSessionHasNoErrors();
    $anggota = Anggota::sole();

    $dashboard = $this->actingAs($this->korcam)->get(route('dashboard'))->assertOk();
    expect($dashboard->viewData('rekap')['rows']->firstWhere('nama', 'Desa belum ditentukan')['total'])->toBe(1);
    $this->get(route('anggota.edit', $anggota))->assertOk()->assertDontSee('name="rt_id"', false);
    $this->put(route('anggota.update', $anggota), dataAnggotaBertahap([
        'desa_id' => $this->w['desaA1']->id,
    ]))->assertRedirect(route('anggota.show', $anggota));

    $dashboard = $this->actingAs($this->kordes)->get(route('dashboard'))->assertOk();
    expect($dashboard->viewData('rekap')['rows']->firstWhere('nama', 'RT/TPS belum ditentukan')['total'])->toBe(1);
    $this->put(route('anggota.update', $anggota), dataAnggotaBertahap([
        'rt_id' => $this->w['rtA1_2']->id,
    ]))->assertRedirect(route('anggota.show', $anggota));

    $this->actingAs($this->korkab)->put(route('anggota.update', $anggota), dataAnggotaBertahap([
        'kecamatan_id' => $this->w['kecA']->id,
    ]))->assertSessionHasNoErrors();
    $this->actingAs($this->korcam)->put(route('anggota.update', $anggota), dataAnggotaBertahap([
        'desa_id' => $this->w['desaA1']->id,
    ]))->assertSessionHasNoErrors();

    expect($anggota->fresh()->rt_id)->toBe($this->w['rtA1_2']->id)
        ->and($anggota->fresh()->desa_id)->toBe($this->w['desaA1']->id)
        ->and($anggota->user->fresh()->rt_id)->toBe($this->w['rtA1_2']->id);
});

it('memindahkan kecamatan mengosongkan rincian desa RT yang sudah tidak sesuai', function () {
    $anggota = Anggota::factory()->inRt($this->w['rtA1_1'])->inputBy($this->kordes)->create();
    $this->actingAs($this->korkab)->put(route('anggota.update', $anggota), [
        'nik' => $anggota->nik, 'nama' => $anggota->nama, 'alamat' => $anggota->alamat,
        'kecamatan_id' => $this->w['kecB']->id,
    ])->assertRedirect(route('anggota.show', $anggota));

    expect($anggota->fresh()->kecamatan_id)->toBe($this->w['kecB']->id)
        ->and($anggota->fresh()->desa_id)->toBeNull()->and($anggota->fresh()->rt_id)->toBeNull();
    $this->actingAs($this->korcam)->get(route('anggota.edit', $anggota))->assertForbidden();
});
