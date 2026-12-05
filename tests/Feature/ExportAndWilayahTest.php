<?php

use App\Enums\Role;
use App\Exports\AnggotaExport;
use App\Exports\WilayahTemplateExport;
use App\Models\Anggota;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Rt;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->w = wilayah();
});

describe('export Excel', function () {
    it('hanya admin & korkab yang boleh export', function (Role $role, int $status) {
        Excel::fake();
        $lokasi = match ($role) {
            Role::Korcam => $this->w['kecA'],
            Role::Kordes => $this->w['desaA1'],
            Role::Korte => $this->w['rtA1_1'],
            default => null,
        };

        $this->actingAs(akun($role, $lokasi))->get(route('anggota.export'))->assertStatus($status);
    })->with([
        'admin' => [Role::Admin, 200],
        'korkab' => [Role::Korkab, 200],
        'korcam' => [Role::Korcam, 403],
        'kordes' => [Role::Kordes, 403],
        'korte' => [Role::Korte, 403],
    ]);

    it('hak export bisa diberikan lewat permission', function () {
        Excel::fake();
        $korcam = akun(Role::Korcam, $this->w['kecA']);
        $korcam->givePermissionTo('export anggota');

        $this->actingAs($korcam)->get(route('anggota.export'))->assertOk();
    });

    it('export mengikuti filter dan mencatat log', function () {
        Excel::fake();
        $korkab = akun(Role::Korkab);
        $korte = akun(Role::Korte, $this->w['rtA1_1']);
        Anggota::factory()->inRt($this->w['rtA1_1'])->inputBy($korte)->create(['nama' => 'Di Desa A1']);
        Anggota::factory()->inRt($this->w['rtB1_1'])->inputBy($korte)->create(['nama' => 'Di Desa B1']);

        $this->actingAs($korkab)->get(route('anggota.export', ['desa_id' => $this->w['desaA1']->id]))->assertOk();

        Excel::assertDownloaded('anggota-'.now()->format('Ymd-His').'.xlsx', function (AnggotaExport $export) {
            $names = $export->query()->pluck('nama');

            return $names->contains('Di Desa A1') && ! $names->contains('Di Desa B1');
        });

        $this->assertDatabaseHas('activity_logs', ['user_id' => $korkab->id, 'action' => 'export']);
    });

    it('menghasilkan file xlsx dengan NIK sebagai teks', function () {
        $korkab = akun(Role::Korkab);
        Anggota::factory()->inRt($this->w['rtA1_1'])->inputBy($korkab)->create(['nik' => '3315010101900001']);

        $raw = Excel::raw(new AnggotaExport($korkab), ExcelType::CSV);

        expect($raw)->toContain('"3315010101900001"')->toContain('"NIK"');
    });
});

describe('master wilayah', function () {
    it('hanya admin yang bisa mengelola wilayah', function () {
        $this->actingAs(akun(Role::Korkab))->get(route('admin.wilayah.kecamatan.index'))->assertForbidden();
        $this->actingAs(akun(Role::Admin))->get(route('admin.wilayah.kecamatan.index'))->assertOk()->assertSee('Kec A');
    });

    it('admin bisa CRUD kecamatan, desa, RT', function () {
        $admin = akun(Role::Admin);
        $this->actingAs($admin);

        $this->post(route('admin.wilayah.kecamatan.store'), ['nama' => 'Kec C'])->assertSessionHasNoErrors();
        $kec = Kecamatan::where('nama', 'Kec C')->firstOrFail();

        $this->post(route('admin.wilayah.desa.store'), ['kecamatan_id' => $kec->id, 'nama' => 'Desa C1'])->assertSessionHasNoErrors();
        $desa = Desa::where('nama', 'Desa C1')->firstOrFail();

        $this->post(route('admin.wilayah.rt.store'), ['desa_id' => $desa->id, 'nama' => 'TPS 01'])->assertSessionHasNoErrors();
        $rt = Rt::where('nama', 'TPS 01')->firstOrFail();

        $this->put(route('admin.wilayah.rt.update', $rt), ['desa_id' => $desa->id, 'nama' => 'TPS 02'])->assertSessionHasNoErrors();
        expect($rt->fresh()->nama)->toBe('TPS 02');

        // Kecamatan yang masih punya desa tidak bisa dihapus.
        $this->delete(route('admin.wilayah.kecamatan.destroy', $kec))->assertSessionHas('error');

        $this->delete(route('admin.wilayah.rt.destroy', $rt))->assertSessionHas('success');
        $this->delete(route('admin.wilayah.desa.destroy', $desa))->assertSessionHas('success');
        $this->delete(route('admin.wilayah.kecamatan.destroy', $kec))->assertSessionHas('success');
        expect(Kecamatan::where('nama', 'Kec C')->exists())->toBeFalse();
    });

    it('menolak nama desa ganda dalam satu kecamatan', function () {
        $this->actingAs(akun(Role::Admin))
            ->post(route('admin.wilayah.desa.store'), ['kecamatan_id' => $this->w['kecA']->id, 'nama' => 'Desa A1'])
            ->assertSessionHasErrors('nama');
    });

    it('import wilayah dari Excel tanpa duplikasi', function () {
        $file = UploadedFile::fake()->createWithContent(
            'wilayah.xlsx',
            Excel::raw(new WilayahTemplateExport, ExcelType::XLSX),
        );

        $this->actingAs(akun(Role::Admin))
            ->post(route('admin.wilayah.import.store'), ['file' => $file])
            ->assertRedirect(route('admin.wilayah.import'))
            ->assertSessionHas('success', 'Import selesai: 2 kecamatan, 2 desa, 3 RT/TPS baru ditambahkan.');

        expect(Rt::whereHas('desa', fn ($q) => $q->where('nama', 'Contoh Desa A'))->count())->toBe(2);

        // Import ulang file yang sama tidak menambah data.
        $file2 = UploadedFile::fake()->createWithContent('wilayah.xlsx', Excel::raw(new WilayahTemplateExport, ExcelType::XLSX));
        $this->post(route('admin.wilayah.import.store'), ['file' => $file2])
            ->assertSessionHas('success', 'Import selesai: 0 kecamatan, 0 desa, 0 RT/TPS baru ditambahkan.');
    });
});
