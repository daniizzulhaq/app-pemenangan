<?php

namespace App\Providers;

use App\Support\Navigation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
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
