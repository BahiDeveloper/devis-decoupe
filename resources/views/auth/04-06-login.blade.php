{{-- 
    Vue: Authentification Login
    Fichier: resources/views/auth/login.blade.php
    
    Description: Page de connexion DYM Manufacture
    Fonctionnalités:
    - Design moderne avec glassmorphism
    - Animation show/hide password
    - Validation en temps réel
    - Mode sombre adaptatif
    - Responsive design
    - Micro-animations fluides
--}}

<!DOCTYPE html>
<html lang="fr" x-data="{ 
        darkMode: localStorage.getItem('theme') === 'dark' || 
                (!localStorage.getItem('theme') && window.matchMedia('(prefers-color-scheme: dark)').matches)
    }" 
    :class="darkMode ? 'dark' : ''"
    x-init="$watch('darkMode', val => localStorage.setItem('theme', val ? 'dark' : 'light'))">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <title>Connexion - DYM Manufacture</title>
    <meta name="description" content="Système de gestion des devis de découpe laser - DYM Manufacture">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600,700&display=swap" rel="stylesheet" />
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    
    <style>
        /* Animations personnalisées DYM */
        .glass-morphism {
            backdrop-filter: blur(16px) saturate(180%);
            background-color: rgba(255, 255, 255, 0.85);
            border: 1px solid rgba(209, 213, 219, 0.3);
        }
        
        .dark .glass-morphism {
            background-color: rgba(17, 24, 39, 0.85);
            border: 1px solid rgba(75, 85, 99, 0.3);
        }
        
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .gradient-bg-alt {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        
        .laser-animation {
            background: linear-gradient(90deg, 
                transparent 0%, 
                rgba(59, 130, 246, 0.3) 50%, 
                transparent 100%);
            animation: laser-sweep 3s ease-in-out infinite;
        }
        
        @keyframes laser-sweep {
            0%, 100% { transform: translateX(-100%); opacity: 0; }
            50% { transform: translateX(100%); opacity: 1; }
        }
        
        .floating-shapes {
            position: absolute;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 0;
        }
        
        .shape {
            position: absolute;
            border-radius: 50%;
            background: linear-gradient(45deg, rgba(59, 130, 246, 0.1), rgba(139, 92, 246, 0.1));
            animation: float 6s ease-in-out infinite;
        }
        
        .shape:nth-child(1) {
            width: 80px;
            height: 80px;
            top: 10%;
            left: 10%;
            animation-delay: 0s;
        }
        
        .shape:nth-child(2) {
            width: 60px;
            height: 60px;
            top: 70%;
            right: 20%;
            animation-delay: 2s;
        }
        
        .shape:nth-child(3) {
            width: 40px;
            height: 40px;
            bottom: 20%;
            left: 20%;
            animation-delay: 4s;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }
        
        .pulse-glow {
            animation: pulse-glow 2s ease-in-out infinite alternate;
        }
        
        @keyframes pulse-glow {
            from { box-shadow: 0 0 20px rgba(59, 130, 246, 0.3); }
            to { box-shadow: 0 0 30px rgba(59, 130, 246, 0.6); }
        }
        
        .input-focus-effect {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .input-focus-effect:focus {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        /* Animation d'apparition séquentielle */
        .fade-in-up {
            animation: fadeInUp 0.6s ease-out forwards;
            opacity: 0;
            transform: translateY(30px);
        }
        
        .fade-in-up-delay-1 { animation-delay: 0.2s; }
        .fade-in-up-delay-2 { animation-delay: 0.4s; }
        .fade-in-up-delay-3 { animation-delay: 0.6s; }
        .fade-in-up-delay-4 { animation-delay: 0.8s; }
        
        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body class="min-h-screen bg-gradient-to-br from-blue-50 via-indigo-50 to-purple-50 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900 font-sans antialiased overflow-hidden">
    
    <!-- Shapes flottantes en arrière-plan -->
    <div class="floating-shapes">
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
    </div>
    
    <!-- Animation laser en arrière-plan -->
    <div class="laser-animation absolute inset-0 pointer-events-none"></div>
    
    <!-- Contenu principal -->
    <div class="relative min-h-screen flex">
        
        <!-- Section gauche - Branding DYM -->
        <div class="hidden lg:flex lg:w-1/2 relative overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-br from-blue-600 via-purple-600 to-indigo-800"></div>
            <div class="absolute inset-0 bg-black bg-opacity-20"></div>
            
            <!-- Contenu de la section gauche -->
            <div class="relative z-10 flex flex-col justify-center px-12 text-white">
                
                <!-- Logo et titre principal -->
                <div class="fade-in-up">
                    <div class="flex items-center space-x-4 mb-8">
                        <div class="w-16 h-16 bg-white bg-opacity-20 rounded-2xl flex items-center justify-center backdrop-blur-sm pulse-glow">
                            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                            </svg>
                        </div>
                        <div>
                            <h1 class="text-4xl font-bold">DYM</h1>
                            <p class="text-xl text-blue-200">Manufacture</p>
                        </div>
                    </div>
                </div>
                
                <!-- Description -->
                <div class="fade-in-up fade-in-up-delay-1">
                    <h2 class="text-3xl font-bold mb-6 leading-tight">
                        Système de Gestion
                        <span class="text-blue-300">Découpe Laser</span>
                    </h2>
                    <p class="text-lg text-blue-100 mb-8 leading-relaxed max-w-md">
                        Automatisez vos devis de découpe laser avec notre plateforme intelligente. 
                        Calculs automatiques, gestion des matériaux et suivi complet des projets.
                    </p>
                </div>
                
                <!-- Fonctionnalités -->
                <div class="fade-in-up fade-in-up-delay-2">
                    <div class="space-y-4">
                        <div class="flex items-center space-x-3">
                            <div class="w-6 h-6 bg-green-400 rounded-full flex items-center justify-center">
                                <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                </svg>
                            </div>
                            <span class="text-blue-100">Devis automatisés en temps réel</span>
                        </div>
                        <div class="flex items-center space-x-3">
                            <div class="w-6 h-6 bg-green-400 rounded-full flex items-center justify-center">
                                <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                </svg>
                            </div>
                            <span class="text-blue-100">Gestion intelligente des matériaux</span>
                        </div>
                        <div class="flex items-center space-x-3">
                            <div class="w-6 h-6 bg-green-400 rounded-full flex items-center justify-center">
                                <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                </svg>
                            </div>
                            <span class="text-blue-100">Mode feuilles adaptatif unique</span>
                        </div>
                        <div class="flex items-center space-x-3">
                            <div class="w-6 h-6 bg-green-400 rounded-full flex items-center justify-center">
                                <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                </svg>
                            </div>
                            <span class="text-blue-100">Analytics et rapports détaillés</span>
                        </div>
                    </div>
                </div>
                
                <!-- Stats impressionnantes -->
                <div class="fade-in-up fade-in-up-delay-3">
                    <div class="grid grid-cols-3 gap-6 mt-12 pt-8 border-t border-white border-opacity-20">
                        <div class="text-center">
                            <div class="text-2xl font-bold text-white">99.5%</div>
                            <div class="text-sm text-blue-200">Disponibilité</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-white">&lt;30s</div>
                            <div class="text-sm text-blue-200">Génération devis</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-white">24/7</div>
                            <div class="text-sm text-blue-200">Support technique</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Section droite - Formulaire de connexion -->
        <div class="w-full lg:w-1/2 flex items-center justify-center px-6 py-12">
            <div class="w-full max-w-md">
                
                <!-- Logo mobile (visible seulement sur mobile) -->
                <div class="lg:hidden text-center mb-8 fade-in-up">
                    <div class="inline-flex items-center space-x-3 p-4 glass-morphism rounded-2xl">
                        <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-purple-600 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                            </svg>
                        </div>
                        <div class="text-left">
                            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">DYM</h1>
                            <p class="text-sm text-gray-600 dark:text-gray-400">Manufacture</p>
                        </div>
                    </div>
                </div>
                
                <!-- Formulaire de connexion -->
                <div class="glass-morphism rounded-2xl p-8 shadow-2xl fade-in-up fade-in-up-delay-1" 
                     x-data="authForm()">
                    
                    <!-- En-tête -->
                    <div class="text-center mb-8">
                        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">
                            Bon retour !
                        </h2>
                        <p class="text-gray-600 dark:text-gray-400">
                            Connectez-vous à votre espace DYM
                        </p>
                    </div>
                    
                    <!-- Formulaire -->
                    <form @submit.prevent="login()" class="space-y-6">
                        
                        <!-- Champ Email -->
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Adresse email
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"></path>
                                    </svg>
                                </div>
                                <input type="email" 
                                       id="email" 
                                       x-model="form.email"
                                       @input="clearErrors('email')"
                                       :class="errors.email ? 'border-red-300 focus:border-red-500 focus:ring-red-500' : 'border-gray-300 dark:border-gray-600 focus:border-blue-500 focus:ring-blue-500'"
                                       class="input-focus-effect block w-full pl-10 pr-3 py-3 border rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 transition-all duration-300"
                                       placeholder="votre@email.com"
                                       autocomplete="email"
                                       required>
                            </div>
                            <div x-show="errors.email" 
                                 x-transition
                                 class="mt-1 text-sm text-red-600 dark:text-red-400" 
                                 x-text="errors.email"></div>
                        </div>
                        
                        <!-- Champ Mot de passe -->
                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Mot de passe
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                    </svg>
                                </div>
                                <input :type="showPassword ? 'text' : 'password'" 
                                       id="password" 
                                       x-model="form.password"
                                       @input="clearErrors('password')"
                                       :class="errors.password ? 'border-red-300 focus:border-red-500 focus:ring-red-500' : 'border-gray-300 dark:border-gray-600 focus:border-blue-500 focus:ring-blue-500'"
                                       class="input-focus-effect block w-full pl-10 pr-12 py-3 border rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 transition-all duration-300"
                                       placeholder="••••••••"
                                       autocomplete="current-password"
                                       required>
                                
                                <!-- Bouton toggle password -->
                                <button type="button" 
                                        @click="showPassword = !showPassword"
                                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors">
                                    <svg x-show="!showPassword" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                    <svg x-show="showPassword" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L3 3m6.878 6.878L21 21"></path>
                                    </svg>
                                </button>
                            </div>
                            <div x-show="errors.password" 
                                 x-transition
                                 class="mt-1 text-sm text-red-600 dark:text-red-400" 
                                 x-text="errors.password"></div>
                        </div>
                        
                        <!-- Options -->
                        <div class="flex items-center justify-between">
                            <label class="flex items-center">
                                <input type="checkbox" 
                                       x-model="form.remember"
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 dark:border-gray-600 rounded transition-colors">
                                <span class="ml-2 text-sm text-gray-600 dark:text-gray-400">
                                    Se souvenir de moi
                                </span>
                            </label>
                            
                            <a href="#" 
                               class="text-sm text-blue-600 hover:text-blue-500 dark:text-blue-400 dark:hover:text-blue-300 transition-colors">
                                Mot de passe oublié ?
                            </a>
                        </div>
                        
                        <!-- Message d'erreur global -->
                        <div x-show="errors.general" 
                             x-transition
                             class="p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg">
                            <div class="flex items-center">
                                <svg class="w-5 h-5 text-red-400 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                                </svg>
                                <span class="text-sm text-red-800 dark:text-red-400" x-text="errors.general"></span>
                            </div>
                        </div>
                        
                        <!-- Bouton de connexion -->
                        <button type="submit" 
                                :disabled="loading"
                                :class="loading ? 'opacity-50 cursor-not-allowed' : 'hover:shadow-lg transform hover:-translate-y-0.5'"
                                class="w-full flex justify-center items-center px-4 py-3 border border-transparent text-sm font-medium rounded-lg text-white bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all duration-300">
                            
                            <!-- Spinner de chargement -->
                            <svg x-show="loading" 
                                 class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" 
                                 fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            
                            <span x-show="!loading">Se connecter</span>
                            <span x-show="loading">Connexion en cours...</span>
                        </button>

                        {{-- <button type="submit" 
                                :disabled="loading"
                                :class="loading ? 'opacity-50 cursor-not-allowed' : 'hover:shadow-lg transform hover:-translate-y-0.5'"
                                class="w-full flex justify-center items-center px-4 py-3 border border-transparent text-sm font-medium rounded-lg text-white bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all duration-300">
                            
                            <!-- Spinner de chargement -->
                            <svg x-show="loading" 
                                class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" 
                                fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            
                            <span x-show="!loading">Se connecter</span>
                            <span x-show="loading">Connexion en cours...</span>
                        </button> --}}

                        
                    </form>
                    
                    <!-- Lien d'inscription -->
                    <div class="mt-6 text-center">
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            Nouveau chez DYM ? 
                            <a href="#" class="font-medium text-blue-600 hover:text-blue-500 dark:text-blue-400 dark:hover:text-blue-300 transition-colors">
                                Créer un compte
                            </a>
                        </p>
                    </div>
                </div>
                
                <!-- Footer -->
                <div class="text-center mt-8 fade-in-up fade-in-up-delay-4">
                    <div class="flex items-center justify-center space-x-4 text-sm text-gray-500 dark:text-gray-400">
                        <span>© 2025 DYM Manufacture</span>
                        <span>•</span>
                        <a href="#" class="hover:text-gray-700 dark:hover:text-gray-200 transition-colors">Confidentialité</a>
                        <span>•</span>
                        <a href="#" class="hover:text-gray-700 dark:hover:text-gray-200 transition-colors">Support</a>
                    </div>
                </div>
                
                <!-- Toggle mode sombre -->
                <div class="fixed top-4 right-4 z-50">
                    <button @click="darkMode = !darkMode"
                            class="p-3 rounded-full glass-morphism text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 transition-all duration-300 hover:scale-110">
                        <svg x-show="!darkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path>
                        </svg>
                        <svg x-show="darkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Script Alpine.js pour la logique d'authentification -->
    <script>
        function authForm() {
            return {
                // État du formulaire
                form: {
                    email: '',
                    password: '',
                    remember: false
                },
                
                // État de l'interface
                showPassword: false,
                loading: false,
                errors: {},
                
                // Méthodes de validation
                validateEmail(email) {
                    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    return re.test(email);
                },
                
                validateForm() {
                    this.errors = {};
                    
                    // Validation email
                    if (!this.form.email) {
                        this.errors.email = 'L\'adresse email est requise';
                    } else if (!this.validateEmail(this.form.email)) {
                        this.errors.email = 'Format d\'email invalide';
                    }
                    
                    // Validation mot de passe
                    if (!this.form.password) {
                        this.errors.password = 'Le mot de passe est requis';
                    } else if (this.form.password.length < 6) {
                        this.errors.password = 'Le mot de passe doit contenir au moins 6 caractères';
                    }
                    
                    return Object.keys(this.errors).length === 0;
                },
                
                // Nettoyer les erreurs d'un champ spécifique
                clearErrors(field) {
                    if (this.errors[field]) {
                        delete this.errors[field];
                    }
                    if (this.errors.general) {
                        delete this.errors.general;
                    }
                },
                
                // Soumission du formulaire
                async login() {
                    // Validation côté client
                    if (!this.validateForm()) {
                        return;
                    }
                    
                    this.loading = true;
                    this.errors = {};
                    
                    try {
                        // Simulation d'un appel API
                        await new Promise(resolve => setTimeout(resolve, 2000));
                        
                        // TODO: Remplacer par un vrai appel API
                        const response = await this.submitLogin();
                        
                        if (response.success) {
                            // Succès - redirection vers le dashboard
                            this.showSuccessMessage();
                            setTimeout(() => {
                                window.location.href = '/dashboard';
                            }, 1500);
                        } else {
                            // Erreur d'authentification
                            this.errors.general = response.message || 'Identifiants incorrects';
                        }
                        
                    } catch (error) {
                        console.error('Erreur de connexion:', error);
                        this.errors.general = 'Une erreur est survenue. Veuillez réessayer.';
                    } finally {
                        this.loading = false;
                    }
                },
                
                // Simulation d'appel API
                async submitLogin() {
                    // Ici, remplacer par fetch() vers votre API Laravel
                    
                    // Simulation de validation
                    if (this.form.email === 'admin@dym.ci' && this.form.password === 'password') {
                        return { success: true };
                    } else {
                        return { 
                            success: false, 
                            message: 'Email ou mot de passe incorrect' 
                        };
                    }
                },
                
                // Message de succès
                showSuccessMessage() {
                    // Créer une notification de succès
                    const notification = document.createElement('div');
                    notification.className = 'fixed top-4 right-4 z-50 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg transform translate-x-full transition-transform duration-300';
                    notification.innerHTML = `
                        <div class="flex items-center space-x-2">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                            </svg>
                            <span>Connexion réussie ! Redirection...</span>
                        </div>
                    `;
                    
                    document.body.appendChild(notification);
                    
                    // Animation d'apparition
                    setTimeout(() => {
                        notification.classList.remove('translate-x-full');
                    }, 100);
                    
                    // Suppression après 3 secondes
                    setTimeout(() => {
                        notification.classList.add('translate-x-full');
                        setTimeout(() => {
                            document.body.removeChild(notification);
                        }, 300);
                    }, 3000);
                }
            }
        }
    </script>
</body>
</html>