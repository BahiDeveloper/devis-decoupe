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



{{-- Menu principal optimisé --}}
<div class="space-y-1">
    @foreach($menuItems as $item)
    
    {{-- Titre de section --}}
    @if($item['type'] === 'title')
        <div class="px-3 py-2">
            <h3 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                {{ $item['title'] }}
            </h3>
        </div>
    
    {{-- Séparateur --}}
    @elseif($item['type'] === 'separator')
        <div class="border-t border-gray-200 dark:border-gray-700 my-4"></div>
    
    {{-- Menu avec sous-éléments (dropdown) --}}
    @elseif($item['type'] === 'dropdown')
        <div x-data="{ 
            open: @js(collect($item['submenu'])->some(function($child) {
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
                        {{-- Icône optimisée --}}
                        <div class="flex-shrink-0 w-5 h-5 mr-3 transition-all duration-150" 
                             :class="sidebarCollapsed && 'mr-0'">
                            @include('components.menu-icon', ['icon' => $item['icon']])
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
                            <div class="font-medium">{{ $item['title'] }}</div>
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
                
                @foreach($item['submenu'] as $child)
                    @php
                        $isActive = request()->routeIs($child['route'] ?? '');
                        $url = '#';
                        try {
                            if ($child['route'] ?? null) {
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
                            @include('components.submenu-icon', ['icon' => $child['icon'] ?? 'dot'])
                        </div>
                        
                        <span class="flex-1">{{ $child['title'] }}</span>
                        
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
                    <div class="font-medium">{{ $item['title'] }}</div>
                    <div class="text-xs opacity-75 mt-1 space-y-0.5">
                        @foreach($item['submenu'] as $child)
                            <div class="py-0.5">• {{ $child['title'] }}</div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        
    {{-- Menu simple ou Action rapide --}}
    @elseif($item['type'] === 'item' || $item['type'] === 'quick-action')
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
                
                // Classes spéciales pour les actions rapides
                $extraClasses = '';
                if($item['type'] === 'quick-action') {
                    $color = $item['color'] ?? 'blue';
                    $extraClasses = "text-{$color}-600 hover:bg-{$color}-50 hover:text-{$color}-700 dark:text-{$color}-400 dark:hover:bg-{$color}-900/20";
                } else {
                    $extraClasses = $isActive ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-300 shadow-sm' : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white hover:shadow-sm';
                }
            @endphp
            
            <a href="{{ $url }}"
               class="group flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-all duration-150 ease-in-out transform {{ $extraClasses }}"
               @click="sidebarOpen = false"
               style="will-change: background-color, color, transform;">
               
                {{-- Icône optimisée --}}
                <div class="flex-shrink-0 w-5 h-5 mr-3 transition-all duration-150" 
                     :class="sidebarCollapsed && 'mr-0'">
                    @include('components.menu-icon', ['icon' => $item['icon']])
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
                    <div class="font-medium">{{ $item['title'] }}</div>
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
                    <div class="font-medium">{{ $item['title'] }}</div>
                    @if(isset($item['description']))
                        <div class="text-xs opacity-75 mt-1">{{ $item['description'] }}</div>
                    @endif
                </div>
            </div>
        </div>
    @endif
@endforeach
</div>