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

it('korkab membuat akun kordes dengan username no HP', function () {
    $this->actingAs($this->korkab)->post(route('akun.store'), [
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
        ->and($user->parent_id)->toBe($this->korkab->id)
        ->and($user->must_change_password)->toBeTrue()
        ->and(Hash::check($password, $user->password))->toBeTrue()
        ->and(session('credentials')['wa_link'])->toStartWith('https://wa.me/6285711112222');
});

it('korkab bisa membuat akun korcam, kordes, dan korte', function (string $role, string $field, string $wilayah) {
    $this->actingAs($this->korkab)->post(route('akun.store'), [
        'name' => 'Koordinator Baru', 'no_hp' => '085711112222', 'role' => $role, $field => $this->w[$wilayah]->id,
    ])->assertRedirect(route('kredensial'));

    expect(User::where('username', '085711112222')->firstOrFail()->roleEnum()->value)->toBe($role);
})->with([
    ['korcam', 'kecamatan_id', 'kecB'],
    ['kordes', 'desa_id', 'desaB1'],
    ['korte', 'rt_id', 'rtA1_2'],
]);

it('korkab tidak bisa membuat akun korkab lain', function () {
    $this->actingAs($this->korkab)->post(route('akun.store'), [
        'name' => 'X', 'no_hp' => '085711112222', 'role' => 'korkab',
    ])->assertSessionHasErrors('role');
});

it('korcam membuat kordes dan kordes membuat korte di wilayahnya', function (string $actor, Role $role, string $field, string $wilayah) {
    $this->actingAs($this->{$actor})->get(route('akun.index'))->assertOk()->assertSee(route('akun.create'));
    $this->get(route('akun.create'))->assertOk()
        ->assertViewHas('roles', [$role])
        ->assertSee('type="hidden" name="role" value="'.$role->value.'"', false)
        ->assertSee($role->label());

    $this->post(route('akun.store'), [
        'name' => 'Koordinator Baru', 'no_hp' => '085711112222', 'role' => $role->value, $field => $this->w[$wilayah]->id,
    ])->assertRedirect(route('kredensial'));

    $user = User::with('roles')->where('username', '085711112222')->sole();
    expect($user->roleEnum())->toBe($role)
        ->and($user->parent_id)->toBe($this->{$actor}->id)
        ->and($user->{$field})->toBe($this->w[$wilayah]->id)
        ->and($user->kecamatan_id)->toBe($this->w['kecA']->id)
        ->and($user->must_change_password)->toBeTrue()
        ->and(Hash::check(session('credentials')['password'], $user->password))->toBeTrue();
})->with([
    ['korcamA', Role::Kordes, 'desa_id', 'desaA2'],
    ['kordesA1', Role::Korte, 'rt_id', 'rtA1_2'],
]);

it('korcam dan kordes tidak bisa membuat jabatan selain jenjang yang diizinkan', function (string $actor, string $role) {
    $this->actingAs($this->{$actor})->post(route('akun.store'), [
        'name' => 'X', 'no_hp' => '085711112222', 'role' => $role,
        'kecamatan_id' => $this->w['kecA']->id, 'desa_id' => $this->w['desaA1']->id, 'rt_id' => $this->w['rtA1_1']->id,
    ])->assertSessionHasErrors('role');

    expect(User::where('username', '085711112222')->exists())->toBeFalse();
})->with([
    ['korcamA', 'admin'], ['korcamA', 'korkab'], ['korcamA', 'korcam'], ['korcamA', 'korte'], ['korcamA', 'anggota'],
    ['kordesA1', 'admin'], ['kordesA1', 'korkab'], ['kordesA1', 'korcam'], ['kordesA1', 'kordes'], ['kordesA1', 'anggota'],
]);

it('korcam dan kordes tidak bisa membuat akun di luar wilayahnya', function (string $actor, string $role, string $field, string $wilayah) {
    $this->actingAs($this->{$actor})->post(route('akun.store'), [
        'name' => 'X', 'no_hp' => '085711112222', 'role' => $role, $field => $this->w[$wilayah]->id,
    ])->assertSessionHasErrors($field);

    expect(User::where('username', '085711112222')->exists())->toBeFalse();
})->with([
    ['korcamA', 'kordes', 'desa_id', 'desaB1'],
    ['kordesA1', 'korte', 'rt_id', 'rtA2_1'],
    ['kordesA1', 'korte', 'rt_id', 'rtB1_1'],
]);

it('korte dan anggota tidak bisa membuka kelola akun', function (Role $role) {
    $this->actingAs(akun($role, $this->w['rtA1_1']))->get(route('akun.index'))->assertForbidden();
    $this->get(route('akun.create'))->assertForbidden();
    $this->post(route('akun.store'), [
        'name' => 'X', 'no_hp' => '085711112222', 'role' => 'korte', 'rt_id' => $this->w['rtA1_1']->id,
    ])->assertForbidden();
})->with([Role::Korte, Role::Anggota]);

it('menolak no HP yang sudah terdaftar dan menyebut pemiliknya', function () {
    akun(Role::Korte, $this->w['rtA1_1'], ['username' => '085711112222', 'name' => 'Pak Korte Lama']);

    $this->actingAs($this->korkab)->post(route('akun.store'), [
        'name' => 'X', 'no_hp' => '085711112222', 'role' => 'korte', 'rt_id' => $this->w['rtA1_2']->id,
    ])->assertSessionHasErrors(['no_hp' => 'Nomor HP sudah terdaftar sebagai akun lain: Pak Korte Lama (Korte).']);
});

it('nomor HP akun nonaktif tetap terpakai dengan pesan yang menjelaskan caranya', function () {
    akun(Role::Korte, $this->w['rtA1_1'], ['username' => '085711112222', 'name' => 'Pak Korte Lama', 'is_active' => false]);

    $this->actingAs($this->korkab)->post(route('akun.store'), [
        'name' => 'X', 'no_hp' => '085711112222', 'role' => 'korte', 'rt_id' => $this->w['rtA1_2']->id,
    ])->assertSessionHasErrors(['no_hp' => 'Nomor HP sudah terdaftar sebagai akun lain: Pak Korte Lama (Korte). Akun tersebut nonaktif; minta admin menghapusnya agar nomor ini bisa dipakai lagi.']);
});

it('nomor HP akun yang sudah dihapus bisa dipakai lagi untuk akun baru maupun saat ubah akun', function () {
    $lama = akun(Role::Korte, $this->w['rtA1_1'], ['username' => '085711112222', 'no_hp' => '085711112222']);
    $this->actingAs($this->admin)->delete(route('akun.destroy', $lama))->assertSessionHasNoErrors();

    $lama = User::withTrashed()->findOrFail($lama->id);
    expect($lama->trashed())->toBeTrue()
        ->and($lama->username)->toBe('hapus-'.$lama->id)
        ->and($lama->no_hp)->toBe('085711112222');

    $this->actingAs($this->korkab)->post(route('akun.store'), [
        'name' => 'Korte Baru', 'no_hp' => '085711112222', 'role' => 'korte', 'rt_id' => $this->w['rtA1_2']->id,
    ])->assertRedirect(route('kredensial'));
    expect(User::where('username', '085711112222')->sole()->name)->toBe('Korte Baru');

    // Nomor dari akun lain yang dihapus juga bisa dipakai saat mengubah akun.
    $lain = akun(Role::Korte, $this->w['rtA1_1'], ['username' => '085733334444']);
    $this->actingAs($this->admin)->delete(route('akun.destroy', $lain));
    $korte = User::where('username', '085711112222')->sole();
    $this->actingAs($this->korkab)->put(route('akun.update', $korte), ['name' => 'Korte Baru', 'no_hp' => '085733334444'])
        ->assertSessionHasNoErrors();
    expect($korte->fresh()->username)->toBe('085733334444');
});

it('migrasi membebaskan username akun yang sudah terhapus sebelumnya', function () {
    $lama = akun(Role::Korte, $this->w['rtA1_1'], ['username' => '085711112222']);
    $lama->delete();

    (require database_path('migrations/2026_12_10_040000_free_username_of_deleted_users.php'))->up();

    expect(User::withTrashed()->find($lama->id)->username)->toBe('hapus-'.$lama->id);
});

it('admin bisa membuat semua jenis koordinator', function (string $role, ?string $field, ?string $wilayah) {
    $this->actingAs($this->admin)->post(route('akun.store'), [
        'name' => 'Koordinator Admin', 'no_hp' => '085711113333', 'role' => $role,
        ...($field ? [$field => $this->w[$wilayah]->id] : []),
    ])->assertRedirect(route('kredensial'));

    expect(User::where('username', '085711113333')->sole()->roleEnum()->value)->toBe($role);
})->with([
    ['korkab', null, null],
    ['korcam', 'kecamatan_id', 'kecB'],
    ['kordes', 'desa_id', 'desaB1'],
    ['korte', 'rt_id', 'rtB1_1'],
]);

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
