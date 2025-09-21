{{-- 
    Vue: Profil Utilisateur
    Fichier: resources/views/profile/edit.blade.php
    
    Description: Gestion complète du profil utilisateur et préférences
    Fonctionnalités:
    - Édition informations personnelles
    - Changement mot de passe
    - Préférences notifications
    - Paramètres interface
    - Activité récente
    - Sécurité 2FA
--}}

@extends('layouts.app')

@section('title', 'Mon Profil')
@section('meta_description', 'Gestion du profil utilisateur et préférences DYM')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Mon Profil', 'url' => '#']
    ];
@endphp

@push('head-scripts')
<style>
    .profile-card {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        transform: translateY(0);
    }
    
    .profile-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    }
    
    .gradient-avatar {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
    
    .activity-timeline::before {
        content: '';
        position: absolute;
        left: 15px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: linear-gradient(to bottom, #e5e7eb, transparent);
    }
    
    .dark .activity-timeline::before {
        background: linear-gradient(to bottom, #374151, transparent);
    }
    
    .timeline-item {
        position: relative;
        padding-left: 2rem;
        margin-bottom: 1.5rem;
    }
    
    .timeline-item::before {
        content: '';
        position: absolute;
        left: 7px;
        top: 6px;
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: white;
        border: 3px solid #3b82f6;
        z-index: 1;
    }
    
    .security-badge {
        animation: security-pulse 2s infinite;
    }
    
    @keyframes security-pulse {
        0%, 100% { 
            box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7);
        }
        50% { 
            box-shadow: 0 0 0 10px rgba(34, 197, 94, 0);
        }
    }
    
    .preference-toggle {
        transition: all 0.3s ease;
    }
    
    .preference-toggle:checked {
        background-color: #3b82f6;
        border-color: #3b82f6;
    }
    
    .fade-in-up {
        animation: fadeInUp 0.6s ease-out forwards;
        opacity: 0;
        transform: translateY(30px);
    }
    
    .fade-in-up-delay-1 { animation-delay: 0.1s; }
    .fade-in-up-delay-2 { animation-delay: 0.2s; }
    .fade-in-up-delay-3 { animation-delay: 0.3s; }
    
    @keyframes fadeInUp {
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>
@endpush

@section('content')
<div class="max-w-4xl mx-auto space-y-6" x-data="userProfile()" x-init="init()">
    
    {{-- Header profil --}}
    <div class="profile-card bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700 fade-in-up">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                {{-- Avatar --}}
                <div class="relative">
                    <div class="w-20 h-20 gradient-avatar rounded-full flex items-center justify-center text-white text-2xl font-bold">
                        {{ substr(auth()->user()->name, 0, 1) }}
                    </div>
                    <button @click="openAvatarModal()" 
                            class="absolute -bottom-1 -right-1 w-8 h-8 bg-blue-600 hover:bg-blue-700 text-white rounded-full flex items-center justify-center transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                    </button>
                </div>
                
                {{-- Informations utilisateur --}}
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ auth()->user()->name }}</h1>
                    <p class="text-gray-600 dark:text-gray-400">{{ auth()->user()->email }}</p>
                    <div class="flex items-center mt-2 space-x-4">
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300">
                            <div class="w-2 h-2 bg-green-500 rounded-full mr-1.5 security-badge"></div>
                            Compte Actif
                        </span>
                        <span class="text-sm text-gray-500 dark:text-gray-400">
                            Membre depuis {{ auth()->user()->created_at->format('M Y') }}
                        </span>
                    </div>
                </div>
            </div>
            
            {{-- Actions rapides --}}
            <div class="flex space-x-2">
                <button @click="activeTab = 'security'" 
                        class="flex items-center space-x-2 px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                    </svg>
                    <span>Sécurité</span>
                </button>
                <button @click="downloadProfile()" 
                        class="flex items-center space-x-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <span>Exporter</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Navigation onglets --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 fade-in-up fade-in-up-delay-1">
        <nav class="flex space-x-8 px-6" aria-label="Tabs">
            <button @click="activeTab = 'general'" 
                    :class="activeTab === 'general' ? 'border-blue-500 text-blue-600 dark:text-blue-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                    class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                Informations Générales
            </button>
            <button @click="activeTab = 'preferences'" 
                    :class="activeTab === 'preferences' ? 'border-blue-500 text-blue-600 dark:text-blue-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                    class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                Préférences
            </button>
            <button @click="activeTab = 'security'" 
                    :class="activeTab === 'security' ? 'border-blue-500 text-blue-600 dark:text-blue-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                    class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                Sécurité
            </button>
            <button @click="activeTab = 'activity'" 
                    :class="activeTab === 'activity' ? 'border-blue-500 text-blue-600 dark:text-blue-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                    class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                Activité
            </button>
        </nav>
    </div>

    {{-- Contenu des onglets --}}
    <div class="fade-in-up fade-in-up-delay-2">
        
        {{-- Onglet Informations Générales --}}
        <div x-show="activeTab === 'general'" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 transform translate-y-4"
             x-transition:enter-end="opacity-100 transform translate-y-0">
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Formulaire informations personnelles --}}
                <div class="profile-card bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Informations Personnelles</h3>
                    
                    <form @submit.prevent="updateProfile()" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Nom complet
                            </label>
                            <input type="text" 
                                   x-model="profile.name"
                                   class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Email
                            </label>
                            <input type="email" 
                                   x-model="profile.email"
                                   class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Téléphone
                            </label>
                            <input type="tel" 
                                   x-model="profile.phone"
                                   placeholder="+225 XX XX XX XX"
                                   class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Département
                            </label>
                            <select x-model="profile.department" 
                                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">Sélectionner...</option>
                                <option value="Direction">Direction</option>
                                <option value="Commercial">Commercial</option>
                                <option value="Production">Production</option>
                                <option value="Technique">Technique</option>
                                <option value="Comptabilité">Comptabilité</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Bio / Description
                            </label>
                            <textarea x-model="profile.bio" 
                                      rows="3"
                                      placeholder="Parlez-nous de vous..."
                                      class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"></textarea>
                        </div>
                        
                        <button type="submit" 
                                :disabled="loading"
                                class="w-full flex justify-center items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-blue-400 text-white rounded-lg transition-colors">
                            <svg x-show="loading" class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span x-show="!loading">Sauvegarder</span>
                            <span x-show="loading">Mise à jour...</span>
                        </button>
                    </form>
                </div>
                
                {{-- Statistiques utilisateur --}}
                <div class="profile-card bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Mes Statistiques</h3>
                    
                    <div class="space-y-4">
                        <div class="flex items-center justify-between p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white">Devis créés</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Ce mois</p>
                                </div>
                            </div>
                            <span class="text-2xl font-bold text-blue-600 dark:text-blue-400" x-text="userStats.quotes_created"></span>
                        </div>
                        
                        <div class="flex items-center justify-between p-4 bg-green-50 dark:bg-green-900/20 rounded-lg">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white">CA généré</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Ce mois</p>
                                </div>
                            </div>
                            <span class="text-2xl font-bold text-green-600 dark:text-green-400" x-text="formatCurrency(userStats.revenue_generated)"></span>
                        </div>
                        
                        <div class="flex items-center justify-between p-4 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-purple-100 dark:bg-purple-900/30 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white">Temps moyen</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Par devis</p>
                                </div>
                            </div>
                            <span class="text-2xl font-bold text-purple-600 dark:text-purple-400" x-text="userStats.avg_time_per_quote"></span>
                        </div>
                    </div>
                    
                    {{-- Badge de performance --}}
                    <div class="mt-6 p-4 bg-gradient-to-r from-yellow-400 to-orange-500 rounded-lg text-white">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium opacity-90">Niveau de Performance</p>
                                <p class="text-lg font-bold">Expert DYM</p>
                            </div>
                            <div class="text-right">
                                <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Onglet Préférences --}}
        <div x-show="activeTab === 'preferences'" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 transform translate-y-4"
             x-transition:enter-end="opacity-100 transform translate-y-0">
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Préférences interface --}}
                <div class="profile-card bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Interface & Affichage</h3>
                    
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">Thème sombre</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Interface en mode sombre</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" 
                                       x-model="preferences.dark_mode" 
                                       @change="toggleDarkMode()"
                                       class="sr-only peer">
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 dark:peer-focus:ring-blue-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-blue-600"></div>
                            </label>
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">Sidebar réduite</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Navigation latérale compacte</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" 
                                       x-model="preferences.sidebar_collapsed"
                                       class="sr-only peer">
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 dark:peer-focus:ring-blue-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-blue-600"></div>
                            </label>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Langue d'interface
                            </label>
                            <select x-model="preferences.language" 
                                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="fr">Français</option>
                                <option value="en">English</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Fuseau horaire
                            </label>
                            <select x-model="preferences.timezone" 
                                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="Africa/Abidjan">Abidjan (GMT+0)</option>
                                <option value="Europe/Paris">Paris (GMT+1)</option>
                                <option value="Africa/Casablanca">Casablanca (GMT+1)</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                {{-- Préférences notifications --}}
                <div class="profile-card bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Notifications</h3>
                    
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">Nouveaux devis</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Notification à la création</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" 
                                       x-model="preferences.notify_new_quotes"
                                       class="sr-only peer">
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 dark:peer-focus:ring-blue-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-blue-600"></div>
                            </label>
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">Upload DXF</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Fichiers traités</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" 
                                       x-model="preferences.notify_dxf_upload"
                                       class="sr-only peer">
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 dark:peer-focus:ring-blue-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-blue-600"></div>
                            </label>
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">Rapports hebdo</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Résumé d'activité</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" 
                                       x-model="preferences.weekly_reports"
                                       class="sr-only peer">
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 dark:peer-focus:ring-blue-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-blue-600"></div>
                            </label>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Fréquence email
                            </label>
                            <select x-model="preferences.email_frequency" 
                                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="immediate">Immédiat</option>
                                <option value="daily">Quotidien</option>
                                <option value="weekly">Hebdomadaire</option>
                                <option value="never">Jamais</option>
                            </select>
                        </div>
                    </div>
                    
                    <button @click="savePreferences()" 
                            class="w-full mt-6 px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                        Sauvegarder les Préférences
                    </button>
                </div>
            </div>
        </div>

        {{-- Onglet Sécurité --}}
        <div x-show="activeTab === 'security'" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 transform translate-y-4"
             x-transition:enter-end="opacity-100 transform translate-y-0">
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Changement mot de passe --}}
                <div class="profile-card bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Changer le Mot de Passe</h3>
                    
                    <form @submit.prevent="updatePassword()" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Mot de passe actuel
                            </label>
                            <div class="relative">
                                <input :type="showCurrentPassword ? 'text' : 'password'" 
                                       x-model="passwordForm.current_password"
                                       class="block w-full px-3 py-2 pr-10 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <button type="button" 
                                        @click="showCurrentPassword = !showCurrentPassword"
                                        class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                    <svg x-show="!showCurrentPassword" class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                    <svg x-show="showCurrentPassword" class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L3 3m6.878 6.878L21 21"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Nouveau mot de passe
                            </label>
                            <div class="relative">
                                <input :type="showNewPassword ? 'text' : 'password'" 
                                       x-model="passwordForm.new_password"
                                       class="block w-full px-3 py-2 pr-10 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <button type="button" 
                                        @click="showNewPassword = !showNewPassword"
                                        class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                    <svg x-show="!showNewPassword" class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                    <svg x-show="showNewPassword" class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L3 3m6.878 6.878L21 21"></path>
                                    </svg>
                                </button>
                            </div>
                            {{-- Force du mot de passe --}}
                            <div class="mt-2">
                                <div class="flex items-center space-x-2">
                                    <div class="flex-1 bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                        <div class="h-2 rounded-full transition-all duration-300" 
                                             :class="getPasswordStrengthClass()" 
                                             :style="'width: ' + getPasswordStrengthWidth() + '%'"></div>
                                    </div>
                                    <span class="text-xs text-gray-500 dark:text-gray-400" x-text="getPasswordStrengthText()"></span>
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Confirmer le mot de passe
                            </label>
                            <input :type="showConfirmPassword ? 'text' : 'password'" 
                                   x-model="passwordForm.confirm_password"
                                   class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <button type="submit" 
                                :disabled="!canUpdatePassword()"
                                class="w-full px-4 py-2 bg-red-600 hover:bg-red-700 disabled:bg-gray-400 text-white rounded-lg transition-colors">
                            Changer le Mot de Passe
                        </button>
                    </form>
                </div>
                
                {{-- Sécurité avancée --}}
                <div class="profile-card bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Sécurité Avancée</h3>
                    
                    <div class="space-y-4">
                        {{-- 2FA --}}
                        <div class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white">Authentification à deux facteurs</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Protection renforcée avec code SMS</p>
                                </div>
                                <button @click="toggle2FA()" 
                                        :class="security.twofa_enabled ? 'bg-green-600 hover:bg-green-700' : 'bg-gray-600 hover:bg-gray-700'"
                                        class="px-3 py-1 text-sm text-white rounded-lg transition-colors">
                                    <span x-text="security.twofa_enabled ? 'Activé' : 'Activer'"></span>
                                </button>
                            </div>
                        </div>
                        
                        {{-- Sessions actives --}}
                        <div class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg">
                            <div class="flex items-center justify-between mb-3">
                                <p class="text-sm font-medium text-gray-900 dark:text-white">Sessions Actives</p>
                                <span class="text-xs text-gray-500 dark:text-gray-400" x-text="activeSessions.length + ' session(s)'"></span>
                            </div>
                            
                            <div class="space-y-2">
                                <template x-for="session in activeSessions" :key="session.id">
                                    <div class="flex items-center justify-between text-sm">
                                        <div class="flex items-center space-x-2">
                                            <div class="w-2 h-2 bg-green-500 rounded-full"></div>
                                            <span class="text-gray-900 dark:text-white" x-text="session.device"></span>
                                            <span class="text-gray-500 dark:text-gray-400" x-text="session.location"></span>
                                        </div>
                                        <button @click="revokeSession(session.id)" 
                                                class="text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-200">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                            </svg>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>
                        
                        {{-- Actions de sécurité --}}
                        <div class="space-y-2">
                            <button @click="downloadSecurityReport()" 
                                    class="w-full px-4 py-2 text-left text-sm text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-200 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors">
                                📊 Télécharger rapport de sécurité
                            </button>
                            <button @click="logoutAllDevices()" 
                                    class="w-full px-4 py-2 text-left text-sm text-orange-600 hover:text-orange-800 dark:text-orange-400 dark:hover:text-orange-200 hover:bg-orange-50 dark:hover:bg-orange-900/20 rounded-lg transition-colors">
                                🚪 Déconnecter tous les appareils
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Onglet Activité --}}
        <div x-show="activeTab === 'activity'" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 transform translate-y-4"
             x-transition:enter-end="opacity-100 transform translate-y-0">
            
            <div class="profile-card bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Activité Récente</h3>
                
                <div class="activity-timeline relative">
                    <template x-for="activity in recentActivity" :key="activity.id">
                        <div class="timeline-item">
                            <div>
                                <p class="text-sm text-gray-900 dark:text-white" x-html="activity.description"></p>
                                <div class="flex items-center mt-1 space-x-3">
                                    <span class="text-xs text-gray-500 dark:text-gray-400" x-text="activity.date"></span>
                                    <span class="text-xs text-gray-400 dark:text-gray-500">•</span>
                                    <span class="text-xs text-gray-500 dark:text-gray-400" x-text="activity.time"></span>
                                    <span class="text-xs text-gray-400 dark:text-gray-500">•</span>
                                    <span class="text-xs text-gray-500 dark:text-gray-400" x-text="activity.ip"></span>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
                
                <div class="mt-6 text-center">
                    <button @click="loadMoreActivity()" 
                            class="px-4 py-2 text-sm text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-200 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors">
                        Charger plus d'activités
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Script Alpine.js pour la logique du profil --}}
<script>
function userProfile() {
    return {
        // État actif de l'onglet
        activeTab: 'general',
        loading: false,
        
        // Données du profil
        profile: {
            name: '{{ auth()->user()->name }}',
            email: '{{ auth()->user()->email }}',
            phone: '+225 07 87 45 23',
            department: 'Commercial',
            bio: 'Commercial expérimenté spécialisé dans la découpe laser industrielle.'
        },
        
        // Préférences utilisateur
        preferences: {
            dark_mode: false,
            sidebar_collapsed: false,
            language: 'fr',
            timezone: 'Africa/Abidjan',
            notify_new_quotes: true,
            notify_dxf_upload: true,
            weekly_reports: true,
            email_frequency: 'daily'
        },
        
        // Formulaire mot de passe
        passwordForm: {
            current_password: '',
            new_password: '',
            confirm_password: ''
        },
        
        // États d'affichage des mots de passe
        showCurrentPassword: false,
        showNewPassword: false,
        showConfirmPassword: false,
        
        // Données de sécurité
        security: {
            twofa_enabled: false,
            last_password_change: '2024-12-15',
        },
        
        // Sessions actives
        activeSessions: [
            { id: 1, device: 'Chrome Windows', location: 'Abidjan, CI', last_activity: '2025-02-04 14:30' },
            { id: 2, device: 'Mobile Safari', location: 'Abidjan, CI', last_activity: '2025-02-04 09:15' }
        ],
        
        // Statistiques utilisateur
        userStats: {
            quotes_created: 12,
            revenue_generated: 2850000,
            avg_time_per_quote: '24m'
        },
        
        // Activité récente
        recentActivity: [
            {
                id: 1,
                description: 'Création du devis <strong>DV-2025-0005</strong>',
                date: 'Aujourd\'hui',
                time: '14:30',
                ip: '192.168.1.100'
            },
            {
                id: 2,
                description: 'Modification des préférences de notification',
                date: 'Hier',
                time: '16:45',
                ip: '192.168.1.100'
            },
            {
                id: 3,
                description: 'Connexion depuis un nouvel appareil',
                date: '2 Fév',
                time: '09:15',
                ip: '192.168.1.105'
            },
            {
                id: 4,
                description: 'Export de la liste des devis en Excel',
                date: '1 Fév',
                time: '11:20',
                ip: '192.168.1.100'
            }
        ],
        
        // Initialisation
        init() {
            // Charger les préférences depuis localStorage
            this.loadPreferences();
        },
        
        // Chargement des préférences
        loadPreferences() {
            const savedPrefs = localStorage.getItem('user_preferences');
            if (savedPrefs) {
                this.preferences = { ...this.preferences, ...JSON.parse(savedPrefs) };
            }
        },
        
        // Mise à jour du profil
        async updateProfile() {
            this.loading = true;
            
            try {
                // Simulation d'un appel API
                await new Promise(resolve => setTimeout(resolve, 1500));
                
                Alpine.store('app').showNotification({
                    type: 'success',
                    title: 'Profil mis à jour',
                    message: 'Vos informations ont été sauvegardées avec succès.'
                });
                
            } catch (error) {
                Alpine.store('app').showNotification({
                    type: 'error',
                    title: 'Erreur',
                    message: 'Une erreur est survenue lors de la mise à jour.'
                });
            } finally {
                this.loading = false;
            }
        },
        
        // Sauvegarde des préférences
        savePreferences() {
            localStorage.setItem('user_preferences', JSON.stringify(this.preferences));
            
            Alpine.store('app').showNotification({
                type: 'success',
                title: 'Préférences sauvegardées',
                message: 'Vos préférences ont été mises à jour.'
            });
        },
        
        // Toggle du mode sombre
        toggleDarkMode() {
            // Logique pour basculer le thème
            document.documentElement.classList.toggle('dark', this.preferences.dark_mode);
            localStorage.setItem('theme', this.preferences.dark_mode ? 'dark' : 'light');
        },
        
        // Mise à jour du mot de passe
        async updatePassword() {
            if (!this.canUpdatePassword()) return;
            
            this.loading = true;
            
            try {
                // Simulation d'un appel API
                await new Promise(resolve => setTimeout(resolve, 2000));
                
                // Réinitialisation du formulaire
                this.passwordForm = {
                    current_password: '',
                    new_password: '',
                    confirm_password: ''
                };
                
                Alpine.store('app').showNotification({
                    type: 'success',
                    title: 'Mot de passe changé',
                    message: 'Votre mot de passe a été mis à jour avec succès.'
                });
                
            } catch (error) {
                Alpine.store('app').showNotification({
                    type: 'error',
                    title: 'Erreur',
                    message: 'Impossible de changer le mot de passe.'
                });
            } finally {
                this.loading = false;
            }
        },
        
        // Validation du formulaire mot de passe
        canUpdatePassword() {
            return this.passwordForm.current_password && 
                   this.passwordForm.new_password && 
                   this.passwordForm.confirm_password &&
                   this.passwordForm.new_password === this.passwordForm.confirm_password &&
                   this.passwordForm.new_password.length >= 8;
        },
        
        // Force du mot de passe
        getPasswordStrengthWidth() {
            const password = this.passwordForm.new_password;
            if (!password) return 0;
            
            let strength = 0;
            if (password.length >= 8) strength += 25;
            if (/[a-z]/.test(password)) strength += 25;
            if (/[A-Z]/.test(password)) strength += 25;
            if (/[0-9]/.test(password) && /[^A-Za-z0-9]/.test(password)) strength += 25;
            
            return strength;
        },
        
        getPasswordStrengthClass() {
            const width = this.getPasswordStrengthWidth();
            if (width < 50) return 'bg-red-500';
            if (width < 75) return 'bg-yellow-500';
            return 'bg-green-500';
        },
        
        getPasswordStrengthText() {
            const width = this.getPasswordStrengthWidth();
            if (width === 0) return '';
            if (width < 50) return 'Faible';
            if (width < 75) return 'Moyen';
            return 'Fort';
        },
        
        // Actions de sécurité
        toggle2FA() {
            this.security.twofa_enabled = !this.security.twofa_enabled;
            
            Alpine.store('app').showNotification({
                type: 'info',
                title: 'Authentification 2FA',
                message: this.security.twofa_enabled ? 
                        'Authentification à deux facteurs activée.' : 
                        'Authentification à deux facteurs désactivée.'
            });
        },
        
        revokeSession(sessionId) {
            if (confirm('Êtes-vous sûr de vouloir révoquer cette session ?')) {
                this.activeSessions = this.activeSessions.filter(s => s.id !== sessionId);
                
                Alpine.store('app').showNotification({
                    type: 'success',
                    title: 'Session révoquée',
                    message: 'La session a été fermée avec succès.'
                });
            }
        },
        
        logoutAllDevices() {
            if (confirm('Cela vous déconnectera de tous vos appareils. Continuer ?')) {
                Alpine.store('app').showNotification({
                    type: 'info',
                    title: 'Déconnexion en cours',
                    message: 'Déconnexion de tous les appareils...'
                });
                
                setTimeout(() => {
                    window.location.href = '/login';
                }, 2000);
            }
        },
        
        // Actions diverses
        openAvatarModal() {
            Alpine.store('app').showNotification({
                type: 'info',
                title: 'Changement d\'avatar',
                message: 'Fonctionnalité en cours de développement.'
            });
        },
        
        downloadProfile() {
            Alpine.store('app').showNotification({
                type: 'info',
                title: 'Export en cours',
                message: 'Génération de votre profil en PDF...'
            });
        },
        
        downloadSecurityReport() {
            Alpine.store('app').showNotification({
                type: 'info',
                title: 'Rapport de sécurité',
                message: 'Génération du rapport en cours...'
            });
        },
        
        loadMoreActivity() {
            Alpine.store('app').showNotification({
                type: 'info',
                title: 'Chargement',
                message: 'Chargement de plus d\'activités...'
            });
        },
        
        // Utilitaires
        formatCurrency(amount) {
            return new Intl.NumberFormat('fr-FR', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            }).format(amount || 0) + ' FCFA';
        }
    }
}
</script>
@endpush

@section('content')
@endsection