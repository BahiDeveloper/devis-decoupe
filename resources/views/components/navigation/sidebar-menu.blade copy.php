{{-- 
    Composant: Navigation Sidebar Menu
    Fichier: resources/views/components/navigation/sidebar-menu.blade.php
    
    Description: Menu de navigation principal avec animations, icônes et badges
    Fonctionnalités:
    - Navigation hiérarchique avec sous-menus
    - Animation d'ouverture/fermeture
    - Badges pour les notifications
    - État actif intelligent
    - Mode collapsed responsive
--}}

@php
    // Définition des éléments de menu avec permissions et badges
    $menuItems = [
        [
            'label' => 'Dashboard',
            'icon' => 'home',
            'route' => 'dashboard',
            'badge' => null,
            'permission' => null,
            'description' => 'Vue d\'ensemble et statistiques'
        ],
        [
            'label' => 'Devis',
            'icon' => 'document-text',
            'route' => null,
            'badge' => \App\Models\Quote::whereIn('status', ['provisoire', 'en_attente_dxf'])->count(),
            'permission' => 'quotes.view',
            'description' => 'Gestion des devis de découpe',
            'children' => [
                [
                    'label' => 'Tous les devis',
                    'route' => 'quotes.index',
                    'icon' => 'view-list',
                    'permission' => 'quotes.view'
                ],
                [
                    'label' => 'Créer un devis',
                    'route' => 'quotes.create',
                    'icon' => 'plus',
                    'permission' => 'quotes.create'
                ],
                [
                    'label' => 'Brouillons',
                    'route' => ['quotes.by-status', 'brouillon'],
                    'icon' => 'pencil',
                    'badge' => \App\Models\Quote::byStatus('brouillon')->count()
                ],
                [
                    'label' => 'En attente',
                    'route' => ['quotes.by-status', 'provisoire'],
                    'icon' => 'clock',
                    'badge' => \App\Models\Quote::byStatus('provisoire')->count()
                ],
                [
                    'label' => 'Acceptés',
                    'route' => ['quotes.by-status', 'accepte'],
                    'icon' => 'check-circle',
                    'badge' => \App\Models\Quote::byStatus('accepte')->count()
                ]
            ]
        ],
        [
            'label' => 'Clients',
            'icon' => 'users',
            'route' => null,
            'badge' => \App\Models\Client::where('created_at', '>=', now()->subDays(7))->count(),
            'permission' => 'clients.view',
            'description' => 'Gestion du portefeuille clients',
            'children' => [
                [
                    'label' => 'Tous les clients',
                    'route' => 'clients.index',
                    'icon' => 'view-list',
                    'permission' => 'clients.view'
                ],
                [
                    'label' => 'Ajouter client',
                    'route' => 'clients.create',
                    'icon' => 'user-add',
                    'permission' => 'clients.create'
                ],
                [
                    'label' => 'Clients actifs',
                    'route' => ['clients.index', ['active' => 'true']],
                    'icon' => 'check',
                ]
            ]
        ],
        [
            'label' => 'Tarification',
            'icon' => 'currency-dollar',
            'route' => null,
            'permission' => 'pricing.view',
            'description' => 'Gestion des prix et forfaits',
            'children' => [
                [
                    'label' => 'Matériaux',
                    'route' => 'materials.index',
                    'icon' => 'cube',
                    'permission' => 'materials.view'
                ],
                [
                    'label' => 'Prix feuilles',
                    'route' => 'sheet-prices.index',
                    'icon' => 'collection',
                    'permission' => 'pricing.view'
                ],
                [
                    'label' => 'Forfaits découpe',
                    'route' => 'cutting-fees.index',
                    'icon' => 'scissors',
                    'permission' => 'pricing.view'
                ],
                [
                    'label' => 'Frais préparation',
                    'route' => 'preparation-fees.index',
                    'icon' => 'cog',
                    'permission' => 'pricing.view'
                ]
            ]
        ],
        [
            'label' => 'Fichiers DXF',
            'icon' => 'document-download',
            'route' => 'dxf-files.index',
            'badge' => \App\Models\DxfFile::where('status', 'processing')->count(),
            'permission' => 'dxf.view',
            'description' => 'Gestion des fichiers de découpe'
        ],
        [
            'label' => 'Rapports',
            'icon' => 'chart-bar',
            'route' => null,
            'permission' => 'reports.view',
            'description' => 'Analytics et rapports business',
            'children' => [
                [
                    'label' => 'Vue d\'ensemble',
                    'route' => 'reports.index',
                    'icon' => 'presentation-chart-line'
                ],
                [
                    'label' => 'Rapports devis',
                    'route' => 'reports.quotes',
                    'icon' => 'document-report'
                ],
                [
                    'label' => 'Analyse clients',
                    'route' => 'reports.clients',
                    'icon' => 'user-group'
                ],
                [
                    'label' => 'Financier',
                    'route' => 'reports.financial',
                    'icon' => 'cash'
                ]
            ]
        ],
        [
            'label' => 'Recherche',
            'icon' => 'search',
            'route' => 'search.global',
            'permission' => null,
            'description' => 'Recherche globale dans le système'
        ],
        [
            'label' => 'Paramètres',
            'icon' => 'cog',
            'route' => null,
            'permission' => 'settings.view',
            'description' => 'Configuration du système',
            'children' => [
                [
                    'label' => 'Paramètres système',
                    'route' => 'system-settings.index',
                    'icon' => 'adjustments',
                    'permission' => 'settings.manage'
                ],
                [
                    'label' => 'Journal d\'activité',
                    'route' => 'activity-log',
                    'icon' => 'clipboard-list',
                    'permission' => 'audit.view'
                ]
            ]
        ]
    ];
