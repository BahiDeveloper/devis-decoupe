{{-- views/layouts/app.blade.php --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" x-data="{ 
    darkMode: false, 
    sidebarOpen: false,
    sidebarCollapsed: localStorage.getItem('sidebar-collapsed') === 'true'
}" 
x-init="
    // Initialisation du thème depuis localStorage
    darkMode = localStorage.getItem('theme') === 'dark' || 
               (!localStorage.getItem('theme') && window.matchMedia('(prefers-color-scheme: dark)').matches);
    $watch('darkMode', val => localStorage.setItem('theme', val ? 'dark' : 'light'));
    $watch('sidebarCollapsed', val => localStorage.setItem('sidebar-collapsed', val));
"
:class="darkMode ? 'dark' : ''">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <!-- SEO et métadonnées -->
    <title>{{ config('app.name', 'DYM Manufacture') }} - @yield('title', 'Système de Devis Laser')</title>
    <meta name="description" content="@yield('meta_description', 'Système de gestion des devis de découpe laser - DYM Manufacture')">
    
    <!-- Favicon et icônes -->
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-192.png') }}">
    
    <!-- Fonts - Optimisées pour la performance -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600,700&display=swap" rel="stylesheet" />
    
    <!-- Styles - Tailwind CSS + Custom styles -->
    @vite(['resources/css/app.css'])
    
    <!-- Variables CSS pour le thème -->
    <style>
        :root {
            /* Palette couleurs DYM */
            --color-primary: 59 130 246;      /* Blue-500 */
            --color-secondary: 100 116 139;    /* Slate-500 */
            --color-success: 34 197 94;        /* Green-500 */
            --color-warning: 245 158 11;       /* Amber-500 */
            --color-error: 239 68 68;          /* Red-500 */
            --color-accent: 139 92 246;        /* Violet-500 */
            
            /* Ombres personnalisées */
            --shadow-soft: 0 2px 15px -3px rgba(0, 0, 0, 0.07), 0 10px 20px -2px rgba(0, 0, 0, 0.04);
            --shadow-medium: 0 4px 25px -2px rgba(0, 0, 0, 0.1), 0 12px 25px -5px rgba(0, 0, 0, 0.1);
            
            /* Animation curves */
            --ease-in-out-cubic: cubic-bezier(0.4, 0, 0.2, 1);
            --ease-out-quart: cubic-bezier(0.25, 1, 0.5, 1);
        }
        
        /* Scrollbar custom pour Webkit */
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }
        
        .custom-scrollbar::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.1);
            border-radius: 3px;
        }
        
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(0, 0, 0, 0.3);
            border-radius: 3px;
        }
        
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: rgba(0, 0, 0, 0.5);
        }
    </style>
    
    <!-- Scripts d'initialisation -->
    <script>
        // Gestion du thème avant le render pour éviter le flash
        (function() {
            const theme = localStorage.getItem('theme');
            if (theme === 'dark' || (!theme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    
    @stack('head-scripts')
</head>

<body class="font-sans antialiased bg-slate-50 dark:bg-gray-900 transition-colors duration-300">
    
    <!-- Loading overlay global -->
    <div x-data="{ loading: false }" 
         x-show="loading" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center bg-white/80 dark:bg-gray-900/80 backdrop-blur-sm"
         style="display: none;">
        
        <!-- Spinner moderne -->
        <div class="flex flex-col items-center space-y-4">
            <div class="animate-spin rounded-full h-12 w-12 border-4 border-blue-500/20 border-t-blue-500"></div>
            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Chargement...</p>
        </div>
    </div>

    <!-- Layout principal avec Flexbox -->
    <div class="flex h-screen overflow-hidden bg-slate-50 dark:bg-gray-900">
        
        <!-- SIDEBAR - Navigation principale -->
        <aside 
            x-show="sidebarOpen || window.innerWidth >= 1024"
            x-transition:enter="transition ease-out duration-200 transform"
            x-transition:enter-start="-translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-200 transform"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="-translate-x-full"
            :class="sidebarCollapsed ? 'w-16' : 'w-64'"
            class="fixed inset-y-0 left-0 z-30 lg:static lg:inset-0 flex-shrink-0 transition-all duration-300 ease-in-out-cubic bg-white dark:bg-gray-800 border-r border-gray-200 dark:border-gray-700">
            
            <!-- Header du sidebar avec logo -->
            <div class="flex items-center justify-between h-16 px-4 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
                <!-- Logo et titre -->
                <div class="flex items-center space-x-3" :class="sidebarCollapsed && 'justify-center'">
                    <div class="flex-shrink-0">
                        <img class="h-8 w-8" src="{{ asset('images/logo.png') }}" alt="DYM Logo">
                    </div>
                    <div x-show="!sidebarCollapsed" x-transition class="flex flex-col">
                        <span class="text-lg font-bold text-gray-900 dark:text-white">DYM</span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 -mt-1">Manufacture</span>
                    </div>
                </div>
                
                <!-- Bouton collapse (visible seulement sur desktop) -->
                <button @click="sidebarCollapsed = !sidebarCollapsed"
                        class="hidden lg:block p-1.5 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                    <svg class="w-5 h-5 transform transition-transform" :class="sidebarCollapsed && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"></path>
                    </svg>
                </button>
            </div>
            
            <!-- Navigation menu -->
            <nav class="flex-1 px-2 py-4 space-y-1 overflow-y-auto custom-scrollbar">
                
                <!-- Menu principal -->
                @include('components.navigation.sidebar-menu')
                
            </nav>
            
            <!-- Footer sidebar avec infos utilisateur -->
            <div class="flex-shrink-0 border-t border-gray-200 dark:border-gray-700 p-4">
                <div class="flex items-center space-x-3" :class="sidebarCollapsed && 'justify-center'">
                    <div class="flex-shrink-0">
                        <img class="h-8 w-8 rounded-full" 
                             src="{{ auth()->user()->avatar ?? 'https://ui-avatars.com/api/?name=' . urlencode(auth()->user()->name) . '&color=7F9CF5&background=EBF4FF' }}" 
                             alt="{{ auth()->user()->name }}">
                    </div>
                    <div x-show="!sidebarCollapsed" x-transition class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-900 dark:text-white truncate">
                            {{ auth()->user()->name }}
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                            {{ auth()->user()->email }}
                        </p>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Overlay pour mobile -->
        <div x-show="sidebarOpen && window.innerWidth < 1024" 
             x-transition:enter="transition-opacity ease-linear duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-300"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="sidebarOpen = false"
             class="fixed inset-0 z-20 bg-black bg-opacity-50 lg:hidden"></div>

        <!-- CONTENU PRINCIPAL -->
        <div class="flex-1 flex flex-col overflow-hidden">
            
            <!-- HEADER - Barre du haut -->
            <header class="flex-shrink-0 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 h-16">
                <div class="flex items-center justify-between h-full px-4 sm:px-6 lg:px-8">
                    
                    <!-- Bouton menu mobile + Breadcrumb -->
                    <div class="flex items-center space-x-4">
                        <!-- Bouton hamburger (mobile seulement) -->
                        <button @click="sidebarOpen = !sidebarOpen"
                                class="lg:hidden p-2 rounded-md text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                            </svg>
                        </button>
                        
                        <!-- Breadcrumb navigation -->
                        @if(isset($breadcrumbs))
                            <nav class="hidden sm:flex" aria-label="Breadcrumb">
                                <ol class="flex items-center space-x-2 text-sm">
                                    @foreach($breadcrumbs as $breadcrumb)
                                        <li class="flex items-center">
                                            @if(!$loop->last)
                                                <a href="{{ $breadcrumb['url'] }}" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                                                    {{ $breadcrumb['label'] }}
                                                </a>
                                                <svg class="ml-2 h-4 w-4 text-gray-300 dark:text-gray-600" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"></path>
                                                </svg>
                                            @else
                                                <span class="text-gray-900 dark:text-white font-medium">{{ $breadcrumb['label'] }}</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            </nav>
                        @endif
                    </div>
                    
                    <!-- Actions header droite -->
                    <div class="flex items-center space-x-3">
                        
                        <!-- Recherche globale -->
                        @include('components.search.global-search')
                        
                        <!-- Notifications -->
                        @include('components.notifications.dropdown')
                        
                        
                        <!-- Toggle dark mode -->
                        <button @click="darkMode = !darkMode"
                                class="p-2 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <svg x-show="!darkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path>
                            </svg>
                            <svg x-show="darkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path>
                            </svg>
                        </button>
                        
                        <!-- Menu utilisateur -->
                        @include('components.user.profile-dropdown')
                        
                    </div>
                </div>
            </header>
            
            <!-- CONTENU PRINCIPAL -->
            <main class="flex-1 overflow-y-auto bg-slate-50 dark:bg-gray-900 focus:outline-none custom-scrollbar">
                
                <!-- Messages flash/notifications -->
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
                            <div class="ml-auto pl-3">
                                <button @click="show = false" class="text-green-400 hover:text-green-600">
                                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                @endif
                
                <!-- Contenu de la page -->
                <div class="p-4 sm:p-6 lg:p-8">
                    @yield('content')
                </div>
                
            </main>
        </div>
    </div>

    <!-- Scripts JavaScript -->
    @vite(['resources/js/app.js'])
    
    <!-- Scripts Alpine.js stores globaux -->
    <script>
        // Store global pour l'état de l'application
        document.addEventListener('alpine:init', () => {
            
            // Store pour les notifications
            Alpine.store('notifications', {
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
                    
                    // Auto-suppression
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
            
            // Store pour l'état global de l'app
            Alpine.store('app', {
                loading: false,
                online: navigator.onLine,
                
                setLoading(state) {
                    this.loading = state;
                },
                
                showNotification(notification) {
                    Alpine.store('notifications').add(notification);
                }
            });
        });
        
        // Gestion de la connexion réseau
        window.addEventListener('online', () => Alpine.store('app').online = true);
        window.addEventListener('offline', () => Alpine.store('app').online = false);
    </script>
    
    @stack('scripts')
</body>
</html>