<?php

use App\Enums\Role;
use App\Models\Anggota;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->w = wilayah();
    $this->korte = akun(Role::Korte, $this->w['rtA1_1']);
});

it('mengunggah foto anggota dan foto KTP sekaligus, hanya terlihat oleh akun yang berhak', function () {
    $this->actingAs($this->korte)
        ->post(route('anggota.store'), anggotaDenganFoto([
            'foto' => UploadedFile::fake()->image('orang.jpg'),
            'foto_ktp' => UploadedFile::fake()->image('ktp.jpg'),
        ]))
        ->assertRedirect(route('kredensial'));

    $anggota = Anggota::firstOrFail();
    Storage::disk('local')->assertExists($anggota->foto_path);
    Storage::disk('local')->assertExists($anggota->foto_ktp_path);
    expect($anggota->foto_ktp_path)->not->toBe($anggota->foto_path);

    $this->get(route('anggota.show', $anggota))->assertOk()->assertSee(route('anggota.foto-ktp', $anggota));
    $this->get(route('anggota.foto-ktp', $anggota))->assertOk()->assertHeader('Content-Type', 'image/jpeg');

    $this->actingAs(akun(Role::Korcam, $this->w['kecB']))
        ->get(route('anggota.foto-ktp', $anggota))->assertForbidden();
});

it('foto KTP opsional dan bisa diganti saat edit tanpa mengubah foto anggota', function () {
    $this->actingAs($this->korte)
        ->post(route('anggota.store'), anggotaDenganFoto(['foto' => UploadedFile::fake()->image('orang.jpg')]))
        ->assertRedirect(route('kredensial'));

    $anggota = Anggota::firstOrFail();
    expect($anggota->foto_ktp_path)->toBeNull();
    $this->get(route('anggota.foto-ktp', $anggota))->assertNotFound();
    $fotoPath = $anggota->foto_path;

    $this->put(route('anggota.update', $anggota), anggotaDenganFoto(['foto_ktp' => UploadedFile::fake()->image('ktp-lama.jpg')]))
        ->assertRedirect(route('anggota.show', $anggota));
    $lama = $anggota->fresh()->foto_ktp_path;
    Storage::disk('local')->assertExists($lama);

    $this->put(route('anggota.update', $anggota), anggotaDenganFoto(['foto_ktp' => UploadedFile::fake()->image('ktp-baru.png')]));
    $baru = $anggota->fresh();
    expect($baru->foto_ktp_path)->not->toBe($lama)
        ->and($baru->foto_path)->toBe($fotoPath);
    Storage::disk('local')->assertExists($baru->foto_ktp_path);
    Storage::disk('local')->assertMissing($lama);
});

it('menolak file KTP yang bukan foto atau terlalu besar', function () {
    $this->actingAs($this->korte);

    foreach ([
        UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'),
        UploadedFile::fake()->image('ktp.jpg')->size(3000),
    ] as $file) {
        $this->post(route('anggota.store'), anggotaDenganFoto(['foto_ktp' => $file]))
            ->assertSessionHasErrors('foto_ktp');
    }

    expect(Anggota::count())->toBe(0);
});
