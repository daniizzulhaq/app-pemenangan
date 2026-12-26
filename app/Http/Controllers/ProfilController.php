<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman data diri untuk role anggota.
 */
class ProfilController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $anggota = $user->anggota()
            ->with(['kecamatan:id,nama', 'desa:id,nama', 'rt:id,nama,no_tps', 'inputBy:id,name,no_hp,deleted_at'])
            ->first();

        abort_unless($anggota, 404, 'Data anggota tidak ditemukan.');

        // Korte RT anggota; bila belum ada, tampilkan koordinator yang menginput.
        $korte = $anggota->rt_id ? User::query()
            ->withRole(Role::Korte)
            ->active()
            ->where('rt_id', $anggota->rt_id)
            ->first(['id', 'name', 'no_hp']) : null;
        $korte ??= $anggota->inputBy?->trashed() ? null : $anggota->inputBy;

        $waKorte = $korte?->no_hp
            ? WhatsApp::link($korte->no_hp, "Halo {$korte->name}, saya {$anggota->nama}.")
            : null;

        return view('profil.show', compact('anggota', 'korte', 'waKorte'));
    }
}
