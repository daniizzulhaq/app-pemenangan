<?php

use App\Enums\Role;
use App\Models\Anggota;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->w = wilayah();
    $this->korte = akun(Role::Korte, $this->w['rtA1_1']);
});

function anggotaDenganFoto(array $override = []): array
{
    return array_merge([
        'nik' => '3327010101900001',
        'nama' => 'Anggota Pemalang',
        'alamat' => 'Jl. Pemuda',
        'no_hp' => '081234567890',
    ], $override);
}

it('mengunggah foto dan menampilkannya hanya kepada akun yang berhak', function () {
    $this->actingAs($this->korte)
        ->post(route('anggota.store'), anggotaDenganFoto(['foto' => UploadedFile::fake()->image('orang.jpg')]))
        ->assertRedirect(route('kredensial'));

    $anggota = Anggota::firstOrFail();
    Storage::disk('local')->assertExists($anggota->foto_path);
    $this->get(route('anggota.show', $anggota))->assertOk()->assertSee(route('anggota.foto', $anggota));
    $this->get(route('anggota.foto', $anggota))->assertOk()->assertHeader('Content-Type', 'image/jpeg');

    $owner = $anggota->user;
    $owner->update(['must_change_password' => false]);
    $this->actingAs($owner)->get(route('anggota.foto', $anggota))->assertOk();
    $this->get(route('profil'))->assertOk()->assertSee(route('anggota.foto', $anggota));

    $this->actingAs(akun(Role::Korcam, $this->w['kecB']))
        ->get(route('anggota.foto', $anggota))->assertForbidden();
});

it('tetap bisa menyimpan anggota tanpa foto dan tidak menampilkan file yang tidak ada', function () {
    $this->actingAs($this->korte)
        ->post(route('anggota.store'), anggotaDenganFoto())
        ->assertRedirect(route('kredensial'));
    $anggota = Anggota::firstOrFail();

    expect($anggota->foto_path)->toBeNull();
    $this->get(route('anggota.foto', $anggota))->assertNotFound();
    $this->get(route('anggota.edit', $anggota))->assertOk()->assertSee('multipart/form-data', false);
});

it('mempertahankan foto saat mengedit tanpa unggahan baru lalu menggantinya', function () {
    $this->actingAs($this->korte)
        ->post(route('anggota.store'), anggotaDenganFoto(['foto' => UploadedFile::fake()->image('lama.jpg')]))
        ->assertSessionHasNoErrors();
    $anggota = Anggota::firstOrFail();
    $oldPath = $anggota->foto_path;

    $this->put(route('anggota.update', $anggota), anggotaDenganFoto(['nama' => 'Nama diperbarui']))
        ->assertRedirect(route('anggota.show', $anggota));
    expect($anggota->fresh()->foto_path)->toBe($oldPath);
    Storage::disk('local')->assertExists($oldPath);

    // Browser memakai POST + _method untuk unggahan saat mengedit.
    $this->post(route('anggota.update', $anggota), anggotaDenganFoto([
        '_method' => 'PUT',
        'foto' => UploadedFile::fake()->image('baru.png'),
    ]))->assertRedirect(route('anggota.show', $anggota));
    expect($anggota->fresh()->foto_path)->not->toBe($oldPath);
    Storage::disk('local')->assertExists($anggota->fresh()->foto_path);
    Storage::disk('local')->assertMissing($oldPath);
});

it('menolak file bukan foto dan foto yang terlalu besar', function () {
    $this->actingAs($this->korte);
    foreach ([
        UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'),
        UploadedFile::fake()->image('besar.jpg')->size(2049),
    ] as $foto) {
        $this->post(route('anggota.store'), anggotaDenganFoto(['foto' => $foto]))
            ->assertSessionHasErrors('foto');
    }
    expect(Anggota::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles('anggota'))->toBe([]);
});

it('membersihkan unggahan baru jika penyimpanan data gagal', function () {
    $this->mock(ActivityLogger::class)->shouldReceive('log')->once()->andThrow(new RuntimeException('Simulated failure'));
    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($this->korte)->post(route('anggota.store'), anggotaDenganFoto([
        'foto' => UploadedFile::fake()->image('orang.jpg'),
    ])))->toThrow(RuntimeException::class, 'Simulated failure');

    expect(Anggota::count())->toBe(0)
        ->and(User::role(Role::Anggota->value)->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles('anggota'))->toBe([]);
});

it('mempertahankan foto lama jika perubahan data gagal disimpan', function () {
    $this->actingAs($this->korte)->post(route('anggota.store'), anggotaDenganFoto([
        'foto' => UploadedFile::fake()->image('lama.jpg'),
    ]))->assertSessionHasNoErrors();
    $anggota = Anggota::firstOrFail();
    $oldPath = $anggota->foto_path;

    $this->mock(ActivityLogger::class)->shouldReceive('log')->once()->andThrow(new RuntimeException('Simulated update failure'));
    $this->withoutExceptionHandling();
    expect(fn () => $this->put(route('anggota.update', $anggota), anggotaDenganFoto([
        'foto' => UploadedFile::fake()->image('baru.jpg'),
    ])))->toThrow(RuntimeException::class, 'Simulated update failure');

    expect($anggota->fresh()->foto_path)->toBe($oldPath)
        ->and(Storage::disk('local')->allFiles('anggota'))->toBe([$oldPath]);
});
