<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Menampilkan username & password baru SATU KALI (data diambil dari flash session).
 */
class CredentialController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $credentials = $request->session()->get('credentials');

        if (! $credentials) {
            return redirect()->route('dashboard')
                ->with('warning', 'Informasi password hanya ditampilkan satu kali. Gunakan fitur reset password bila lupa.');
        }

        return response()
            ->view('credentials.show', ['c' => $credentials])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
