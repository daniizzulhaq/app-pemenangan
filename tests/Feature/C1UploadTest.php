<?php

use App\Enums\Role;
use App\Models\C1Upload;
use App\Services\ActivityLogger;
use App\Support\Navigation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->w = wilayah();
    $this->admin = akun(Role::Admin);
    $this->kordes = akun(Role::Kordes, $this->w['desaA1']);
});

function fotoC1Payload(array $extra = []): array
{
    return $extra + [
        'kecamatan_id' => test()->w['kecA']->id,
        'desa_id' => test()->w['desaA1']->id,
        'rt_id' => test()->w['rtA1_1']->id,
        'foto' => UploadedFile::fake()->image('c1.jpg'),
        'catatan' => 'C1 halaman 1',
    ];
}

it('membatasi halaman menu dan upload hanya untuk admin dan kordes', function (Role $role, ?string $wilayah, bool $allowed) {
    $user = akun($role, $wilayah ? $this->w[$wilayah] : null);
    $this->actingAs($user);
    $status = $allowed ? 200 : 403;
    $this->get(route('c1.index'))->assertStatus($status);
    $this->get(route('c1.create'))->assertStatus($status);
    $this->post(route('c1.store'), fotoC1Payload())->assertStatus($allowed ? 302 : 403);

    $routes = array_column(Navigation::items($user), 'route');
    expect(in_array('c1.index', $routes))->toBe($allowed);
    if ($allowed) {
        expect(array_search('c1.index', $routes))->toBeLessThan(array_search('akun.index', $routes));
    }
})->with([
    [Role::Admin, null, true],
    [Role::Kordes, 'desaA1', true],
    [Role::Korkab, null, false],
    [Role::Korcam, 'kecA', false],
    [Role::Korte, 'rtA1_1', false],
    [Role::Anggota, 'rtA1_1', false],
]);

it('menyimpan foto C1 privat per desa dan RT serta mencatat pengunggah', function () {
    $this->actingAs($this->kordes)->post(route('c1.store'), fotoC1Payload())
        ->assertRedirect(route('c1.index', ['kecamatan_id' => $this->w['kecA']->id, 'desa_id' => $this->w['desaA1']->id, 'rt_id' => $this->w['rtA1_1']->id]));

    $upload = C1Upload::sole();
    expect($upload->desa_id)->toBe($this->w['desaA1']->id)
        ->and($upload->rt_id)->toBe($this->w['rtA1_1']->id)
        ->and($upload->uploaded_by)->toBe($this->kordes->id)
        ->and($upload->catatan)->toBe('C1 halaman 1');
    Storage::disk('local')->assertExists($upload->foto_path);
    $this->assertDatabaseHas('activity_logs', ['subject_type' => C1Upload::class, 'subject_id' => $upload->id, 'action' => 'create']);

    $this->get(route('c1.index'))->assertOk()->assertSee('C1 halaman 1')->assertSee(route('c1.foto', $upload));
    $this->get(route('c1.foto', $upload))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    $this->get(route('c1.foto', ['c1' => $upload, 'download' => 1]))->assertOk()->assertDownload();
    $this->actingAs($this->admin)->get(route('c1.foto', $upload))->assertOk();
});

it('menyimpan beberapa foto pada RT yang sama tanpa menimpa foto sebelumnya', function () {
    $this->actingAs($this->admin);
    $this->post(route('c1.store'), fotoC1Payload())->assertSessionHasNoErrors();
    $this->post(route('c1.store'), fotoC1Payload(['catatan' => 'C1 halaman 2']))->assertSessionHasNoErrors();

    $uploads = C1Upload::all();
    expect($uploads)->toHaveCount(2)->and($uploads->pluck('foto_path')->unique())->toHaveCount(2);
    foreach ($uploads as $upload) {
        Storage::disk('local')->assertExists($upload->foto_path);
    }
});

it('menolak pemalsuan kecamatan desa dan RT pada upload admin maupun kordes', function (string $field, string $wilayah) {
    foreach ([$this->admin, $this->kordes] as $user) {
        $this->actingAs($user)->post(route('c1.store'), fotoC1Payload([$field => $this->w[$wilayah]->id]))
            ->assertSessionHasErrors();
    }
    expect(C1Upload::count())->toBe(0)->and(Storage::disk('local')->allFiles('c1'))->toBe([]);
})->with([
    ['kecamatan_id', 'kecB'],
    ['desa_id', 'desaB1'],
    ['rt_id', 'rtA2_1'],
]);

