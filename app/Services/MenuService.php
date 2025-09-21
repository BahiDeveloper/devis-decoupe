<?php

namespace App\Services;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Cache;

class MenuService
{
    /**
     * Obtenir les éléments du menu en fonction des permissions de l'utilisateur
     * Version hybride optimisée combinant votre logique + optimisations modernes
     *
     * @return array
     */
    public function getMenu()
    {
        $user = auth()->user();
        
        // Cache intelligent par utilisateur (optionnel - peut être désactivé)
        $cacheKey = 'menu_user_' . $user->id . '_' . Route::currentRouteName();
        
        return Cache::remember($cacheKey, 300, function () use ($user) { // 5 min cache
            return $this->buildMenu($user);
        });
    }

    /**
     * Construction du menu - Votre logique originale optimisée
     */
    private function buildMenu($user)
    {
        $menu = [];
        $currentRoute = Route::currentRouteName();
        
        // Menu Title
        $menu[] = [
            'type' => 'title',
            'title' => 'Menu Principal'
        ];
        
        /********* TABLEAU DE BORD ************/
        if ($user->can('voir-tableau-bord')) {
            $menu[] = [
                'type' => 'item',
                'title' => 'Tableau de bord',
                'icon' => 'mdi mdi-view-dashboard',
                'route' => 'dashboard',
                'active' => $currentRoute === 'dashboard',
                'description' => 'Vue d\'ensemble et statistiques'
            ];
        }

        /********* GESTION DES DEVIS ************/
        $devisSubmenu = [];
        
        if ($user->can('voir-devis')) {
            $devisSubmenu[] = [
                'title' => 'Tous les devis',
                'icon' => 'mdi mdi-format-list-bulleted',
                'route' => 'quotes.index',
                'active' => $currentRoute === 'quotes.index'
            ];
        }
        
        if ($user->can('creer-devis')) {
            $devisSubmenu[] = [
                'title' => 'Créer un devis',
                'icon' => 'mdi mdi-plus-circle',
                'route' => 'quotes.create',
                'active' => $currentRoute === 'quotes.create'
            ];
        }
        
        if (!empty($devisSubmenu)) {
            $isDropdownActive = collect($devisSubmenu)->contains('active', true);
            $menu[] = [
                'type' => 'dropdown',
                'title' => 'Gestion des devis',
                'icon' => 'mdi mdi-file-document-multiple',
                'id' => 'sidebarDevis',
                'submenu' => $devisSubmenu,
                'active' => $isDropdownActive,
                'description' => 'Gestion des devis de découpe'
            ];
        }

        /********* GESTION CLIENTS ************/
        $clientsSubmenu = [];
        
        if ($user->can('voir-clients')) {
            $clientsSubmenu[] = [
                'title' => 'Tous les clients',
                'icon' => 'mdi mdi-account-group',
                'route' => 'clients.index',
                'active' => $currentRoute === 'clients.index'
            ];
        }
        
        // if ($user->can('creer-clients')) {
        //     $clientsSubmenu[] = [
        //         'title' => 'Ajouter client',
        //         'icon' => 'mdi mdi-account-plus',
        //         'route' => 'clients.create',
        //         'active' => $currentRoute === 'clients.create'
        //     ];
        // }
        
        if (!empty($clientsSubmenu)) {
            $isDropdownActive = collect($clientsSubmenu)->contains('active', true);
            $menu[] = [
                'type' => 'dropdown',
                'title' => 'Gestion clients',
                'icon' => 'mdi mdi-account-multiple',
                'id' => 'sidebarClients',
                'submenu' => $clientsSubmenu,
                'active' => $isDropdownActive,
                'description' => 'Gestion du portefeuille clients'
            ];
        }

        /********* TARIFICATION ************/
        $tarificationSubmenu = [];
        
        if ($user->can('voir-materiaux')) {
            $tarificationSubmenu[] = [
                'title' => 'Matériaux',
                'icon' => 'mdi mdi-cube-outline',
                'route' => 'materials.index',
                'active' => $currentRoute === 'materials.index'
            ];
        }

        if ($user->can('voir-materiaux')) {
            $tarificationSubmenu[] = [
                'title' => 'Feuille & Forfait Découpe',
                'icon' => 'mdi mdi-cube-outline',
                'route' => 'materials.wizard.index',
                'active' => $currentRoute === 'materials.wizard.index'
            ];
        }
    
        if ($user->can('voir-prix-feuilles')) {
            $tarificationSubmenu[] = [
                'title' => 'Tailles feuilles',
                'icon' => 'mdi mdi-file-table',
                'route' => 'sheet-sizes.index',
                'active' => $currentRoute === 'sheet-sizes.index'
            ];
        }

        
        if ($user->can('voir-prix-feuilles')) {
            $tarificationSubmenu[] = [
                'title' => 'Prix feuilles',
                'icon' => 'mdi mdi-file-table',
                'route' => 'sheet-prices.index',
                'active' => $currentRoute === 'sheet-prices.index'
            ];
        }
        
        if ($user->can('voir-forfaits-decoupe')) {
            $tarificationSubmenu[] = [
                'title' => 'Forfaits découpe',
                'icon' => 'mdi mdi-content-cut',
                'route' => 'cutting-fees.index',
                'active' => $currentRoute === 'cutting-fees.index'
            ];
        }
        
        if ($user->can('voir-frais-preparation')) {
            $tarificationSubmenu[] = [
                'title' => 'Frais préparation',
                'icon' => 'mdi mdi-cogs',
                'route' => 'preparation-fees.index',
                'active' => $currentRoute === 'preparation-fees.index'
            ];
        }
        
        if (!empty($tarificationSubmenu)) {
            $isDropdownActive = collect($tarificationSubmenu)->contains('active', true);
            $menu[] = [
                'type' => 'dropdown',
                'title' => 'Tarification',
                'icon' => 'mdi mdi-currency-eur',
                'id' => 'sidebarTarification',
                'submenu' => $tarificationSubmenu,
                'active' => $isDropdownActive,
                'description' => 'Gestion des prix et forfaits'
            ];
        }

        /********* FICHIERS DXF ************/
        // if ($user->can('voir-fichiers-dxf')) {
        //     $menu[] = [
        //         'type' => 'item',
        //         'title' => 'Fichiers DXF',
        //         'icon' => 'mdi mdi-file-cad-box',
        //         'route' => 'dxf-files.index',
        //         'active' => $currentRoute === 'dxf-files.index',
        //         'description' => 'Gestion des fichiers de découpe'
        //     ];
        // }

        /********* AUTORISATIONS ************/
        $autorisationsSubmenu = [];
        
        if ($user->can('voir-roles')) {
            $autorisationsSubmenu[] = [
                'title' => 'Rôles',
                'icon' => 'mdi mdi-account-key',
                'route' => 'roles.index',
                'active' => $currentRoute === 'roles.index'
            ];
        }
        
        if ($user->can('voir-permissions')) {
            $autorisationsSubmenu[] = [
                'title' => 'Permissions',
                'icon' => 'mdi mdi-shield-key',
                'route' => 'permissions.index',
                'active' => $currentRoute === 'permissions.index'
            ];
        }
        
        if ($user->can('voir-utilisateurs')) {
            $autorisationsSubmenu[] = [
                'title' => 'Utilisateurs',
                'icon' => 'mdi mdi-account-group',
                'route' => 'users.index',
                'active' => $currentRoute === 'users.index'
            ];
        }
        
        if ($user->can('gerer-permissions')) {
            $autorisationsSubmenu[] = [
                'title' => 'Gestion Permissions',
                'icon' => 'mdi mdi-account-cog',
                'route' => 'manage-permissions.index',
                'active' => $currentRoute === 'manage-permissions.index'
            ];
        }
        
        if (!empty($autorisationsSubmenu)) {
            $isDropdownActive = collect($autorisationsSubmenu)->contains('active', true);
            $menu[] = [
                'type' => 'dropdown',
                'title' => 'Autorisations',
                'icon' => 'mdi mdi-shield-account',
                'id' => 'sidebarAutorisations',
                'submenu' => $autorisationsSubmenu,
                'active' => $isDropdownActive,
                'description' => 'Gestion des rôles et permissions'
            ];
        }

        /********* RAPPORTS ************/
        $rapportsSubmenu = [];
        
        if ($user->can('voir-rapports')) {
            $rapportsSubmenu[] = [
                'title' => 'Vue d\'ensemble',
                'icon' => 'mdi mdi-chart-line',
                'route' => 'reports.index',
                'active' => $currentRoute === 'reports.index'
            ];
        }
        
        if ($user->can('rapports-devis')) {
            $rapportsSubmenu[] = [
                'title' => 'Rapports devis',
                'icon' => 'mdi mdi-file-chart',
                'route' => 'reports.quotes',
                'active' => $currentRoute === 'reports.quotes'
            ];
        }
        
        if ($user->can('rapports-clients')) {
            $rapportsSubmenu[] = [
                'title' => 'Analyse clients',
                'icon' => 'mdi mdi-account-analytics',
                'route' => 'reports.clients',
                'active' => $currentRoute === 'reports.clients'
            ];
        }
        
        if ($user->can('rapports-financiers')) {
            $rapportsSubmenu[] = [
                'title' => 'Financier',
                'icon' => 'mdi mdi-cash-multiple',
                'route' => 'reports.financial',
                'active' => $currentRoute === 'reports.financial'
            ];
        }
        
        if (!empty($rapportsSubmenu)) {
            $isDropdownActive = collect($rapportsSubmenu)->contains('active', true);
            $menu[] = [
                'type' => 'dropdown',
                'title' => 'Rapports & Analytics',
                'icon' => 'mdi mdi-chart-bar',
                'id' => 'sidebarRapports',
                'submenu' => $rapportsSubmenu,
                'active' => $isDropdownActive,
                'description' => 'Analytics et rapports business'
            ];
        }

        /********* PARAMÈTRES SYSTÈME ************/
        $parametresSubmenu = [];
        
        // système plus complet
        // if ($user->can('voir-parametres-systeme')) {
        //     $parametresSubmenu[] = [
        //         'title' => 'Paramètres système',
        //         'icon' => 'mdi mdi-cog',
        //         'route' => 'system-settings.index',
        //         'active' => $currentRoute === 'system-settings.index'
        //     ];
        // }

        // système simple
        if ($user->can('voir-parametres-systeme')) {
            $parametresSubmenu[] = [
                'title' => 'Info ',
                'icon' => 'mdi mdi-cog',
                'route' => 'company-info.edit',
                'active' => $currentRoute === 'company-info.edit'
            ];
        }
        

        if ($user->can('voir-logs-activite')) {
            $parametresSubmenu[] = [
                'title' => 'Journal d\'activité',
                'icon' => 'mdi mdi-clipboard-list',
                'route' => 'activity-logs.index',
                'active' => $currentRoute === 'activity-logs.index'
            ];
        }
        
        if (!empty($parametresSubmenu)) {
            $isDropdownActive = collect($parametresSubmenu)->contains('active', true);
            $menu[] = [
                'type' => 'dropdown',
                'title' => 'Paramètres',
                'icon' => 'mdi mdi-cog-outline',
                'id' => 'sidebarParametres',
                'submenu' => $parametresSubmenu,
                'active' => $isDropdownActive,
                'description' => 'Configuration du système'
            ];
        }

        // Actions rapides (toujours visibles mais conditionnelles)
        $this->addQuickActions($menu, $user, $currentRoute);

        return $menu;
    }

