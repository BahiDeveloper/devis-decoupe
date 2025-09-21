{{-- 
    ==========================================
    COMPOSANT: NAVIGATION SIDEBAR MENU DYM COMPLET
    ==========================================
    
    Menu basé sur les routes existantes du système DYM
    Organisé selon le cahier des charges et les routes définies
--}}

@php
    // ==========================================
    // DÉFINITION DES ÉLÉMENTS DE MENU AVEC VOS ROUTES EXISTANTES
    // ==========================================
    
    $menuItems = [
        [
            'label' => 'Dashboard',
            'icon' => 'dashboard',
            'route' => 'dashboard',
            'badge' => null,
            'permission' => null,
            'description' => 'Vue d\'ensemble et statistiques',
            'color' => 'blue'
        ],
        [
            'label' => 'Devis',
            'icon' => 'document',
            'route' => null,
            'badge' => 3, // À remplacer par le vrai count
            'permission' => 'quotes.view',
            'description' => 'Gestion des devis de découpe',
            'color' => 'green',
            'children' => [
                [
                    'label' => 'Tous les devis',
                    'route' => 'quotes.index',
                    'icon' => 'list',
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
                    'badge' => 2
                ],
                [
                    'label' => 'En attente',
                    'route' => ['quotes.by-status', 'provisoire'],
                    'icon' => 'clock',
                    'badge' => 1
                ],
                [
                    'label' => 'Acceptés',
                    'route' => ['quotes.by-status', 'accepte'],
                    'icon' => 'check-circle',
                ],
                [
                    'label' => 'Refusés',
                    'route' => ['quotes.by-status', 'refuse'],
                    'icon' => 'x-circle',
                ]
            ]
        ],
        [
            'label' => 'Clients',
            'icon' => 'users',
            'route' => null,
            'badge' => null,
            'permission' => 'clients.view',
            'description' => 'Gestion du portefeuille clients',
            'color' => 'purple',
            'children' => [
                [
                    'label' => 'Tous les clients',
                    'route' => 'clients.index',
                    'icon' => 'list',
                    'permission' => 'clients.view'
                ],
                [
                    'label' => 'Ajouter client',
                    'route' => 'clients.create',
                    'icon' => 'user-plus',
                    'permission' => 'clients.create'
                ],
                [
                    'label' => 'Recherche clients',
                    'route' => 'clients.search',
                    'icon' => 'search',
                ]
            ]
        ],
        [
            'label' => 'Tarification',
            'icon' => 'currency',
            'route' => null,
            'permission' => 'pricing.view',
            'description' => 'Gestion des prix et forfaits',
            'color' => 'amber',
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
            'badge' => null, // À remplacer par le count des fichiers en traitement
            'permission' => 'dxf.view',
            'description' => 'Gestion des fichiers de découpe',
            'color' => 'indigo'
        ],
        [
            'label' => 'Rapports',
            'icon' => 'chart-bar',
            'route' => null,
            'permission' => 'reports.view',
            'description' => 'Analytics et rapports business',
            'color' => 'pink',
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
            'route' => 'search',
            'permission' => null,
            'description' => 'Recherche globale dans le système',
            'color' => 'cyan'
        ],
        [
            'label' => 'Paramètres',
            'icon' => 'cog',
            'route' => null,
            'permission' => 'settings.view',
            'description' => 'Configuration du système',
            'color' => 'gray',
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

{{-- ==========================================
     NAVIGATION PRINCIPALE 
     ========================================== --}}
<div x-data="dymSidebarMenu()" class="space-y-1">
    
    @foreach($menuItems as $item)
        {{-- Vérification des permissions Laravel --}}
        @if(!isset($item['permission']) || !$item['permission'] || (auth()->check() && (auth()->user()->can($item['permission']) || auth()->user()->hasRole('admin'))))
           
            {{-- ==========================================
                 MENU AVEC SOUS-ÉLÉMENTS 
                 ========================================== --}}
            @if(isset($item['children']) && count($item['children']) > 0)
                <div x-data="{ 
                    open: @js(isset($item['route']) && request()->routeIs($item['route']) || 
                              collect($item['children'])->some(function($child) {
                                  if (is_array($child['route'])) {
                                      return request()->routeIs($child['route'][0]);
                                  }
                                  return request()->routeIs($child['route']);
                              }))
                }" class="space-y-1">
                    
                    {{-- Bouton menu parent --}}
                    <button 
                        @click="open = !open"
                        :class="open ? 'dym-nav-item active' : 'dym-nav-item'"
                        class="group w-full">
                        
                        <div class="flex items-center justify-between w-full">
                            <div class="flex items-center">
                                {{-- Icône du menu --}}
                                <div class="dym-nav-icon" :class="$parent.sidebarCollapsed && 'mr-0'">
                                    @include('components.icons.svg-icon', ['name' => $item['icon']])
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
                        </div>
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
                            {{-- Vérification permissions pour sous-menu --}}
                            @if(!isset($child['permission']) || !$child['permission'] || (auth()->check() && (auth()->user()->can($child['permission']) || auth()->user()->hasRole('admin'))))
                                @php
                                    $isActive = false;
                                    if (is_array($child['route'])) {
                                        $isActive = request()->routeIs($child['route'][0]) && 
                                                   (count($child['route']) == 1 || request()->route()->parameter('status') == $child['route'][1]);
                                    } else {
                                        $isActive = request()->routeIs($child['route']);
                                    }
                                @endphp
                                
                                <a href="{{ is_array($child['route']) ? route($child['route'][0], $child['route'][1] ?? []) : route($child['route']) }}"
                                   class="dym-nav-item group {{ $isActive ? 'active' : '' }}">
                                   
                                    {{-- Icône sous-menu --}}
                                    <div class="dym-nav-icon">
                                        @if(isset($child['icon']))
                                            @include('components.icons.svg-icon', ['name' => $child['icon'], 'size' => 'sm'])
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
                    <div x-show="$parent.sidebarCollapsed" 
                         x-data="{ show: false }"
                         @mouseenter="show = true"
                         @mouseleave="show = false"
                         class="relative">
                        <div x-show="show" 
                             x-transition
                             class="absolute left-full top-0 ml-2 z-50 bg-gray-900 text-white text-sm rounded-lg py-2 px-3 shadow-lg min-w-max">
                            <div class="font-medium">{{ $item['label'] }}</div>
                            <div class="text-xs opacity-75 mt-1 space-y-0.5">
                                @foreach($item['children'] as $child)
                                    @if(!isset($child['permission']) || !$child['permission'] || (auth()->check() && (auth()->user()->can($child['permission']) || auth()->user()->hasRole('admin'))))
                                        <div class="py-0.5">• {{ $child['label'] }}</div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
                
            {{-- ==========================================
                 MENU SIMPLE SANS SOUS-ÉLÉMENTS 
                 ========================================== --}}
            @else
                <a href="{{ route($item['route']) }}"
                   class="dym-nav-item {{ request()->routeIs($item['route']) ? 'active' : '' }}">
                   
                    {{-- Icône --}}
                    <div class="dym-nav-icon" :class="sidebarCollapsed && 'mr-0'">
                        @include('components.icons.svg-icon', ['name' => $item['icon']])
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
    
    {{-- ==========================================
         SÉPARATEUR ET ACTIONS RAPIDES 
         ========================================== --}}
    <div class="dym-border border-t my-4"></div>
    
    {{-- Section actions rapides --}}
    <div class="px-3 py-2" x-show="!sidebarCollapsed" x-transition>
        <h3 class="text-xs font-semibold dym-text-muted uppercase tracking-wider">
            Actions rapides
        </h3>
    </div>
    
    {{-- Liens rapides avec couleurs thématiques --}}
    <div class="space-y-1">
        <a href="{{ route('quotes.create') }}" 
           class="group flex items-center px-3 py-2 text-sm font-medium text-green-600 hover:bg-green-50 hover:text-green-700 dark:text-green-400 dark:hover:bg-green-900/20 rounded-lg transition-all duration-200">
            <div class="dym-nav-icon text-green-600" :class="sidebarCollapsed && 'mr-0'">
                @include('components.icons.svg-icon', ['name' => 'plus'])
            </div>
            <span x-show="!sidebarCollapsed" x-transition>Nouveau devis</span>
        </a>
        
        <a href="{{ route('clients.create') }}" 
           class="group flex items-center px-3 py-2 text-sm font-medium text-blue-600 hover:bg-blue-50 hover:text-blue-700 dark:text-blue-400 dark:hover:bg-blue-900/20 rounded-lg transition-all duration-200">
            <div class="dym-nav-icon text-blue-600" :class="sidebarCollapsed && 'mr-0'">
                @include('components.icons.svg-icon', ['name' => 'user-plus'])
            </div>
            <span x-show="!sidebarCollapsed" x-transition>Nouveau client</span>
        </a>
        
        <a href="{{ route('analytics') }}" 
           class="group flex items-center px-3 py-2 text-sm font-medium text-purple-600 hover:bg-purple-50 hover:text-purple-700 dark:text-purple-400 dark:hover:bg-purple-900/20 rounded-lg transition-all duration-200">
            <div class="dym-nav-icon text-purple-600" :class="sidebarCollapsed && 'mr-0'">
                @include('components.icons.svg-icon', ['name' => 'chart-bar'])
            </div>
            <span x-show="!sidebarCollapsed" x-transition>Analytics</span>
        </a>
    </div>
</div>

{{-- Script Alpine.js pour la logique du menu --}}
<script>
    function dymSidebarMenu() {
        return {
            init() {
                console.log('DYM Sidebar Menu: Initialisé avec toutes les routes');
            }
        }
    }
</script>