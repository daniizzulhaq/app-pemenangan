<?php

use App\Enums\Role;
use App\Models\Anggota;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->w = wilayah();
    $this->admin = akun(Role::Admin);
});

it('Admin bisa menghapus semua jenis akun koordinator dan anggota', function (Role $role) {
    $target = akun($role, $this->w['rtA1_1']);
    DB::table('sessions')->insert([
        'id' => 'sesi-akun-dihapus', 'user_id' => $target->id,
        'payload' => '', 'last_activity' => time(),
    ]);

    $this->actingAs($this->admin)->delete(route('akun.destroy', $target))
        ->assertRedirect(route('akun.index'))->assertSessionHas('success');

    $this->assertSoftDeleted($target);
    expect(User::find($target->id))->toBeNull();
    $deleted = User::withTrashed()->findOrFail($target->id);
    expect($deleted->is_active)->toBeFalse()->and($deleted->remember_token)->toBeNull();
    $this->assertDatabaseMissing('sessions', ['user_id' => $target->id]);
    $this->assertDatabaseHas('activity_logs', [
        'user_id' => $this->admin->id, 'action' => 'delete',
        'subject_type' => User::class, 'subject_id' => $target->id,
    ]);
    $this->get(route('akun.index', ['role' => $role->value]))->assertOk()->assertDontSee($target->username);
    $this->get(route('akun.show', $target))->assertNotFound();
    $this->patch(route('akun.status', $target))->assertNotFound();

    Auth::logout();
    $this->post(route('login'), ['username' => $target->username, 'password' => 'password'])
        ->assertSessionHasErrors('username');
    $this->assertGuest();
})->with([...Role::koordinator(), Role::Anggota]);

it('selain Admin tidak bisa menghapus akun meskipun bawahannya sendiri', function (Role $role) {
    $actor = akun($role, $this->w['rtA1_1']);
    $target = akun(Role::Anggota, $this->w['rtA1_1'], ['parent_id' => $actor->id]);

    $this->actingAs($actor)->delete(route('akun.destroy', $target))->assertForbidden();
    $this->assertNotSoftDeleted($target);
})->with([Role::Korkab, Role::Korcam, Role::Kordes, Role::Korte, Role::Anggota]);

it('Admin tidak bisa menghapus dirinya sendiri atau Admin lain', function () {
    $otherAdmin = akun(Role::Admin);
    $this->actingAs($this->admin)->delete(route('akun.destroy', $this->admin))->assertForbidden();
    $this->delete(route('akun.destroy', $otherAdmin))->assertForbidden();
    $this->assertNotSoftDeleted($this->admin);
    $this->assertNotSoftDeleted($otherAdmin);
});

it('tombol hapus muncul hanya untuk Admin di daftar dan detail akun', function () {
    $kordes = akun(Role::Kordes, $this->w['desaA1']);
    $korte = akun(Role::Korte, $this->w['rtA1_1']);
    foreach (['akun.index', 'akun.show'] as $routeName) {
        $url = route($routeName, $routeName === 'akun.show' ? $korte : []);
        $this->actingAs($this->admin)->get($url)->assertOk()->assertSee('Hapus Akun')
            ->assertSee(route('akun.destroy', $korte), false);
        $this->actingAs($kordes)->get($url)->assertOk()->assertDontSee('Hapus Akun');
    }
});

it('hapus koordinator mempertahankan anggota, akun bawahan, dan riwayat penginput', function () {
    $korte = akun(Role::Korte, $this->w['rtA1_1']);
    $memberUser = akun(Role::Anggota, $this->w['rtA1_1'], ['parent_id' => $korte->id]);
    $anggota = Anggota::factory()->inRt($this->w['rtA1_1'])->inputBy($korte)->create(['user_id' => $memberUser->id]);

    $this->actingAs($this->admin)->delete(route('akun.destroy', $korte))->assertRedirect(route('akun.index'));
    $this->assertNotSoftDeleted($anggota);
    $this->assertNotSoftDeleted($anggota->user);
    expect($anggota->fresh()->inputBy->name)->toBe($korte->name)
        ->and($anggota->user->fresh()->parent->name)->toBe($korte->name);
    $this->get(route('anggota.show', $anggota))->assertOk()->assertSee($korte->name);
    $dashboard = $this->get(route('dashboard', ['rt_id' => $this->w['rtA1_1']->id]))->assertOk();
    expect($dashboard->viewData('rekap')['rows']->firstWhere('id', $korte->id)['total'])->toBe(1);
    $this->delete(route('admin.wilayah.rt.destroy', $this->w['rtA1_1']))->assertSessionHas('error');
    $this->actingAs($memberUser)->get(route('profil'))->assertOk()
        ->assertSee('Belum ada koordinator')->assertDontSee($korte->name);
});

it('hapus akun anggota mempertahankan data anggota dan data itu tetap bisa diubah', function () {
    $memberUser = akun(Role::Anggota, $this->w['rtA1_1']);
    $anggota = Anggota::factory()->inRt($this->w['rtA1_1'])->inputBy($this->admin)->create(['user_id' => $memberUser->id]);
    $this->actingAs($this->admin)->delete(route('akun.destroy', $anggota->user))->assertRedirect(route('akun.index'));
    $this->assertNotSoftDeleted($anggota);
    $this->get(route('anggota.show', $anggota))->assertOk();
    $this->put(route('anggota.update', $anggota), [
        'nik' => $anggota->nik, 'nama' => 'Nama Diperbarui', 'alamat' => $anggota->alamat,
        'rt_id' => $anggota->rt_id,
    ])->assertSessionHasNoErrors()->assertRedirect(route('anggota.show', $anggota));
    expect($anggota->fresh()->nama)->toBe('Nama Diperbarui');
});

it('wilayah dengan akun yang sudah dihapus tetap mendapat pesan validasi saat dihapus', function () {
    $korte = akun(Role::Korte, $this->w['rtA1_1']);
    $this->actingAs($this->admin)->delete(route('akun.destroy', $korte))->assertRedirect(route('akun.index'));
    $this->delete(route('admin.wilayah.rt.destroy', $this->w['rtA1_1']))->assertSessionHas('error');
    $this->assertDatabaseHas('rts', ['id' => $this->w['rtA1_1']->id]);
});
