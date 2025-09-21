{{-- 
    Vue: Création de Devis avec Client Inline
    Fichier: resources/views/quotes/create.blade.php
    
    Fonctionnalités:
    - Mode feuilles adaptatif (Client/DYM)
    - Formulaire client inline intégré
    - Calculs automatiques temps réel
    - Validation complète
    - Transaction atomique
--}}

@extends('layouts.app')

@section('title', 'Création de Devis')
@section('meta_description', 'Créer un nouveau devis de découpe laser avec gestion client intégrée')

@push('head-scripts')
<style>
    .glass-morphism {
        backdrop-filter: blur(16px) saturate(180%);
        background-color: rgba(255, 255, 255, 0.75);
        border: 1px solid rgba(209, 213, 219, 0.3);
    }
    
    .dark .glass-morphism {
        background-color: rgba(17, 24, 39, 0.75);
        border: 1px solid rgba(75, 85, 99, 0.3);
    }
    
    .gradient-bg {
        background: linear-gradient(135deg, rgb(59, 130, 246) 0%, rgb(139, 92, 246) 100%);
    }
    
    .material-card {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        transform: translateY(0);
    }
    
    .material-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    }
    
    .calculator-display {
        background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
        color: #00ff88;
        font-family: 'Monaco', 'Menlo', monospace;
    }

    .slide-down-enter {
        opacity: 0;
        transform: translateY(-10px);
    }
    
    .slide-down-enter-active {
        opacity: 1;
        transform: translateY(0);
        transition: all 0.3s ease-out;
    }
</style>
@endpush

