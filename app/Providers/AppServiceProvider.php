<?php

namespace App\Providers;

use App\Models\MobileToken;
use App\Support\Navigation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Auth::viaRequest('mobile-token', function (Request $request) {
            $plain = $request->bearerToken();
            if (! $plain || strlen($plain) > 256) {
                return null;
            }
            $token = MobileToken::with('user.roles')->where('token_hash', hash('sha256', $plain))->first();
            if (! $token || $token->expires_at->isPast() || ! $token->user?->is_active
                || ! hash_equals($token->password_fingerprint, hash('sha256', $token->user->getAuthPassword()))) {
                return null;
            }
            $request->attributes->set('mobile_token', $token);

            return $token->user;
        });

        // Tangkap N+1 query sejak development.
        Model::preventLazyLoading(! $this->app->isProduction());

        // Paksa semua URL memakai https (mis. saat di belakang tunnel/proxy).
        if (config('app.force_https')) {
            URL::forceScheme('https');
        }

        Paginator::defaultView('pagination::tailwind');
        Paginator::defaultSimpleView('pagination::simple-tailwind');

        View::composer('layouts.app', function ($view) {
            $user = auth()->user();

            $view->with('navItems', $user ? Navigation::items($user) : []);
        });
    }
}
