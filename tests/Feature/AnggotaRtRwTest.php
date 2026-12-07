<?php

use App\Enums\Role;
use App\Exports\AnggotaExport;
use App\Models\Anggota;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->w = wilayah();
    $this->kordes = akun(Role::Kordes, $this->w['desaA1']);
    $this->data = [
        'nik' => '3327010101900001',
        'nama' => 'Anggota RT RW',
        'alamat' => 'Jl. Melati',
        'rt_id' => $this->w['rtA1_1']->id,
    ];
});

it('Kordes menyimpan RT RW dengan nol depan dan menampilkannya kembali', function () {
    $this->actingAs($this->kordes)->get(route('anggota.create'))->assertOk()
        ->assertSee('name="no_rt"', false)->assertSee('name="no_rw"', false);

    $this->post(route('anggota.store'), $this->data + ['no_rt' => '001', 'no_rw' => '002'])
        ->assertSessionHasNoErrors()->assertRedirect(route('kredensial'));

    $anggota = Anggota::sole();
    expect($anggota->no_rt)->toBe('001')->and($anggota->no_rw)->toBe('002');
    $this->get(route('anggota.edit', $anggota))->assertOk()
        ->assertSee('value="001"', false)->assertSee('value="002"', false);
    $this->get(route('anggota.show', $anggota))->assertOk()->assertSee('001')->assertSee('002');

    $anggota->user->update(['must_change_password' => false]);
    $this->actingAs($anggota->user)->get(route('profil'))->assertOk()->assertSee('001')->assertSee('002');
});

it('RT RW opsional dan bisa diubah, dipertahankan, atau dikosongkan', function () {
    $this->actingAs($this->kordes)->post(route('anggota.store'), $this->data)
        ->assertSessionHasNoErrors();
    $anggota = Anggota::sole();
    expect($anggota->no_rt)->toBeNull()->and($anggota->no_rw)->toBeNull();

    $this->put(route('anggota.update', $anggota), $this->data + ['no_rt' => '03', 'no_rw' => '04'])
        ->assertSessionHasNoErrors();
    expect($anggota->fresh()->no_rt)->toBe('03')->and($anggota->fresh()->no_rw)->toBe('04');

    // Atasan mengedit tanpa mengirim rincian alamat: RT RW tetap tersimpan.
    $this->actingAs(akun(Role::Korcam, $this->w['kecA']))
        ->put(route('anggota.update', $anggota), $this->data + ['desa_id' => $this->w['desaA1']->id])
        ->assertSessionHasNoErrors();
    expect($anggota->fresh()->no_rt)->toBe('03')->and($anggota->fresh()->no_rw)->toBe('04');

    $this->actingAs($this->kordes)
        ->put(route('anggota.update', $anggota), $this->data + ['no_rt' => '', 'no_rw' => ''])
        ->assertSessionHasNoErrors();
    expect($anggota->fresh()->no_rt)->toBeNull()->and($anggota->fresh()->no_rw)->toBeNull();
});

it('menolak RT RW yang bukan 1 sampai 3 digit angka', function ($nomor) {
    $this->actingAs($this->kordes)
        ->post(route('anggota.store'), $this->data + ['no_rt' => $nomor, 'no_rw' => $nomor])
        ->assertSessionHasErrors(['no_rt', 'no_rw']);
    expect(Anggota::count())->toBe(0);
})->with(['huruf' => 'abc', 'terlalu panjang' => '1234', 'negatif' => '-1', 'desimal' => '1.5', 'array' => [['001']]]);

it('ekspor menyertakan RT RW sebagai teks dengan nol depan', function () {
    Anggota::factory()->inRt($this->w['rtA1_1'])->inputBy($this->kordes)
        ->create(['no_rt' => '001', 'no_rw' => '002']);

    $raw = Excel::raw(new AnggotaExport(akun(Role::Admin)), ExcelType::CSV);
    expect($raw)->toContain('"RT","RW"')->toContain('"001","002"');
});
