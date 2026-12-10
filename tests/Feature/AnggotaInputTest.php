<?php

use App\Enums\Role;
use App\Exports\AnggotaExport;
use App\Models\Anggota;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->w = wilayah();
    $this->korte = akun(Role::Korte, $this->w['rtA1_1'], ['name' => 'Dewi Korte']);
    $this->kordes = akun(Role::Kordes, $this->w['desaA1']);
});

function dataAnggota(array $override = []): array
{
    return array_merge([
        'nik' => '3315010101900001',
        'nama' => 'Budi Santoso',
        'alamat' => 'Jl. Melati No. 1',
        'no_hp' => '081234567890',
    ], $override);
}

describe('nomor rekening opsional', function () {
    it('boleh menyimpan anggota ketika nomor rekening dikosongkan', function ($rekening) {
        $this->actingAs($this->korte)
            ->post(route('anggota.store'), dataAnggota(['no_rekening' => $rekening]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('kredensial'));

        expect(Anggota::firstOrFail()->no_rekening)->toBeNull();
    })->with([null, '', '   ']);

    it('menjaga nol di depan nomor rekening dan dapat mengubah atau mengosongkannya', function () {
        $this->actingAs($this->korte)
            ->post(route('anggota.store'), dataAnggota(['bank_ewallet' => 'BRI', 'no_rekening' => '001 234-567890']))
            ->assertSessionHasNoErrors();

        $anggota = Anggota::firstOrFail();
        expect($anggota->no_rekening)->toBe('001234567890')->and($anggota->bank_ewallet)->toBe('BRI');
        $this->get(route('anggota.show', $anggota))->assertOk()->assertSee('001234567890')->assertSee('BRI');
        $this->get(route('anggota.edit', $anggota))->assertOk()->assertSee('001234567890');

        $this->put(route('anggota.update', $anggota), dataAnggota(['bank_ewallet' => 'Mandiri', 'no_rekening' => '000987654321']))
            ->assertRedirect(route('anggota.show', $anggota));
        expect($anggota->fresh()->no_rekening)->toBe('000987654321')->and($anggota->fresh()->bank_ewallet)->toBe('Mandiri');

        $this->put(route('anggota.update', $anggota), dataAnggota(['no_rekening' => '']))
            ->assertRedirect(route('anggota.show', $anggota));
        expect($anggota->fresh()->no_rekening)->toBeNull()->and($anggota->fresh()->bank_ewallet)->toBeNull();
    });

    it('mengekspor nomor rekening sebagai teks dengan nol depan tetap utuh', function () {
        Anggota::factory()->inRt($this->w['rtA1_1'])->inputBy($this->korte)
            ->create(['bank_ewallet' => 'DANA', 'no_rekening' => '001234567890']);

        $raw = Excel::raw(new AnggotaExport(akun(Role::Admin)), ExcelType::CSV);
        expect($raw)->toContain('"Bank / E-Wallet"')->toContain('"DANA"')->toContain('"No Rekening"')->toContain('"001234567890"');
    });

    it('menolak nomor rekening berisi huruf, terlalu panjang, atau bukan teks', function ($rekening) {
        $this->actingAs($this->korte)
            ->post(route('anggota.store'), dataAnggota(['bank_ewallet' => 'BRI', 'no_rekening' => $rekening]))
            ->assertSessionHasErrors('no_rekening');

        expect(Anggota::count())->toBe(0);
    })->with([
        'huruf' => ['123abc456'],
        'lebih dari 50 digit' => [str_repeat('1', 51)],
        'array' => [['12345']],
    ]);
});

describe('validasi NIK', function () {
    it('menolak NIK yang bukan 16 digit angka', function (string $nik) {
        $this->actingAs($this->korte)
            ->post(route('anggota.store'), dataAnggota(['nik' => $nik]))
            ->assertSessionHasErrors(['nik' => 'NIK harus 16 digit angka.']);

        expect(Anggota::count())->toBe(0);
    })->with([
        '15 digit' => '331501010190000',
        '17 digit' => '33150101019000011',
        'mengandung huruf' => '33150101019000AB',
    ]);

    it('mewajibkan NIK, nama, dan alamat', function () {
        $this->actingAs($this->korte)
            ->post(route('anggota.store'), ['nik' => '', 'nama' => '', 'alamat' => ''])
            ->assertSessionHasErrors(['nik', 'nama', 'alamat']);
    });

    it('menolak NIK ganda dengan menyebut koordinator penginput dan wilayahnya', function () {
        Anggota::factory()->inRt($this->w['rtA1_1'])->inputBy($this->korte)->create(['nik' => '3315010101900001']);

        $this->actingAs($this->kordes)
            ->post(route('anggota.store'), dataAnggota(['rt_id' => $this->w['rtA1_2']->id]))
            ->assertSessionHasErrors(['nik' => 'NIK sudah terdaftar, diinput oleh Dewi Korte - Desa A1 / RT A1-1']);
    });

    it('tetap menolak NIK yang datanya sudah dihapus (soft delete)', function () {
        Anggota::factory()->inRt($this->w['rtA1_1'])->inputBy($this->korte)->create(['nik' => '3315010101900001'])->delete();

        $this->actingAs($this->korte)
            ->post(route('anggota.store'), dataAnggota())
            ->assertSessionHasErrors('nik');
    });

    it('memvalidasi format nomor HP 08xxxxxxxxxx', function (string $hp) {
        $this->actingAs($this->korte)
            ->post(route('anggota.store'), dataAnggota(['no_hp' => $hp]))
            ->assertSessionHasErrors('no_hp');
    })->with(['628123456789', '0812345', '08123456789012', '0812abc45678']);
});

describe('akun anggota otomatis', function () {
    it('membuat akun role anggota dengan username NIK dan wajib ganti password', function () {
        $response = $this->actingAs($this->korte)->post(route('anggota.store'), dataAnggota());

        $response->assertRedirect(route('kredensial'));

        $anggota = Anggota::firstOrFail();
        $user = User::with('roles')->findOrFail($anggota->user_id);

        expect($user->username)->toBe('3315010101900001')
            ->and($user->roleEnum())->toBe(Role::Anggota)
            ->and($user->must_change_password)->toBeTrue()
            ->and($user->parent_id)->toBe($this->korte->id)
            ->and($anggota->input_by)->toBe($this->korte->id);

        $credentials = session('credentials');
        expect($credentials['password'])->toMatch('/^[a-z0-9]{6}$/')
            ->and(Hash::check($credentials['password'], $user->password))->toBeTrue()
            ->and($credentials['wa_link'])->toStartWith('https://wa.me/6281234567890?text=')
            ->and(urldecode($credentials['wa_link']))->toContain('Username: 3315010101900001');
    });

    it('menampilkan password hanya satu kali', function () {
        $this->actingAs($this->korte)->post(route('anggota.store'), dataAnggota());
        $password = session('credentials')['password'];

        $this->get(route('kredensial'))->assertOk()->assertSee($password)->assertSee('Kirim via WhatsApp');
        $this->get(route('kredensial'))->assertRedirect(route('dashboard'));
    });

    it('wilayah anggota input korte selalu mengikuti RT akunnya', function () {
        $this->actingAs($this->korte)
            ->post(route('anggota.store'), dataAnggota(['rt_id' => $this->w['rtB1_1']->id]))
            ->assertRedirect(route('kredensial'));

        $anggota = Anggota::firstOrFail();
        expect($anggota->rt_id)->toBe($this->w['rtA1_1']->id)
            ->and($anggota->desa_id)->toBe($this->w['desaA1']->id)
            ->and($anggota->kecamatan_id)->toBe($this->w['kecA']->id);
    });

    it('kordes hanya bisa memilih RT di desanya', function () {
        $this->actingAs($this->kordes)
            ->post(route('anggota.store'), dataAnggota(['rt_id' => $this->w['rtA2_1']->id]))
            ->assertSessionHasErrors(['rt_id' => 'RT/TPS yang dipilih di luar wilayah Anda.']);

        $this->actingAs($this->kordes)
            ->post(route('anggota.store'), dataAnggota(['rt_id' => $this->w['rtA1_2']->id]))
            ->assertRedirect(route('kredensial'));

        expect(Anggota::first()->rt_id)->toBe($this->w['rtA1_2']->id);
    });

    it('akun anggota tidak bisa menginput anggota', function () {
        $anggotaUser = akun(Role::Anggota, $this->w['rtA1_1']);

        $this->actingAs($anggotaUser)->post(route('anggota.store'), dataAnggota())->assertForbidden();
    });

    it('mencatat aktivitas tambah anggota', function () {
        $this->actingAs($this->korte)->post(route('anggota.store'), dataAnggota());

        $this->assertDatabaseHas('activity_logs', ['user_id' => $this->korte->id, 'action' => 'create', 'subject_type' => Anggota::class]);
    });
});

it('menyensor NIK di daftar dan menampilkan lengkap di detail', function () {
    $anggota = Anggota::factory()->inRt($this->w['rtA1_1'])->inputBy($this->korte)->create(['nik' => '3315123456780012']);

    expect($anggota->nik_masked)->toBe('3315xxxxxxxx0012');

    $this->actingAs($this->korte)->get(route('anggota.index'))
        ->assertOk()->assertSee('3315xxxxxxxx0012')->assertDontSee('3315123456780012');

    $this->actingAs($this->korte)->get(route('anggota.show', $anggota))
        ->assertOk()->assertSee('3315123456780012');
});

it('mewajibkan bank/e-wallet dan nomornya diisi berpasangan', function () {
    $this->actingAs($this->korte);

    $this->post(route('anggota.store'), dataAnggota(['no_rekening' => '1234567890']))
        ->assertSessionHasErrors(['bank_ewallet' => 'Pilih bank atau e-wallet untuk nomor rekening ini.']);
    $this->post(route('anggota.store'), dataAnggota(['bank_ewallet' => 'OVO']))
        ->assertSessionHasErrors('no_rekening');
    $this->post(route('anggota.store'), dataAnggota(['bank_ewallet' => 'Bank Palsu', 'no_rekening' => '1234567890']))
        ->assertSessionHasErrors('bank_ewallet');

    expect(Anggota::count())->toBe(0);
});

it('menyimpan e-wallet beserta nomornya dan menampilkan pilihannya di form', function () {
    $this->actingAs($this->korte)->get(route('anggota.create'))->assertOk()
        ->assertSee('name="bank_ewallet"', false)->assertSee('E-Wallet')->assertSee('GoPay');

    $this->post(route('anggota.store'), dataAnggota(['bank_ewallet' => 'GoPay', 'no_rekening' => '081234567890']))
        ->assertSessionHasNoErrors();

    expect(Anggota::firstOrFail())->bank_ewallet->toBe('GoPay')->no_rekening->toBe('081234567890');
});
