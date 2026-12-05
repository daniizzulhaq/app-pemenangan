<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Paksa user dengan must_change_password = true ke halaman ganti password. */
class EnsurePasswordIsChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password) {
            if ($request->expectsJson()) {
                abort(403, 'Anda harus mengganti password terlebih dahulu.');
            }

            return redirect()->route('password.change')
                ->with('warning', 'Demi keamanan, silakan ganti password Anda terlebih dahulu.');
        }

        return $next($request);
    }
}
