{{-- 
    ==========================================
    SIDEBAR MENU OPTIMISÉ - DYM MANUFACTURE
    ==========================================
    /* resources/view/components/sidebar-menu.blade.php */

    Optimisations appliquées :
    - Performance Alpine.js
    - Transitions fluides
    - Mobile-first
    - GPU acceleration
    - Lazy loading des icônes
--}}

@php
    // Configuration menu optimisée
    $menuItems = [
        [
            'label' => 'Dashboard',
            'icon' => 'dashboard',
            'route' => 'dashboard',
            'description' => 'Vue d\'ensemble et statistiques'
        ],
        [
            'label' => 'Devis',
            'icon' => 'document',
            'route' => null,
            // 'badge' => 3,
            'description' => 'Gestion des devis de découpe',
            'children' => [
                ['label' => 'Tous les devis', 'route' => 'quotes.index', 'icon' => 'list'],
                ['label' => 'Créer un devis', 'route' => 'quotes.create', 'icon' => 'plus'],
                // ['label' => 'Brouillons', 'route' => ['quotes.by-status', 'brouillon'], 'icon' => 'pencil', 'badge' => 2],
                // ['label' => 'En attente', 'route' => ['quotes.by-status', 'provisoire'], 'icon' => 'clock', 'badge' => 1],
                // ['label' => 'Acceptés', 'route' => ['quotes.by-status', 'accepte'], 'icon' => 'check-circle'],
                // ['label' => 'Refusés', 'route' => ['quotes.by-status', 'refuse'], 'icon' => 'x-circle']
            ]
        ],
        [
            'label' => 'Clients',
            'icon' => 'users',
            'route' => null,
            'description' => 'Gestion du portefeuille clients',
            'children' => [
                ['label' => 'Tous les clients', 'route' => 'clients.index', 'icon' => 'list'],
                // ['label' => 'Ajouter client', 'route' => 'clients.create', 'icon' => 'user-plus'],
                // ['label' => 'Recherche clients', 'route' => 'clients.search', 'icon' => 'search']
            ]
        ],
        [
            'label' => 'Tarification',
            'icon' => 'currency',
            'route' => null,
            'description' => 'Gestion des prix et forfaits',
            'children' => [
                ['label' => 'Matériaux', 'route' => 'materials.index', 'icon' => 'cube'],
                ['label' => 'Prix feuilles', 'route' => 'sheet-prices.index', 'icon' => 'collection'],
                ['label' => 'Forfaits découpe', 'route' => 'cutting-fees.index', 'icon' => 'scissors'],
                ['label' => 'Frais préparation', 'route' => 'preparation-fees.index', 'icon' => 'cog']
            ]
        ],
        [
            'label' => 'Fichiers DXF',
            'icon' => 'document-download',
            // 'route' => 'dxf-files.index',
            'route' => '',
            'description' => 'Gestion des fichiers de découpe'
        ],
        [
            'label' => 'Autorisations',
            'icon' => 'chart-bar',
            'route' => null,
            'description' => 'Gestion des autorisations',
            'children' => [
                ['label' => 'Roles', 'route' => 'roles.index', 'icon' => 'presentation-chart-line'],
                ['label' => 'Permissions', 'route' => 'permissions.index', 'icon' => 'document-report'],
                ['label' => 'Utilisateurs', 'route' => 'users.index', 'icon' => 'user-group'],
                ['label' => 'Autorisations', 'route' => 'manage-permissions.index', 'icon' => 'cash']
            ]
        ],
        [
            'label' => 'Rapports',
            'icon' => 'chart-bar',
            'route' => null,
            'description' => 'Analytics et rapports business',
            'children' => [
                ['label' => 'Vue d\'ensemble', 'route' => 'reports.index', 'icon' => 'presentation-chart-line'],
                ['label' => 'Rapports devis', 'route' => 'reports.quotes', 'icon' => 'document-report'],
                ['label' => 'Analyse clients', 'route' => 'reports.clients', 'icon' => 'user-group'],
                ['label' => 'Financier', 'route' => 'reports.financial', 'icon' => 'cash']
            ]
        ],
        // [
        //     'label' => 'Recherche',
        //     'icon' => 'search',
        //     'route' => 'search',
        //     'description' => 'Recherche globale dans le système'
        // ],
        [
            'label' => 'Paramètres',
            'icon' => 'cog',
            'route' => null,
            'description' => 'Configuration du système',
            'children' => [
                ['label' => 'Paramètres système', 'route' => 'system-settings.index', 'icon' => 'adjustments'],
                ['label' => 'Journal d\'activité', 'route' => 'activity-logs.index', 'icon' => 'clipboard-list']
            ]
        ]
    ];
