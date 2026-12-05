<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->w = wilayah();
    $this->admin = akun(Role::Admin);
    $this->korkab = akun(Role::Korkab);
    $this->korcamA = akun(Role::Korcam, $this->w['kecA']);
    $this->kordesA1 = akun(Role::Kordes, $this->w['desaA1']);
});

it('korcam membuat akun kordes di kecamatannya dengan username no HP', function () {
    $this->actingAs($this->korcamA)->post(route('akun.store'), [
        'name' => 'Kordes Baru',
        'no_hp' => '085711112222',
        'role' => 'kordes',
        'desa_id' => $this->w['desaA2']->id,
    ])->assertRedirect(route('kredensial'));

    $user = User::with('roles')->where('username', '085711112222')->firstOrFail();
    $password = session('credentials')['password'];

    expect($user->roleEnum())->toBe(Role::Kordes)
        ->and($user->desa_id)->toBe($this->w['desaA2']->id)
        ->and($user->kecamatan_id)->toBe($this->w['kecA']->id)
        ->and($user->parent_id)->toBe($this->korcamA->id)
        ->and($user->must_change_password)->toBeTrue()
        ->and(Hash::check($password, $user->password))->toBeTrue()
        ->and(session('credentials')['wa_link'])->toStartWith('https://wa.me/6285711112222');
});

it('korcam tidak bisa membuat kordes di kecamatan lain', function () {
    $this->actingAs($this->korcamA)->post(route('akun.store'), [
        'name' => 'X', 'no_hp' => '085711112222', 'role' => 'kordes', 'desa_id' => $this->w['desaB1']->id,
    ])->assertSessionHasErrors(['desa_id' => 'Wilayah yang dipilih di luar cakupan Anda.']);
});

it('koordinator hanya bisa membuat jabatan satu tingkat di bawahnya', function () {
    $this->actingAs($this->kordesA1)->post(route('akun.store'), [
        'name' => 'X', 'no_hp' => '085711112222', 'role' => 'korcam', 'kecamatan_id' => $this->w['kecA']->id,
    ])->assertSessionHasErrors('role');
});

it('korte dan anggota tidak bisa membuka kelola akun', function (Role $role) {
    $this->actingAs(akun($role, $this->w['rtA1_1']))->get(route('akun.index'))->assertForbidden();
})->with([Role::Korte, Role::Anggota]);

it('menolak no HP yang sudah terdaftar', function () {
    akun(Role::Korte, $this->w['rtA1_1'], ['username' => '085711112222']);

    $this->actingAs($this->kordesA1)->post(route('akun.store'), [
        'name' => 'X', 'no_hp' => '085711112222', 'role' => 'korte', 'rt_id' => $this->w['rtA1_2']->id,
    ])->assertSessionHasErrors(['no_hp' => 'Nomor HP sudah terdaftar sebagai akun lain.']);
});

it('admin bisa membuat semua jenis koordinator', function () {
    $this->actingAs($this->admin)->post(route('akun.store'), [
        'name' => 'Korte Admin', 'no_hp' => '085711113333', 'role' => 'korte', 'rt_id' => $this->w['rtB1_1']->id,
    ])->assertRedirect(route('kredensial'));
});

it('koordinator bisa menonaktifkan akun di bawahnya', function () {
    $korte = akun(Role::Korte, $this->w['rtA1_1']);

    $this->actingAs($this->kordesA1)->patch(route('akun.status', $korte))->assertRedirect();
    expect($korte->fresh()->is_active)->toBeFalse();

    $this->actingAs($this->kordesA1)->patch(route('akun.status', $korte))->assertRedirect();
    expect($korte->fresh()->is_active)->toBeTrue();
});

it('koordinator tidak bisa mengelola akun di luar wilayah atau setingkat/di atasnya', function () {
    $korteB = akun(Role::Korte, $this->w['rtB1_1']);
    $kordesLain = akun(Role::Kordes, $this->w['desaA1']);

    $this->actingAs($this->kordesA1)->patch(route('akun.status', $korteB))->assertForbidden();
    $this->actingAs($this->kordesA1)->patch(route('akun.status', $kordesLain))->assertForbidden();
    $this->actingAs($this->kordesA1)->post(route('akun.reset-password', $this->korcamA))->assertForbidden();
});

it('reset password menghasilkan password baru dan wajib ganti password', function () {
    $korte = akun(Role::Korte, $this->w['rtA1_1']);

    $this->actingAs($this->kordesA1)->post(route('akun.reset-password', $korte))
        ->assertRedirect(route('kredensial'));

    $password = session('credentials')['password'];
    $korte->refresh();

    expect(Hash::check($password, $korte->password))->toBeTrue()
        ->and($korte->must_change_password)->toBeTrue()
        ->and(urldecode(session('credentials')['wa_link']))->toContain('Password baru: '.$password);

    $this->assertDatabaseHas('activity_logs', ['action' => 'reset_password', 'subject_id' => $korte->id]);
});

it('korte bisa reset password akun anggota yang ia buat', function () {
    $korte = akun(Role::Korte, $this->w['rtA1_1']);
    $anggota = akun(Role::Anggota, $this->w['rtA1_1'], ['parent_id' => $korte->id]);
    $anggotaLain = akun(Role::Anggota, $this->w['rtA1_1']);

    $this->actingAs($korte)->post(route('akun.reset-password', $anggota))->assertRedirect(route('kredensial'));
    $this->actingAs($korte)->post(route('akun.reset-password', $anggotaLain))->assertForbidden();
});
