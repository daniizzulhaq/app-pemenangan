<?php

use App\Enums\Role;
use App\Exports\AnggotaExport;
use App\Models\Anggota;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->w = wilayah();
    $this->kordes = akun(Role::Kordes, $this->w['desaA1']);
    $this->data = [
        'nik' => '3327010101900001',
        'nama' => 'Anggota TPS',
        'alamat' => 'Jl. Melati',
        'rt_id' => $this->w['rtA1_1']->id,
    ];
});

it('menyimpan dan menampilkan TPS terpisah dari RT RW dengan nol depan', function () {
    $this->actingAs($this->kordes)->get(route('anggota.create'))->assertOk()
        ->assertSee('name="no_tps"', false);

    $this->post(route('anggota.store'), $this->data + ['no_rt' => '001', 'no_rw' => '002', 'no_tps' => '003'])
        ->assertSessionHasNoErrors()->assertRedirect(route('kredensial'));

    $anggota = Anggota::sole();
    expect($anggota->no_tps)->toBe('003')
        ->and($anggota->no_rt)->toBe('001')->and($anggota->no_rw)->toBe('002')
        ->and($anggota->rt_id)->toBe($this->w['rtA1_1']->id);
    $this->get(route('anggota.edit', $anggota))->assertOk()->assertSee('value="003"', false);
    $this->get(route('anggota.show', $anggota))->assertOk()->assertSee('003');
    $this->get(route('anggota.index'))->assertOk()->assertSee('TPS: 003');

    $raw = Excel::raw(new AnggotaExport(akun(Role::Admin)), ExcelType::CSV);
    expect($raw)->toContain('"RT","RW","TPS"')->toContain('"001","002","003"');

    $anggota->user->update(['must_change_password' => false]);
    $this->actingAs($anggota->user)->get(route('profil'))->assertOk()->assertSee('003');
});

it('TPS opsional dan bisa ditambah diubah dipertahankan atau dikosongkan', function () {
    $this->actingAs($this->kordes)->post(route('anggota.store'), $this->data)->assertSessionHasNoErrors();
    $anggota = Anggota::sole();
    expect($anggota->no_tps)->toBeNull();

    foreach (['003', '004'] as $nomor) {
        $this->put(route('anggota.update', $anggota), $this->data + ['no_tps' => $nomor])->assertSessionHasNoErrors();
        expect($anggota->fresh()->no_tps)->toBe($nomor);
    }

    $this->put(route('anggota.update', $anggota), $this->data)->assertSessionHasNoErrors();
    expect($anggota->fresh()->no_tps)->toBe('004');

    $this->put(route('anggota.update', $anggota), $this->data + ['no_tps' => ''])->assertSessionHasNoErrors();
    expect($anggota->fresh()->no_tps)->toBeNull();
});

it('menolak nomor TPS yang tidak valid pada simpan daftar dan export', function ($nomor) {
    $this->actingAs(akun(Role::Admin))
        ->post(route('anggota.store'), $this->data + ['no_tps' => $nomor])
        ->assertSessionHasErrors('no_tps');
    expect(Anggota::count())->toBe(0);

    $this->get(route('anggota.index', ['no_tps' => $nomor]))->assertSessionHasErrors('no_tps');
    $this->get(route('anggota.export', ['no_tps' => $nomor]))->assertSessionHasErrors('no_tps');
})->with(['abc', '1234', '-1', '1.5', [['003']]]);

it('filter TPS menggabungkan wilayah serta kata kunci dan diterapkan pada export', function () {
    Excel::fake();
    $target = Anggota::factory()->inRt($this->w['rtA1_1'])->inputBy($this->kordes)->create(['no_tps' => '003']);
    Anggota::factory()->inRt($this->w['rtA1_1'])->inputBy($this->kordes)->create(['no_tps' => '004']);
    Anggota::factory()->inRt($this->w['rtA1_2'])->inputBy($this->kordes)->create(['no_tps' => '003']);
    Anggota::factory()->inRt($this->w['rtB1_1'])->create(['no_tps' => '099']);
    $filters = [
        'q' => 'Desa A1',
        'kecamatan_id' => $this->w['kecA']->id,
        'desa_id' => $this->w['desaA1']->id,
        'rt_id' => $this->w['rtA1_1']->id,
        'no_tps' => '003',
    ];
    $this->kordes->givePermissionTo('export anggota');
    $response = $this->actingAs($this->kordes)->get(route('anggota.index', $filters))->assertOk()
        ->assertSee('name="no_tps"', false)->assertSee('value="003" selected', false);
    expect($response->viewData('anggotas')->modelKeys())->toBe([$target->id])
        ->and($response->viewData('tpsOptions')->all())->toBe(['003', '004']);

    $this->get(route('anggota.export', $filters))->assertOk();
    Excel::assertDownloaded('anggota-'.now()->format('Ymd-His').'.xlsx',
        fn (AnggotaExport $export) => $export->query()->pluck('anggotas.id')->all() === [$target->id]);

    $response = $this->get(route('anggota.index', ['no_tps' => '099']))->assertOk();
    expect($response->viewData('anggotas')->total())->toBe(0)
        ->and((new AnggotaExport($this->kordes, ['no_tps' => '099']))->query()->count())->toBe(0);
});

it('mempertahankan filter TPS pada pagination serta menangani TPS nol dan reset', function () {
    Excel::fake();
    $admin = akun(Role::Admin);
    Anggota::factory()->count(21)->inRt($this->w['rtA1_1'])->create(['no_tps' => '0']);
    Anggota::factory()->inRt($this->w['rtA1_1'])->create(['no_tps' => '001']);
    $response = $this->actingAs($admin)->get(route('anggota.index', ['no_tps' => '0']))->assertOk();
    expect($response->viewData('anggotas')->total())->toBe(21);
    parse_str(parse_url($response->viewData('anggotas')->nextPageUrl(), PHP_URL_QUERY), $nextPage);
    expect($nextPage)->toMatchArray(['no_tps' => '0', 'page' => '2']);
    $response = $this->get(route('anggota.index', $nextPage))->assertOk();
    expect($response->viewData('anggotas')->count())->toBe(1);

    $this->get(route('anggota.export', ['no_tps' => '0']))->assertOk();
    Excel::assertDownloaded('anggota-'.now()->format('Ymd-His').'.xlsx',
        fn (AnggotaExport $export) => $export->query()->count() === 21);
    $response = $this->get(route('anggota.index'))->assertOk();
    expect($response->viewData('anggotas')->total())->toBe(22);
});

it('migrasi menambah TPS tanpa mengubah data wilayah yang sudah ada', function () {
    $migration = require database_path('migrations/2026_12_26_010000_add_no_tps_to_anggotas_table.php');
    $migration->down();
    expect(Schema::hasColumn('anggotas', 'no_tps'))->toBeFalse();
    $this->w['rtA1_1']->update(['nama' => 'RT 01 / RW 02 - TPS 03']);
    $anggota = Anggota::factory()->inRt($this->w['rtA1_1'])->create(['no_rt' => '001', 'no_rw' => '002']);
    $before = $anggota->getAttributes();

    $migration->up();
    expect($anggota->fresh()->getAttributes())->toMatchArray($before)
        ->and($anggota->fresh()->no_tps)->toBeNull()
        ->and($anggota->fresh()->rt->nama)->toBe('RT 01 / RW 02 - TPS 03');
});
