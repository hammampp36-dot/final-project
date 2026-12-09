<?php

namespace App\Providers;

use App\Models\Land;
use App\Policies\LandPolicy;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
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
        Carbon::setLocale(config('app.locale', 'id'));

        Gate::policy(Land::class, LandPolicy::class);

        if (app()->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