@endphp

{{-- Navigation principale --}}
<div x-data="sidebarMenu()" class="space-y-1">
    {{-- {{dd($menuItems)}} --}}
    @foreach($menuItems as $item)
        {{-- Vérification des permissions --}}
        
        @if(!$item['permission'] || auth()->user()->can($item['permission']))
           
            {{-- Menu avec sous-éléments --}}
            @if(isset($item['children']) && count($item['children']) > 0)
                <div x-data="{ 
                    open: @js(request()->routeIs($item['route'] ?? '') || collect($item['children'])->pluck('route')->contains(function($route) {
                        return is_array($route) ? request()->routeIs($route[0]) : request()->routeIs($route);
                    }))
                }" class="space-y-1">
                    
                    {{-- Bouton menu parent --}}
                    <button 
                        @click="open = !open"
                        :class="open ? 'bg-blue-50 border-blue-200 text-blue-700 dark:bg-blue-900/20 dark:border-blue-800 dark:text-blue-300' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-white'"
                        class="group w-full flex items-center justify-between px-3 py-2 text-sm font-medium rounded-lg border border-transparent transition-all duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-blue-500">
                        
                        <div class="flex items-center">
                            {{-- Icône --}}
                            <div class="flex-shrink-0 mr-3" :class="$parent.sidebarCollapsed && 'mr-0'">
                                {{-- @include('components.icons.' . $item['icon'], ['class' => 'h-5 w-5']) --}}
                            </div>
                            
                            {{-- Label et description --}}
                            <div x-show="!$parent.sidebarCollapsed" x-transition class="flex-1 text-left">
                                <div class="font-medium">{{ $item['label'] }}</div>
                                @if(isset($item['description']))
                                    <div class="text-xs opacity-75 hidden lg:block">{{ $item['description'] }}</div>
                                @endif
                            </div>
                        </div>
                        
                        {{-- Badge de notification --}}
                        @if(isset($item['badge']) && $item['badge'] > 0)
                            <span x-show="!$parent.sidebarCollapsed" 
                                class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-400 ml-2">
                                {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                            </span>
                        @endif
                        
                        {{-- Flèche d'expansion --}}
                        <svg x-show="!$parent.sidebarCollapsed" 
                             :class="open ? 'rotate-90' : ''"
                             class="ml-2 h-4 w-4 transform transition-transform duration-200" 
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                        </svg>
                    </button>
                    
                    {{-- Sous-menu --}}
                    <div x-show="open && !$parent.sidebarCollapsed" 
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 transform -translate-y-2"
                         x-transition:enter-end="opacity-100 transform translate-y-0"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 transform translate-y-0"
                         x-transition:leave-end="opacity-0 transform -translate-y-2"
                         class="pl-8 space-y-1">
                        
                        @foreach($item['children'] as $child)
                            @if(!isset($child['permission']) || auth()->user()->can($child['permission']))
                                <a href="{{ is_array($child['route']) ? route($child['route'][0], $child['route'][1] ?? []) : route($child['route']) }}"
                                   @class([
                                       'group flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-all duration-200',
                                       'bg-blue-100 border-blue-200 text-blue-700 dark:bg-blue-900/20 dark:text-blue-300' => is_array($child['route']) ? request()->routeIs($child['route'][0]) : request()->routeIs($child['route']),
                                       'text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white' => !(is_array($child['route']) ? request()->routeIs($child['route'][0]) : request()->routeIs($child['route']))
                                   ])>
                                   
                                    {{-- Icône sous-menu --}}
                                    <div class="flex-shrink-0 mr-3">
                                        @if(isset($child['icon']))
                                            {{-- @include('components.icons.' . $child['icon'], ['class' => 'h-4 w-4']) --}}
                                        @else
                                            <div class="h-1.5 w-1.5 bg-current rounded-full"></div>
                                        @endif
                                    </div>
                                    
                                    {{-- Label --}}
                                    <span class="flex-1">{{ $child['label'] }}</span>
                                    
                                    {{-- Badge sous-menu --}}
                                    @if(isset($child['badge']) && $child['badge'] > 0)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300 ml-2">
                                            {{ $child['badge'] > 99 ? '99+' : $child['badge'] }}
                                        </span>
                                    @endif
                                </a>
                            @endif
                        @endforeach
                    </div>
                    
                    {{-- Tooltip pour mode collapsed --}}
                    <div x-show="$parent.sidebarCollapsed && open" 
                         class="fixed left-20 z-50 bg-gray-900 text-white text-sm rounded-lg py-2 px-3 shadow-lg">
                        <div class="font-medium">{{ $item['label'] }}</div>
                        <div class="text-xs opacity-75 mt-1">
                            @foreach($item['children'] as $child)
                                @if(!isset($child['permission']) || auth()->user()->can($child['permission']))
                                    <div class="py-0.5">• {{ $child['label'] }}</div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
                
            {{-- Menu simple sans sous-éléments --}}
            @else
                <a href="{{ route($item['route']) }}"
                   @class([
                       'group flex items-center px-3 py-2 text-sm font-medium rounded-lg border border-transparent transition-all duration-200',
                       'bg-blue-50 border-blue-200 text-blue-700 dark:bg-blue-900/20 dark:border-blue-800 dark:text-blue-300' => request()->routeIs($item['route']),
                       'text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-white' => !request()->routeIs($item['route'])
                   ])>
                   
                    {{-- Icône --}}
                    <div class="flex-shrink-0 mr-3" :class="sidebarCollapsed && 'mr-0'">
                        {{-- @include('components.icons.' . $item['icon'], ['class' => 'h-5 w-5']) --}}
                    </div>
                    
                    {{-- Label et description --}}
                    <div x-show="!sidebarCollapsed" x-transition class="flex-1">
                        <div class="font-medium">{{ $item['label'] }}</div>
                        @if(isset($item['description']))
                            <div class="text-xs opacity-75 hidden lg:block">{{ $item['description'] }}</div>
                        @endif
                    </div>
                    
                    {{-- Badge --}}
                    @if(isset($item['badge']) && $item['badge'] > 0)
                        <span x-show="!sidebarCollapsed" 
                              class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-400 ml-2">
                            {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                        </span>
                    @endif
                </a>
                
                {{-- Tooltip pour mode collapsed --}}
                <div x-show="sidebarCollapsed" 
                     x-data="{ show: false }"
                     @mouseenter="show = true"
                     @mouseleave="show = false"
                     class="relative">
                    <div x-show="show" 
                         x-transition
                         class="absolute left-full top-0 ml-2 z-50 bg-gray-900 text-white text-sm rounded-lg py-2 px-3 shadow-lg whitespace-nowrap">
                        <div class="font-medium">{{ $item['label'] }}</div>
                        @if(isset($item['description']))
                            <div class="text-xs opacity-75 mt-1">{{ $item['description'] }}</div>
                        @endif
                    </div>
                </div>
            @endif
        @endif
    @endforeach
    
    {{-- Séparateur --}}
    <div class="border-t border-gray-200 dark:border-gray-700 my-4"></div>
    
    {{-- Section rapide --}}
    <div class="px-3 py-2" x-show="!sidebarCollapsed" x-transition>
        <h3 class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider">
            Actions rapides
        </h3>
    </div>
    
    {{-- Liens rapides --}}
    <div class="space-y-1">
        <a href="{{ route('quotes.create') }}" 
           class="group flex items-center px-3 py-2 text-sm font-medium text-green-600 hover:bg-green-50 hover:text-green-700 dark:text-green-400 dark:hover:bg-green-900/20 rounded-lg transition-all duration-200">
            <div class="flex-shrink-0 mr-3" :class="sidebarCollapsed && 'mr-0'">
                {{-- @include('components.icons.plus', ['class' => 'h-5 w-5']) --}}
            </div>
            <span x-show="!sidebarCollapsed" x-transition>Nouveau devis</span>
        </a>
        
        <a href="{{ route('clients.create') }}" 
           class="group flex items-center px-3 py-2 text-sm font-medium text-blue-600 hover:bg-blue-50 hover:text-blue-700 dark:text-blue-400 dark:hover:bg-blue-900/20 rounded-lg transition-all duration-200">
            <div class="flex-shrink-0 mr-3" :class="sidebarCollapsed && 'mr-0'">
                {{-- @include('components.icons.user-add', ['class' => 'h-5 w-5']) --}}
            </div>
            <span x-show="!sidebarCollapsed" x-transition>Nouveau client</span>
        </a>
    </div>
</div>

{{-- Script Alpine.js pour la logique du menu --}}
<script>
    function sidebarMenu() {
        return {
            // Logique pour la gestion des menus
            init() {
                // Auto-expansion du menu actif au chargement
                this.expandActiveMenu();
            },
            
            expandActiveMenu() {
                // Trouve et expand le menu contenant la route active
                // Implémentation de la logique d'expansion automatique
            }
        }
    }
</script>