it('admin dapat upload di semua desa sedangkan kordes tidak bisa melihat atau mengunggah desa lain', function () {
    $payload = fotoC1Payload([
        'kecamatan_id' => $this->w['kecB']->id,
        'desa_id' => $this->w['desaB1']->id,
        'rt_id' => $this->w['rtB1_1']->id,
    ]);
    $this->actingAs($this->admin)->post(route('c1.store'), $payload)->assertSessionHasNoErrors();
    $upload = C1Upload::sole();

    $this->actingAs($this->kordes)->post(route('c1.store'), $payload)->assertSessionHasErrors(['kecamatan_id', 'desa_id']);
    $this->get(route('c1.foto', $upload))->assertForbidden();
    $this->get(route('c1.foto', ['c1' => $upload, 'download' => 1]))->assertForbidden();
    $response = $this->get(route('c1.index', ['desa_id' => $this->w['desaB1']->id]))->assertOk();
    expect($response->viewData('uploads')->total())->toBe(0)->and(C1Upload::count())->toBe(1);

    foreach ([Role::Korkab, Role::Korcam, Role::Korte, Role::Anggota] as $role) {
        $this->actingAs(akun($role, $this->w['rtB1_1']))->get(route('c1.foto', $upload))->assertForbidden();
    }
});

it('memfilter foto menurut kecamatan desa dan RT dan mempertahankan filter pada pagination', function () {
    $this->actingAs($this->admin)->post(route('c1.store'), fotoC1Payload())->assertSessionHasNoErrors();
    $base = C1Upload::sole();
    for ($i = 0; $i < 12; $i++) {
        $base->replicate()->save();
    }
    $this->post(route('c1.store'), fotoC1Payload([
        'desa_id' => $this->w['desaA2']->id, 'rt_id' => $this->w['rtA2_1']->id,
    ]))->assertSessionHasNoErrors();

    $filters = ['kecamatan_id' => $this->w['kecA']->id, 'desa_id' => $this->w['desaA1']->id, 'rt_id' => $this->w['rtA1_1']->id];
    $response = $this->get(route('c1.index', $filters))->assertOk();
    expect($response->viewData('uploads')->total())->toBe(13);
    parse_str(parse_url($response->viewData('uploads')->nextPageUrl(), PHP_URL_QUERY), $nextPage);
    expect($nextPage)->toMatchArray($filters + ['page' => 2]);

    $response = $this->get(route('c1.index', ['kecamatan_id' => $this->w['kecB']->id]))->assertOk();
    expect($response->viewData('uploads')->total())->toBe(0);
    $response = $this->get(route('c1.index'))->assertOk();
    expect($response->viewData('uploads')->total())->toBe(14);
});

it('menolak foto kosong file bukan gambar dan ukuran melebihi 2 MB', function () {
    $this->actingAs($this->admin);
    foreach ([null, UploadedFile::fake()->create('c1.pdf', 10, 'application/pdf'), UploadedFile::fake()->image('c1.jpg')->size(2049)] as $foto) {
        $this->post(route('c1.store'), fotoC1Payload(['foto' => $foto]))->assertSessionHasErrors('foto');
    }
    expect(C1Upload::count())->toBe(0)->and(Storage::disk('local')->allFiles('c1'))->toBe([]);
});

it('menghapus file baru dan membatalkan data jika pencatatan upload gagal', function () {
    $this->mock(ActivityLogger::class)->shouldReceive('log')->once()->andThrow(new RuntimeException('Log gagal'));
    $this->actingAs($this->admin)->post(route('c1.store'), fotoC1Payload())->assertStatus(500);
    expect(C1Upload::count())->toBe(0)->and(Storage::disk('local')->allFiles('c1'))->toBe([]);
});

it('tidak mengizinkan kordes tanpa desa mengunggah dan menolak akses tamu', function () {
    $this->actingAs(akun(Role::Kordes))->get(route('c1.create'))->assertForbidden();
    $this->post(route('c1.store'), fotoC1Payload())->assertForbidden();
    auth()->forgetGuards();
    $this->get(route('c1.index'))->assertRedirect(route('login'));
    $this->post(route('c1.store'), fotoC1Payload())->assertRedirect(route('login'));
});
