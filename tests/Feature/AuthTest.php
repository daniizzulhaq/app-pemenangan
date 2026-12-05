<?php

use App\Enums\Role;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Hash;

describe('login', function () {
    it('login memakai username dan password', function () {
        $user = akun(Role::Korkab, attributes: ['username' => '081100000001']);

        $this->post(route('login'), ['username' => '081100000001', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        expect($user->fresh()->last_login_at)->not->toBeNull()
            ->and(ActivityLog::where('action', 'login')->where('user_id', $user->id)->exists())->toBeTrue();
    });

    it('menolak password salah', function () {
        akun(Role::Korkab, attributes: ['username' => '081100000001']);

        $this->post(route('login'), ['username' => '081100000001', 'password' => 'salah'])
            ->assertSessionHasErrors(['username' => 'Username atau password salah.']);

        $this->assertGuest();
    });

    it('akun nonaktif tidak bisa login', function () {
        akun(Role::Korkab, attributes: ['username' => '081100000001', 'is_active' => false]);

        $this->post(route('login'), ['username' => '081100000001', 'password' => 'password'])
            ->assertSessionHasErrors(['username' => 'Akun Anda dinonaktifkan. Hubungi koordinator Anda.']);

        $this->assertGuest();
    });

    it('akun yang dinonaktifkan saat sedang login langsung dikeluarkan', function () {
        $user = akun(Role::Korkab);
        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    });

    it('membatasi 5x gagal login per menit per username + IP', function () {
        akun(Role::Korkab, attributes: ['username' => '081100000001']);

        foreach (range(1, 5) as $i) {
            $this->post(route('login'), ['username' => '081100000001', 'password' => 'salah'])
                ->assertSessionHasErrors(['username' => 'Username atau password salah.']);
        }

        // Percobaan ke-6 diblokir walau password benar.
        $this->post(route('login'), ['username' => '081100000001', 'password' => 'password'])
            ->assertSessionHasErrors('username');

        expect(session('errors')->first('username'))->toContain('Terlalu banyak percobaan login');
        $this->assertGuest();

        // Username lain dari IP yang sama tidak ikut terblokir.
        akun(Role::Korkab, attributes: ['username' => '081100000002']);
        $this->post(route('login'), ['username' => '081100000002', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
    });

    it('blokir login dibuka lagi setelah 1 menit', function () {
        akun(Role::Korkab, attributes: ['username' => '081100000001']);

        foreach (range(1, 5) as $i) {
            $this->post(route('login'), ['username' => '081100000001', 'password' => 'salah']);
        }

        $this->travel(61)->seconds();

        $this->post(route('login'), ['username' => '081100000001', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
    });
});

describe('paksa ganti password', function () {
    it('mengarahkan user dengan must_change_password ke halaman ganti password', function () {
        $user = akun(Role::Kordes, attributes: ['must_change_password' => true]);

        foreach (['dashboard', 'anggota.index', 'anggota.create', 'akun.index'] as $route) {
            $this->actingAs($user)->get(route($route))->assertRedirect(route('password.change'));
        }

        $this->actingAs($user)->get(route('password.change'))->assertOk()->assertSee('password sementara');
    });

    it('membuka akses setelah password diganti', function () {
        $user = akun(Role::Kordes, attributes: ['must_change_password' => true]);

        $this->actingAs($user)->put(route('password.change.update'), [
            'current_password' => 'password',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $user->refresh();
        expect($user->must_change_password)->toBeFalse()
            ->and(Hash::check('rahasia123', $user->password))->toBeTrue();

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    });

    it('menolak password lama yang salah atau password baru yang lemah', function () {
        $user = akun(Role::Kordes, attributes: ['must_change_password' => true]);

        $this->actingAs($user)->put(route('password.change.update'), [
            'current_password' => 'keliru',
            'password' => 'abc',
            'password_confirmation' => 'abc',
        ])->assertSessionHasErrors(['current_password', 'password']);

        expect($user->fresh()->must_change_password)->toBeTrue();
    });

    it('tetap bisa logout walau belum ganti password', function () {
        $user = akun(Role::Kordes, attributes: ['must_change_password' => true]);

        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    });
});
