<?php

use App\Enums\Role;
use App\Exports\AnggotaExport;
use App\Models\Anggota;

beforeEach(function () {
    $this->w = wilayah();
    $this->korkab = akun(Role::Korkab);
    $this->korcam = akun(Role::Korcam, $this->w['kecA']);
    $this->anggotaA = Anggota::factory()->inRt($this->w['rtA1_1'])->inputBy($this->korkab)->create(['nama' => 'Pendukung Satu']);
    $this->anggotaA2 = Anggota::factory()->inRt($this->w['rtA2_1'])->inputBy($this->korkab)->create(['nama' => 'Pendukung Dua']);
    $this->anggotaB = Anggota::factory()->inRt($this->w['rtB1_1'])->inputBy($this->korkab)->create(['nama' => 'Pendukung Tiga']);
});

it('menampilkan semua tingkat filter wilayah pada daftar untuk setiap koordinator', function (Role $role, ?string $lokasi) {
    $user = akun($role, $lokasi ? $this->w[$lokasi] : null);

    $this->actingAs($user)->get(route('anggota.index'))->assertOk()
        ->assertSee('Filter wilayah')
        ->assertSee('name="kecamatan_id"', false)
        ->assertSee('name="desa_id"', false)
        ->assertSee('name="rt_id"', false);
})->with([
    [Role::Admin, null],
    [Role::Korkab, null],
    [Role::Korcam, 'kecA'],
    [Role::Kordes, 'desaA1'],
    [Role::Korte, 'rtA1_1'],
]);

it('mencari nama desa dan kecamatan pada daftar serta export', function (string $q, array $expected) {
    $ids = collect($expected)->map(fn ($key) => $this->{$key}->id)->sort()->values()->all();
    $response = $this->actingAs($this->korkab)->get(route('anggota.index', ['q' => $q]))->assertOk();

    expect($response->viewData('anggotas')->pluck('id')->sort()->values()->all())->toBe($ids)
        ->and((new AnggotaExport($this->korkab, ['q' => $q]))->query()->pluck('anggotas.id')->sort()->values()->all())->toBe($ids);
})->with([
    ['  Desa A1  ', ['anggotaA']],
    ['Kec A', ['anggotaA', 'anggotaA2']],
    ['Tidak ditemukan', []],
]);

it('menggabungkan kata kunci dengan kecamatan desa dan RT tanpa melewati cakupan akun', function () {
    $filters = [
        'q' => 'Kec A',
        'kecamatan_id' => $this->w['kecA']->id,
        'desa_id' => $this->w['desaA1']->id,
        'rt_id' => $this->w['rtA1_1']->id,
    ];
    $response = $this->actingAs($this->korkab)->get(route('anggota.index', $filters))->assertOk();
    expect($response->viewData('anggotas')->pluck('id')->all())->toBe([$this->anggotaA->id]);

    $response = $this->actingAs($this->korcam)->get(route('anggota.index', ['q' => 'Kec B']))->assertOk();
    expect($response->viewData('anggotas')->total())->toBe(0);

    $response = $this->get(route('anggota.index', ['desa_id' => $this->w['desaB1']->id]))->assertOk();
    expect($response->viewData('anggotas')->total())->toBe(0);
});

it('mempertahankan filter saat pindah halaman dan mereset ke seluruh data yang boleh dilihat', function () {
    Anggota::factory()->count(20)->inRt($this->w['rtA1_1'])->inputBy($this->korkab)->create();
    $filters = ['q' => 'Desa A1', 'kecamatan_id' => $this->w['kecA']->id, 'desa_id' => $this->w['desaA1']->id];
    $response = $this->actingAs($this->korkab)->get(route('anggota.index', $filters))->assertOk();
    parse_str(parse_url($response->viewData('anggotas')->nextPageUrl(), PHP_URL_QUERY), $nextPage);
    expect($nextPage)->toMatchArray($filters + ['page' => 2]);

    $response = $this->get(route('anggota.index', $nextPage))->assertOk();
    expect($response->viewData('anggotas')->total())->toBe(21)
        ->and($response->viewData('anggotas')->count())->toBe(1);

    $response = $this->get(route('anggota.index'))->assertOk();
    expect($response->viewData('anggotas')->total())->toBe(23);
});
