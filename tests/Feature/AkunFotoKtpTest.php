<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->w = wilayah();
    $this->admin = akun(Role::Admin);
    $this->korkab = akun(Role::Korkab);
});

it('mengunggah foto profil dan foto KTP saat membuat akun koordinator', function (string $actor, string $role, ?string $field, ?string $wilayah) {
    $data = [
        'name' => 'Koordinator Baru',
        'no_hp' => '085711112222',
        'role' => $role,
        'foto' => UploadedFile::fake()->image('profil.jpg'),
        'foto_ktp' => UploadedFile::fake()->image('ktp.jpg'),
    ];
    if ($field) {
        $data[$field] = $this->w[$wilayah]->id;
    }

    $this->actingAs($this->{$actor})->post(route('akun.store'), $data)->assertRedirect(route('kredensial'));

    $user = User::where('username', '085711112222')->firstOrFail();
    Storage::disk('local')->assertExists($user->foto_path);
    Storage::disk('local')->assertExists($user->foto_ktp_path);
    expect($user->foto_ktp_path)->toStartWith('akun/ktp/');

    $this->get(route('akun.show', $user))->assertOk()->assertSee(route('akun.foto-ktp', $user));
    $this->get(route('akun.foto-ktp', $user))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
})->with([
    'admin membuat korkab' => ['admin', 'korkab', null, null],
    'korkab membuat korcam' => ['korkab', 'korcam', 'kecamatan_id', 'kecA'],
    'korkab membuat kordes' => ['korkab', 'kordes', 'desa_id', 'desaA1'],
    'korkab membuat korte' => ['korkab', 'korte', 'rt_id', 'rtA1_1'],
]);

it('form buat dan ubah akun menampilkan input foto KTP', function () {
    $korte = akun(Role::Korte, $this->w['rtA1_1']);

    $this->actingAs($this->korkab)->get(route('akun.create'))->assertOk()->assertSee('name="foto_ktp"', false);
    $this->get(route('akun.edit', $korte))->assertOk()->assertSee('name="foto_ktp"', false);
});

it('mengganti foto KTP saat ubah akun tanpa mengubah foto profil', function () {
    $korte = akun(Role::Korte, $this->w['rtA1_1']);
    $this->actingAs($this->korkab);
    $data = ['name' => $korte->name, 'no_hp' => $korte->no_hp ?? '085711113333'];

    $this->put(route('akun.update', $korte), $data + [
        'foto' => UploadedFile::fake()->image('profil.jpg'),
        'foto_ktp' => UploadedFile::fake()->image('ktp-lama.jpg'),
    ])->assertSessionHasNoErrors();
    $korte->refresh();
    [$profil, $ktpLama] = [$korte->foto_path, $korte->foto_ktp_path];

    $this->put(route('akun.update', $korte), $data + ['foto_ktp' => UploadedFile::fake()->image('ktp-baru.png')])
        ->assertSessionHasNoErrors();
    $korte->refresh();

    expect($korte->foto_path)->toBe($profil)->and($korte->foto_ktp_path)->not->toBe($ktpLama);
    Storage::disk('local')->assertExists($korte->foto_ktp_path);
    Storage::disk('local')->assertMissing($ktpLama);
    Storage::disk('local')->assertExists($profil);
});

it('foto KTP akun tidak bisa dibuka koordinator di luar wilayahnya', function () {
    $korte = akun(Role::Korte, $this->w['rtA1_1']);
    $this->actingAs($this->korkab)->put(route('akun.update', $korte), [
        'name' => $korte->name, 'no_hp' => $korte->no_hp ?? '085711113333',
        'foto_ktp' => UploadedFile::fake()->image('ktp.jpg'),
    ])->assertSessionHasNoErrors();

    $this->actingAs(akun(Role::Korcam, $this->w['kecB']))->get(route('akun.foto-ktp', $korte))->assertForbidden();
    $this->actingAs(akun(Role::Korcam, $this->w['kecA']))->get(route('akun.foto-ktp', $korte))->assertOk();
});

it('menolak file KTP akun yang bukan foto', function () {
    $this->actingAs($this->korkab)->post(route('akun.store'), [
        'name' => 'X', 'no_hp' => '085711112222', 'role' => 'korcam', 'kecamatan_id' => $this->w['kecA']->id,
        'foto_ktp' => UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'),
    ])->assertSessionHasErrors('foto_ktp');

    expect(User::where('username', '085711112222')->exists())->toBeFalse();
});
