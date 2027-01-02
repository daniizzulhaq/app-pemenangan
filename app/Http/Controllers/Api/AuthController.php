<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\MobileToken;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\MobileData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request, ActivityLogger $logger)
    {
        $request->ensureIsNotRateLimited();
        $user = User::where('username', trim($request->validated('username')))->first();
        if (! $user || ! Hash::check($request->validated('password'), $user->getAuthPassword()) || ! $user->is_active) {
            RateLimiter::hit($request->throttleKey(), LoginRequest::DECAY_SECONDS);
            throw ValidationException::withMessages(['username' => 'Username atau password salah, atau akun dinonaktifkan.']);
        }
        RateLimiter::clear($request->throttleKey());
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        $logger->log(ActivityLogger::LOGIN, $user->name.' login dari mobile', $user, causer: $user);

        return response()->json([...$this->issue($user), 'user' => MobileData::user($user)]);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => MobileData::user($request->user())]);
    }

    public function password(ChangePasswordRequest $request, ActivityLogger $logger)
    {
        $user = $request->user();
        $user->update(['password' => $request->validated('password'), 'must_change_password' => false, 'remember_token' => null]);
        MobileToken::where('user_id', $user->id)->delete();
        $logger->log(ActivityLogger::CHANGE_PASSWORD, $user->name.' mengganti password', $user);

        return response()->json([...$this->issue($user), 'user' => MobileData::user($user)]);
    }

    public function logout(Request $request, ActivityLogger $logger)
    {
        $logger->log(ActivityLogger::LOGOUT, $request->user()->name.' logout dari mobile', $request->user());
        $request->attributes->get('mobile_token')->delete();

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    private function issue(User $user): array
    {
        MobileToken::where('user_id', $user->id)->where('expires_at', '<', now())->delete();
        $plain = Str::random(80);
        $expires = now()->addDays(30);
        MobileToken::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $plain),
            'password_fingerprint' => hash('sha256', $user->getAuthPassword()),
            'expires_at' => $expires,
        ]);

        return ['token' => $plain, 'expires_at' => $expires->toIso8601String()];
    }
}