@section('content')
<div class="max-w-7xl mx-auto" x-data="quoteCreator()" x-init="init()"> 
    {{-- Header avec progress --}}
    <div class="glass-morphism rounded-xl mb-6 overflow-hidden">
        <div class="gradient-bg p-6">
            <div class="flex items-center justify-between text-white">
                <div>
                    <h1 class="text-3xl font-bold flex items-center gap-3">
                        <div class="p-2 bg-white/20 rounded-lg">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                            </svg>
                        </div>
                        Nouveau Devis Découpe Laser
                    </h1>
                    <p class="text-blue-100 mt-2">Création automatisée avec mode feuilles adaptatif</p>
                </div>
                <div class="text-right">
                    <div class="text-sm text-blue-200">N° Devis Provisoire</div>
                    <div class="text-xl font-mono font-bold" x-text="quoteNumber"></div>
                </div>
            </div>
        </div>
        
        {{-- Barre de progression --}}
        <div class="bg-white dark:bg-gray-800 px-6 py-4">
            <div class="flex items-center justify-between mb-2">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Progression</span>
                <span class="text-sm text-gray-500 dark:text-gray-400" x-text="Math.round(progress) + '%'"></span>
            </div>
            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                <div class="bg-gradient-to-r from-blue-500 to-purple-600 h-2 rounded-full transition-all duration-500 ease-out"
                     :style="'width: ' + progress + '%'"></div>
            </div>
        </div>
    </div>

    <form @submit.prevent="saveQuote()" class="space-y-6">
        @csrf
        
        {{-- Étape 1: Mode Fourniture Feuilles --}}
        <div class="glass-morphism rounded-xl p-6 border-l-4 border-purple-500" 
            x-show="currentStep >= 1" 
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 transform translate-y-4"
            x-transition:enter-end="opacity-100 transform translate-y-0">
            
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-gray-800 dark:text-white flex items-center gap-3">
                    <div class="w-8 h-8 bg-purple-100 dark:bg-purple-900/30 rounded-full flex items-center justify-center">
                        <span class="text-purple-600 dark:text-purple-400 font-bold">1</span>
                    </div>
                    Mode de Fourniture des Feuilles
                </h2>
                <div class="text-sm text-gray-500 dark:text-gray-400">
                    Étape critique pour la tarification
                </div>
            </div>
            
            <div class="grid md:grid-cols-2 gap-6">
                {{-- Mode DYM Fournit --}}
                <div class="relative">
                    <input type="radio" id="mode-dym" name="client_provides_sheets" value="0" 
                           x-model="formData.client_provides_sheets" class="sr-only">
                    <label for="mode-dym" 
                           :class="formData.client_provides_sheets === '0' ? 
                                   'ring-2 ring-blue-500 bg-blue-50 dark:bg-blue-900/20 border-blue-200 dark:border-blue-700' : 
                                   'border-gray-200 dark:border-gray-700 hover:border-blue-300 dark:hover:border-blue-600'"
                           class="material-card cursor-pointer block p-6 bg-white dark:bg-gray-800 rounded-xl border-2 transition-all duration-300">
                        
                        <div class="flex items-start space-x-4">
                            <div class="flex-shrink-0">
                                <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl flex items-center justify-center">
                                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-4m-5 0H3m2 0h3M9 7h6m-6 4h6m-2 4h2m-6 0h2"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="flex-1">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">
                                    DYM fournit les feuilles
                                </h3>
                                <p class="text-gray-600 dark:text-gray-400 text-sm mb-3">
                                    Tarification complète incluant le coût des matériaux première
                                </p>
                                <div class="space-y-2">
                                    <div class="flex items-center text-sm text-green-600 dark:text-green-400">
                                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                        </svg>
                                        Prix feuille + Découpe + Laser
                                    </div>
                                    <div class="flex items-center text-sm text-green-600 dark:text-green-400">
                                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                        </svg>
                                        Service complet clé en main
                                    </div>
                                </div>
                            </div>
                        </div>
                    </label>
                </div>

                {{-- Mode Client Fournit --}}
                <div class="relative">
                    <input type="radio" id="mode-client" name="client_provides_sheets" value="1" 
                           x-model="formData.client_provides_sheets" class="sr-only">
                    <label for="mode-client" 
                           :class="formData.client_provides_sheets === '1' ? 
                                   'ring-2 ring-orange-500 bg-orange-50 dark:bg-orange-900/20 border-orange-200 dark:border-orange-700' : 
                                   'border-gray-200 dark:border-gray-700 hover:border-orange-300 dark:hover:border-orange-600'"
                           class="material-card cursor-pointer block p-6 bg-white dark:bg-gray-800 rounded-xl border-2 transition-all duration-300">
                        
                        <div class="flex items-start space-x-4">
                            <div class="flex-shrink-0">
                                <div class="w-12 h-12 bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl flex items-center justify-center">
                                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="flex-1">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">
                                    Client fournit les feuilles
                                </h3>
                                <p class="text-gray-600 dark:text-gray-400 text-sm mb-3">
                                    Prestation de découpe uniquement, matière fournie par le client
                                </p>
                                <div class="space-y-2">
                                    <div class="flex items-center text-sm text-orange-600 dark:text-orange-400">
                                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                        </svg>
                                        Découpe + Laser uniquement
                                    </div>
                                    <div class="flex items-center text-sm text-orange-600 dark:text-orange-400">
                                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                        </svg>
                                        Tarification réduite
                                    </div>
                                </div>
                            </div>
                        </div>
                    </label>
                </div>
            </div>
        </div>

        {{-- Étape 2: Sélection/Création Client --}}
        <div class="glass-morphism rounded-xl p-6 border-l-4 border-green-500" 
            x-show="currentStep >= 2" 
            x-transition:enter="transition ease-out duration-300 delay-150"
            x-transition:enter-start="opacity-0 transform translate-y-4"
            x-transition:enter-end="opacity-100 transform translate-y-0">
            
            {{-- <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-gray-800 dark:text-white flex items-center gap-3">
                    <div class="w-8 h-8 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center">
                        <span class="text-green-600 dark:text-green-400 font-bold">2</span>
                    </div>
                    Sélection/Création du Client
                </h2>
            </div> --}}


            <div class="grid lg:grid-cols-2 gap-6">
                {{-- Recherche client existant --}}
                <div class="space-y-4">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Rechercher un client existant
                    </label>
                    
                   


                    <!-- Section Recherche Client - Début -->
                    <div class="relative">
                        <!-- Champ de recherche -->
                        <div class="relative">
                            <input type="text" 
                                x-model="searchQuery"
                                @input.debounce.300ms="searchClients()"
                                @focus="showResults = true"
                                @blur="setTimeout(() => { showResults = false }, 200)"
                                placeholder="Nom, email ou téléphone du client..."
                                class="block w-full pl-10 pr-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition-colors">
                            <!-- Icône de recherche -->
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                            </div>
                            <!-- Indicateur de chargement -->
                            <div x-show="isSearching" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                <svg class="animate-spin h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                            </div>
                        </div>

                        <!-- Résultats de recherche -->
                        <div x-show="showResults && searchResults.length > 0" 
                            x-transition
                            class="absolute top-full left-0 right-0 mt-1 bg-white dark:bg-gray-800 rounded-lg shadow-lg border border-gray-200 dark:border-gray-700 z-20 max-h-64 overflow-y-auto">
                            <template x-for="client in searchResults" :key="client.id">
                                <button type="button" 
                                        @click="selectClient(client)"
                                        class="w-full px-4 py-3 text-left hover:bg-gray-50 dark:hover:bg-gray-700 border-b border-gray-100 dark:border-gray-700 last:border-b-0 transition-colors">
                                    <div class="flex items-center space-x-3">
                                        <div class="flex-shrink-0">
                                            <div class="w-8 h-8 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center">
                                                <span class="text-green-600 dark:text-green-400 text-sm font-medium" 
                                                    x-text="client.company_name?.charAt(0) || client.name?.charAt(0)"></span>
                                            </div>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-gray-900 dark:text-white truncate" 
                                            x-text="client.company_name || client.name"></p>
                                            <p class="text-sm text-gray-500 dark:text-gray-400 truncate">
                                                <span x-text="client.email || 'Pas d\'email'"></span>
                                                <span x-show="client.phone"> • <span x-text="client.phone"></span></span>
                                            </p>
                                        </div>
                                    </div>
                                </button>
                            </template>
                        </div>

                        <!-- Aucun résultat trouvé -->
                        <div x-show="showResults && searchQuery.length > 2 && searchResults.length === 0 && !isSearching" 
                            x-transition
                            class="absolute top-full left-0 right-0 mt-1 bg-white dark:bg-gray-800 rounded-lg shadow-lg border border-gray-200 dark:border-gray-700 z-20 p-4">
                            <div class="text-center text-gray-500 dark:text-gray-400">
                                <svg class="mx-auto h-12 w-12 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 12h6m-6-4h6m2 5.291A7.962 7.962 0 0112 15c-2.137 0-4.146.832-5.636 2.364M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                                <p class="text-sm">Aucun client trouvé pour "<span x-text="searchQuery"></span>"</p>
                                <button type="button" 
                                        @click="showNewClientForm = true; showResults = false"
                                        class="mt-2 text-sm text-green-600 hover:text-green-800 dark:text-green-400 dark:hover:text-green-200 font-medium">
                                    Créer ce client
                                </button>
                            </div>
                        </div>
                    </div>
                    <!-- Section Recherche Client - Fin -->







                    {{-- Client sélectionné --}}
                    <div x-show="formData.selectedClient && !showNewClientForm" 
                         x-transition
                         class="p-4 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-800">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center">
                                    <span class="text-green-600 dark:text-green-400 font-medium" x-text="(formData.selectedClient?.company_name || formData.selectedClient?.name)?.charAt(0)"></span>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-green-800 dark:text-green-300" x-text="formData.selectedClient?.company_name || formData.selectedClient?.name"></p>
                                    <p class="text-sm text-green-600 dark:text-green-400">
                                        <span x-text="formData.selectedClient?.email"></span>
                                        <span x-show="formData.selectedClient?.phone"> • <span x-text="formData.selectedClient?.phone"></span></span>
                                    </p>
                                </div>
                            </div>
                            <button type="button" 
                                    @click="clearSelectedClient()"
                                    class="text-green-400 hover:text-green-600 dark:hover:text-green-200 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </div>
                    </div>

                    {{-- Bouton nouveau client --}}
                    <div x-show="!formData.selectedClient && !showNewClientForm">
                        <button type="button" 
                                @click="showNewClientForm = true"
                                class="w-full p-4 border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg text-gray-600 dark:text-gray-400 hover:border-green-400 dark:hover:border-green-500 hover:text-green-600 dark:hover:text-green-400 transition-colors">
                            <div class="flex items-center justify-center space-x-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                </svg>
                                <span>Créer un nouveau client</span>
                            </div>
                        </button>
                    </div>
                </div>

                {{-- Formulaire nouveau client avec champs dynamiques --}}
                <div x-show="showNewClientForm" 
                    x-transition:enter="slide-down-enter slide-down-enter-active"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100 transform translateY(0)"
                    x-transition:leave-end="opacity-0 transform translateY(-10px)"
                    class="space-y-4">
                    
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                            Nouveau Client
                        </h3>
                        <button type="button" 
                                @click="showNewClientForm = false; clearNewClientForm()"
                                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    {{-- Type client (en premier pour conditionner l'affichage) --}}
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Type de client <span class="text-red-500">*</span>
                        </label>
                        <select x-model="formData.newClient.client_type"
                                @change="validateNewClientField('client_type'); clearTypeSpecificFields()"
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                :class="formData.newClientErrors.client_type ? 'border-red-500' : ''">
                            <option value="">Sélectionner...</option>
                            <option value="entreprise">Entreprise</option>
                            <option value="particulier">Particulier</option>
                            {{-- <option value="administration">Administration</option> --}}
                        </select>
                        <p x-show="formData.newClientErrors.client_type" 
                        x-text="formData.newClientErrors.client_type" 
                        class="mt-1 text-sm text-red-600"></p>
                    </div>

                    {{-- Champs dynamiques selon le type --}}
                    <div x-show="formData.newClient.client_type" x-transition class="space-y-4">
                        
                        {{-- ========== CHAMPS POUR PARTICULIER ========== --}}
                        <template x-if="formData.newClient.client_type === 'particulier'">
                            <div class="grid grid-cols-2 gap-4">
                                {{-- Nom et Prénoms (obligatoire) --}}
                                <div class="col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Nom et Prénoms <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" 
                                        x-model="formData.newClient.name"
                                        @input="validateNewClientField('name')"
                                        placeholder="Jean Dupont"
                                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                        :class="formData.newClientErrors.name ? 'border-red-500' : ''">
                                    <p x-show="formData.newClientErrors.name" 
                                    x-text="formData.newClientErrors.name" 
                                    class="mt-1 text-sm text-red-600"></p>
                                </div>

                                {{-- Téléphone (obligatoire pour particulier) --}}
                                <div class="col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Téléphone <span class="text-red-500">*</span>
                                    </label>
                                    <input type="tel" 
                                        x-model="formData.newClient.phone"
                                        @input="validateNewClientField('phone')"
                                        placeholder="+225 07 12 34 56 78"
                                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                        :class="formData.newClientErrors.phone ? 'border-red-500' : ''">
                                    <p x-show="formData.newClientErrors.phone" 
                                    x-text="formData.newClientErrors.phone" 
                                    class="mt-1 text-sm text-red-600"></p>
                                </div>

                                {{-- Email (optionnel) --}}
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Email <span class="text-gray-400">(optionnel)</span>
                                    </label>
                                    <input type="email" 
                                        x-model="formData.newClient.email"
                                        @input="validateNewClientField('email')"
                                        placeholder="jean@gmail.com"
                                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                        :class="formData.newClientErrors.email ? 'border-red-500' : ''">
                                    <p x-show="formData.newClientErrors.email" 
                                    x-text="formData.newClientErrors.email" 
                                    class="mt-1 text-sm text-red-600"></p>
                                </div>

                                {{-- 🆕 Adresse (obligatoire maintenant) --}}
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Adresse <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" 
                                        x-model="formData.newClient.address"
                                        @input="validateNewClientField('address')"
                                        placeholder="Cocody, Riviera Golf..."
                                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                        :class="formData.newClientErrors.address ? 'border-red-500' : ''">
                                    <p x-show="formData.newClientErrors.address" 
                                    x-text="formData.newClientErrors.address" 
                                    class="mt-1 text-sm text-red-600"></p>
                                </div>

                                {{-- Ville (obligatoire maintenant) --}}
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Ville <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" 
                                        x-model="formData.newClient.city"
                                        @input="validateNewClientField('city')"
                                        placeholder="Abidjan"
                                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                        :class="formData.newClientErrors.city ? 'border-red-500' : ''">
                                    <p x-show="formData.newClientErrors.city" 
                                    x-text="formData.newClientErrors.city" 
                                    class="mt-1 text-sm text-red-600"></p>
                                </div>
                            </div>
                        </template>

                        {{-- ========== CHAMPS POUR ENTREPRISE/ADMINISTRATION ========== --}}
                        <template x-if="formData.newClient.client_type === 'entreprise' || formData.newClient.client_type === 'administration'">
                            <div class="grid grid-cols-2 gap-4">
                                {{-- Nom entreprise (obligatoire) --}}
                                <div class="col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        <span x-text="formData.newClient.client_type === 'administration' ? 'Nom de l\'administration' : 'Nom de l\'entreprise'"></span>
                                        <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" 
                                        x-model="formData.newClient.company_name"
                                        @input="validateNewClientField('company_name')"
                                        :placeholder="formData.newClient.client_type === 'administration' ? 'Ministère, Mairie...' : 'SODECI, CIE, ORANGE...'"
                                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                        :class="formData.newClientErrors.company_name ? 'border-red-500' : ''">
                                    <p x-show="formData.newClientErrors.company_name" 
                                    x-text="formData.newClientErrors.company_name" 
                                    class="mt-1 text-sm text-red-600"></p>
                                </div>

                                {{-- Nom contact --}}
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Nom du contact
                                    </label>
                                    <input type="text" 
                                        x-model="formData.newClient.contact_name"
                                        placeholder="Jean Dupont"
                                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                </div>

                                {{-- Téléphone --}}
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Téléphone
                                    </label>
                                    <input type="tel" 
                                        x-model="formData.newClient.phone"
                                        placeholder="+225 20 21 22 23"
                                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                </div>

                                {{-- Email --}}
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Email
                                    </label>
                                    <input type="email" 
                                        x-model="formData.newClient.email"
                                        @input="validateNewClientField('email')"
                                        placeholder="contact@entreprise.ci"
                                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                        :class="formData.newClientErrors.email ? 'border-red-500' : ''">
                                    <p x-show="formData.newClientErrors.email" 
                                    x-text="formData.newClientErrors.email" 
                                    class="mt-1 text-sm text-red-600"></p>
                                </div>

                                {{-- Adresse (obligatoire) --}}
                                <div class="col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Adresse <span class="text-red-500">*</span>
                                    </label>
                                    <textarea x-model="formData.newClient.address"
                                            @input="validateNewClientField('address')"
                                            rows="2"
                                            placeholder="01 BP 1843 Abidjan 01"
                                            class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent resize-none"
                                            :class="formData.newClientErrors.address ? 'border-red-500' : ''"></textarea>
                                    <p x-show="formData.newClientErrors.address" 
                                    x-text="formData.newClientErrors.address" 
                                    class="mt-1 text-sm text-red-600"></p>
                                </div>

                                {{-- Ville (obligatoire) --}}
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Ville <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" 
                                        x-model="formData.newClient.city"
                                        @input="validateNewClientField('city')"
                                        placeholder="Abidjan"
                                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                        :class="formData.newClientErrors.city ? 'border-red-500' : ''">
                                    <p x-show="formData.newClientErrors.city" 
                                    x-text="formData.newClientErrors.city" 
                                    class="mt-1 text-sm text-red-600"></p>
                                </div>

                                {{-- Code postal --}}
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Code postal
                                    </label>
                                    <input type="text" 
                                        x-model="formData.newClient.postal_code"
                                        placeholder="01"
                                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Boutons actions nouveau client --}}
                    <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <button type="button" 
                                @click="showNewClientForm = false; clearNewClientForm()"
                                class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                            Annuler
                        </button>
                        <button type="button" 
                                @click="validateAndUseNewClient()"
                                :disabled="!canCreateNewClient()"
                                :class="canCreateNewClient() ? 
                                    'bg-green-600 hover:bg-green-700 text-white' : 
                                    'bg-gray-300 dark:bg-gray-600 text-gray-500 dark:text-gray-400 cursor-not-allowed'"
                                class="px-4 py-2 text-sm font-medium rounded-md transition-colors">
                            Utiliser ce client
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Étape 3: Lignes de Devis --}}
        <div class="glass-morphism rounded-xl p-6 border-l-4 border-yellow-500" 
             x-show="currentStep >= 3" 
             x-transition:enter="transition ease-out duration-300 delay-300"
             x-transition:enter-start="opacity-0 transform translate-y-4"
             x-transition:enter-end="opacity-100 transform translate-y-0">
            
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-gray-800 dark:text-white flex items-center gap-3">
                    <div class="w-8 h-8 bg-yellow-100 dark:bg-yellow-900/30 rounded-full flex items-center justify-center">
                        <span class="text-yellow-600 dark:text-yellow-400 font-bold">3</span>
                    </div>
                    Configuration des Lignes
                </h2>
                <button type="button" 
                        @click="addQuoteLine()"
                        class="flex items-center space-x-2 px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-white rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    <span>Ajouter une ligne</span>
                </button>
            </div>

            {{-- Liste des lignes --}}
            <div class="space-y-4">
                <template x-for="(line, index) in formData.lines" :key="index">
                    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                        {{-- <div class="grid grid-cols-12 gap-4 items-end"> --}}
                        


                            <div class="grid grid-cols-12 gap-3 items-end">
    {{-- Matériau --}}
    <div class="col-span-2">
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
            Matériau<span class="text-red-500">*</span>
        </label>
        <select x-model="line.material_id" 
                @change="updateLineCalculations(index)"
                class="block w-full px-2 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-yellow-500 text-sm">
            <option value="">Matériau...</option>
            <template x-for="material in materials" :key="material.id">
                <option :value="material.id" x-text="material.name"></option>
            </template>
        </select>
    </div>

    {{-- Épaisseur --}}
    <div class="col-span-1">
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
            Ép (mm)<span class="text-red-500">*</span>
        </label>
        {{-- <select x-model="line.thickness_mm" 
                @change="updateLineCalculations(index)"
                :disabled="!line.material_id"
                class="block w-full px-1 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-yellow-500 disabled:opacity-50 text-sm">
            <option value="">--</option>
            <template x-for="thickness in getAvailableThicknesses(line.material_id)" :key="thickness">
                <option :value="thickness" x-text="thickness"></option>
            </template>
        </select> --}}

        <select x-model="line.thickness_mm" 
            @change="updateLineCalculations(index)"
            :disabled="!line.material_id"
            class="block w-full px-1 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-yellow-500 disabled:opacity-50 text-sm">
            <option value="">--</option>
            <template x-for="thickness in getAvailableThicknesses(line.material_id)" :key="thickness.value || thickness">
                <option :value="thickness.value || thickness" 
                        x-text="thickness.label || thickness"></option>
            </template>
        </select>

    </div>

    {{-- Quantité --}}
    <div class="col-span-1">
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
            Qté<span class="text-red-500">*</span>
        </label>
        <input type="number" 
               x-model.number="line.quantity" 
               @input="updateLineCalculations(index)"
               min="1" 
               class="block w-full px-1 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-yellow-500 text-sm">
    </div>

    {{-- Prix unitaire (conditionnel) --}}
    <div class="col-span-2" x-show="formData.client_provides_sheets === '0'">
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
            PU<span class="text-red-500">*</span>
        </label>
        <div class="px-3 py-2 bg-gray-50 dark:bg-gray-600 border border-gray-300 dark:border-gray-600 rounded-md text-sm text-gray-900 dark:text-white font-mono">
            <span x-text="formatCurrency(line.sheet_unit_price)"></span>
        </div>
    </div>


    {{-- 🆕 Fichier DXF --}}
    <div :class="formData.client_provides_sheets === '0' ? 'col-span-2' : 'col-span-3'">
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
            F.DXF
        </label>
        <div class="relative">
            <input type="file" 
                   :id="'dxf_file_' + index"
                   accept=".dxf"
                   @change="handleDxfFileUpload($event, index)"
                   class="hidden">
            <button type="button" 
                    @click="$el.previousElementSibling.click()"
                    :class="line.dxf_filename ? 'border-green-500 bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-300' : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-500 dark:text-gray-400'"
                    class="w-full px-2 py-2 border rounded-md hover:bg-gray-50 dark:hover:bg-gray-600 transition-colors flex items-center justify-center space-x-1 text-xs">
                <svg class="w-3 h-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                </svg>
                <span x-text="line.dxf_filename ? '✓ DXF' : 'DXF'" class="truncate"></span>
            </button>
        </div>
    </div>

    {{-- 🆕 Temps laser --}}
    <div :class="formData.client_provides_sheets === '0' ? 'col-span-1' : 'col-span-1'">
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
            T.laser (s)
        </label>
        <div class="relative">
            <input type="number" 
                   x-model.number="line.laser_time_per_sheet" 
                   @input="updateLineCalculations(index)"
                   min="0" 
                   step="1"
                   placeholder="0"
                   class="block w-full pl-2 pr-6 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-yellow-500 text-sm">
            <div class="absolute inset-y-0 right-0 pr-1 flex items-center pointer-events-none">
            <span class="text-gray-400 text-xs">s</span>
            </div>
        </div>
    </div>

    {{-- Total ligne --}}
    {{-- <div :class="formData.client_provides_sheets === '0' ? 'col-span-2' : 'col-span-1'">
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
            Total ligne 2
        </label>
        <div class="px-2 py-2 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-md text-xs font-medium text-green-800 dark:text-green-300 font-mono">
            <span x-text="formatCurrencyCompact(line.line_total)"></span>
        </div>
    </div> --}}


    <div :class="formData.client_provides_sheets === '0' ? 'col-span-2' : 'col-span-4'">
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
            Total ligne<span class="text-red-500">*</span>
        </label>
        <div class="px-3 py-2 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-md text-sm font-medium text-green-800 dark:text-green-300 font-mono">
            <span x-text="formatCurrency(line.line_total)"></span>
        </div>
    </div>

    {{-- Actions --}}
    <div class="col-span-1">
        <label class="block text-sm font-medium text-transparent mb-1">
            &nbsp;
        </label>
        <button type="button" 
                @click="removeQuoteLine(index)"
                class="w-full p-2 text-red-600 hover:text-red-800 hover:bg-red-50 dark:hover:bg-red-900/20 rounded transition-colors">
            <svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
            </svg>
        </button>
    </div>
