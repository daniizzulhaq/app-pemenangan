<?php

namespace App\Http\Controllers;

use App\Actions\Akun\ResetPasswordAction;
use App\Enums\Role;
use App\Models\User;
use App\Support\WhatsApp;
use Illuminate\Http\RedirectResponse;

/**
 * Reset password akun di bawahnya (koordinator maupun anggota).
 */
class AkunPasswordResetController extends Controller
{
    public function __invoke(User $akun, ResetPasswordAction $action): RedirectResponse
    {
        $this->authorize('resetPassword', $akun);

        $password = $action->execute($akun);
        $isAnggota = $akun->hasRoleEnum(Role::Anggota);
        $kembali = $isAnggota && $akun->loadMissing('anggota')->anggota
            ? route('anggota.show', $akun->anggota)
            : route('akun.show', $akun);

        return redirect()->route('kredensial')->with('credentials', [
            'judul' => 'Password berhasil direset',
            'nama' => $akun->name,
            'username' => $akun->username,
            'password' => $password,
            'no_hp' => $akun->no_hp,
            'wa_link' => WhatsApp::link($akun->no_hp, WhatsApp::resetMessage($akun->name, $akun->username, $password)),
            'kembali_url' => $kembali,
            'kembali_label' => 'Kembali',
        ]);
    }
}
