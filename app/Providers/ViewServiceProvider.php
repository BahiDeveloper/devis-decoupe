<?php

namespace App\Providers;

use App\View\Composers\MenuComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class ViewServiceProvider extends ServiceProvider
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
        // Enregistrer le MenuComposer pour les vues qui contiennent la sidebar
        View::composer([
            'layouts.app',           // Layout principal
            'components.sidebar',    // Composant sidebar
            'partials.sidebar',      // Ou selon votre structure
            // Ajoutez d'autres vues selon vos besoins
        ], MenuComposer::class);
    }
}