    /**
     * Ajouter les actions rapides au menu
     */
    private function addQuickActions(&$menu, $user, $currentRoute)
    {
        $quickActions = [];

        if ($user->can('creer-devis')) {
            $quickActions[] = [
                'type' => 'quick-action',
                'title' => 'Nouveau devis',
                'icon' => 'mdi mdi-plus-circle',
                'route' => 'quotes.create',
                'active' => $currentRoute === 'quotes.create',
                'color' => 'success'
            ];
        }

        // if ($user->can('creer-clients')) {
        //     $quickActions[] = [
        //         'type' => 'quick-action',
        //         'title' => 'Nouveau client',
        //         'icon' => 'mdi mdi-account-plus',
        //         'route' => 'clients.create',
        //         'active' => $currentRoute === 'clients.create',
        //         'color' => 'primary'
        //     ];
        // }

        if ($user->can('voir-analytics')) {
            $quickActions[] = [
                'type' => 'quick-action',
                'title' => 'Analytics',
                'icon' => 'mdi mdi-chart-line',
                'route' => 'analytics',
                'active' => $currentRoute === 'dashboard.analytics',
                'color' => 'info'
            ];
        }

        if (!empty($quickActions)) {
            // Séparateur
            $menu[] = ['type' => 'separator'];
            
            // Titre section
            $menu[] = [
                'type' => 'title',
                'title' => 'Actions Rapides'
            ];

            // Actions
            foreach ($quickActions as $action) {
                $menu[] = $action;
            }
        }
    }

    /**
     * Obtenir les badges/compteurs pour le menu
     * Peut être étendu pour ajouter des notifications, compteurs, etc.
     */
    public function getBadges()
    {
        $user = auth()->user();
        $badges = [];

        // Exemple : Compteur devis en attente
        if ($user->can('voir-devis')) {
            // $badges['quotes_pending'] = Quote::where('status', 'pending')->count();
        }

        // Exemple : Notifications non lues
        if ($user->can('voir-notifications')) {
            // $badges['notifications'] = $user->unreadNotifications->count();
        }

        return $badges;
    }

    /**
     * Vider le cache du menu pour un utilisateur
     */
    public function clearMenuCache($userId = null)
    {
        $userId = $userId ?? auth()->id();
        
        // Pattern pour supprimer tout le cache menu de cet utilisateur
        $pattern = "menu_user_{$userId}_*";
        
        // Implémentation dépend du driver de cache utilisé
        // Pour Redis/Memcached, vous pourriez utiliser des patterns
        // Pour file cache, c'est plus complexe
        
        Cache::flush(); // Simple mais brutal - à optimiser selon vos besoins
    }
}