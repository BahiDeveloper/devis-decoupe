{{-- 
    ==========================================
    LAYOUT PRINCIPAL - DYM MANUFACTURE
    ==========================================
    
    Description: Layout principal optimisé pour une meilleure lisibilité
    Améliorations apportées:
    - Utilisation des variables CSS DYM personnalisées
    - Meilleur contraste et lisibilité
    - Sidebar épurée et moderne
    - Header simplifié
    - Animations fluides
    - Responsive design optimisé
--}}

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    x-data="{ 
          darkMode: false, 
          sidebarOpen: false,
          sidebarCollapsed: localStorage.getItem('dym-sidebar-collapsed') === 'true'
      }" 
      x-init="
          // Initialisation du thème depuis localStorage
          darkMode = localStorage.getItem('dym-theme') === 'dark' || 
                     (!localStorage.getItem('dym-theme') && window.matchMedia('(prefers-color-scheme: dark)').matches);
          $watch('darkMode', val => {
              localStorage.setItem('dym-theme', val ? 'dark' : 'light');
              document.documentElement.classList.toggle('dark', val);
          });
          $watch('sidebarCollapsed', val => localStorage.setItem('dym-sidebar-collapsed', val));
      "
      :class="darkMode ? 'dark' : ''">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    {{-- SEO et métadonnées optimisées --}}
    <title>{{ config('app.name', 'DYM Manufacture') }} - @yield('title', 'Système de Devis Laser')</title>
    <meta name="description" content="@yield('meta_description', 'Système de gestion des devis de découpe laser - DYM Manufacture')">
    {{-- <meta name="user-authenticated" content="{{ auth()->check() ? 'true' : 'false' }}"> --}}

    {{-- Favicon et icônes --}}
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-192.png') }}">
    
    {{-- Fonts optimisées pour la performance --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600,700&display=swap" rel="stylesheet" />
    
    {{-- Styles CSS avec nos classes personnalisées DYM --}}
    {{-- @vite(['resources/css/app.css', 'resources/js/app.js']) --}}
    {{-- @vite(['resources/js/app.js', 'resources/js/components/notification.js']) --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    {{-- Script d'initialisation pour éviter le flash de thème --}}
    <script>
        // Gestion du thème avant le render pour éviter le flash
        (function() {
            const theme = localStorage.getItem('dym-theme');
            if (theme === 'dark' || (!theme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    
    @stack('head-scripts')
</head>

<body class="antialiased dym-bg-secondary dym-text-primary transition-colors duration-300">
    
    {{-- LOADING OVERLAY GLOBAL : Overlay de chargement avec spinner moderne --}}
   
    <div x-data="{ loading: false }" 
         x-show="loading" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center bg-white/90 dark:bg-gray-900/90 backdrop-blur-sm"
         style="display: none;">
        
        <div class="flex flex-col items-center space-y-4">
            {{-- Spinner moderne avec couleurs DYM --}}
            <div class="animate-spin rounded-full h-12 w-12 border-4 border-blue-200 border-t-blue-600"></div>
            <p class="text-sm font-medium dym-text-secondary">Chargement...</p>
        </div>
    </div>

    {{-- LAYOUT PRINCIPAL AVEC FLEXBOX : Structure principale : Sidebar + Contenu --}}
    
    <div class="flex h-screen overflow-hidden dym-bg-secondary">
            
        {{-- SIDEBAR - NAVIGATION PRINCIPALE : Sidebar responsive avec animation fluide --}}

        <aside 
            x-show="sidebarOpen || $store.device.isDesktop"
            x-transition:enter="transition-transform duration-200 ease-out"
            x-transition:enter-start="-translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition-transform duration-200 ease-in"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="-translate-x-full"
            :class="sidebarCollapsed ? 'w-16' : 'w-64'"
            class="fixed inset-y-0 left-0 z-30 lg:static lg:inset-0 flex-shrink-0 transition-all duration-200 ease-in-out dym-sidebar">
            
            {{-- Header du sidebar avec logo DYM --}}
            <div class="flex items-center justify-between h-16 px-4 dym-bg-primary dym-border border-b">
                {{-- Logo et titre DYM --}}
                <div class="flex items-center space-x-3" :class="sidebarCollapsed && 'justify-center'">
                    <div class="flex-shrink-0">
                        {{-- Logo DYM optimisé --}}
                        <div class="h-8 w-8 bg-blue-600 rounded-lg flex items-center justify-center">
                            <span class="text-white font-bold text-sm">DYM</span>
                        </div>
                    </div>
                    <div x-show="!sidebarCollapsed" 
                        x-transition:enter="transition-opacity duration-150 ease-in"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        x-transition:leave="transition-opacity duration-100 ease-out"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        class="flex flex-col">
                        <span class="text-lg font-bold dym-text-primary">DYM</span>
                        <span class="text-xs dym-text-muted -mt-1">Manufacture</span>
                    </div>
                </div>
                
                {{-- Bouton collapse (desktop seulement) --}}
                <button @click="sidebarCollapsed = !sidebarCollapsed"
                        class="hidden lg:block p-1.5 rounded-lg dym-text-muted hover:dym-text-primary hover:dym-bg-tertiary transition-colors duration-150 dym-focus">
                    <svg class="w-5 h-5 transform transition-transform duration-200" 
                        :class="sidebarCollapsed && 'rotate-180'" 
                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"></path>
                    </svg>
                </button>
            </div>
            
            {{-- Navigation menu optimisé --}}
            <nav class="flex-1 px-2 py-4 space-y-1 overflow-y-auto dym-scrollbar">
                @include('components.navigation.sidebar-menu')
            </nav>
            
            {{-- Footer sidebar avec infos utilisateur --}}
            <div class="flex-shrink-0 dym-border border-t p-4 dym-bg-primary">
                <div class="flex items-center space-x-3" :class="sidebarCollapsed && 'justify-center'">
                    <div class="flex-shrink-0">
                        {{-- Avatar utilisateur optimisé --}}
                        <div class="h-8 w-8 bg-blue-100 rounded-full flex items-center justify-center">
                            <span class="text-blue-600 font-medium text-sm">
                                {{ substr(auth()->user()->name ?? 'AD', 0, 2) }}
                            </span>
                        </div>
                    </div>
                    <div x-show="!sidebarCollapsed" 
                        x-transition:enter="transition-opacity duration-150 ease-in"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        x-transition:leave="transition-opacity duration-100 ease-out"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        class="flex-1 min-w-0">
                        <p class="text-sm font-medium dym-text-primary truncate">
                            {{ auth()->user()->name ?? 'Admin User' }}
                        </p>
                        <p class="text-xs dym-text-muted truncate">
                            {{ auth()->user()->email ?? 'admin@dym.com' }}
                        </p>
                    </div>
                </div>
            </div>
        </aside>

        {{-- Overlay pour mobile (fermeture sidebar en cliquant à côté) --}}
        <div x-show="sidebarOpen && window.innerWidth < 1024" 
            x-transition:enter="transition-opacity ease-linear duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-linear duration-300"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="sidebarOpen = false"
            class="fixed inset-0 z-20 bg-black bg-opacity-50 lg:hidden"></div>

             {{-- CONTENU PRINCIPAL : one principale avec header + contenu --}}
           
            <div class="flex-1 flex flex-col overflow-hidden">
                
                {{-- HEADER - Barre du haut  --}}
                <header class="flex-shrink-0 dym-header h-16">
                    <div class="flex items-center justify-between h-full px-4 sm:px-6 lg:px-8">
                        
                        {{-- Section gauche : Menu mobile + Breadcrumb --}}
                        <div class="flex items-center space-x-4">
                            {{-- Bouton hamburger (mobile seulement) --}}
                            <button @click="sidebarOpen = !sidebarOpen"
                                    class="lg:hidden p-2 rounded-md dym-text-muted hover:dym-text-primary hover:dym-bg-tertiary dym-focus">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                                </svg>
                            </button>
                            
                            {{-- Breadcrumb navigation simplifié --}}
                            @if(isset($breadcrumbs))
                                <nav class="hidden sm:flex" aria-label="Breadcrumb">
                                    <ol class="flex items-center space-x-2 text-sm">
                                        @foreach($breadcrumbs as $breadcrumb)
                                            <li class="flex items-center">
                                                @if(!$loop->last)
                                                    <a href="{{ $breadcrumb['url'] }}" class="dym-text-secondary hover:dym-text-primary transition-colors">
                                                        {{ $breadcrumb['label'] }}
                                                    </a>
                                                    <svg class="ml-2 h-4 w-4 dym-text-muted" fill="currentColor" viewBox="0 0 20 20">
                                                        <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"></path>
                                                    </svg>
                                                @else
                                                    <span class="dym-text-primary font-medium">{{ $breadcrumb['label'] }}</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ol>
                                </nav>
                            @endif
                        </div>
                    

                        {{-- Section droite : Actions header --}}
                        <div class="flex items-center space-x-3">
                            
                            @include('components.header.actions')
                            
                            {{-- Menu utilisateur simplifié (gardez celui-ci) --}}
                            <div x-data="{ open: false }" class="relative">
                                <button @click="open = !open"
                                        class="flex items-center space-x-2 p-2 rounded-lg dym-text-secondary hover:dym-text-primary hover:dym-bg-tertiary transition-colors dym-focus">
                                    <div class="h-6 w-6 bg-blue-100 rounded-full flex items-center justify-center">
                                        <span class="text-blue-600 font-medium text-xs">
                                            {{ substr(auth()->user()->name ?? 'AD', 0, 2) }}
                                        </span>
                                    </div>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                    </svg>
                                </button>
                                
                                {{-- Dropdown menu utilisateur --}}
                                {{-- <div x-show="open" 
                                    x-transition
                                    @click.away="open = false"
                                    class="absolute right-0 mt-2 w-48 dym-card shadow-lg z-50"> --}}
                                <div x-show="open" 
                                        x-cloak
                                        x-transition
                                        @click.away="open = false"
                                        class="absolute right-0 mt-2 w-48 dym-card shadow-lg z-50">
                                    <div class="py-1">
                                        <a href="#" class="block px-4 py-2 text-sm dym-text-secondary hover:dym-bg-tertiary">Mon profil</a>
                                        <a href="#" class="block px-4 py-2 text-sm dym-text-secondary hover:dym-bg-tertiary">Paramètres</a>
                                        <hr class="my-1 dym-border">
                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf
                                            <button type="submit" class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                                Déconnexion
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </header>
                
                {{-- CONTENU PRINCIPAL DES PAGES : Zone de contenu avec gestion des messages flash --}}
                <main class="flex-1 overflow-y-auto dym-bg-secondary dym-scrollbar dym-focus">
                    
                    {{-- Messages flash/notifications optimisés --}}
                    @if(session('success'))
                        <div x-data="{ show: true }" 
                            x-show="show" 
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0 transform translate-y-2"
                            x-transition:enter-end="opacity-100 transform translate-y-0"
                            x-transition:leave="transition ease-in duration-200"
                            x-transition:leave-start="opacity-100 transform translate-y-0"
                            x-transition:leave-end="opacity-0 transform translate-y-2"
                            class="fixed top-4 right-4 z-40 max-w-sm w-full bg-green-50 border border-green-200 rounded-lg p-4 shadow-lg">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                    </svg>
                                </div>
                                <div class="ml-3 flex-1">
                                    <p class="text-sm font-medium text-green-800">{{ session('success') }}</p>
                                </div>
                                <button @click="show = false" class="ml-auto text-green-400 hover:text-green-600">
                                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    @endif
                    
                    {{-- Contenu de la page avec padding optimal --}}
                    <div class="p-4 sm:p-6 lg:p-8">
                        @yield('content')
                    </div>
                    
                </main>
            </div>
        </div>
    </div>
     {{-- SCRIPTS JAVASCRIPT :  Scripts optimisés avec Alpine.js stores --}}
    <script>
        // Store global pour l'état de l'application DYM
        document.addEventListener('alpine:init', () => {
            
            // Store pour les notifications
            Alpine.store('dymNotifications', {
                items: [],
                
                add(notification) {
                    const id = Date.now();
                    this.items.push({
                        id,
                        type: notification.type || 'info',
                        title: notification.title,
                        message: notification.message,
                        duration: notification.duration || 5000
                    });
                    
                    // Auto-suppression après délai
                    if (notification.duration > 0) {
                        setTimeout(() => this.remove(id), notification.duration);
                    }
                },
                
                remove(id) {
                    this.items = this.items.filter(item => item.id !== id);
                },
                
                clear() {
                    this.items = [];
                }
            });
            
            // Store pour l'état global de l'app DYM
            Alpine.store('dymApp', {
                loading: false,
                online: navigator.onLine,
                
                setLoading(state) {
                    this.loading = state;
                },
                
                showNotification(notification) {
                    Alpine.store('dymNotifications').add(notification);
                }
            });


            // Store pour la gestion du device et des performances
            Alpine.store('device', {
                isDesktop: window.innerWidth >= 1024,
                isMobile: window.innerWidth < 768,
                isTablet: window.innerWidth >= 768 && window.innerWidth < 1024,
                
                init() {
                    // Optimisation : debounce du resize
                    let resizeTimer;
                    window.addEventListener('resize', () => {
                        clearTimeout(resizeTimer);
                        resizeTimer = setTimeout(() => {
                            this.isDesktop = window.innerWidth >= 1024;
                            this.isMobile = window.innerWidth < 768;
                            this.isTablet = window.innerWidth >= 768 && window.innerWidth < 1024;
                        }, 100);
                    });
                }
            });

            // Store pour les performances UI
            Alpine.store('ui', {
                reducedMotion: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
                
                init() {
                    // Respect des préférences utilisateur
                    window.matchMedia('(prefers-reduced-motion: reduce)')
                        .addEventListener('change', (e) => {
                            this.reducedMotion = e.matches;
                        });
                },
                
                // Durées d'animation adaptées
                get transitionDuration() {
                    return this.reducedMotion ? '0ms' : '200ms';
                }
            });

            // Initialisation des stores
            document.addEventListener('DOMContentLoaded', () => {
                Alpine.store('device').init();
                Alpine.store('ui').init();
            });

        });
        
        // Gestion de la connexion réseau
        window.addEventListener('online', () => Alpine.store('dymApp').online = true);
        window.addEventListener('offline', () => Alpine.store('dymApp').online = false);
    </script>
    
    @stack('scripts')
</body>
</html>