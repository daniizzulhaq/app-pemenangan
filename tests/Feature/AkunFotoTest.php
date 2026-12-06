<?php

use App\Enums\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->w = wilayah();
    $this->admin = akun(Role::Admin);
});

it('menampilkan foto di bawah sapaan dashboard dan bisa mengganti foto sendiri', function (Role $role) {
    $lokasi = match ($role) {
        Role::Korcam => $this->w['kecA'],
        Role::Kordes => $this->w['desaA1'],
        Role::Korte => $this->w['rtA1_1'],
        default => null,
    };
    $user = akun($role, $lokasi);

    $this->actingAs($user)->post(route('foto-profil.update'), [
        '_method' => 'PATCH',
        'foto' => UploadedFile::fake()->image('profil.jpg'),
        'user_id' => $this->admin->id,
    ])->assertRedirect(route('dashboard'));

    Storage::disk('local')->assertExists($user->fresh()->foto_path);
    expect($this->admin->fresh()->foto_path)->toBeNull();
    $this->get(route('dashboard'))->assertOk()->assertSeeInOrder([
        'Halo, '.$user->name,
        route('akun.foto', $user),
    ]);
    $this->get(route('akun.foto', $user))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
})->with([Role::Admin, Role::Korkab, Role::Korcam, Role::Kordes, Role::Korte]);

it('admin bisa mengunggah foto saat membuat setiap jenis koordinator', function (Role $role) {
    $data = [
        'name' => 'Koordinator Berfoto',
        'no_hp' => '085711112222',
        'role' => $role->value,
        'foto' => UploadedFile::fake()->image('koordinator.png'),
    ];
    $data += match ($role) {
        Role::Korcam => ['kecamatan_id' => $this->w['kecA']->id],
        Role::Kordes => ['desa_id' => $this->w['desaA1']->id],
        Role::Korte => ['rt_id' => $this->w['rtA1_1']->id],
        default => [],
    };
    $this->actingAs($this->admin)->post(route('akun.store'), $data)->assertRedirect(route('kredensial'));

    $user = User::where('username', $data['no_hp'])->sole();
    Storage::disk('local')->assertExists($user->foto_path);
    $this->get(route('akun.show', $user))->assertOk()->assertSee(route('akun.foto', $user));
    $this->get(route('akun.foto', $user))->assertOk();
})->with([Role::Korkab, Role::Korcam, Role::Kordes, Role::Korte]);

it('foto koordinator tetap tersimpan saat edit biasa dan foto lama dihapus setelah diganti', function () {
    $path = UploadedFile::fake()->image('lama.jpg')->store('akun', 'local');
    $user = akun(Role::Korte, $this->w['rtA1_1'], ['foto_path' => $path]);
    $data = ['name' => $user->name, 'no_hp' => '085711112222'];

    $this->actingAs($this->admin)->put(route('akun.update', $user), $data)
        ->assertRedirect(route('akun.show', $user));
    expect($user->fresh()->foto_path)->toBe($path);
    Storage::disk('local')->assertExists($path);

    $this->post(route('akun.update', $user), $data + [
        '_method' => 'PUT', 'foto' => UploadedFile::fake()->image('baru.jpg'),
    ])->assertRedirect(route('akun.show', $user));
    expect($user->fresh()->foto_path)->not->toBe($path);
    Storage::disk('local')->assertExists($user->fresh()->foto_path);
    Storage::disk('local')->assertMissing($path);
});

it('akses foto dibatasi untuk pemilik dan koordinator yang berwenang', function () {
    $path = UploadedFile::fake()->image('profil.jpg')->store('akun', 'local');
    $user = akun(Role::Korte, $this->w['rtA1_1'], ['foto_path' => $path]);

    $this->get(route('akun.foto', $user))->assertRedirect(route('login'));
    $this->actingAs(akun(Role::Kordes, $this->w['desaB1']))->get(route('akun.foto', $user))->assertForbidden();
    $this->actingAs(akun(Role::Kordes, $this->w['desaA1']))->get(route('akun.foto', $user))->assertOk();
    $this->actingAs($this->admin)->get(route('akun.foto', $this->admin))->assertNotFound();
});

it('menolak unggahan tidak valid dan tidak mengubah foto yang ada', function () {
    $this->actingAs($this->admin);
    foreach ([
        UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'),
        UploadedFile::fake()->image('besar.jpg')->size(2049),
    ] as $foto) {
        $this->post(route('foto-profil.update'), ['_method' => 'PATCH', 'foto' => $foto])
            ->assertSessionHasErrors('foto');
    }
    expect($this->admin->fresh()->foto_path)->toBeNull()
        ->and(Storage::disk('local')->allFiles('akun'))->toBe([]);

    $this->actingAs(akun(Role::Anggota, $this->w['rtA1_1']))
        ->post(route('foto-profil.update'), ['_method' => 'PATCH', 'foto' => UploadedFile::fake()->image('profil.jpg')])
        ->assertForbidden();
});

it('menjaga foto lama dan membersihkan unggahan baru jika penyimpanan foto profil gagal', function () {
    $oldPath = UploadedFile::fake()->image('lama.jpg')->store('akun', 'local');
    $this->admin->update(['foto_path' => $oldPath]);
    $this->mock(ActivityLogger::class)->shouldReceive('log')->once()->andThrow(new RuntimeException('Photo update failed'));
    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($this->admin)->post(route('foto-profil.update'), [
        '_method' => 'PATCH', 'foto' => UploadedFile::fake()->image('baru.jpg'),
    ]))->toThrow(RuntimeException::class, 'Photo update failed');

    expect($this->admin->fresh()->foto_path)->toBe($oldPath)
        ->and(Storage::disk('local')->allFiles('akun'))->toBe([$oldPath]);
});

it('membatalkan akun baru dan membersihkan foto jika pembuatan akun gagal', function () {
    $this->mock(ActivityLogger::class)->shouldReceive('log')->once()->andThrow(new RuntimeException('Account create failed'));
    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($this->admin)->post(route('akun.store'), [
        'name' => 'Koordinator Baru', 'no_hp' => '085711112222', 'role' => 'korkab',
        'foto' => UploadedFile::fake()->image('profil.jpg'),
    ]))->toThrow(RuntimeException::class, 'Account create failed');

    expect(User::where('username', '085711112222')->exists())->toBeFalse()
        ->and(Storage::disk('local')->allFiles('akun'))->toBe([]);
});