</div>














                        {{-- Détail des coûts pour cette ligne --}}
                        <div x-show="line.material_id && line.thickness_mm" 
                             x-transition
                             class="mt-4 p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                            <div class="grid grid-cols-4 gap-4 text-sm">
                                <div x-show="formData.client_provides_sheets === '0'">
                                    <span class="text-gray-500 dark:text-gray-400">Feuilles:</span>
                                    <span class="font-medium text-gray-900 dark:text-white font-mono" x-text="formatCurrency(line.sheet_subtotal)"></span>
                                </div>
                                <div>
                                    <span class="text-gray-500 dark:text-gray-400">Découpe:</span>
                                    <span class="font-medium text-gray-900 dark:text-white font-mono" x-text="formatCurrency(line.cutting_subtotal)"></span>
                                </div>
                                <div>
                                    <span class="text-gray-500 dark:text-gray-400">Laser:</span>
                                    <span class="font-medium text-gray-900 dark:text-white font-mono">
                                        <span x-show="line.laser_subtotal > 0" x-text="formatCurrency(line.laser_subtotal)"></span>
                                        <span x-show="line.laser_subtotal === 0" class="text-orange-500">En attente DXF</span>
                                    </span>
                                </div>
                                <div>
                                    <span class="text-gray-500 dark:text-gray-400">Total:</span>
                                    <span class="font-bold text-green-600 dark:text-green-400 font-mono" x-text="formatCurrency(line.line_total)"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- Message si aucune ligne --}}
                <div x-show="formData.lines.length === 0" 
                     class="text-center py-12 text-gray-500 dark:text-gray-400">
                    <svg class="mx-auto h-12 w-12 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    <p>Aucune ligne ajoutée. Cliquez sur "Ajouter une ligne" pour commencer.</p>
                </div>
            </div>
        </div>

        {{-- Étape 4: Résumé et Totaux --}}
        <div class="glass-morphism rounded-xl p-6 border-l-4 border-indigo-500" 
             x-show="currentStep >= 4" 
             x-transition:enter="transition ease-out duration-300 delay-450"
             x-transition:enter-start="opacity-0 transform translate-y-4"
             x-transition:enter-end="opacity-100 transform translate-y-0">
            
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-gray-800 dark:text-white flex items-center gap-3">
                    <div class="w-8 h-8 bg-indigo-100 dark:bg-indigo-900/30 rounded-full flex items-center justify-center">
                        <span class="text-indigo-600 dark:text-indigo-400 font-bold">4</span>
                    </div>
                    Résumé et Totaux
                </h2>
            </div>

            <div class="grid lg:grid-cols-2 gap-6">
                {{-- Calculatrice des totaux --}}
                <div class="calculator-display rounded-xl p-6">
                    <h3 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 0v5h5a2 2 0 012 2v2a2 2 0 01-2 2H9a2 2 0 01-2-2v-2a2 2 0 012-2h6V7z"></path>
                        </svg>
                        Calcul Automatique
                    </h3>
                    
                    <div class="space-y-3">
                        <div class="flex justify-between items-center py-2 border-b border-gray-600" x-show="formData.client_provides_sheets === '0'">
                            <span class="text-gray-300">Coût Feuilles:</span>
                            <span class="font-mono text-lg" x-text="formatCurrency(totals.subtotal_sheets)"></span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-600">
                            <span class="text-gray-300">Forfait Découpe:</span>
                            <span class="font-mono text-lg" x-text="formatCurrency(totals.subtotal_cutting)"></span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-600">
                            <span class="text-gray-300">Temps Laser:</span>
                            <span class="font-mono text-lg">
                                <span x-show="totals.subtotal_laser > 0" x-text="formatCurrency(totals.subtotal_laser)"></span>
                                <span x-show="totals.subtotal_laser === 0" class="text-orange-400">En attente DXF</span>
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-600">
                            <span class="text-gray-300">Préparation:</span>
                            <span class="font-mono text-lg" x-text="formatCurrency(totals.preparation_fee_amount)"></span>
                        </div>
                        <div class="flex justify-between items-center py-3 border-t-2 border-white/20">
                            <span class="text-white font-bold text-lg">Total HT:</span>
                            <span class="font-mono text-xl font-bold" x-text="formatCurrency(totals.total_ht)"></span>
                        </div>
                       
                        <div class="flex justify-between items-center py-2">
                            <span class="text-gray-300">TVA ({{$defaults['tva_rate']}}%):</span>
                            <span class="font-mono text-lg" x-text="formatCurrency(totals.tva_amount)"></span>
                        </div>
                        <div class="flex justify-between items-center py-3 border-t-2 border-green-400">
                            <span class="text-green-400 font-bold text-xl">Total TTC:</span>
                            <span class="font-mono text-2xl font-bold text-green-400" x-text="formatCurrency(totals.total_ttc)"></span>
                        </div>
                    </div>
                </div>

                {{-- Frais de préparation et notes --}}
                <div class="space-y-6">
                    <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                        <h4 class="font-medium text-gray-900 dark:text-white mb-3">Frais de Préparation DXF</h4>
                        <div class="space-y-2">
                            <template x-for="prep in preparationFees" :key="prep.id">
                                <label class="flex items-center space-x-3">
                                    <input type="radio" 
                                           name="preparation_fee_id" 
                                           :value="prep.id" 
                                           x-model="formData.preparation_fee_id"
                                           @change="calculateTotals()"
                                           class="text-indigo-600 focus:ring-indigo-500">
                                    <div class="flex-1 flex justify-between">
                                        <span class="text-sm text-gray-700 dark:text-gray-300" x-text="prep.display_name"></span>
                                        <span class="text-sm font-medium text-gray-900 dark:text-white font-mono" x-text="formatCurrency(prep.fee_amount)"></span>
                                    </div>
                                </label>
                            </template>
                        </div>
                    </div>

                    {{-- Notes --}}
                    <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Notes internes
                        </label>
                        <textarea x-model="formData.notes"
                                  name="notes"
                                  rows="4"
                                  placeholder="Notes ou commentaires sur ce devis..."
                                  class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-none"></textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- Actions finales --}}
        <div class="flex items-center justify-between pt-6 border-t border-gray-200 dark:border-gray-700">
            <button type="button" 
                    @click="saveDraft()"
                    class="flex items-center space-x-2 px-6 py-3 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                </svg>
                <span>Brouillon</span>
            </button>

            <div class="flex space-x-3">
                {{-- <button type="button" 
                        @click="previewQuote()"
                        :disabled="!canSaveQuote()"
                        class="flex items-center space-x-2 px-6 py-3 border border-blue-500 text-blue-600 bg-blue-50 dark:bg-blue-900/20 rounded-lg hover:bg-blue-100 dark:hover:bg-blue-900/40 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                    </svg>
                    <span>Prévisualiser</span>
                </button> --}}

                {{-- <button type="submit" 
                        :disabled="!canSaveQuote() || isSubmitting"
                        :class="canSaveQuote() && !isSubmitting ? 
                               'bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white' : 
                               'bg-gray-300 dark:bg-gray-600 text-gray-500 dark:text-gray-400 cursor-not-allowed'"
                        class="flex items-center space-x-2 px-8 py-3 rounded-lg font-medium transition-all duration-200 shadow-lg">
                    <svg x-show="!isSubmitting" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <svg x-show="isSubmitting" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="m4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span x-text="isSubmitting ? 'Création...' : 'Créer'"></span>
                </button> --}}

                <button type="submit" 
        :disabled="!canSaveQuote() || isSubmitting || isSuccess"
        :class="isSuccess ? 
               'bg-green-500 hover:bg-green-600 text-white cursor-default' : 
               (canSaveQuote() && !isSubmitting ? 
                'bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white' : 
                'bg-gray-300 dark:bg-gray-600 text-gray-500 dark:text-gray-400 cursor-not-allowed')"
        class="flex items-center space-x-2 px-8 py-3 rounded-lg font-medium transition-all duration-200 shadow-lg">
    
    {{-- Icône normale (état initial) --}}
    <svg x-show="!isSubmitting && !isSuccess" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
    </svg>
    
    {{-- Spinner (état traitement) --}}
    <svg x-show="isSubmitting && !isSuccess" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
        <path class="opacity-75" fill="currentColor" d="m4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
    </svg>
    
    {{-- Icône succès (état final) --}}
    <svg x-show="isSuccess" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
    </svg>
    
    {{-- Texte dynamique selon l'état --}}
    <span x-text="isSuccess ? '✅ Créé avec succès' : (isSubmitting ? 'Création...' : 'Créer le devis')"></span>
</button>
            </div>
        </div>
    </form>
</div>

{{-- Script Alpine.js avec données réelles de la BD --}}
<script>  
    function quoteCreator() {
        return {
            // ========== ÉTAT DU FORMULAIRE ==========
            currentStep: 1,
            progress: 25,
            quoteNumber: 'DV-2025-' + String(Math.floor(Math.random() * 9999) + 1).padStart(4, '0'),
            showNewClientForm: false,
            isSubmitting: false,
            isSuccess: false,
            // ========== RECHERCHE CLIENT ==========
            searchQuery: '',
            searchResults: [],
            showResults: false,
            isSearching: false,
            
            // ========== DONNÉES DU FORMULAIRE ==========
            formData: {
                client_provides_sheets: '', // '0' ou '1'
                selectedClient: null,
                newClient: {
                    company_name: '',
                    name: '',              // Pour particulier
                    contact_name: '',
                    email: '',
                    phone: '',
                    address: '',
                    city: 'Abidjan',
                    postal_code: '',
                    client_type: ''        // entreprise/particulier/administration
                },
                newClientErrors: {},
                lines: [],
                preparation_fee_id: '1', // Fichier prêt par défaut
                notes: ''
            },
            
            // ========== TOTAUX ==========
            totals: {
                subtotal_sheets: 0,
                subtotal_cutting: 0,
                subtotal_laser: 0,
                preparation_fee_amount: 0,
                total_ht: 0,
                tva_amount: 0,
                total_ttc: 0
            },

            // ========== DONNÉES DE RÉFÉRENCE (seront injectées) ==========
            materials: [],
            preparationFees: [],
            sheetPrices: {},
            cuttingFees: {},
            availableThicknesses: {},

            // ========== INITIALISATION ==========
            // async init() {
            //     // Injecter les données depuis le backend
            //     this.injectBackendData();
                
            //     // Initialiser les données par défaut si manquantes
            //     this.initializeDefaultData();
                
            //     // Configurer les watchers
            //     this.updateProgress();
            //     this.$watch('formData.client_provides_sheets', () => this.updateProgress());
            //     this.$watch('formData.selectedClient', () => this.updateProgress());
            //     this.$watch('formData.lines', () => { this.updateProgress(); this.calculateTotals(); });
            //     this.$watch('formData.preparation_fee_id', () => this.calculateTotals());
                
            //     // Charger les prix depuis l'API si pas injectés
            //     if (Object.keys(this.sheetPrices).length === 0) {
            //         await this.loadPricingData();
            //     }
            // },
            // ========== INITIALISATION ==========
            async init() {
                // Injecter les données depuis le backend
                this.injectBackendData();
                
                // Logs pour vérifier les données chargées
                console.log('📊 Données chargées:');
                console.log('- Matériaux:', this.materials.length, this.materials);
                console.log('- Frais préparation:', this.preparationFees.length, this.preparationFees);
                console.log('- Prix feuilles:', Object.keys(this.sheetPrices).length, 'matériaux');
                console.log('- Forfaits découpe:', Object.keys(this.cuttingFees).length, 'matériaux');
                console.log('- Épaisseurs:', Object.keys(this.availableThicknesses).length, 'matériaux');
                
                // Configurer les watchers
                this.updateProgress();
                this.$watch('formData.client_provides_sheets', () => this.updateProgress());
                this.$watch('formData.selectedClient', () => this.updateProgress());
                this.$watch('formData.lines', () => { this.updateProgress(); this.calculateTotals(); });
                this.$watch('formData.preparation_fee_id', () => this.calculateTotals());
                
                // Charger les prix depuis l'API si pas injectés
                if (Object.keys(this.sheetPrices).length === 0) {
                    console.log('🔄 Chargement des données de tarification depuis l\'API...');
                    await this.loadPricingData();
                }
            },

            // ========== INJECTION DES DONNÉES BACKEND ==========
            injectBackendData() {
                // Ces variables globales seront définies dans le HTML
                if (typeof window.backendData !== 'undefined') {
                    this.materials = window.backendData.materials || [];
                    this.preparationFees = window.backendData.preparationFees || [];
                    this.sheetPrices = window.backendData.sheetPrices || {};
                    this.cuttingFees = window.backendData.cuttingFees || {};
                    this.availableThicknesses = window.backendData.availableThicknesses || {};
                    this.defaults = window.backendData.defaults || {};;
                }
            },

            // initialisation des matériaux par défaut
            // ========== INITIALISATION DES DONNÉES PAR DÉFAUT ==========
            initializeDefaultData() {
                // Matériaux par défaut si vide
                if (!this.materials || this.materials.length === 0) {
                    this.materials = [
                        {id: 1, name: 'Acier noir', color_code: '#4a5568'},
                        {id: 2, name: 'Galva', color_code: '#718096'},
                        {id: 3, name: 'Inox 304', color_code: '#e2e8f0'},
                        {id: 4, name: 'Aluminium', color_code: '#a0aec0'}
                    ];
                }
                
                // Frais de préparation par défaut si vide
                if (!this.preparationFees || this.preparationFees.length === 0) {
                    this.preparationFees = [
                        {id: 1, level: 'ready', display_name: 'Fichier prêt', fee_amount: 0},
                        {id: 2, level: 'adjustment', display_name: 'Ajustements', fee_amount: 10000},
                        {id: 3, level: 'vectorization', display_name: 'Vectorisation', fee_amount: 15000}
                    ];
                }
            },

            // ========== CHARGEMENT DES DONNÉES DE TARIFICATION ==========
            async loadPricingData() {
                try {
                    const response = await fetch('/api/pricing-data');
                    const data = await response.json();
                    this.sheetPrices = data.sheet_prices || {};
                    this.cuttingFees = data.cutting_fees || {};
                    this.availableThicknesses = data.available_thicknesses || {};
                } catch (error) {
                    console.error('Erreur chargement tarifs:', error);
                    // Fallback avec données par défaut
                    
                }
            },

            // initialisation des prix par défaut
          

            // ========== GESTION DU PROGRESS ==========
            updateProgress() {
                let progress = 0;
                if (this.formData.client_provides_sheets) {
                    progress += 25;
                    this.currentStep = Math.max(this.currentStep, 2);
                }
                if (this.formData.selectedClient || this.canCreateNewClient()) {
                    progress += 25;
                    this.currentStep = Math.max(this.currentStep, 3);
                }
                if (this.formData.lines.length > 0) {
                    progress += 25;
                    this.currentStep = Math.max(this.currentStep, 4);
                }
                if (this.totals.total_ht > 0) {
                    progress += 25;
                }
                this.progress = progress;
            },

            // ========== RECHERCHE CLIENT ==========
            async searchClients() {
                if (this.searchQuery.length < 2) {
                    this.searchResults = [];
                    return;
                }

                this.isSearching = true;
                
                try {
                    const response = await fetch(`{{ route('clients.search') }}?q=${encodeURIComponent(this.searchQuery)}`);
                    const data = await response.json();
                    this.searchResults = data;
                    
                } catch (error) {
                    console.error('Erreur recherche clients:', error);
                    this.searchResults = [];
                } finally {
                    this.isSearching = false;
                }
            },

            hideResults() {
                setTimeout(() => {
                    this.showResults = false;
                }, 200);
            },

            // ========== GESTION DES ÉPAISSEURS ==========
            // getAvailableThicknesses(materialId) {
            //     if (!materialId) return [];
                
            //     // Depuis availableThicknesses si injecté
            //     if (this.availableThicknesses[materialId]) {
            //         return this.availableThicknesses[materialId];
            //     }
                
            //     // Depuis sheetPrices en fallback
            //     if (this.sheetPrices[materialId]) {
            //         return Object.keys(this.sheetPrices[materialId]).sort((a, b) => parseFloat(a) - parseFloat(b));
            //     }
                
            //     return [];
            // },
            // Dans le script Alpine.js - Modifier la méthode getAvailableThicknesses

            // ========== GESTION DES ÉPAISSEURS AVEC TAILLES ==========
            getAvailableThicknesses(materialId) {
                if (!materialId) return [];
                
                // Depuis availableThicknesses si injecté (nouveau format avec labels)
                if (this.availableThicknesses[materialId]) {
                    const thicknesses = this.availableThicknesses[materialId];
                    
                    // Vérifier si c'est le nouveau format avec objets {value, label}
                    if (thicknesses.length > 0 && typeof thicknesses[0] === 'object' && thicknesses[0].value) {
                        return thicknesses; // Retourner tel quel pour le nouveau format
                    }
                    
                    // Ancien format (array de strings) - pour compatibilité
                    return thicknesses.map(thickness => ({
                        value: thickness,
                        label: thickness + ' mm'
                    }));
                }
                
                // Depuis sheetPrices en fallback (ancien système)
                if (this.sheetPrices[materialId]) {
                    return Object.keys(this.sheetPrices[materialId])
                        .sort((a, b) => parseFloat(a) - parseFloat(b))
                        .map(thickness => ({
                            value: thickness,
                            label: thickness + ' mm'
                        }));
                }
                
                return [];
            },










            // ========== GESTION DES LIGNES DE DEVIS ==========
            addQuoteLine() {
                this.formData.lines.push({
                    material_id: '',
                    thickness_mm: '',
                    quantity: 1,
                    line_type: this.formData.client_provides_sheets === '1' ? 'cutting_only' : 'sheet_and_cutting',
                    sheet_unit_price: 0,
                    cutting_fee: 0,
                   // laser_cost_per_second: this.defaults?.laser_cost_per_second || 10,
                    //laser_cost_per_second: 10,
                    laser_cost_per_second: this.defaults?.laser_cost_per_second || 0,
                    sheet_subtotal: 0,
                    cutting_subtotal: 0,
                    laser_subtotal: 0,
                    line_total: 0,
                    include_sheet_price: this.formData.client_provides_sheets === '0',
                    dxf_file: null,
                    dxf_filename: '',
                    laser_time_per_sheet: 0
                });
            },

            removeQuoteLine(index) {
                this.formData.lines.splice(index, 1);
            },


            // 🆕 NOUVELLE MÉTHODE - Gestion upload fichier DXF
            handleDxfFileUpload(event, index) {
                const file = event.target.files[0];
                if (file) {
                    // Validation taille (10MB max)
                    if (file.size > 10 * 1024 * 1024) {
                        if (typeof showErrorToast === 'function') {
                            showErrorToast('Fichier trop volumineux', 'La taille maximale est de 10MB.');
                        }
                        event.target.value = '';
                        return;
                    }
                    
                    // Validation extension
                    if (!file.name.toLowerCase().endsWith('.dxf')) {
                        if (typeof showErrorToast === 'function') {
                            showErrorToast('Format invalide', 'Seuls les fichiers .dxf sont acceptés.');
                        }
                        event.target.value = '';
                        return;
                    }
                    
                    // Stocker le fichier et le nom
                    this.formData.lines[index].dxf_file = file;
                    this.formData.lines[index].dxf_filename = file.name;
                    
                    if (typeof showSuccessToast === 'function') {
                        showSuccessToast('Fichier ajouté', `${file.name} prêt pour upload.`);
                    }
                } else {
                    // Fichier retiré
                    this.formData.lines[index].dxf_file = null;
                    this.formData.lines[index].dxf_filename = '';
                }
            },

            // ========== CALCULS DE LIGNE ==========
            // updateLineCalculations(index) {
            //     const line = this.formData.lines[index];
                
            //     if (!line.material_id || !line.thickness_mm || !line.quantity) {
            //         return;
            //     }

            //     // Prix de la feuille (seulement si DYM fournit)
            //     if (this.formData.client_provides_sheets === '0') {
            //         // line.sheet_unit_price = this.sheetPrices[line.material_id]?.[line.thickness_mm] || 0;
            //         line.sheet_unit_price = this.sheetPrices[line.material_id]?.[line.thickness_mm]?.unit_price || 0;

            //         line.sheet_subtotal = line.sheet_unit_price * line.quantity;
            //         line.include_sheet_price = true;
            //         line.line_type = 'sheet_and_cutting';
            //     } else {
            //         line.sheet_unit_price = 0;
            //         line.sheet_subtotal = 0;
            //         line.include_sheet_price = false;
            //         line.line_type = 'cutting_only';
            //     }

            //     // Forfait de découpe
            //     line.cutting_fee = this.cuttingFees[line.material_id]?.[line.thickness_mm] || 0;
            //     line.cutting_subtotal = line.cutting_fee * line.quantity;

            //     // Coût laser (en attente du temps réel)
            //     line.laser_subtotal = line.laser_time_per_sheet ? 
            //         (line.laser_time_per_sheet * line.laser_cost_per_second * line.quantity) : 0;

            //     // Total de la ligne
            //     line.line_total = line.sheet_subtotal + line.cutting_subtotal + line.laser_subtotal;

            //     this.calculateTotals();
            // },

            updateLineCalculations(index) {
                const line = this.formData.lines[index];
                
                if (!line.material_id || !line.thickness_mm || !line.quantity) {
                    return;
                }

                // Prix de la feuille (seulement si DYM fournit)
                if (this.formData.client_provides_sheets === '0') {
                    // 🆕 Gestion du nouveau format avec unit_price
                    const sheetPriceData = this.sheetPrices[line.material_id]?.[line.thickness_mm];
                    
                    if (sheetPriceData && typeof sheetPriceData === 'object') {
                        // Nouveau format avec objet {unit_price, size_designation}
                        line.sheet_unit_price = sheetPriceData.unit_price || 0;
                    } else {
                        // Ancien format (nombre direct) - pour compatibilité
                        line.sheet_unit_price = sheetPriceData || 0;
                    }

                    line.sheet_subtotal = line.sheet_unit_price * line.quantity;
                    line.include_sheet_price = true;
                    line.line_type = 'sheet_and_cutting';
                } else {
                    line.sheet_unit_price = 0;
                    line.sheet_subtotal = 0;
                    line.include_sheet_price = false;
                    line.line_type = 'cutting_only';
                }

                // Forfait de découpe (inchangé)
                line.cutting_fee = this.cuttingFees[line.material_id]?.[line.thickness_mm] || 0;
                line.cutting_subtotal = line.cutting_fee * line.quantity;

                // Coût laser (inchangé)
                // 🆕 Coût laser avec valeur dynamique de la DB
                // const laserCost = this.defaults?.laser_cost_per_second || line.laser_cost_per_second || 10;
                const laserCost = this.defaults?.laser_cost_per_second || 0;
                line.laser_subtotal = line.laser_time_per_sheet ? 
                    (line.laser_time_per_sheet * laserCost * line.quantity) : 0;

                // Total de la ligne (inchangé)
                line.line_total = line.sheet_subtotal + line.cutting_subtotal + line.laser_subtotal;

                this.calculateTotals();
            },







            // ========== CALCULS DES TOTAUX ==========
            // calculateTotals() {
            //     this.totals.subtotal_sheets = this.formData.lines.reduce((sum, line) => sum + (line.sheet_subtotal || 0), 0);
            //     this.totals.subtotal_cutting = this.formData.lines.reduce((sum, line) => sum + (line.cutting_subtotal || 0), 0);
            //     this.totals.subtotal_laser = this.formData.lines.reduce((sum, line) => sum + (line.laser_subtotal || 0), 0);
                
            //     const selectedPrepFee = this.preparationFees.find(p => p.id == this.formData.preparation_fee_id);
            //     this.totals.preparation_fee_amount = selectedPrepFee ? selectedPrepFee.fee_amount : 0;
                
            //     this.totals.total_ht = this.totals.subtotal_sheets + this.totals.subtotal_cutting + 
            //                         this.totals.subtotal_laser + this.totals.preparation_fee_amount;
            //     this.totals.tva_amount = this.totals.total_ht * 0.18;
            //     this.totals.total_ttc = this.totals.total_ht + this.totals.tva_amount;
            // },


            // ========== FIX UNIQUEMENT calculateTotals() ==========
            calculateTotals() {
                // 🆕 Fonction helper pour sécuriser les nombres
                const safeNumber = (value) => {
                    const num = parseFloat(value);
                    return isNaN(num) ? 0 : num;
                };

                console.log('🧮 DÉBUT calculateTotals - Lignes actuelles:', this.formData.lines.map((line, i) => ({
                    index: i,
                    material_id: line.material_id,
                    thickness_mm: line.thickness_mm,
                    quantity: line.quantity,
                    sheet_subtotal: line.sheet_subtotal,
                    cutting_subtotal: line.cutting_subtotal,
                    laser_subtotal: line.laser_subtotal,
                    line_total: line.line_total
                })));

                // Calculs sécurisés avec logs détaillés
                this.totals.subtotal_sheets = this.formData.lines.reduce((sum, line, index) => {
                    const lineValue = safeNumber(line.sheet_subtotal || 0);
                    console.log(`📄 Ligne ${index} - sheet_subtotal: ${line.sheet_subtotal} → ${lineValue}`);
                    return sum + lineValue;
                }, 0);
                
                this.totals.subtotal_cutting = this.formData.lines.reduce((sum, line, index) => {
                    const lineValue = safeNumber(line.cutting_subtotal || 0);
                    console.log(`🔧 Ligne ${index} - cutting_subtotal: ${line.cutting_subtotal} → ${lineValue}`);
                    return sum + lineValue;
                }, 0);
                
                this.totals.subtotal_laser = this.formData.lines.reduce((sum, line, index) => {
                    const lineValue = safeNumber(line.laser_subtotal || 0);
                    console.log(`⚡ Ligne ${index} - laser_subtotal: ${line.laser_subtotal} → ${lineValue}`);
                    return sum + lineValue;
                }, 0);
                
                // Frais de préparation avec debug
                const selectedPrepFee = this.preparationFees.find(p => p.id == this.formData.preparation_fee_id);
                console.log('🎯 Frais préparation:', {
                    selected_id: this.formData.preparation_fee_id,
                    all_fees: this.preparationFees,
                    found_fee: selectedPrepFee,
                    raw_amount: selectedPrepFee?.fee_amount
                });
                
                this.totals.preparation_fee_amount = safeNumber(selectedPrepFee?.fee_amount || 0);
                
                // Total HT avec debug
                console.log('💰 Composants Total HT:', {
                    subtotal_sheets: this.totals.subtotal_sheets,
                    subtotal_cutting: this.totals.subtotal_cutting,
                    subtotal_laser: this.totals.subtotal_laser,
                    preparation_fee_amount: this.totals.preparation_fee_amount
                });
                
                this.totals.total_ht = safeNumber(this.totals.subtotal_sheets) + 
                                    safeNumber(this.totals.subtotal_cutting) + 
                                    safeNumber(this.totals.subtotal_laser) + 
                                    safeNumber(this.totals.preparation_fee_amount);
                
                // TVA et TTC avec debug
                // this.totals.tva_amount = safeNumber(this.totals.total_ht * ((this.defaults?.tva_rate || 18) / 100));
                this.totals.tva_amount = safeNumber(this.totals.total_ht * ((this.defaults?.tva_rate || 0) / 100));
                this.totals.total_ttc = safeNumber(this.totals.total_ht) + safeNumber(this.totals.tva_amount);
                
                console.log('🎉 RÉSULTATS FINAUX calculateTotals:', {
                    subtotal_sheets: this.totals.subtotal_sheets,
                    subtotal_cutting: this.totals.subtotal_cutting,
                    subtotal_laser: this.totals.subtotal_laser,
                    preparation_fee_amount: this.totals.preparation_fee_amount,
                    total_ht: this.totals.total_ht,
                    tva_amount: this.totals.tva_amount,
                    total_ttc: this.totals.total_ttc
                });
                
                // 🆕 Vérification finale NaN
                if (isNaN(this.totals.total_ttc)) {
                    console.error('🚨 NaN détecté dans total_ttc !', {
                        total_ht: this.totals.total_ht,
                        tva_amount: this.totals.tva_amount,
                        calculation: `${this.totals.total_ht} + ${this.totals.tva_amount}`
                    });
                }
            },


            // ========== GESTION NOUVEAU CLIENT ==========
            clearTypeSpecificFields() {
                if (this.formData.newClient.client_type === 'particulier') {
                    // Vider les champs entreprise
                    this.formData.newClient.company_name = '';
                    this.formData.newClient.contact_name = '';
                    this.formData.newClient.address = '';
                    this.formData.newClient.postal_code = '';
                } else {
                    // Vider les champs particulier
                    this.formData.newClient.name = '';
                }
                
                // Vider les erreurs
                this.formData.newClientErrors = {};
            },

            validateNewClientField(field) {
                delete this.formData.newClientErrors[field];
                
                const clientType = this.formData.newClient.client_type;
                
                switch(field) {
                    case 'company_name':
                        if ((clientType === 'entreprise' || clientType === 'administration') && 
                            !this.formData.newClient.company_name.trim()) {
                            this.formData.newClientErrors.company_name = 'Ce champ est obligatoire';
                        }
                        break;
                        
                    case 'name':
                        if (clientType === 'particulier' && !this.formData.newClient.name.trim()) {
                            this.formData.newClientErrors.name = 'Le nom et prénoms sont obligatoires';
                        }
                        break;
                        
                    case 'phone':
                        if (clientType === 'particulier' && !this.formData.newClient.phone.trim()) {
                            this.formData.newClientErrors.phone = 'Le téléphone est obligatoire';
                        }
                        break;
                        
                    case 'client_type':
                        if (!this.formData.newClient.client_type) {
                            this.formData.newClientErrors.client_type = 'Le type de client est obligatoire';
                        }
                        break;
                        
                    case 'email':
                        if (this.formData.newClient.email && !this.isValidEmail(this.formData.newClient.email)) {
                            this.formData.newClientErrors.email = 'Adresse email invalide';
                        }
                        break;
                }
            },

            canCreateNewClient() {
                const clientType = this.formData.newClient.client_type;
                
                if (!clientType) return false;
                
                if (clientType === 'particulier') {
                    // Pour particulier : nom + téléphone obligatoires
                    return this.formData.newClient.name.trim() && 
                        this.formData.newClient.phone.trim() &&
                        Object.keys(this.formData.newClientErrors).length === 0;
                } else {
                    // Pour entreprise/administration : company_name + client_type obligatoires
                    return this.formData.newClient.company_name.trim() && 
                        this.formData.newClient.client_type &&
                        Object.keys(this.formData.newClientErrors).length === 0;
                }
            },

            validateAndUseNewClient() {
                const clientType = this.formData.newClient.client_type;
                
                // Validation finale selon le type
                if (clientType === 'particulier') {
                    this.validateNewClientField('name');
                    this.validateNewClientField('phone');
                } else {
                    this.validateNewClientField('company_name');
                }
                
                this.validateNewClientField('client_type');
                
                if (this.formData.newClient.email) {
                    this.validateNewClientField('email');
                }

                if (this.canCreateNewClient()) {
                    // Créer un objet client temporaire avec un ID négatif
                    this.formData.selectedClient = {
                        id: -1, // ID temporaire pour indiquer un nouveau client
                        // Utiliser le bon champ selon le type
                        company_name: clientType === 'particulier' ? null : this.formData.newClient.company_name,
                        name: clientType === 'particulier' ? this.formData.newClient.name : null,
                        contact_name: this.formData.newClient.contact_name,
                        email: this.formData.newClient.email,
                        phone: this.formData.newClient.phone,
                        address: this.formData.newClient.address,
                        city: this.formData.newClient.city,
                        postal_code: this.formData.newClient.postal_code,
                        client_type: this.formData.newClient.client_type,
                        isNew: true // Flag pour identifier les nouveaux clients
                    };
                    
                    this.showNewClientForm = false;
                    this.updateProgress();
                }
            },

            clearNewClientForm() {
                this.formData.newClient = {
                    company_name: '',
                    name: '',
                    contact_name: '',
                    email: '',
                    phone: '',
                    address: '',
                    city: 'Abidjan',
                    postal_code: '',
                    client_type: ''
                };
                this.formData.newClientErrors = {};
            },

            clearSelectedClient() {
                this.formData.selectedClient = null;
                this.updateProgress();
            },

            // ========== VALIDATION ==========
            canSaveQuote() {
                return this.formData.client_provides_sheets && 
                    (this.formData.selectedClient || this.canCreateNewClient()) && 
                    this.formData.lines.length > 0 &&
                    this.formData.lines.every(line => line.material_id && line.thickness_mm && line.quantity > 0);
            },

            // ========== UTILITAIRES ==========
            isValidEmail(email) {
                return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
            },

            formatCurrency(amount) {
                return new Intl.NumberFormat('fr-FR', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 0
                }).format(amount || 0) + ' FCFA';
            },

            // ========== ACTIONS ==========
           // ========== SAUVEGARDE BROUILLON ==========
            async saveDraft() {
                // Validation minimale pour brouillon
                if (this.formData.lines.length === 0) {
                    if (typeof showWarningToast === 'function') {
                        showWarningToast('Brouillon vide', 'Ajoutez au moins une ligne avant de sauvegarder.');
                    }
                    return;
                }

                // Prévenir les soumissions multiples
                if (this.isSubmitting) {
                    return;
                }

                this.isSubmitting = true;

                // Toast de traitement
                let processingToastId = null;
                if (typeof showInfoToast === 'function') {
                    processingToastId = showInfoToast(
                        'Sauvegarde en cours...',
                        'Création du brouillon, veuillez patienter.',
                        { autoClose: false }
                    );
                }

                try {
                    // === PRÉPARATION DES DONNÉES POUR BROUILLON ===
                    const submitData = {
                        client_provides_sheets: this.formData.client_provides_sheets === '1',
                        preparation_fee_id: this.formData.preparation_fee_id,
                        notes: this.formData.notes,
                        is_draft: true, // 🆕 PARAMÈTRE BROUILLON
                        lines: this.formData.lines.map(line => ({
                            material_id: parseInt(line.material_id) || null,
                            thickness_mm: parseFloat(line.thickness_mm) || null,
                            quantity: parseInt(line.quantity) || 1,
                            line_type: line.line_type || 'sheet_and_cutting',
                            sheet_unit_price: parseFloat(line.sheet_unit_price) || 0,
                            cutting_fee: parseFloat(line.cutting_fee) || 0,
                            laser_time_per_sheet: parseFloat(line.laser_time_per_sheet) || 0,
                            include_sheet_price: Boolean(line.include_sheet_price),
                            dxf_file: line.dxf_file,
                        }))
                    };

                    // Client optionnel pour brouillon
                    if (this.formData.selectedClient?.isNew) {
                        submitData.new_client = this.formData.newClient;
                    } else if (this.formData.selectedClient?.id) {
                        submitData.client_id = this.formData.selectedClient.id;
                    }

                    // === ENVOI AVEC FORMDATA ===
                    const formData = new FormData();
                    formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
                    formData.append('client_provides_sheets', submitData.client_provides_sheets ? '1' : '0');
                    formData.append('preparation_fee_id', submitData.preparation_fee_id || '');
                    formData.append('notes', submitData.notes || '');
                    formData.append('is_draft', '1'); // 🆕 FLAG BROUILLON

                    // Client
                    if (submitData.client_id) {
                        formData.append('client_id', submitData.client_id);
                    } else if (submitData.new_client) {
                        Object.keys(submitData.new_client).forEach(key => {
                            if (submitData.new_client[key]) {
                                formData.append(`new_client[${key}]`, submitData.new_client[key]);
                            }
                        });
                    }

                    // Lignes avec fichiers
                    submitData.lines.forEach((line, index) => {
                        Object.keys(line).forEach(key => {
                            if (key === 'dxf_file' && line[key]) {
                                formData.append(`lines[${index}][${key}]`, line[key]);
                            } else if (key !== 'dxf_file') {
                                let value = line[key];
                                if (key === 'include_sheet_price') {
                                    value = line[key] ? '1' : '0';
                                }
                                formData.append(`lines[${index}][${key}]`, value);
                            }
                        });
                    });

                    const response = await fetch('{{ route("quotes.store") }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        },
                        body: formData
                    });

                    // Fermer le toast de traitement
                    if (processingToastId && window.toastManager) {
                        window.toastManager.hide(processingToastId);
                    }

                    const result = await response.json();

                    if (response.ok && result.success) {
                        console.log('✅ Brouillon sauvegardé:', result);

                        let successMessage = `Brouillon ${result.quote.quote_number} sauvegardé avec succès.`;
                        
                        if (result.client?.was_created) {
                            successMessage += ` Le client "${result.client.company_name || result.client.name}" a également été créé.`;
                        }

                        if (typeof showSuccessToast === 'function') {
                            showSuccessToast(
                                'Brouillon sauvegardé ! 📝',
                                successMessage,
                                { duration: 3000 }
                            );
                        }

                        // Redirection vers la page d'édition ou de détail après 1s
                        setTimeout(() => {
                            if (result.redirect) {
                                window.location.href = result.redirect;
                            } else if (result.quote?.id) {
                                window.location.href = `/quotes/${result.quote.id}/edit`;
                            }
                        }, 1000);

                    } else {
                        console.error('❌ Erreur sauvegarde brouillon:', result);
                        
                        if (typeof showErrorToast === 'function') {
                            const errorMessage = result.message || 'Erreur lors de la sauvegarde du brouillon.';
                            showErrorToast('Erreur de sauvegarde', errorMessage);
                        }
                    }

                } catch (error) {
                    console.error('🚨 Erreur technique brouillon:', error);
                    
                    if (processingToastId && window.toastManager) {
                        window.toastManager.hide(processingToastId);
                    }
                    
                    if (typeof showErrorToast === 'function') {
                        showErrorToast('Erreur de connexion', 'Impossible de sauvegarder le brouillon.');
                    }

                } finally {
                    this.isSubmitting = false;
                }
            },

            previewQuote() {
                if (!this.canSaveQuote()) {
                    console.log('Aperçu impossible - formulaire incomplet');
                    return;
                }
                
                console.log('👀 Prévisualisation:', {
                    client: this.formData.selectedClient,
                    lines: this.formData.lines,
                    totals: this.totals
                });
                // TODO: Implémenter la prévisualisation
            },

            async saveQuote() {
                // Vérification préalable
                if (!this.canSaveQuote()) {
                    // Vérifier si les fonctions toast existent
                    if (typeof showWarningToast === 'function') {
                        showWarningToast(
                            'Formulaire incomplet',
                            'Veuillez remplir tous les champs obligatoires avant de soumettre.'
                        );
                    } else {
                        console.warn('Formulaire incomplet - système de toast indisponible');
                    }
                    return;
                }

                // Prévenir les soumissions multiples
                if (this.isSubmitting) {
                    if (typeof showInfoToast === 'function') {
                        showInfoToast('Traitement en cours', 'Veuillez patienter...');
                    } else {
                        console.log('Traitement en cours');
                    }
                    return;
                }

                this.isSubmitting = true;
                
                // Toast d'information pour indiquer le début du traitement
                let processingToastId = null;
                if (typeof showInfoToast === 'function') {
                    processingToastId = showInfoToast(
                        'Création en cours...',
                        'Traitement de votre devis, veuillez patienter.',
                        { autoClose: false }
                    );
                }
                
                try {
                    // === PRÉPARATION DES DONNÉES ===
                    const submitData = {
                        client_provides_sheets: this.formData.client_provides_sheets === '1', // ✅ Conversion string → boolean
                        preparation_fee_id: this.formData.preparation_fee_id,
                        notes: this.formData.notes,
                        lines: this.formData.lines.map(line => ({
                            material_id: parseInt(line.material_id),
                            thickness_mm: parseFloat(line.thickness_mm),
                            quantity: parseInt(line.quantity),
                            line_type: line.line_type,
                            sheet_unit_price: parseFloat(line.sheet_unit_price) || 0,
                            cutting_fee: parseFloat(line.cutting_fee) || 0,
                            laser_time_per_sheet: parseFloat(line.laser_time_per_sheet) || 0,
                            include_sheet_price: Boolean(line.include_sheet_price), // ✅ Conversion explicite en boolean
                            dxf_file: line.dxf_file,
                        }))
                    };

                    // Gestion du client (existant ou nouveau)
                    if (this.formData.selectedClient?.isNew) {
                        submitData.new_client = this.formData.newClient;
                    } else if (this.formData.selectedClient?.id) {
                        submitData.client_id = this.formData.selectedClient.id;
                    }

                    // === ENVOI DE LA REQUÊTE ===
                    // const response = await fetch('{{ route("quotes.store") }}', {
                    //     method: 'POST',
                    //     headers: {
                    //         'Content-Type': 'application/json',
                    //         'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    //         'Accept': 'application/json'
                    //     },
                    //     body: JSON.stringify(submitData)
                    // });





                // 🆕 MODIFICATION - Support des fichiers avec FormData
                const formData = new FormData();

                // Données JSON dans un champ
                formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
                formData.append('client_provides_sheets', submitData.client_provides_sheets ? '1' : '0'); // ✅ Boolean → string pour FormData
                formData.append('preparation_fee_id', submitData.preparation_fee_id || '');
                formData.append('notes', submitData.notes || '');

                // Client
                if (submitData.client_id) {
                    formData.append('client_id', submitData.client_id);
                } else if (submitData.new_client) {
                    Object.keys(submitData.new_client).forEach(key => {
                        if (submitData.new_client[key]) {
                            formData.append(`new_client[${key}]`, submitData.new_client[key]);
                        }
                    });
                }

                // Lignes avec fichiers
                submitData.lines.forEach((line, index) => {
                    Object.keys(line).forEach(key => {
                        if (key === 'dxf_file' && line[key]) {
                            formData.append(`lines[${index}][${key}]`, line[key]);
                        } else if (key !== 'dxf_file') {
                            // ✅ Conversion spéciale pour les booléens dans FormData
                            let value = line[key];
                            if (key === 'include_sheet_price') {
                                value = line[key] ? '1' : '0';
                            }
                            formData.append(`lines[${index}][${key}]`, value);
                        }
                    });
                });

                const response = await fetch('{{ route("quotes.store") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: formData
                });








                    // Fermer le toast de traitement
                    if (processingToastId && window.toastManager) {
                        window.toastManager.hide(processingToastId);
                    }

                    const result = await response.json();

                    if (response.ok && result.success) {
                        this.isSuccess = true; // 🆕 Marquer comme réussi
                        // 🎉 SUCCÈS - Devis créé avec succès
                        console.log('✅ Devis créé avec succès:', result);
                        
                        // Message de succès personnalisé selon le contexte
                        let successMessage = result.message || 'Le devis a été créé avec succès.';
                        
                        // Ajouter des détails si disponibles
                        if (result.quote) {
                            successMessage += ` (N° ${result.quote.quote_number})`;
                        }
                        
                        if (result.client?.was_created) {
                            successMessage += ` Le client "${result.client.company_name || result.client.name}" a également été créé.`;
                        }

                        if (typeof showSuccessToast === 'function') {
                            showSuccessToast(
                                'Devis créé avec succès ! 🎉',
                                successMessage,
                                { duration: 4000 }
                            );
                        } else {
                            console.log('✅ ' + successMessage);
                        }
                        
                        // Redirection vers la page de détail du devis après un court délai
                        setTimeout(() => {
                            if (result.redirect) {
                                window.location.href = result.redirect;
                            } else if (result.quote?.id) {
                                // Fallback si redirect manque
                                window.location.href = `/quotes/${result.quote.id}`;
                            } else {
                                // Fallback vers la liste des devis
                                window.location.href = '{{ route("quotes.index") }}';
                            }
                        }, 800);

                    } else {
                        // ❌ ERREUR - Problème de validation ou autre
                        console.error('❌ Erreur lors de la création:', result);
                        
                        if (this.handleValidationErrors) {
                            this.handleValidationErrors(result);
                        }
                    }
                    
                } catch (error) {
                    // 🚨 ERREUR RÉSEAU OU TECHNIQUE
                    console.error('🚨 Erreur technique:', error);
                    
                    // Fermer le toast de traitement si encore ouvert
                    if (processingToastId && window.toastManager) {
                        window.toastManager.hide(processingToastId);
                    }
                    
                    // Déterminer le type d'erreur
                    let errorTitle = 'Erreur de connexion';
                    let errorMessage = 'Impossible de communiquer avec le serveur.';
                    
                    if (error.name === 'TypeError' && error.message.includes('fetch')) {
                        errorMessage = 'Vérifiez votre connexion internet et réessayez.';
                    } else if (error.name === 'SyntaxError') {
                        errorTitle = 'Erreur de format';
                        errorMessage = 'La réponse du serveur est invalide. Contactez le support technique.';
                    } else {
                        errorMessage = `Erreur technique : ${error.message}`;
                    }
                    
                    if (typeof showErrorToast === 'function') {
                        showErrorToast(errorTitle, errorMessage, {
                            duration: 10000
                        });
                    } else {
                        console.error('❌ ' + errorTitle + ': ' + errorMessage);
                    }
                    
                } finally {
                    // Réinitialiser l'état de soumission
                    // this.isSubmitting = false;
                    if (!this.isSuccess) {
                        this.isSubmitting = false;
                    }
                }
            },

            // Ajouter cette méthode si elle n'existe pas
            handleValidationErrors(result) {
                console.group('🔍 Détails des erreurs de validation');
                console.log('Response status:', result.status);
                console.log('Errors:', result.errors);
                console.log('Message:', result.message);
                console.groupEnd();
                
                // Afficher un toast d'erreur générique
                if (typeof showErrorToast === 'function') {
                    const errorMessage = result.message || 'Des erreurs de validation ont été détectées.';
                    showErrorToast('Erreur de validation', errorMessage);
                }
            },

            selectClient(client) {
                this.formData.selectedClient = client;
                this.searchQuery = client.company_name || client.name;
                this.showResults = false;
                this.searchResults = [];
            },

            clearSelectedClient() {
                this.formData.selectedClient = null;
                this.searchQuery = '';
                this.searchResults = [];
                this.showResults = false;
            }
        }
    }



// Injection des données backend pour Alpine.js
window.backendData = {
    materials: {!! json_encode($materials ?? []) !!},
    preparationFees: {!! json_encode($preparationFees ?? []) !!},
    sheetPrices: {!! json_encode($sheetPrices ?? (object)[]) !!},
    cuttingFees: {!! json_encode($cuttingFees ?? (object)[]) !!},
    availableThicknesses: {!! json_encode($availableThicknesses ?? (object)[]) !!},
    defaults: {!! json_encode($defaults ?? []) !!} 
};

console.log('🚀 Données injectées depuis le backend:', window.backendData);
</script>
@endsection