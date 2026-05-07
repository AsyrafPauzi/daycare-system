<?php

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        /*
         * When `public/hot` exists (after running `npm run dev` once), Laravel would load JS from the
         * Vite dev server (:5173). If that server is not running, scripts never load and the SPA stays
         * on "Loading…". By default we use built assets from public/build unless VITE_USE_DEV_SERVER=true.
         */
        if (! filter_var(env('VITE_USE_DEV_SERVER', false), FILTER_VALIDATE_BOOL)) {
            Vite::useHotFile(storage_path('framework/vite-hot-disabled'));
        }
    }
}