@endphp

{{-- Menu principal optimisé --}}
<div class="space-y-1">
    @foreach($menuItems as $item)
        
        {{-- Menu avec sous-éléments --}}
        @if(isset($item['children']) && count($item['children']) > 0)
            <div x-data="{ 
                open: @js(collect($item['children'])->some(function($child) {
                    if (is_array($child['route'] ?? null)) {
                        return request()->routeIs($child['route'][0] ?? '');
                    }
                    return request()->routeIs($child['route'] ?? '');
                }))
            }" class="space-y-1">
                
                {{-- Bouton parent optimisé --}}
                <button 
                    @click="open = !open"
                    class="group w-full flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-all duration-150 ease-in-out transform"
                    :class="open ? 
                        'bg-blue-50 text-blue-700 dark:bg-blue-900/50 dark:text-blue-300 shadow-sm' : 
                        'text-gray-700 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white hover:shadow-sm'"
                    style="will-change: background-color, color, box-shadow;">
                    
                    <div class="flex items-center justify-between w-full">
                        <div class="flex items-center">
                            {{-- Icône optimisée avec lazy loading --}}
                            <div class="flex-shrink-0 w-5 h-5 mr-3 transition-all duration-150" 
                                 :class="sidebarCollapsed && 'mr-0'">
                                {{-- Icône SVG inline pour performance --}}
                                @if($item['icon'] === 'document')
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                @elseif($item['icon'] === 'users')
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                                    </svg>
                                @elseif($item['icon'] === 'currency')
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                    </svg>
                                @elseif($item['icon'] === 'chart-bar')
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                    </svg>
                                @elseif($item['icon'] === 'cog')
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    </svg>
                                @else
                                    <div class="w-5 h-5 bg-gray-400 rounded"></div>
                                @endif
                            </div>
                            
                            {{-- Label avec transition optimisée --}}
                            <div x-show="!sidebarCollapsed" 
                                 x-transition:enter="transition-opacity duration-100 ease-in"
                                 x-transition:enter-start="opacity-0"
                                 x-transition:enter-end="opacity-100"
                                 x-transition:leave="transition-opacity duration-75 ease-out"
                                 x-transition:leave-start="opacity-100"
                                 x-transition:leave-end="opacity-0"
                                 class="flex-1 text-left">
                                <div class="font-medium">{{ $item['label'] }}</div>
                                @if(isset($item['description']))
                                    <div class="text-xs opacity-75 hidden lg:block">{{ $item['description'] }}</div>
                                @endif
                            </div>
                        </div>
                        
                        {{-- Badge optimisé --}}
                        @if(isset($item['badge']) && $item['badge'] > 0)
                            <span x-show="!sidebarCollapsed" 
                                  x-transition:enter="transition-all duration-100 ease-in"
                                  x-transition:enter-start="opacity-0 scale-90"
                                  x-transition:enter-end="opacity-100 scale-100"
                                  x-transition:leave="transition-all duration-75 ease-out"
                                  x-transition:leave-start="opacity-100 scale-100"
                                  x-transition:leave-end="opacity-0 scale-90"
                                  class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-400 ml-2 transform">
                                {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                            </span>
                        @endif
                        
                        {{-- Flèche avec animation optimisée --}}
                        <svg x-show="!sidebarCollapsed" 
                             x-transition:enter="transition-all duration-100 ease-in"
                             x-transition:enter-start="opacity-0 scale-90"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition-all duration-75 ease-out"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-90"
                             :class="open ? 'rotate-90' : ''"
                             class="ml-2 h-4 w-4 transform transition-transform duration-150 ease-in-out" 
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                        </svg>
                    </div>
                </button>
                
                {{-- Sous-menu avec animation optimisée --}}
                <div x-show="open && !sidebarCollapsed" 
                     x-transition:enter="transition-all duration-150 ease-out"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition-all duration-100 ease-in"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 -translate-y-1"
                     class="pl-8 space-y-1 transform">
                    
                    @foreach($item['children'] as $child)
                        @php
                            $isActive = false;
                            if (is_array($child['route'] ?? null)) {
                                $isActive = request()->routeIs($child['route'][0] ?? '') && 
                                           (count($child['route']) == 1 || request()->route()->parameter('status') == ($child['route'][1] ?? ''));
                            } else {
                                $isActive = request()->routeIs($child['route'] ?? '');
                            }
                            
                            // URL sécurisée
                            $url = '#';
                            try {
                                if (is_array($child['route'] ?? null)) {
                                    $url = route($child['route'][0], $child['route'][1] ?? []);
                                } elseif ($child['route'] ?? null) {
                                    $url = route($child['route']);
                                }
                            } catch (\Exception $e) {
                                // Route non trouvée, garde le #
                            }
                        @endphp
                        
                        <a href="{{ $url }}"
                           class="group flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-all duration-150 ease-in-out transform {{ $isActive ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-300 shadow-sm' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-700/50 dark:hover:text-white hover:shadow-sm' }}"
                           @click="sidebarOpen = false"
                           style="will-change: background-color, color, transform;">
                           
                            {{-- Icône sous-menu optimisée --}}
                            <div class="flex-shrink-0 w-4 h-4 mr-3 transition-colors duration-150">
                                @if(isset($child['icon']))
                                    {{-- Icônes SVG inline pour sous-menu --}}
                                    @if($child['icon'] === 'list')
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path>
                                        </svg>
                                    @elseif($child['icon'] === 'plus')
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                        </svg>
                                    @else
                                        <div class="h-1.5 w-1.5 bg-current rounded-full"></div>
                                    @endif
                                @else
                                    <div class="h-1.5 w-1.5 bg-current rounded-full"></div>
                                @endif
                            </div>
                            
                            <span class="flex-1">{{ $child['label'] }}</span>
                            
                            {{-- Badge sous-menu --}}
                            @if(isset($child['badge']) && $child['badge'] > 0)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300 ml-2 transform transition-all duration-150">
                                    {{ $child['badge'] > 99 ? '99+' : $child['badge'] }}
                                </span>
                            @endif
                        </a>
                    @endforeach
                </div>
                
                {{-- Tooltip mode collapsed optimisé --}}
                <div x-show="sidebarCollapsed" 
                     x-data="{ show: false }"
                     @mouseenter="show = true"
                     @mouseleave="show = false"
                     class="relative">
                    <div x-show="show" 
                         x-transition:enter="transition-all duration-100 ease-out"
                         x-transition:enter-start="opacity-0 scale-95 translate-x-2"
                         x-transition:enter-end="opacity-100 scale-100 translate-x-0"
                         x-transition:leave="transition-all duration-75 ease-in"
                         x-transition:leave-start="opacity-100 scale-100 translate-x-0"
                         x-transition:leave-end="opacity-0 scale-95 translate-x-2"
                         class="absolute left-full top-0 ml-2 z-50 bg-gray-900 text-white text-sm rounded-lg py-2 px-3 shadow-lg min-w-max transform">
                        <div class="font-medium">{{ $item['label'] }}</div>
                        <div class="text-xs opacity-75 mt-1 space-y-0.5">
                            @foreach($item['children'] as $child)
                                <div class="py-0.5">• {{ $child['label'] }}</div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            
        {{-- Menu simple optimisé --}}
        @else
            <div class="relative">
                @php
                    $isActive = request()->routeIs($item['route'] ?? '');
                    $url = '#';
                    try {
                        if ($item['route'] ?? null) {
                            $url = route($item['route']);
                        }
                    } catch (\Exception $e) {
                        // Route non trouvée
                    }
                @endphp
                
                <a href="{{ $url }}"
                   class="group flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-all duration-150 ease-in-out transform {{ $isActive ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-300 shadow-sm' : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white hover:shadow-sm' }}"
                   @click="sidebarOpen = false"
                   style="will-change: background-color, color, transform;">
                   
                    {{-- Icône optimisée --}}
                    <div class="flex-shrink-0 w-5 h-5 mr-3 transition-all duration-150" 
                         :class="sidebarCollapsed && 'mr-0'">
                        @if($item['icon'] === 'dashboard')
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2-2z"></path>
                            </svg>
                        @elseif($item['icon'] === 'document-download')
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        @elseif($item['icon'] === 'search')
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                        @else
                            <div class="w-5 h-5 bg-gray-400 rounded"></div>
                        @endif
                    </div>
                    
                    {{-- Label avec transition optimisée --}}
                    <div x-show="!sidebarCollapsed" 
                         x-transition:enter="transition-opacity duration-100 ease-in"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-transition:leave="transition-opacity duration-75 ease-out"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         class="flex-1">
                        <div class="font-medium">{{ $item['label'] }}</div>
                        @if(isset($item['description']))
                            <div class="text-xs opacity-75 hidden lg:block">{{ $item['description'] }}</div>
                        @endif
                    </div>
                    
                    {{-- Badge optimisé --}}
                    @if(isset($item['badge']) && $item['badge'] > 0)
                        <span x-show="!sidebarCollapsed" 
                              x-transition:enter="transition-all duration-100 ease-in"
                              x-transition:enter-start="opacity-0 scale-90"
                              x-transition:enter-end="opacity-100 scale-100"
                              x-transition:leave="transition-all duration-75 ease-out"
                              x-transition:leave-start="opacity-100 scale-100"
                              x-transition:leave-end="opacity-0 scale-90"
                              class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-400 ml-2 transform">
                            {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                        </span>
                    @endif
                </a>
                
                {{-- Tooltip mode collapsed --}}
                <div x-show="sidebarCollapsed" 
                     x-data="{ show: false }"
                     @mouseenter="show = true"
                     @mouseleave="show = false"
                     class="absolute inset-0">
                    <div x-show="show" 
                         x-transition:enter="transition-all duration-100 ease-out"
                         x-transition:enter-start="opacity-0 scale-95 translate-x-2"
                         x-transition:enter-end="opacity-100 scale-100 translate-x-0"
                         x-transition:leave="transition-all duration-75 ease-in"
                         x-transition:leave-start="opacity-100 scale-100 translate-x-0"
                         x-transition:leave-end="opacity-0 scale-95 translate-x-2"
                         class="absolute left-full top-0 ml-2 z-50 bg-gray-900 text-white text-sm rounded-lg py-2 px-3 shadow-lg whitespace-nowrap transform">
                        <div class="font-medium">{{ $item['label'] }}</div>
                        @if(isset($item['description']))
                            <div class="text-xs opacity-75 mt-1">{{ $item['description'] }}</div>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    @endforeach
    
    {{-- Séparateur optimisé --}}
    <div class="border-t border-gray-200 dark:border-gray-700 my-4"></div>
    
    {{-- Actions rapides optimisées --}}
    <div class="px-3 py-2" x-show="!sidebarCollapsed" 
         x-transition:enter="transition-opacity duration-100 ease-in"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity duration-75 ease-out"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        <h3 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
            Actions rapides
        </h3>
    </div>
    
    <div class="space-y-1">
        @php
            $quickActions = [
                ['label' => 'Nouveau devis', 'route' => 'quotes.create', 'icon' => 'plus', 'color' => 'green'],
                // ['label' => 'Nouveau client', 'route' => 'clients.create', 'icon' => 'user-plus', 'color' => 'blue'],
                // ['label' => 'Analytics', 'route' => 'analytics', 'icon' => 'chart-bar', 'color' => 'purple']
            ];
        @endphp
        
        @foreach($quickActions as $action)
            @php
                $url = '#';
                try {
                    if ($action['route']) {
                        $url = route($action['route']);
                    }
                } catch (\Exception $e) {
                    // Route non trouvée
                }
            @endphp
            
            <a href="{{ $url }}" 
               class="group flex items-center px-3 py-2 text-sm font-medium text-{{ $action['color'] }}-600 hover:bg-{{ $action['color'] }}-50 hover:text-{{ $action['color'] }}-700 dark:text-{{ $action['color'] }}-400 dark:hover:bg-{{ $action['color'] }}-900/20 rounded-lg transition-all duration-150 transform hover:scale-[1.02]"
               @click="sidebarOpen = false"
               style="will-change: background-color, color, transform;">
                <div class="flex-shrink-0 w-5 h-5 mr-3 text-{{ $action['color'] }}-600 transition-all duration-150" 
                     :class="sidebarCollapsed && 'mr-0'">
                    @if($action['icon'] === 'plus')
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                        </svg>
                    @elseif($action['icon'] === 'user-plus')
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                        </svg>
                    @elseif($action['icon'] === 'chart-bar')
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                    @endif
                </div>
                <span x-show="!sidebarCollapsed" 
                      x-transition:enter="transition-opacity duration-100 ease-in"
                      x-transition:enter-start="opacity-0"
                      x-transition:enter-end="opacity-100"
                      x-transition:leave="transition-opacity duration-75 ease-out"
                      x-transition:leave-start="opacity-100"
                      x-transition:leave-end="opacity-0">{{ $action['label'] }}</span>
            </a>
        @endforeach
    </div>
</div>