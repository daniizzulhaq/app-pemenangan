<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $user = $request->authenticate();

        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        $logger->log(ActivityLogger::LOGIN, "{$user->name} login", $user, causer: $user);

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function destroy(Request $request, ActivityLogger $logger): RedirectResponse
    {
        if ($user = $request->user()) {
            $logger->log(ActivityLogger::LOGOUT, "{$user->name} logout", $user);
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
