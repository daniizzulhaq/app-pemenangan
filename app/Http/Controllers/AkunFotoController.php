<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccountPhotoService;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AkunFotoController extends Controller
{
    public function show(Request $request, User $akun): StreamedResponse
    {
        abort_unless($request->user()->is($akun) || $request->user()->can('view', $akun), 403);
        abort_unless($akun->foto_path && Storage::disk('local')->exists($akun->foto_path), 404);

        return Storage::disk('local')->response($akun->foto_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function ktp(Request $request, User $akun): StreamedResponse
    {
        abort_unless($request->user()->is($akun) || $request->user()->can('view', $akun), 403);
        abort_unless($akun->foto_ktp_path && Storage::disk('local')->exists($akun->foto_ktp_path), 404);

        return Storage::disk('local')->response($akun->foto_ktp_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(Request $request, AccountPhotoService $photos, ActivityLogger $logger): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->roleEnum()?->canInputAnggota(), 403);
        $data = $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'foto.required' => 'Pilih foto terlebih dahulu.',
            'foto.image' => 'File harus berupa foto.',
            'foto.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $photos->persist($data['foto'], $user->foto_path, function (?string $path) use ($user, $logger) {
            $user->update(['foto_path' => $path]);
            $logger->log(ActivityLogger::UPDATE, "Memperbarui foto profil {$user->name}", $user);

            return $user;
        });

        return redirect()->route('dashboard')->with('success', 'Foto profil berhasil diperbarui.');
    }
}
