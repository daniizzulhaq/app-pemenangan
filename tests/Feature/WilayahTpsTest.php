<?php

use App\Enums\Role;
use App\Exports\AnggotaExport;
use App\Models\Anggota;
use App\Models\Rt;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;

function wilayahTpsFile(array $rows): UploadedFile
{
    $export = new class($rows) implements FromArray
    {
        public function __construct(private array $rows) {}

        public function array(): array
        {
            return $this->rows;
        }
    };

    return UploadedFile::fake()->createWithContent('BULAKAN.xlsx', Excel::raw($export, ExcelType::XLSX));
}

it('mengimpor format BULAKAN dan memperbarui TPS tanpa mengganti ID RT RW', function () {
    $rows = [
        ['KECAMATAN', 'DESA', 'RT/RW', 'TPS'],
        ['BELIK', 'BULAKAN', '01/01', 1],
        ['BELIK', 'BULAKAN', '01/02', '002'],
    ];
    $this->actingAs(akun(Role::Admin))->post(route('admin.wilayah.import.store'), ['file' => wilayahTpsFile($rows)])
        ->assertSessionHasNoErrors()->assertRedirect(route('admin.wilayah.import'));
    $rt = Rt::where('nama', '01/01')->sole();
    expect($rt->no_tps)->toBe('1')
        ->and(Rt::where('nama', '01/02')->sole()->no_tps)->toBe('002');

    $anggota = Anggota::factory()->inRt($rt)->create();
    $rows[1][3] = '003';
    $this->post(route('admin.wilayah.import.store'), ['file' => wilayahTpsFile($rows)])->assertSessionHasNoErrors();
    expect(Rt::count())->toBe(2)->and($rt->fresh()->no_tps)->toBe('003')
        ->and($anggota->fresh()->rt_id)->toBe($rt->id);

    $rows[1][3] = null;
    $this->post(route('admin.wilayah.import.store'), ['file' => wilayahTpsFile($rows)])->assertSessionHasNoErrors();
    expect($rt->fresh()->no_tps)->toBe('003');
});

it('tetap menerima format wilayah lama', function (string $heading) {
    $rows = [['kecamatan', 'desa', $heading], ['BELIK', 'BULAKAN', 'RT/TPS 01']];
    $this->actingAs(akun(Role::Admin))->post(route('admin.wilayah.import.store'), ['file' => wilayahTpsFile($rows)])
        ->assertSessionHasNoErrors();
    expect(Rt::sole()->nama)->toBe('RT/TPS 01')->and(Rt::sole()->no_tps)->toBeNull();
})->with(['rt', 'rt_tps', 'tps']);

it('membatalkan seluruh import jika nomor TPS tidak valid', function () {
    $rows = [
        ['KECAMATAN', 'DESA', 'RT/RW', 'TPS'],
        ['BELIK', 'BULAKAN', '01/01', 1],
        ['BELIK', 'BULAKAN', '01/02', 'TPS dua'],
    ];
    $this->actingAs(akun(Role::Admin))->post(route('admin.wilayah.import.store'), ['file' => wilayahTpsFile($rows)])
        ->assertSessionHasErrors('file');
    expect(Rt::count())->toBe(0);
    $this->assertDatabaseMissing('kecamatans', ['nama' => 'BELIK']);
});

it('admin mengelola dan memfilter TPS terpisah di master wilayah', function () {
    $w = wilayah();
    $this->actingAs(akun(Role::Admin))->post(route('admin.wilayah.rt.store'), [
        'desa_id' => $w['desaA1']->id, 'nama' => '01/01', 'no_tps' => '003',
    ])->assertSessionHasNoErrors();
    $rt = Rt::where('nama', '01/01')->sole();
    $response = $this->get(route('admin.wilayah.rt.index', ['no_tps' => '003']))->assertOk()
        ->assertSee('name="no_tps"', false)->assertSee('003');
    expect($response->viewData('rts')->modelKeys())->toBe([$rt->id]);

    $this->put(route('admin.wilayah.rt.update', $rt), ['desa_id' => $rt->desa_id, 'nama' => '01/01', 'no_tps' => '004'])
        ->assertSessionHasNoErrors();
    expect($rt->fresh()->no_tps)->toBe('004');
    $this->put(route('admin.wilayah.rt.update', $rt), ['desa_id' => $rt->desa_id, 'nama' => '01/01', 'no_tps' => 'abc'])
        ->assertSessionHasErrors('no_tps');
    $this->put(route('admin.wilayah.rt.update', $rt), ['desa_id' => $rt->desa_id, 'nama' => '01/01', 'no_tps' => ''])
        ->assertSessionHasNoErrors();
    expect($rt->fresh()->no_tps)->toBeNull();
});

it('tampilan filter dan export anggota mengikuti TPS master kecuali ada isian khusus', function () {
    $w = wilayah();
    $rt = $w['rtA1_1'];
    $rt->update(['no_tps' => '007']);
    $admin = akun(Role::Admin);
    $anggota = Anggota::factory()->inRt($rt)->create(['user_id' => akun(Role::Anggota, $rt)->id]);
    $khusus = Anggota::factory()->inRt($rt)->create(['no_tps' => '008']);
    $response = $this->actingAs($admin)->get(route('anggota.index', ['no_tps' => '007']))->assertOk();
    expect($response->viewData('anggotas')->modelKeys())->toBe([$anggota->id])
        ->and($response->viewData('tpsOptions')->all())->toBe(['007', '008'])
        ->and((new AnggotaExport($admin, ['no_tps' => '007']))->query()->pluck('anggotas.id')->all())->toBe([$anggota->id])
        ->and((new AnggotaExport($admin, ['no_tps' => '008']))->query()->pluck('anggotas.id')->all())->toBe([$khusus->id]);
    $this->get(route('anggota.show', $anggota))->assertOk()->assertSee('007');

    $raw = Excel::raw(new AnggotaExport($admin, ['no_tps' => '007']), ExcelType::CSV);
    expect($raw)->toContain('"007"')->not->toContain('"008"');
    $anggota->user->update(['must_change_password' => false]);
    $this->actingAs($anggota->user)->get(route('profil'))->assertOk()->assertSee('007');
});

it('pilihan filter TPS tersedia dari master sebelum ada anggota dan dibatasi wilayah akun', function (Role $role, ?string $lokasi, array $expected) {
    $w = wilayah();
    $w['rtA1_1']->update(['no_tps' => '001']);
    $w['rtA1_2']->update(['no_tps' => '002']);
    $w['rtA2_1']->update(['no_tps' => '003']);
    $w['rtB1_1']->update(['no_tps' => '099']);
    $user = akun($role, $lokasi ? $w[$lokasi] : null);
    $response = $this->actingAs($user)->get(route('anggota.index'))->assertOk();
    expect($response->viewData('tpsOptions')->all())->toBe($expected);
})->with([
    [Role::Admin, null, ['001', '002', '003', '099']],
    [Role::Korkab, null, ['001', '002', '003', '099']],
    [Role::Korcam, 'kecA', ['001', '002', '003']],
    [Role::Kordes, 'desaA1', ['001', '002']],
    [Role::Korte, 'rtA1_1', ['001']],
]);
