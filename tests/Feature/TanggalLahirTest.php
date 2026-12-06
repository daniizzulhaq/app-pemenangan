<?php

use App\Enums\Role;
use App\Exports\AnggotaExport;
use App\Models\Anggota;
use App\Models\User;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->w = wilayah();
    $this->korte = akun(Role::Korte, $this->w['rtA1_1']);
    $this->admin = akun(Role::Admin);
});

function dataLahirAnggota(array $extra = []): array
{
    return $extra + ['nik' => '3327010101900001', 'nama' => 'Pendukung Pemalang', 'alamat' => 'Alamat Pemalang'];
}

it('tanggal lahir anggota boleh dikosongkan', function ($date) {
    $this->actingAs($this->korte)->post(route('anggota.store'), dataLahirAnggota(['tanggal_lahir' => $date]))
        ->assertRedirect(route('kredensial'));

    expect(Anggota::sole()->tanggal_lahir)->toBeNull()
        ->and(Anggota::sole()->user->tanggal_lahir)->toBeNull();
})->with([null, '']);

it('tanggal lahir tersimpan dan tersinkron dengan akun serta ikut dalam detail dan export', function () {
    $this->actingAs($this->korte)->post(route('anggota.store'), dataLahirAnggota(['tanggal_lahir' => '1992-04-15']))
        ->assertRedirect(route('kredensial'));
    $anggota = Anggota::sole();

    expect($anggota->tanggal_lahir->format('Y-m-d'))->toBe('1992-04-15')
        ->and($anggota->user->tanggal_lahir->format('Y-m-d'))->toBe('1992-04-15');
    $this->get(route('anggota.show', $anggota))->assertOk()->assertSee('15-04-1992');
    $this->get(route('anggota.edit', $anggota))->assertOk()->assertSee('1992-04-15');
    $raw = Excel::raw(new AnggotaExport($this->admin), ExcelType::CSV);
    expect($raw)->toContain('"Tanggal Lahir"')->toContain('"15-04-1992"');

    $this->put(route('anggota.update', $anggota), dataLahirAnggota(['tanggal_lahir' => '2000-02-29']))
        ->assertRedirect(route('anggota.show', $anggota));
    expect($anggota->fresh()->tanggal_lahir->format('Y-m-d'))->toBe('2000-02-29')
        ->and($anggota->user->fresh()->tanggal_lahir->format('Y-m-d'))->toBe('2000-02-29');

    $this->put(route('anggota.update', $anggota), dataLahirAnggota())->assertSessionHasNoErrors();
    expect($anggota->fresh()->tanggal_lahir->format('Y-m-d'))->toBe('2000-02-29');
    $this->put(route('anggota.update', $anggota), dataLahirAnggota(['tanggal_lahir' => '']))->assertSessionHasNoErrors();
    expect($anggota->fresh()->tanggal_lahir)->toBeNull()->and($anggota->user->fresh()->tanggal_lahir)->toBeNull();
});

it('akun koordinator bisa menyimpan mengubah dan mengosongkan tanggal lahir', function () {
    $data = ['name' => 'Koordinator Baru', 'no_hp' => '085711112222', 'role' => 'korkab'];
    $this->actingAs($this->admin)->post(route('akun.store'), $data + ['tanggal_lahir' => '1980-12-31'])
        ->assertRedirect(route('kredensial'));
    $user = User::where('username', $data['no_hp'])->sole();
    expect($user->tanggal_lahir->format('Y-m-d'))->toBe('1980-12-31');
    $this->get(route('akun.show', $user))->assertOk()->assertSee('31-12-1980');
    $this->get(route('akun.edit', $user))->assertOk()->assertSee('1980-12-31');

    $this->put(route('akun.update', $user), $data + ['tanggal_lahir' => '1982-05-20'])->assertSessionHasNoErrors();
    expect($user->fresh()->tanggal_lahir->format('Y-m-d'))->toBe('1982-05-20');
    $this->put(route('akun.update', $user), $data)->assertSessionHasNoErrors();
    expect($user->fresh()->tanggal_lahir->format('Y-m-d'))->toBe('1982-05-20');
    $this->put(route('akun.update', $user), $data + ['tanggal_lahir' => ''])->assertSessionHasNoErrors();
    expect($user->fresh()->tanggal_lahir)->toBeNull();
});

it('menolak tanggal lahir tidak valid atau di masa depan untuk anggota dan koordinator', function (string $date) {
    $this->actingAs($this->korte)->post(route('anggota.store'), dataLahirAnggota(['tanggal_lahir' => $date]))
        ->assertSessionHasErrors('tanggal_lahir');
    $this->actingAs($this->admin)->post(route('akun.store'), [
        'name' => 'Koordinator Baru', 'no_hp' => '085711112222', 'role' => 'korkab', 'tanggal_lahir' => $date,
    ])->assertSessionHasErrors('tanggal_lahir');

    expect(Anggota::count())->toBe(0)
        ->and(User::where('username', '085711112222')->exists())->toBeFalse();
})->with(['2001-02-30', 'tanggal salah', '2999-01-01']);
