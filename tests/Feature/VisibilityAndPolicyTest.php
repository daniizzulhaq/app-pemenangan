<?php

use App\Enums\Role;
use App\Models\Anggota;
use App\Models\User;

beforeEach(function () {
    $this->w = wilayah();

    $this->korcamA = akun(Role::Korcam, $this->w['kecA']);
    $this->kordesA1 = akun(Role::Kordes, $this->w['desaA1']);
    $this->korte1 = akun(Role::Korte, $this->w['rtA1_1']);
    $this->korte1b = akun(Role::Korte, $this->w['rtA1_1']); // korte lain di RT yang sama
    $this->korteB = akun(Role::Korte, $this->w['rtB1_1']);

    $this->milikKorte1 = Anggota::factory()->inRt($this->w['rtA1_1'])->inputBy($this->korte1)->create(['nama' => 'Anggota Korte Satu']);
    $this->milikKorte1b = Anggota::factory()->inRt($this->w['rtA1_1'])->inputBy($this->korte1b)->create(['nama' => 'Anggota Korte Dua']);
    $this->diDesaA2 = Anggota::factory()->inRt($this->w['rtA2_1'])->inputBy($this->korcamA)->create(['nama' => 'Anggota Desa A2']);
    $this->diKecB = Anggota::factory()->inRt($this->w['rtB1_1'])->inputBy($this->korteB)->create(['nama' => 'Anggota Kecamatan B']);
});

describe('scope visibleTo', function () {
    it('korkab & admin melihat semua anggota', function (Role $role) {
        expect(Anggota::visibleTo(akun($role))->count())->toBe(4);
    })->with([Role::Admin, Role::Korkab]);

    it('korcam tidak bisa melihat data kecamatan lain', function () {
        $ids = Anggota::visibleTo($this->korcamA)->pluck('id');

        expect($ids)->toContain($this->milikKorte1->id, $this->diDesaA2->id)
            ->not->toContain($this->diKecB->id);

        $this->actingAs($this->korcamA)->get(route('anggota.index'))
            ->assertOk()
            ->assertSee('Anggota Desa A2')
            ->assertDontSee('Anggota Kecamatan B');
    });

    it('kordes hanya melihat data desanya', function () {
        expect(Anggota::visibleTo($this->kordesA1)->pluck('id')->sort()->values()->all())
            ->toBe(collect([$this->milikKorte1->id, $this->milikKorte1b->id])->sort()->values()->all());
    });

    it('korte hanya melihat data yang ia input sendiri', function () {
        expect(Anggota::visibleTo($this->korte1)->pluck('id')->all())->toBe([$this->milikKorte1->id]);

        $this->actingAs($this->korte1)->get(route('anggota.index'))
            ->assertSee('Anggota Korte Satu')
            ->assertDontSee('Anggota Korte Dua');
    });

    it('anggota hanya melihat dirinya sendiri', function () {
        $user = akun(Role::Anggota, $this->w['rtA1_1']);
        $this->milikKorte1->update(['user_id' => $user->id]);

        expect(Anggota::visibleTo($user)->pluck('id')->all())->toBe([$this->milikKorte1->id]);
    });

    it('membatasi daftar akun sesuai wilayah', function () {
        $ids = User::visibleTo($this->korcamA)->pluck('id');

        expect($ids)->toContain($this->kordesA1->id, $this->korte1->id)->not->toContain($this->korteB->id);
    });
});

describe('policy edit/hapus anggota', function () {
    it('koordinator tidak bisa edit/hapus anggota di luar wilayahnya', function () {
        $this->actingAs($this->kordesA1);

        $this->get(route('anggota.edit', $this->diDesaA2))->assertForbidden();
        $this->put(route('anggota.update', $this->diDesaA2), ['nik' => $this->diDesaA2->nik, 'nama' => 'X', 'alamat' => 'Y'])->assertForbidden();
        $this->delete(route('anggota.destroy', $this->diDesaA2))->assertForbidden();
        $this->get(route('anggota.show', $this->diKecB))->assertForbidden();

        expect($this->diDesaA2->fresh()->trashed())->toBeFalse();
    });

    it('korcam tidak bisa edit anggota kecamatan lain', function () {
        $this->actingAs($this->korcamA)->get(route('anggota.edit', $this->diKecB))->assertForbidden();
    });

    it('korte tidak bisa edit anggota yang diinput korte lain walau satu RT', function () {
        $this->actingAs($this->korte1)->get(route('anggota.edit', $this->milikKorte1b))->assertForbidden();
    });

    it('penginput dan koordinator di atasnya (wilayah sama) boleh edit', function () {
        foreach ([$this->korte1, $this->kordesA1, $this->korcamA, akun(Role::Korkab)] as $user) {
            $this->actingAs($user)->get(route('anggota.edit', $this->milikKorte1))->assertOk();
        }
    });

    it('kordes mengubah anggota dan akun loginnya ikut tersinkron', function () {
        $user = akun(Role::Anggota, $this->w['rtA1_1'], ['username' => $this->milikKorte1->nik]);
        $this->milikKorte1->update(['user_id' => $user->id]);

        $this->actingAs($this->kordesA1)->put(route('anggota.update', $this->milikKorte1), [
            'nik' => '3315999999990001',
            'nama' => 'Nama Baru',
            'alamat' => 'Alamat Baru',
            'no_hp' => '081299998888',
            'rt_id' => $this->w['rtA1_2']->id,
        ])->assertRedirect(route('anggota.show', $this->milikKorte1));

        expect($this->milikKorte1->fresh())
            ->nama->toBe('Nama Baru')
            ->rt_id->toBe($this->w['rtA1_2']->id)
            ->and($user->fresh())
            ->username->toBe('3315999999990001')
            ->rt_id->toBe($this->w['rtA1_2']->id);
    });

    it('hapus anggota adalah soft delete dan menonaktifkan akunnya', function () {
        $user = akun(Role::Anggota, $this->w['rtA1_1']);
        $this->milikKorte1->update(['user_id' => $user->id]);

        $this->actingAs($this->korte1)->delete(route('anggota.destroy', $this->milikKorte1))
            ->assertRedirect(route('anggota.index'));

        $this->assertSoftDeleted($this->milikKorte1);
        expect($user->fresh()->is_active)->toBeFalse();
    });
});

it('mencari anggota berdasarkan nama, NIK, atau no HP', function () {
    $this->milikKorte1->update(['nik' => '3315777766665555', 'no_hp' => '081277776666']);

    foreach (['Korte Satu', '3315777766', '0812777766'] as $q) {
        $this->actingAs($this->kordesA1)->get(route('anggota.index', ['q' => $q]))
            ->assertSee('Anggota Korte Satu')
            ->assertDontSee('Anggota Korte Dua');
    }
});

it('memfilter anggota berdasarkan wilayah', function () {
    $this->actingAs($this->korcamA)->get(route('anggota.index', ['desa_id' => $this->w['desaA2']->id]))
        ->assertSee('Anggota Desa A2')
        ->assertDontSee('Anggota Korte Satu');
});

it('opsi dropdown wilayah dibatasi cakupan user', function () {
    $this->actingAs($this->korcamA)
        ->getJson(route('opsi-wilayah.desa', ['kecamatan_id' => $this->w['kecB']->id]))
        ->assertOk()->assertExactJson([]);

    $this->actingAs($this->kordesA1)
        ->getJson(route('opsi-wilayah.desa', ['kecamatan_id' => $this->w['kecA']->id]))
        ->assertOk()->assertJsonCount(1)->assertJsonPath('0.nama', 'Desa A1');
});
