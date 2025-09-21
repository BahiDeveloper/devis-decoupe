<?php

namespace App\Providers;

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
        // ✅ Configuration timezone pour DYM Manufacture
        config(['app.timezone' => 'Africa/Abidjan']);
        
        // ✅ Configuration locale française
        config(['app.locale' => 'fr']);
        config(['app.fallback_locale' => 'fr']);
    }
}
