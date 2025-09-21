<?php

namespace App\View\Composers;

use App\Services\MenuService;
use Illuminate\View\View;

class MenuComposer
{
    protected $menuService;

    /**
     * Créer un nouveau composer de menu.
     */
    public function __construct(MenuService $menuService)
    {
        $this->menuService = $menuService;
    }

    /**
     * Lier les données à la vue.
     */
    public function compose(View $view)
    {
        // Injecter le menu dans toutes les vues qui en ont besoin
        $view->with([
            'menuItems' => $this->menuService->getMenu(),
            'menuBadges' => $this->menuService->getBadges()
        ]);
    }
}