{{-- 
    Vue: Liste des Clients DYM Manufacture
    Fichier: resources/views/clients/index.blade.php
    
    Fonctionnalités:
    - Liste paginée avec filtres avancés
    - Recherche en temps réel
    - Actions en lot
    - Statistiques en temps réel
    - Interface moderne avec glass-morphism
--}}

@extends('layouts.app')

@section('title', 'Gestion des Clients')
@section('meta_description', 'Gestion complète des clients DYM Manufacture avec statistiques et filtres avancés')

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
        background: linear-gradient(135deg, rgb(34, 197, 94) 0%, rgb(59, 130, 246) 100%);
    }
    
    .client-card {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        transform: translateY(0);
    }
    
    .client-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    }
    
    .stats-card {
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        transition: all 0.3s ease;
    }
    
    .dark .stats-card {
        background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
    }
    
    .stats-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 15px 35px rgba(0,0,0,0.1);
    }

    .filter-badge {
        transition: all 0.2s ease;
    }
    
    .filter-badge:hover {
        transform: scale(1.05);
    }

    .table-header {
        background: linear-gradient(90deg, #f8fafc 0%, #f1f5f9 100%);
    }
    
    .dark .table-header {
        background: linear-gradient(90deg, #1e293b 0%, #334155 100%);
    }
</style>
@endpush

@section('content')
<div class="max-w-7xl mx-auto" x-data="clientsManager()" x-init="init()">
    
    {{-- Header avec statistiques --}}
    <div class="glass-morphism rounded-xl mb-6 overflow-hidden">
        <div class="gradient-bg p-6">
            <div class="flex items-center justify-between text-white">
                <div>
                    <h1 class="text-3xl font-bold flex items-center gap-3">
                        <div class="p-2 bg-white/20 rounded-lg">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            </svg>
                        </div>
                        Gestion des Clients
                    </h1>
                    <p class="text-green-100 mt-2">Base de données client avec historique complet des devis</p>
                </div>
                <div class="text-right">
                    <div class="text-sm text-blue-200">Total Clients</div>
                    <div class="text-3xl font-bold font-mono" x-text="stats.total"></div>
                </div>
            </div>
        </div>
        
        {{-- Statistiques rapides --}}
        <div class="bg-white dark:bg-gray-800 p-6">
            <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                <div class="stats-card rounded-lg p-4 text-center">
                    <div class="text-2xl font-bold text-green-600 dark:text-green-400 font-mono" x-text="stats.active"></div>
                    <div class="text-sm text-gray-600 dark:text-gray-400 mt-1">Clients Actifs</div>
                </div>
                <div class="stats-card rounded-lg p-4 text-center">
                    <div class="text-2xl font-bold text-blue-600 dark:text-blue-400 font-mono" x-text="stats.with_quotes"></div>
                    <div class="text-sm text-gray-600 dark:text-gray-400 mt-1">Avec Devis</div>
                </div>
                <div class="stats-card rounded-lg p-4 text-center">
                    <div class="text-2xl font-bold text-purple-600 dark:text-purple-400 font-mono" x-text="stats.total_quotes"></div>
                    <div class="text-sm text-gray-600 dark:text-gray-400 mt-1">Total Devis</div>
                </div>
                <div class="stats-card rounded-lg p-4 text-center">
                    <div class="text-2xl font-bold text-orange-600 dark:text-orange-400 font-mono" x-text="stats.recent_clients"></div>
                    <div class="text-sm text-gray-600 dark:text-gray-400 mt-1">Ce Mois</div>
                </div>
                <div class="text-center">
                    {{-- <a href="{{ route('clients.create') }}" 
                       class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-green-500 to-blue-500 hover:from-green-600 hover:to-blue-600 text-white font-medium rounded-lg transition-all duration-200 shadow-lg hover:shadow-xl transform hover:scale-105"> --}}
                    <button @click="openCreateClientModal()" 
                        class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-green-500 to-blue-500 hover:from-green-600 hover:to-blue-600 text-white font-medium rounded-lg transition-all duration-200 shadow-lg hover:shadow-xl transform hover:scale-105">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                        </svg>
                        Nouveau Client
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Filtres et Recherche --}}
    <div class="glass-morphism rounded-xl p-6 mb-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            
            {{-- Barre de recherche --}}
            <div class="flex-1 max-w-md">
                <div class="relative">
                    <input type="text" 
                           x-model="filters.search"
                           @input.debounce.300ms="applyFilters()"
                           placeholder="Rechercher client, email, téléphone..."
                           class="block w-full pl-10 pr-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition-colors">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            {{-- Filtres rapides --}}
            <div class="flex flex-wrap gap-2">
                <button @click="toggleFilter('active', 'true')"
                        :class="filters.active === 'true' ? 'bg-green-500 text-white' : 'bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300 border border-gray-300 dark:border-gray-600'"
                        class="filter-badge px-3 py-1.5 rounded-lg text-sm font-medium transition-colors hover:shadow-md">
                    <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Actifs
                </button>
                
                <button @click="toggleFilter('client_type', 'entreprise')"
                        :class="filters.client_type === 'entreprise' ? 'bg-blue-500 text-white' : 'bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300 border border-gray-300 dark:border-gray-600'"
                        class="filter-badge px-3 py-1.5 rounded-lg text-sm font-medium transition-colors hover:shadow-md">
                    <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-4m-5 0H3m2 0h3M9 7h6m-6 4h6m-2 4h2m-6 0h2"></path>
                    </svg>
                    Entreprises
                </button>
                
                <button @click="toggleFilter('client_type', 'particulier')"
                        :class="filters.client_type === 'particulier' ? 'bg-purple-500 text-white' : 'bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300 border border-gray-300 dark:border-gray-600'"
                        class="filter-badge px-3 py-1.5 rounded-lg text-sm font-medium transition-colors hover:shadow-md">
                    <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                    Particuliers
                </button>

                {{-- Bouton réinitialiser filtres --}}
                <button @click="resetFilters()" 
                        x-show="hasActiveFilters()"
                        x-transition
                        class="filter-badge px-3 py-1.5 rounded-lg text-sm font-medium bg-red-100 text-red-700 hover:bg-red-200 dark:bg-red-900/20 dark:text-red-400 dark:hover:bg-red-900/40 transition-colors">
                    <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                    Réinitialiser
                </button>
            </div>

            {{-- Actions en lot --}}
            <div x-show="selectedClients.length > 0" 
                 x-transition
                 class="flex items-center space-x-2">
                <span class="text-sm text-gray-600 dark:text-gray-400" x-text="`${selectedClients.length} sélectionné(s)`"></span>
                
                <button @click="showBulkActionModal = true"
                        class="px-3 py-1.5 bg-yellow-500 hover:bg-yellow-600 text-white rounded-lg text-sm font-medium transition-colors">
                    Actions
                </button>
            </div>
        </div>
    </div>

    {{-- Table des clients --}}
    <div class="glass-morphism rounded-xl overflow-hidden">
        {{-- Header table --}}
        <div class="table-header px-6 py-4 border-b border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4">
                    <label class="flex items-center">
                        <input type="checkbox" 
                               @change="toggleSelectAll()"
                               :checked="selectedClients.length === clients.data.length && clients.data.length > 0"
                               :indeterminate="selectedClients.length > 0 && selectedClients.length < clients.data.length"
                               class="rounded border-gray-300 text-green-600 shadow-sm focus:border-green-300 focus:ring focus:ring-green-200 focus:ring-opacity-50">
                        <span class="ml-2 text-sm font-medium text-gray-700 dark:text-gray-300">Tout sélectionner</span>
                    </label>
                </div>
                
                <div class="flex items-center space-x-2 text-sm text-gray-600 dark:text-gray-400">
                    <span x-text="`${clients.from || 0}-${clients.to || 0} sur ${clients.total || 0}`"></span>
                    
                    {{-- Tri --}}
                    <div class="flex items-center space-x-1 ml-4">
                        <label class="text-xs">Trier par:</label>
                        <select x-model="sort.field" @change="applyFilters()"
                                class="text-xs border-0 bg-transparent focus:ring-0 p-1 rounded">
                            <option value="company_name">Nom</option>
                            <option value="created_at">Date création</option>
                            <option value="quotes_count">Nb. devis</option>
                            <option value="client_type">Type</option>
                        </select>
                        
                        <button @click="toggleSortDirection()" 
                                class="p-1 hover:bg-gray-200 dark:hover:bg-gray-700 rounded transition-colors">
                            <svg class="w-4 h-4 transform transition-transform" 
                                 :class="sort.direction === 'desc' ? 'rotate-180' : ''"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Loading overlay --}}
        <div x-show="loading" 
             x-transition
             class="absolute inset-0 bg-white/80 dark:bg-gray-900/80 flex items-center justify-center z-10">
            <div class="flex items-center space-x-3">
                <div class="animate-spin rounded-full h-6 w-6 border-2 border-green-500 border-t-transparent"></div>
                <span class="text-sm text-gray-600 dark:text-gray-400">Chargement...</span>
            </div>
        </div>

        {{-- Corps de la table --}}
        <div class="relative">
            















        <template x-if="clients.data && clients.data.length > 0">
            <div class="divide-y divide-gray-200 dark:divide-gray-700">
                <template x-for="client in clients.data" :key="client.id">
                    <div class="client-card p-4 lg:p-6 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-750 transition-all duration-200"
                        x-data="{ expanded: false, showActions: false }"
                        :class="expanded ? 'ring-2 ring-blue-500 ring-opacity-50' : ''">
                        
                        {{-- Mobile & Tablet: Vue compacte --}}
                        <div class="lg:hidden">
                            {{-- Ligne principale --}}
                            <div class="flex items-center justify-between"
                                @click="expanded = !expanded">
                                
                                {{-- Checkbox + Info principale --}}
                                <div class="flex items-center space-x-3 flex-1 min-w-0">
                                    <label class="flex items-center" @click.stop>
                                        <input type="checkbox" 
                                            :value="client.id"
                                            x-model="selectedClients"
                                            class="rounded border-gray-300 text-green-600 shadow-sm focus:border-green-300 focus:ring focus:ring-green-200 focus:ring-opacity-50">
                                    </label>

                                    {{-- Avatar --}}
                                    <div class="w-10 h-10 rounded-full flex items-center justify-center font-medium text-white text-sm flex-shrink-0"
                                        :style="`background: linear-gradient(135deg, ${getClientColor(client.client_type)}, ${getClientColor(client.client_type)}dd)`">
                                        <span x-text="getClientInitials(client)"></span>
                                    </div>

                                    {{-- Nom + Contact --}}
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center space-x-2">
                                            <h3 class="font-semibold text-gray-900 dark:text-white truncate text-sm" 
                                                x-text="getClientListDisplayName(client)"></h3>
                                            
                                            {{-- Badge statut (mobile seulement) --}}
                                            <span class="sm:hidden inline-flex items-center px-1.5 py-0.5 rounded-full text-xs font-medium"
                                                :class="client.active ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-400' : 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-400'"
                                                x-text="client.active ? '✓' : '✗'"></span>
                                        </div>
                                        
                                        {{-- Contact principal visible --}}
                                        <p class="text-xs text-gray-600 dark:text-gray-400 truncate">
                                            <span x-show="client.contact_name" x-text="client.contact_name"></span>
                                            <span x-show="!client.contact_name && client.phone" x-text="client.phone"></span>
                                        </p>
                                    </div>
                                </div>

                                {{-- Stats compactes + Toggle --}}
                                <div class="flex items-center space-x-3 flex-shrink-0">
                                    {{-- Nombre de devis avec lien --}}
                                    <a :href="`/clients/${client.id}#devis`" 
                                    @click.stop
                                    class="text-center hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg p-1 transition-colors">
                                        <div class="text-lg font-bold text-blue-600 dark:text-blue-400 font-mono" 
                                            x-text="client.quotes_count || 0"></div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">devis</div>
                                    </a>

                                    {{-- Toggle expand --}}
                                    <button class="p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                                        <svg class="w-4 h-4 transform transition-transform" 
                                            :class="expanded ? 'rotate-180' : ''"
                                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            {{-- Informations étendues (mobile/tablet) --}}
                            <div x-show="expanded" 
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 max-h-0"
                                x-transition:enter-end="opacity-100 max-h-96"
                                x-transition:leave="transition ease-in duration-150"
                                x-transition:leave-start="opacity-100 max-h-96"
                                x-transition:leave-end="opacity-0 max-h-0"
                                class="mt-4 pl-13 overflow-hidden">
                                
                                {{-- Badges --}}
                                <div class="flex flex-wrap gap-2 mb-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                        :class="getClientTypeBadgeClass(client.client_type)"
                                        x-text="getClientTypeLabel(client.client_type)"></span>
                                    
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                        :class="client.active ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-400' : 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-400'"
                                        x-text="client.active ? 'Actif' : 'Inactif'"></span>
                                </div>

                                {{-- Infos contact --}}
                                <div class="space-y-2 text-sm">
                                    <div x-show="client.email" class="flex items-center text-gray-600 dark:text-gray-400">
                                        <svg class="w-4 h-4 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 4.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                        </svg>
                                        <span x-text="client.email"></span>
                                    </div>
                                    
                                    <div x-show="client.phone" class="flex items-center text-gray-600 dark:text-gray-400">
                                        <svg class="w-4 h-4 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                                        </svg>
                                        <span x-text="client.phone"></span>
                                    </div>
                                    
                                    <div x-show="client.city" class="flex items-center text-gray-600 dark:text-gray-400">
                                        <svg class="w-4 h-4 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        </svg>
                                        <span x-text="client.city"></span>
                                        <span x-show="client.address" x-text="' • ' + client.address"></span>
                                    </div>

                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        Créé le <span x-text="formatDate(client.created_at)"></span>
                                    </div>
                                </div>

                                {{-- Actions étendues --}}
                                <div class="mt-4 pt-3 border-t border-gray-200 dark:border-gray-700">
                                    <div class="flex flex-wrap gap-1.5">
                                        <a :href="`/clients/${client.id}`" 
                                        class="flex items-center justify-center px-2 py-1 text-xs text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 rounded transition-colors">
                                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                            </svg>
                                            Voir
                                        </a>
                                        
                                        <button @click="openEditClientModal(client.id)" 
                                                class="flex items-center justify-center px-2 py-1 text-xs text-blue-700 dark:text-blue-300 bg-blue-100 dark:bg-blue-900/20 hover:bg-blue-200 dark:hover:bg-blue-900/40 rounded transition-colors">
                                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                            </svg>
                                            Modifier
                                        </button>
                                        
                                        <a :href="`/quotes/create?client_id=${client.id}`" 
                                        class="flex items-center justify-center px-2 py-1 text-xs text-green-700 dark:text-green-300 bg-green-100 dark:bg-green-900/20 hover:bg-green-200 dark:hover:bg-green-900/40 rounded transition-colors">
                                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                            </svg>
                                            Devis
                                        </a>
                                        
                                        <button @click="toggleClientStatus(client)"
                                                :class="client.active ? 'text-orange-700 dark:text-orange-300 bg-orange-100 dark:bg-orange-900/20 hover:bg-orange-200 dark:hover:bg-orange-900/40' : 'text-green-700 dark:text-green-300 bg-green-100 dark:bg-green-900/20 hover:bg-green-200 dark:hover:bg-green-900/40'"
                                                class="flex items-center justify-center px-2 py-1 text-xs rounded transition-colors">
                                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="client.active ? 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728L5.636 5.636m12.728 12.728L18 19' : 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'"></path>
                                            </svg>
                                            <span x-text="client.active ? 'Off' : 'On'"></span>
                                        </button>
                                        
                                        <button @click="openDeleteClientModal(client)"
                                                class="flex items-center justify-center px-2 py-1 text-xs text-red-700 dark:text-red-300 bg-red-100 dark:bg-red-900/20 hover:bg-red-200 dark:hover:bg-red-900/40 rounded transition-colors">
                                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                            </svg>
                                            Suppr.
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Desktop: Vue complète --}}
                        <div class="hidden lg:flex items-center space-x-4">
                            {{-- Checkbox sélection --}}
                            <label class="flex items-center">
                                <input type="checkbox" 
                                    :value="client.id"
                                    x-model="selectedClients"
                                    class="rounded border-gray-300 text-green-600 shadow-sm focus:border-green-300 focus:ring focus:ring-green-200 focus:ring-opacity-50">
                            </label>

                            {{-- Avatar avec initiales --}}
                            <div class="flex-shrink-0">
                                <div class="w-12 h-12 rounded-full flex items-center justify-center font-medium text-white"
                                    :style="`background: linear-gradient(135deg, ${getClientColor(client.client_type)}, ${getClientColor(client.client_type)}dd)`">
                                    <span x-text="getClientInitials(client)"></span>
                                </div>
                            </div>

                            {{-- Informations principales --}}
                            <div class="flex-1 min-w-0">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center space-x-3 mb-1">
                                            {{-- Nom/Raison sociale --}}
                                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white truncate" 
                                                x-text="getClientListDisplayName(client)"></h3>
                                            
                                            {{-- Badge type client --}}
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                                :class="getClientTypeBadgeClass(client.client_type)"
                                                x-text="getClientTypeLabel(client.client_type)"></span>
                                            
                                            {{-- Badge statut --}}
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                                :class="client.active ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-400' : 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-400'"
                                                x-text="client.active ? 'Actif' : 'Inactif'"></span>
                                        </div>
                                        
                                        {{-- Informations de contact --}}
                                        <div class="flex items-center text-sm text-gray-600 dark:text-gray-400 space-x-4">
                                            <span x-show="client.contact_name" class="flex items-center">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                                </svg>
                                                <span x-text="client.contact_name"></span>
                                            </span>
                                            
                                            <span x-show="client.email" class="flex items-center">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 4.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                                </svg>
                                                <span x-text="client.email"></span>
                                            </span>
                                            
                                            <span x-show="client.phone" class="flex items-center">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                                                </svg>
                                                <span x-text="client.phone"></span>
                                            </span>
                                        </div>
                                        
                                        {{-- Localisation --}}
                                        <div x-show="client.city" class="mt-1 text-sm text-gray-500 dark:text-gray-400 flex items-center">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            </svg>
                                            <span x-text="client.city"></span>
                                            <span x-show="client.address" x-text="' • ' + client.address"></span>
                                        </div>
                                    </div>

                                    {{-- Statistiques client avec lien sur les devis --}}
                                    <div class="flex-shrink-0 text-right">
                                        <div class="grid grid-cols-2 gap-4 text-center">
                                            <a :href="`/clients/${client.id}#devis`" 
                                            class="hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg p-2 transition-colors">
                                                <div class="text-2xl font-bold text-blue-600 dark:text-blue-400 font-mono" x-text="client.quotes_count || 0"></div>
                                                <div class="text-xs text-gray-500 dark:text-gray-400">Devis</div>
                                            </a>
                                            <div>
                                                <div class="text-2xl font-bold text-green-600 dark:text-green-400 font-mono" x-text="client.active_quotes_count || 0"></div>
                                                <div class="text-xs text-gray-500 dark:text-gray-400">Actifs</div>
                                            </div>
                                        </div>
                                        
                                        {{-- Date création --}}
                                        <div class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                            Créé le <span x-text="formatDate(client.created_at)"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Actions intégrées (Desktop) --}}
                            <div class="flex-shrink-0 flex items-center">
                                <a :href="`/clients/${client.id}`" 
                                class="p-1.5 text-gray-500 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-md transition-colors"
                                title="Voir détails">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                </a>
                                
                                <button @click="openEditClientModal(client.id)" 
                                        class="p-1.5 text-gray-500 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-md transition-colors"
                                        title="Modifier">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                    </svg>
                                </button>
                                
                                {{-- <a :href="`/quotes/create?client_id=${client.id}`" 
                                class="p-1.5 text-gray-500 hover:text-green-600 hover:bg-green-50 dark:hover:bg-green-900/20 rounded-md transition-colors"
                                title="Nouveau devis">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                    </svg>
                                </a> --}}
                                
                                <button @click="toggleClientStatus(client)"
                                        :class="client.active ? 'text-gray-500 hover:text-orange-600 hover:bg-orange-50 dark:hover:bg-orange-900/20' : 'text-gray-500 hover:text-green-600 hover:bg-green-50 dark:hover:bg-green-900/20'"
                                        class="p-1.5 rounded-md transition-colors"
                                        :title="client.active ? 'Désactiver' : 'Activer'">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="client.active ? 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728L5.636 5.636m12.728 12.728L18 19' : 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'"></path>
                                    </svg>
                                </button>
                                
                                <button @click="openDeleteClientModal(client)"
                                        class="p-1.5 text-gray-500 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-md transition-colors"
                                        title="Supprimer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </template>














            

            {{-- État vide --}}
            <template x-if="!loading && (!clients.data || clients.data.length === 0)">
                <div class="text-center py-12 bg-white dark:bg-gray-800">
                    <svg class="mx-auto h-16 w-16 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    
                    <template x-if="hasActiveFilters()">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">Aucun client trouvé</h3>
                            <p class="text-gray-600 dark:text-gray-400 mb-4">Aucun client ne correspond aux critères de recherche.</p>
                            <button @click="resetFilters()" 
                                    class="inline-flex items-center px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded-lg transition-colors">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                </svg>
                                Réinitialiser les filtres
                            </button>
                        </div>
                    </template>
                    
                    <template x-if="!hasActiveFilters()">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">Aucun client</h3>
                            <p class="text-gray-600 dark:text-gray-400 mb-4">Commencez par créer votre premier client pour gérer vos devis.</p>
                             {{-- <a href="{{ route('clients.create') }}" 
                               class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-green-500 to-blue-500 hover:from-green-600 hover:to-blue-600 text-white font-medium rounded-lg transition-all duration-200 shadow-lg">
                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                </svg>
                                Créer le premier client
                            </a> --}}
                        
                        </div>
                    </template>
                </div>
            </template>
        </div>

        {{-- Pagination --}}
        <div x-show="clients.data && clients.data.length > 0" 
             class="bg-gray-50 dark:bg-gray-700 px-6 py-4 border-t border-gray-200 dark:border-gray-600">
            <div class="flex items-center justify-between">
                <div class="text-sm text-gray-600 dark:text-gray-400">
                    Affichage de <span x-text="clients.from || 0"></span> à <span x-text="clients.to || 0"></span> 
                    sur <span x-text="clients.total || 0"></span> clients
                </div>
                
                <div class="flex items-center space-x-2">
                    {{-- Pagination précédente --}}
                    <button @click="goToPage(clients.current_page - 1)"
                            :disabled="!clients.prev_page_url"
                            :class="clients.prev_page_url ? 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white' : 'text-gray-400 dark:text-gray-600 cursor-not-allowed'"
                            class="px-3 py-2 text-sm font-medium border border-gray-300 dark:border-gray-600 rounded-md transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                        </svg>
                    </button>
                    
                    {{-- Numéros de pages --}}
                    <template x-for="page in getPaginationPages()" :key="page">
                        <button @click="goToPage(page)"
                                :class="page === clients.current_page ? 
                                       'bg-green-500 text-white border-green-500' : 
                                       'text-gray-600 dark:text-gray-400 border-gray-300 dark:border-gray-600 hover:text-gray-900 dark:hover:text-white'"
                                class="px-3 py-2 text-sm font-medium border rounded-md transition-colors"
                                x-text="page"></button>
                    </template>
                    
                    {{-- Pagination suivante --}}
                    <button @click="goToPage(clients.current_page + 1)"
                            :disabled="!clients.next_page_url"
                            :class="clients.next_page_url ? 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white' : 'text-gray-400 dark:text-gray-600 cursor-not-allowed'"
                            class="px-3 py-2 text-sm font-medium border border-gray-300 dark:border-gray-600 rounded-md transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Actions en lot --}}
    <div x-show="showBulkActionModal" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto"
         style="display: none;">
        
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" @click="showBulkActionModal = false">
                <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
            </div>

            <div class="inline-block align-bottom bg-white dark:bg-gray-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <div class="bg-white dark:bg-gray-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-yellow-100 dark:bg-yellow-900/20 sm:mx-0 sm:h-10 sm:w-10">
                            <svg class="h-6 w-6 text-yellow-600 dark:text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                            </svg>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                            <h3 class="text-lg leading-6 font-medium text-gray-900 dark:text-white">
                                Actions sur <span x-text="selectedClients.length"></span> client(s)
                            </h3>
                            <div class="mt-4 space-y-3">
                                <button @click="executeBulkAction('activate')"
                                        class="w-full flex items-center justify-center px-4 py-2 border border-green-300 text-green-700 bg-green-50 hover:bg-green-100 dark:bg-green-900/20 dark:text-green-400 dark:border-green-600 dark:hover:bg-green-900/40 rounded-md transition-colors">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    Activer les clients sélectionnés
                                </button>
                                
                                <button @click="executeBulkAction('deactivate')"
                                        class="w-full flex items-center justify-center px-4 py-2 border border-orange-300 text-orange-700 bg-orange-50 hover:bg-orange-100 dark:bg-orange-900/20 dark:text-orange-400 dark:border-orange-600 dark:hover:bg-orange-900/40 rounded-md transition-colors">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728L5.636 5.636m12.728 12.728L18 19"></path>
                                    </svg>
                                    Désactiver les clients sélectionnés
                                </button>
                                
                                <button @click="executeBulkAction('export')"
                                        class="w-full flex items-center justify-center px-4 py-2 border border-blue-300 text-blue-700 bg-blue-50 hover:bg-blue-100 dark:bg-blue-900/20 dark:text-blue-400 dark:border-blue-600 dark:hover:bg-blue-900/40 rounded-md transition-colors">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"></path>
                                    </svg>
                                    Exporter la sélection
                                </button>
                                
                                <button @click="executeBulkAction('delete')"
                                        class="w-full flex items-center justify-center px-4 py-2 border border-red-300 text-red-700 bg-red-50 hover:bg-red-100 dark:bg-red-900/20 dark:text-red-400 dark:border-red-600 dark:hover:bg-red-900/40 rounded-md transition-colors">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                    Supprimer les clients sélectionnés
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 dark:bg-gray-700 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button @click="showBulkActionModal = false"
                            class="w-full inline-flex justify-center rounded-md border border-gray-300 dark:border-gray-600 shadow-sm px-4 py-2 bg-white dark:bg-gray-800 text-base font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                        Annuler
                    </button>
                </div>
            </div>
        </div>
    </div>


    {{-- Modal Création Client --}}
    <div x-show="showCreateClientModal" 
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 overflow-y-auto"
        style="display: none;">
        
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" @click="closeCreateClientModal()">
                <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
            </div>

            <div x-show="showCreateClientModal"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="inline-block align-bottom bg-white dark:bg-gray-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                
                {{-- Header --}}
                <div class="gradient-bg px-6 py-4">
                    <div class="flex items-center justify-between text-white">
                        <div class="flex items-center space-x-3">
                            <div class="p-2 bg-white/20 rounded-lg">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                            </div>
                            <h3 class="text-xl font-semibold">Nouveau Client</h3>
                        </div>
                        <button @click="closeCreateClientModal()" 
                                class="text-white/80 hover:text-white transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Formulaire --}}
                <form @submit.prevent="createClient()" class="bg-white dark:bg-gray-800">
                    <div class="px-6 py-4 space-y-4 max-h-[450px] overflow-y-auto dym-scrollbar">
                        
                        {{-- Type de client --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Type de client *
                            </label>
                            <select x-model="newClient.client_type" 
                                    required
                                    @change="resetClientNameFields()"
                                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                                <option value="">Sélectionner un type</option>
                                <option value="particulier">Particulier</option>
                                <option value="entreprise">Entreprise</option>
                                {{-- <option value="administration">Administration</option> --}}
                            </select>
                        </div>

                        {{-- Nom/Raison sociale --}}
                        <div x-show="newClient.client_type !== ''" x-transition>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                <span x-show="newClient.client_type === 'particulier'">Nom complet *</span>
                                <span x-show="newClient.client_type === 'entreprise'">Raison sociale *</span>
                                {{-- <span x-show="newClient.client_type === 'administration'">Nom de l'administration *</span> --}}
                            </label>
                            
                            {{-- Pour particulier --}}
                            <input x-show="newClient.client_type === 'particulier'"
                                type="text" 
                                x-model="newClient.name"
                                :required="newClient.client_type === 'particulier'"
                                placeholder="Nom et prénom du particulier"
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                            
                            {{-- Pour entreprise/administration --}}
                            <input x-show="newClient.client_type !== 'particulier' && newClient.client_type !== ''"
                                type="text" 
                                x-model="newClient.company_name"
                                :required="newClient.client_type === 'entreprise'"
                                :placeholder="newClient.client_type === 'entreprise' ? 'Nom de l\'entreprise' : 'Nom de l\'administration'"
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>

                        {{-- Contact principal --}}
                        <div x-show="newClient.client_type !== ''" x-transition>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                <span x-show="newClient.client_type === 'particulier'">Contact alternatif</span>
                                <span x-show="newClient.client_type !== 'particulier'">Contact principal *</span>
                            </label>
                            <input type="text" 
                                x-model="newClient.contact_name"
                                :required="newClient.client_type !== 'particulier'"
                                :placeholder="newClient.client_type === 'particulier' ? 'Contact alternatif (optionnel)' : 'Nom du contact principal'"
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>

                        {{-- Email --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Email
                            </label>
                            <input type="email" 
                                x-model="newClient.email"
                                placeholder="adresse@email.com"
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>

                        {{-- Téléphone (requis) --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Téléphone *
                            </label>
                            <input type="tel" 
                                x-model="newClient.phone"
                                required
                                placeholder="+225 XX XX XX XX XX"
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>

                        {{-- Ville (requis) --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Ville *
                            </label>
                            <input type="text" 
                                x-model="newClient.city"
                                required
                                placeholder="Abidjan"
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>

                        {{-- Adresse (optionnel) --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Adresse
                            </label>
                            <input type="text" 
                                x-model="newClient.address"
                                placeholder="Commune, quartier, rue..."
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>

                        {{-- Notes --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Notes (optionnel)
                            </label>
                            <textarea x-model="newClient.notes"
                                    rows="3"
                                    placeholder="Informations complémentaires sur le client..."
                                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500"></textarea>
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="bg-gray-50 dark:bg-gray-700 px-6 py-4 flex justify-end space-x-3">
                        <button type="button" 
                                @click="closeCreateClientModal()"
                                class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                            Annuler
                        </button>
                        <button type="submit" 
                                :disabled="isCreatingClient"
                                class="px-6 py-2 bg-gradient-to-r from-green-500 to-blue-500 hover:from-green-600 hover:to-blue-600 text-white rounded-lg transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed">
                            <span x-show="!isCreatingClient" class="flex items-center">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                </svg>
                                Créer le client
                            </span>
                            <span x-show="isCreatingClient" class="flex items-center">
                                <svg class="w-4 h-4 mr-2 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                </svg>
                                Création...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    {{-- MODAL D'ÉDITION CLIENT --}}
    <div x-show="showEditClientModal" 
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 overflow-y-auto"
        style="display: none;">
        
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" @click="closeEditClientModal()">
                <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
            </div>

            <div x-show="showEditClientModal"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="inline-block align-bottom bg-white dark:bg-gray-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                
                {{-- Header --}}
                <div class="gradient-bg px-6 py-4">
                    <div class="flex items-center justify-between text-white">
                        <div class="flex items-center space-x-3">
                            <div class="p-2 bg-white/20 rounded-lg">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-xl font-semibold">Modifier le client</h3>
                                <p class="text-green-100 text-sm" x-text="getClientDisplayName(editClient) || 'Mise à jour des informations'"></p>
                            </div>
                        </div>
                        <button @click="closeEditClientModal()" 
                                class="text-white/80 hover:text-white transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Formulaire --}}
                <form @submit.prevent="updateClient()" class="bg-white dark:bg-gray-800">
                    <div class="px-6 py-4 space-y-4 max-h-[450px] overflow-y-auto dym-scrollbar">
                        
                        {{-- Type de client --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Type de client <span class="text-red-500">*</span>
                            </label>
                            <select x-model="editClient.client_type" 
                                    required
                                    @change="handleEditClientTypeChange()"
                                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                                <option value="">Sélectionner un type</option>
                                <option value="particulier">Particulier</option>
                                <option value="entreprise">Entreprise</option>
                                {{-- <option value="administration">Administration</option> --}}
                            </select>
                        </div>

                        {{-- Nom/Raison sociale --}}
                        <div x-show="editClient.client_type !== ''" x-transition>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                <span x-show="editClient.client_type === 'particulier'">Nom complet <span class="text-red">*</span></span>
                                <span x-show="editClient.client_type === 'entreprise'">Raison sociale *</span>
                                {{-- <span x-show="editClient.client_type === 'administration'">Nom de l'administration *</span> --}}
                            </label>
                            
                            {{-- Pour particulier --}}
                            <input x-show="editClient.client_type === 'particulier'"
                                type="text" 
                                x-model="editClient.name"
                                :required="editClient.client_type === 'particulier'"
                                placeholder="Nom et prénom du particulier"
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                            
                            {{-- Pour entreprise/administration --}}
                            <input x-show="editClient.client_type !== 'particulier' && editClient.client_type !== ''"
                                type="text" 
                                x-model="editClient.company_name"
                                :required="editClient.client_type === 'entreprise'"
                                :placeholder="editClient.client_type === 'entreprise' ? 'Nom de l\'entreprise' : 'Nom de l\'administration'"
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>

                        {{-- Contact principal --}}
                        <div x-show="editClient.client_type !== ''" x-transition>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                <span x-show="editClient.client_type === 'particulier'">Contact alternatif</span>
                                <span x-show="editClient.client_type !== 'particulier'">Contact principal *</span>
                            </label>
                            <input type="text" 
                                x-model="editClient.contact_name"
                                :required="editClient.client_type !== 'particulier'"
                                :placeholder="editClient.client_type === 'particulier' ? 'Contact alternatif (optionnel)' : 'Nom du contact principal'"
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>

                        {{-- Email --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Email
                            </label>
                            <input type="email" 
                                x-model="editClient.email"
                                placeholder="adresse@email.com"
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>

                        {{-- Téléphone --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Téléphone <span class="text-red-500">*</span>
                            </label>
                            <input type="tel" 
                                x-model="editClient.phone"
                                required
                                placeholder="+225 XX XX XX XX XX"
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>

                        {{-- Ville --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Ville <span class="text-red-500">*</span>
                            </label>
                            <input type="text" 
                                x-model="editClient.city"
                                required
                                placeholder="Abidjan"
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>

                        {{-- Adresse --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Adresse
                            </label>
                            <input type="text" 
                                x-model="editClient.address"
                                placeholder="Commune, quartier, rue..."
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>

                        {{-- Notes --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Notes (optionnel)
                            </label>
                            <textarea x-model="editClient.notes"
                                    rows="3"
                                    placeholder="Informations complémentaires sur le client..."
                                    class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500"></textarea>
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="bg-gray-50 dark:bg-gray-700 px-6 py-4 flex justify-end space-x-3">
                        <button type="button" 
                                @click="closeEditClientModal()"
                                class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                            Annuler
                        </button>
                        <button type="submit" 
                                :disabled="isUpdatingClient"
                                class="px-6 py-2 bg-gradient-to-r from-green-500 to-blue-500 hover:from-green-600 hover:to-blue-600 text-white rounded-lg transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed">
                            <span x-show="!isUpdatingClient" class="flex items-center">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                                Modifier le client
                            </span>
                            <span x-show="isUpdatingClient" class="flex items-center">
                                <svg class="w-4 h-4 mr-2 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                </svg>
                                Modification...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL DE CONFIRMATION DE SUPPRESSION CLIENT - Ajouter après le modal d'édition --}}
    <div x-show="showDeleteClientModal" 
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 overflow-y-auto"
        style="display: none;">
        
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" @click="closeDeleteClientModal()">
                <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
            </div>
            
            <div x-show="showDeleteClientModal"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="inline-block align-bottom bg-white dark:bg-gray-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full">
                
                {{-- Header avec icône danger --}}
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="w-10 h-10 bg-red-100 dark:bg-red-900/20 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.314 15.5c-.77.833.192 2.5 1.732 2.5z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                Confirmer la suppression
                            </h3>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Cette action est irréversible
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Body --}}
                <div class="px-6 py-4">
                    <div class="space-y-4">
                        {{-- Informations du client à supprimer --}}
                        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 border-l-4 border-red-500">
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 rounded-full flex items-center justify-center font-medium text-white flex-shrink-0"
                                    :style="`background: linear-gradient(135deg, ${getClientColor(deleteClientTarget?.client_type)}, ${getClientColor(deleteClientTarget?.client_type)}dd)`">
                                    <span x-text="getClientInitials(deleteClientTarget?.company_name)"></span>
                                </div>
                                <div class="flex-1">
                                    <p class="font-medium text-gray-900 dark:text-white" x-text="deleteClientTarget?.company_name || 'N/A'"></p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">
                                        <span x-text="getClientTypeLabel(deleteClientTarget?.client_type)"></span>
                                        <span x-show="deleteClientTarget?.city" x-text="' • ' + deleteClientTarget.city"></span>
                                    </p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400" x-show="deleteClientTarget?.quotes_count > 0">
                                        <span x-text="deleteClientTarget.quotes_count"></span> devis associé(s)
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Message de confirmation --}}
                        <p class="text-gray-700 dark:text-gray-300">
                            Êtes-vous sûr de vouloir supprimer définitivement ce client ?
                        </p>

                        {{-- Avertissement si le client a des devis --}}
                        <div x-show="deleteClientTarget?.quotes_count > 0" class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-3">
                            <div class="flex">
                                <svg class="w-5 h-5 text-yellow-400 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                </svg>
                                <div>
                                    <p class="text-sm font-medium text-yellow-800 dark:text-yellow-200">
                                        Attention ! Ce client a des devis associés :
                                    </p>
                                    <p class="text-sm text-yellow-700 dark:text-yellow-300 mt-1">
                                        <span x-text="deleteClientTarget?.quotes_count"></span> devis seront également supprimés.
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Avertissement si des notes existent --}}
                        <div x-show="deleteClientTarget?.notes" class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-3">
                            <div class="flex">
                                <svg class="w-5 h-5 text-blue-400 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                                </svg>
                                <div>
                                    <p class="text-sm font-medium text-blue-800 dark:text-blue-200">
                                        Ce client contient des notes :
                                    </p>
                                    <p class="text-sm text-blue-700 dark:text-blue-300 mt-1" x-text="deleteClientTarget?.notes"></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="px-6 py-4 bg-gray-50 dark:bg-gray-800 flex justify-end space-x-3">
                    <button type="button" 
                            @click="closeDeleteClientModal()" 
                            class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-600 transition-colors">
                        Annuler
                    </button>
                    <button type="button" 
                            @click="confirmDeleteClient()"
                            :disabled="isDeletingClient"
                            class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                        <span x-show="!isDeletingClient" class="flex items-center">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                            Supprimer
                        </span>
                        <span x-show="isDeletingClient" class="flex items-center">
                            <svg class="w-4 h-4 mr-2 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                            </svg>
                            Suppression...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Script Alpine.js pour la gestion des clients --}}
<script>
    function clientsManager() {
        return {
            // État de l'application
            loading: false,
            clients: @json($clients ?? null) || { data: [], total: 0, current_page: 1 },
            stats: @json($stats ?? null) || { total: 0, active: 0, with_quotes: 0, total_quotes: 0, recent_clients: 0 },
            
            // Filtres et tri
            filters: {
                search: new URLSearchParams(window.location.search).get('search') || '',
                active: new URLSearchParams(window.location.search).get('active') || '',
                client_type: new URLSearchParams(window.location.search).get('client_type') || '',
                city: new URLSearchParams(window.location.search).get('city') || ''
            },
            
            sort: {
                field: new URLSearchParams(window.location.search).get('sort') || 'company_name',
                direction: new URLSearchParams(window.location.search).get('direction') || 'asc'
            },
            
            
            // Sélection et actions en lot
            selectedClients: [],
            showBulkActionModal: false,

            // Initialisation
            init() {
                console.log('🚀 Initialisation du gestionnaire de clients');
                
                // Charger les données si pas déjà fournies par Laravel
                if (!this.clients.data || this.clients.data.length === 0) {
                    this.loadClients();
                }
                
                // Écouter les changements d'URL
                window.addEventListener('popstate', () => {
                    this.loadFiltersFromUrl();
                    this.loadClients();
                });
            },

            // === GESTION DES FILTRES ===
            
            loadFiltersFromUrl() {
                const params = new URLSearchParams(window.location.search);
                this.filters.search = params.get('search') || '';
                this.filters.active = params.get('active') || '';
                this.filters.client_type = params.get('client_type') || '';
                this.filters.city = params.get('city') || '';
                this.sort.field = params.get('sort') || 'company_name';
                this.sort.direction = params.get('direction') || 'asc';
            },

            toggleFilter(key, value) {
                if (this.filters[key] === value) {
                    this.filters[key] = '';
                } else {
                    this.filters[key] = value;
                }
                this.applyFilters();
            },

            resetFilters() {
                this.filters = {
                    search: '',
                    active: '',
                    client_type: '',
                    city: ''
                };
                this.sort = {
                    field: 'company_name',
                    direction: 'asc'
                };
                this.applyFilters();
            },

            hasActiveFilters() {
                return Object.values(this.filters).some(filter => filter !== '') ||
                       this.sort.field !== 'company_name' || 
                       this.sort.direction !== 'asc';
            },

            toggleSortDirection() {
                this.sort.direction = this.sort.direction === 'asc' ? 'desc' : 'asc';
                this.applyFilters();
            },

            async applyFilters() {
                // Construire l'URL avec les filtres
                const params = new URLSearchParams();
                
                Object.entries(this.filters).forEach(([key, value]) => {
                    if (value) params.set(key, value);
                });
                
                if (this.sort.field !== 'company_name') params.set('sort', this.sort.field);
                if (this.sort.direction !== 'asc') params.set('direction', this.sort.direction);
                
                // Mettre à jour l'URL sans recharger
                const newUrl = `${window.location.pathname}${params.toString() ? '?' + params.toString() : ''}`;
                window.history.pushState({}, '', newUrl);
                
                // Charger les nouvelles données
                await this.loadClients();
            },

            // === CHARGEMENT DES DONNÉES ===
            
            async loadClients(page = 1) {
                this.loading = true;
                
                try {
                    const params = new URLSearchParams();
                    params.set('page', page);
                    
                    // Ajouter les filtres actuels
                    Object.entries(this.filters).forEach(([key, value]) => {
                        if (value) params.set(key, value);
                    });
                    
                    params.set('sort', this.sort.field);
                    params.set('direction', this.sort.direction);
                    
                    const response = await fetch(`{{ route('clients.index') }}?${params.toString()}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    
                    if (response.ok) {
                        const data = await response.json();
                        this.clients = data.clients;
                        this.stats = data.stats;
                        this.selectedClients = []; // Reset sélection
                    } else {
                        console.error('Erreur lors du chargement des clients');
                        this.showErrorToast('Erreur', 'Impossible de charger les clients');
                    }
                    
                } catch (error) {
                    console.error('Erreur réseau:', error);
                    this.showErrorToast('Erreur réseau', 'Vérifiez votre connexion internet');
                } finally {
                    this.loading = false;
                }
            },

            // === PAGINATION ===
            
            goToPage(page) {
                if (page >= 1 && page <= this.clients.last_page) {
                    this.loadClients(page);
                }
            },

            getPaginationPages() {
                const pages = [];
                const current = this.clients.current_page;
                const last = this.clients.last_page;
                
                // Toujours montrer la première page
                if (current > 3) pages.push(1);
                if (current > 4) pages.push('...');
                
                // Pages autour de la page actuelle
                for (let i = Math.max(1, current - 2); i <= Math.min(last, current + 2); i++) {
                    pages.push(i);
                }
                
                // Toujours montrer la dernière page
                if (current < last - 3) pages.push('...');
                if (current < last - 2) pages.push(last);
                
                return pages.filter((page, index, arr) => page !== arr[index - 1]); // Supprimer les doublons
            },

            // === SÉLECTION EN LOT ===
            
            toggleSelectAll() {
                if (this.selectedClients.length === this.clients.data.length) {
                    this.selectedClients = [];
                } else {
                    this.selectedClients = this.clients.data.map(client => client.id);
                }
            },

            async executeBulkAction(action) {
                if (this.selectedClients.length === 0) {
                    this.showWarningToast('Sélection vide', 'Veuillez sélectionner au moins un client');
                    return;
                }

                this.showBulkActionModal = false;
                
                try {
                    const response = await fetch('{{ route("clients.bulk-action") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            action: action,
                            clients: this.selectedClients
                        })
                    });

                    const result = await response.json();

                    if (response.ok && result.success !== false) {
                        this.showSuccessToast('Action réussie', result.message || 'Action exécutée avec succès');
                        this.selectedClients = [];
                        await this.loadClients(this.clients.current_page);
                    } else {
                        this.showErrorToast('Erreur', result.message || 'Erreur lors de l\'exécution de l\'action');
                    }
                    
                } catch (error) {
                    console.error('Erreur action en lot:', error);
                    this.showErrorToast('Erreur réseau', 'Impossible d\'exécuter l\'action');
                }
            },



            // == GESTION D'AJOUT DE CLIENT ===
                // === MODAL CRÉATION CLIENT ===

            // États du modal
            // === VARIABLES D'ÉTAT DES MODAUX ===
            showCreateClientModal: false,
            isCreatingClient: false,
            newClient: {
                client_type: '',
                name: '',           // Pour particulier
                company_name: '',   // Pour entreprise/administration
                contact_name: '',
                email: '',
                phone: '',
                city: '',
                address: '',
                notes: ''
            },

            // Ouvrir le modal de création
            openCreateClientModal() {
                this.resetNewClientForm();
                this.showCreateClientModal = true;
                
                // Focus sur le premier champ après l'ouverture
                this.$nextTick(() => {
                    const firstInput = document.querySelector('[x-model="newClient.client_type"]');
                    if (firstInput) firstInput.focus();
                });
                
                // Gestion de la touche Échap
                this.createModalKeydownHandler = (event) => {
                    if (event.key === 'Escape' && this.showCreateClientModal) {
                        this.closeCreateClientModal();
                    }
                };
                document.addEventListener('keydown', this.createModalKeydownHandler);
            },

            // Fermer le modal de création
            closeCreateClientModal() {
                this.showCreateClientModal = false;
                this.isCreatingClient = false;
                this.resetNewClientForm();
                
                if (this.createModalKeydownHandler) {
                    document.removeEventListener('keydown', this.createModalKeydownHandler);
                    this.createModalKeydownHandler = null;
                }
            },

            // Réinitialiser le formulaire
            resetNewClientForm() {
                this.newClient = {
                    client_type: '',
                    name: '',
                    company_name: '',
                    contact_name: '',
                    email: '',
                    phone: '',
                    city: '',
                    address: '',
                    notes: ''
                };
            },

            // Fonction appelée quand on change le type de client dans le modal de création
            resetClientNameFields() {
                this.newClient.name = '';
                this.newClient.company_name = '';
                this.newClient.contact_name = '';
            },


            // Créer le client
            
            async createClient() {
                if (this.isCreatingClient) return;
                
                // Validation basique côté client
                const nameField = this.newClient.client_type === 'particulier' ? this.newClient.name : this.newClient.company_name;
                if (!this.newClient.client_type || !nameField || !this.newClient.phone || !this.newClient.city) {
                    window.showErrorToast('Champs requis', 'Veuillez remplir tous les champs obligatoires');
                    return;
                }
                
                // Validation spécifique selon le type
                if ((this.newClient.client_type === 'entreprise') && !this.newClient.contact_name) {
                    window.showErrorToast('Contact requis', 'Le contact principal est obligatoire pour les entreprises et administrations');
                    return;
                }
                
                this.isCreatingClient = true;
                
                try {
                    const response = await fetch('{{ route("clients.store") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            client_type: this.newClient.client_type,
                            name: this.newClient.client_type === 'particulier' ? this.newClient.name : null,
                            company_name: this.newClient.client_type !== 'particulier' ? this.newClient.company_name : null,
                            contact_name: this.newClient.contact_name || null,
                            email: this.newClient.email || null,
                            phone: this.newClient.phone,
                            city: this.newClient.city,
                            address: this.newClient.address || null,
                            notes: this.newClient.notes || null,
                            active: true,
                            email_notifications: true
                        }) 
                    });

                    const result = await response.json();

                    if (response.ok && result.success !== false) {
                        window.showSuccessToast('Client créé !', result.message || 'Le client a été créé avec succès');
                        this.closeCreateClientModal();
                        
                        // Recharger la liste des clients
                        await this.loadClients(1);
                        
                    } else {
                        // Gérer les erreurs de validation
                        if (result.errors) {
                            const errorMessages = Object.values(result.errors).flat();
                            window.showErrorToast('Erreurs de validation', errorMessages.join(', '));
                        } else {
                            window.showErrorToast('Erreur', result.message || 'Erreur lors de la création du client');
                        }
                    }
                    
                } catch (error) {
                    console.error('Erreur création client:', error);
                    window.showErrorToast('Erreur réseau', 'Impossible de créer le client. Vérifiez votre connexion.');
                } finally {
                    this.isCreatingClient = false;
                }
            },
            // == FIN GESTION D'AJOUT DE CLIENT ==


            // Ajouter ces variables dans la fonction clientsManager() après les variables existantes

            showEditClientModal: false,
            isUpdatingClient: false,
            editClient: {
                id: null,
                client_type: '',
                name: '',           // Pour particulier
                company_name: '',   // Pour entreprise/administration
                contact_name: '',
                email: '',
                phone: '',
                city: '',
                address: '',
                notes: ''
            },

            // Modal de suppression client
            showDeleteClientModal: false,
            isDeletingClient: false,
            deleteClientTarget: null,

            // Ajouter ces fonctions après les fonctions existantes



                // === GESTION DU MODAL D'ÉDITION ===

            // === FONCTIONS MODAL ÉDITION ===

            openEditClientModal(clientId) {
                const client = this.clients.data.find(c => c.id === clientId);
                if (!client) {
                    window.showErrorToast('Client introuvable', 'Impossible de charger les données du client');
                    return;
                }
                
                // Pré-remplir le formulaire avec la logique correcte
                this.editClient = {
                    id: client.id,
                    client_type: client.client_type,
                    name: client.client_type === 'particulier' ? (client.name || '') : '',
                    company_name: client.client_type !== 'particulier' ? (client.company_name || '') : '',
                    contact_name: client.contact_name || '',
                    email: client.email || '',
                    phone: client.phone || '',
                    city: client.city || '',
                    address: client.address || '',
                    notes: client.notes || ''
                };
                
                this.showEditClientModal = true;
                
                // Gestion de la touche Échap
                this.editModalKeydownHandler = (event) => {
                    if (event.key === 'Escape' && this.showEditClientModal) {
                        this.closeEditClientModal();
                    }
                };
                document.addEventListener('keydown', this.editModalKeydownHandler);
            },

            closeEditClientModal() {
                this.showEditClientModal = false;
                this.isUpdatingClient = false;
                this.editClient = {
                    id: null,
                    client_type: '',
                    name: '',
                    company_name: '',
                    contact_name: '',
                    email: '',
                    phone: '',
                    city: '',
                    address: '',
                    notes: ''
                };
                
                if (this.editModalKeydownHandler) {
                    document.removeEventListener('keydown', this.editModalKeydownHandler);
                    this.editModalKeydownHandler = null;
                }
            },

            // Fonction appelée quand on change le type de client dans le modal d'édition
            handleEditClientTypeChange() {
                // Pas de reset automatique en édition, on garde les valeurs existantes
                // L'utilisateur peut modifier manuellement si nécessaire
            },

            async updateClient() {
                if (this.isUpdatingClient) return;
                
                // Validation basique
                const nameField = this.editClient.client_type === 'particulier' ? this.editClient.name : this.editClient.company_name;
                if (!nameField || !this.editClient.phone || !this.editClient.city) {
                    window.showErrorToast('Champs requis', 'Veuillez remplir tous les champs obligatoires');
                    return;
                }
                
                // Validation spécifique selon le type
                if ((this.editClient.client_type === 'entreprise') && !this.editClient.contact_name) {
                    window.showErrorToast('Contact requis', 'Le contact principal est obligatoire pour les entreprises et administrations');
                    return;
                }
                
                this.isUpdatingClient = true;
                
                try {
                    const response = await fetch(`/clients/${this.editClient.id}`, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            client_type: this.editClient.client_type,
                            name: this.editClient.client_type === 'particulier' ? this.editClient.name : null,
                            company_name: this.editClient.client_type !== 'particulier' ? this.editClient.company_name : null,
                            contact_name: this.editClient.contact_name || null,
                            email: this.editClient.email || null,
                            phone: this.editClient.phone,
                            city: this.editClient.city,
                            address: this.editClient.address || null,
                            notes: this.editClient.notes || null
                        })
                    });

                    const result = await response.json();

                    if (response.ok && result.success !== false) {
                        // Mettre à jour le client dans la liste
                        const clientIndex = this.clients.data.findIndex(c => c.id === this.editClient.id);
                        if (clientIndex !== -1) {
                            this.clients.data[clientIndex] = { ...this.clients.data[clientIndex], ...result.client };
                        }
                        
                        window.showSuccessToast('Client modifié !', result.message || 'Le client a été modifié avec succès');
                        this.closeEditClientModal();
                        
                    } else {
                        if (result.errors) {
                            const errorMessages = Object.values(result.errors).flat();
                            window.showErrorToast('Erreurs de validation', errorMessages.join(', '));
                        } else {
                            window.showErrorToast('Erreur', result.message || 'Erreur lors de la modification du client');
                        }
                    }
                    
                } catch (error) {
                    console.error('Erreur modification client:', error);
                    window.showErrorToast('Erreur réseau', 'Impossible de modifier le client. Vérifiez votre connexion.');
                } finally {
                    this.isUpdatingClient = false;
                }
            },

            // === GESTION DU MODAL DE SUPPRESSION ===

            openDeleteClientModal(client) {
                this.deleteClientTarget = client;
                this.showDeleteClientModal = true;
                
                this.deleteModalKeydownHandler = (event) => {
                    if (event.key === 'Escape' && this.showDeleteClientModal) {
                        this.closeDeleteClientModal();
                    }
                };
                document.addEventListener('keydown', this.deleteModalKeydownHandler);
            },

            closeDeleteClientModal() {
                this.showDeleteClientModal = false;
                this.deleteClientTarget = null;
                this.isDeletingClient = false;
                
                if (this.deleteModalKeydownHandler) {
                    document.removeEventListener('keydown', this.deleteModalKeydownHandler);
                    this.deleteModalKeydownHandler = null;
                }
            },

            async confirmDeleteClient() {
                if (!this.deleteClientTarget || this.isDeletingClient) return;
                
                this.isDeletingClient = true;
                
                try {
                    const response = await fetch(`/clients/${this.deleteClientTarget.id}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        }
                    });

                    const result = await response.json();

                    if (response.ok && result.success !== false) {
                        // Supprimer de la liste locale
                        this.clients.data = this.clients.data.filter(client => client.id !== this.deleteClientTarget.id);
                        this.closeDeleteClientModal();
                        
                        this.showSuccessToast('Client supprimé', result.message || 'Client supprimé avec succès');
                        await this.loadClients(this.clients.current_page);
                    } else {
                        this.showErrorToast('Erreur', result.message || 'Impossible de supprimer ce client');
                        this.isDeletingClient = false;
                    }
                    
                } catch (error) {
                    console.error('Erreur suppression client:', error);
                    this.showErrorToast('Erreur réseau', 'Impossible de supprimer le client');
                    this.isDeletingClient = false;
                }
            },


            // === ACTIONS INDIVIDUELLES ===
            
            async toggleClientStatus(client) {
                try {
                    const response = await fetch(`/clients/${client.id}/toggle-status`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        }
                    });

                    const result = await response.json();

                    if (response.ok && result.success) {
                        // Mettre à jour le client dans la liste
                        const clientIndex = this.clients.data.findIndex(c => c.id === client.id);
                        if (clientIndex !== -1) {
                            this.clients.data[clientIndex].active = result.active;
                        }
                        
                        this.showSuccessToast('Statut modifié', result.message);
                    } else {
                        this.showErrorToast('Erreur', result.message || 'Erreur lors du changement de statut');
                    }
                    
                } catch (error) {
                    console.error('Erreur changement statut:', error);
                    this.showErrorToast('Erreur réseau', 'Impossible de modifier le statut');
                }
            },

            deleteClient(client) {
                if (confirm(`Êtes-vous sûr de vouloir supprimer le client "${client.company_name}" ?`)) {
                    this.executeDeleteClient(client.id);
                }
            },

            async executeDeleteClient(clientId) {
                try {
                    const response = await fetch(`/clients/${clientId}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        }
                    });

                    const result = await response.json();

                    if (response.ok && result.success !== false) {
                        this.showSuccessToast('Client supprimé', result.message || 'Client supprimé avec succès');
                        await this.loadClients(this.clients.current_page);
                    } else {
                        this.showErrorToast('Erreur', result.message || 'Erreur lors de la suppression');
                    }
                    
                } catch (error) {
                    console.error('Erreur suppression:', error);
                    this.showErrorToast('Erreur réseau', 'Impossible de supprimer le client');
                }
            },

            // === UTILITAIRES INTERFACE ===
            getClientDisplayName(client) {
                if (!client) return '';
                return client.client_type === 'particulier' ? (client.name || '') : (client.company_name || '');
            },

            getClientInitials(client) {
                const displayName = this.getClientDisplayName(client);
                if (!displayName) return 'CL';
                
                return displayName
                    .split(' ')
                    .slice(0, 2)
                    .map(word => word.charAt(0).toUpperCase())
                    .join('');
            },

            // Fonction corrigée pour l'affichage dans la liste
            getClientListDisplayName(client) {
                if (!client) return 'N/A';
                
                if (client.client_type === 'particulier') {
                    return client.name || client.company_name; // Fallback pour compatibilité
                } else {
                    return client.company_name || client.name; // Fallback pour compatibilité
                }
            },

            getClientColor(clientType) {
                const colors = {
                    'entreprise': '#3b82f6',
                    'particulier': '#8b5cf6',
                    // 'administration': '#10b981'
                };
                return colors[clientType] || '#6b7280';
            },

            getClientTypeLabel(clientType) {
                const labels = {
                    'entreprise': 'Entreprise',
                    'particulier': 'Particulier',
                    // 'administration': 'Administration'
                };
                return labels[clientType] || clientType;
            },

            getClientTypeBadgeClass(clientType) {
                const classes = {
                    'entreprise': 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-400',
                    'particulier': 'bg-purple-100 text-purple-800 dark:bg-purple-900/20 dark:text-purple-400',
                    // 'administration': 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-400'
                };
                return classes[clientType] || 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-400';
            },

            formatDate(dateString) {
                if (!dateString) return '';
                const date = new Date(dateString);
                return date.toLocaleDateString('fr-FR', {
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric'
                });
            },

            // === NOTIFICATIONS TOAST ===
            
            showSuccessToast(title, message) {
                if (window.dymNotify) {
                    window.dymNotify.success(message, title);
                } else {
                    console.log(`✅ ${title}: ${message}`);
                    // Fallback avec notification système basique
                    this.showSystemNotification(title, message, 'success');
                }
            },

            showErrorToast(title, message) {
                if (window.dymNotify) {
                    window.dymNotify.error(message, title);
                } else {
                    console.error(`❌ ${title}: ${message}`);
                    this.showSystemNotification(title, message, 'error');
                }
            },

            showWarningToast(title, message) {
                if (window.dymNotify) {
                    window.dymNotify.warning(message, title);
                } else {
                    console.warn(`⚠️ ${title}: ${message}`);
                    this.showSystemNotification(title, message, 'warning');
                }
            },

            showInfoToast(title, message) {
                if (window.dymNotify) {
                    window.dymNotify.info(message, title);
                } else {
                    console.info(`ℹ️ ${title}: ${message}`);
                    this.showSystemNotification(title, message, 'info');
                }
            },

            // Fallback notification système
            showSystemNotification(title, message, type) {
                // Créer une notification temporaire dans le DOM
                const notification = document.createElement('div');
                notification.className = `fixed top-4 right-4 z-50 max-w-sm w-full p-4 rounded-lg shadow-lg transform transition-all duration-300 translate-x-full`;
                
                const bgColors = {
                    success: 'bg-green-50 border border-green-200',
                    error: 'bg-red-50 border border-red-200',
                    warning: 'bg-yellow-50 border border-yellow-200',
                    info: 'bg-blue-50 border border-blue-200'
                };
                
                const textColors = {
                    success: 'text-green-800',
                    error: 'text-red-800',
                    warning: 'text-yellow-800',
                    info: 'text-blue-800'
                };
                
                notification.className += ` ${bgColors[type]} ${textColors[type]}`;
                
                notification.innerHTML = `
                    <div class="flex items-start">
                        <div class="flex-1">
                            <div class="font-medium">${title}</div>
                            <div class="text-sm mt-1">${message}</div>
                        </div>
                        <button onclick="this.parentElement.parentElement.remove()" class="ml-4 text-gray-400 hover:text-gray-600">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                `;
                
                document.body.appendChild(notification);
                
                // Animation d'entrée
                setTimeout(() => {
                    notification.classList.remove('translate-x-full');
                }, 100);
                
                // Auto-suppression après 5 secondes
                setTimeout(() => {
                    notification.classList.add('translate-x-full');
                    setTimeout(() => {
                        if (notification.parentNode) {
                            notification.parentNode.removeChild(notification);
                        }
                    }, 300);
                }, 5000);
            }
        }
    }

    // === FONCTIONS TOAST GLOBALES ===
    // Ces fonctions peuvent être utilisées depuis d'autres parties de l'application
    
    window.showSuccessToast = function(title, message) {
        if (window.dymNotify) {
            window.dymNotify.success(message, title);
        } else {
            console.log(`✅ ${title}: ${message}`);
        }
    };

    window.showErrorToast = function(title, message) {
        if (window.dymNotify) {
            window.dymNotify.error(message, title);
        } else {
            console.error(`❌ ${title}: ${message}`);
        }
    };

    window.showWarningToast = function(title, message) {
        if (window.dymNotify) {
            window.dymNotify.warning(message, title);
        } else {
            console.warn(`⚠️ ${title}: ${message}`);
        }
    };

    window.showInfoToast = function(title, message) {
        if (window.dymNotify) {
            window.dymNotify.info(message, title);
        } else {
            console.info(`ℹ️ ${title}: ${message}`);
        }
    };

    // === GESTION DES ERREURS GLOBALES ===
    
    // Intercepter les erreurs 404/500 et afficher des notifications appropriées
    window.addEventListener('error', function(event) {
        console.error('Erreur JavaScript globale:', event.error);
    });

    // Intercepter les erreurs de fetch
    const originalFetch = window.fetch;
    window.fetch = function(...args) {
        return originalFetch.apply(this, args)
            .then(response => {
                // Gérer les erreurs HTTP communes
                if (!response.ok) {
                    if (response.status === 404) {
                        showErrorToast('Ressource introuvable', 'La ressource demandée n\'existe pas');
                    } else if (response.status === 500) {
                        showErrorToast('Erreur serveur', 'Une erreur interne s\'est produite');
                    } else if (response.status === 403) {
                        showErrorToast('Accès refusé', 'Vous n\'avez pas l\'autorisation d\'effectuer cette action');
                    } else if (response.status === 422) {
                        // Erreur de validation - sera gérée spécifiquement par chaque fonction
                    } else {
                        showErrorToast('Erreur HTTP', `Erreur ${response.status}: ${response.statusText}`);
                    }
                }
                return response;
            })
            .catch(error => {
                // Erreurs réseau
                if (error.name === 'TypeError' && error.message.includes('fetch')) {
                    showErrorToast('Erreur réseau', 'Impossible de se connecter au serveur. Vérifiez votre connexion internet.');
                }
                throw error;
            });
    };

    // === OPTIMISATIONS PERFORMANCES ===
    
    // Debounce pour les recherches
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    // Lazy loading des images d'avatar (si nécessaire)
    document.addEventListener('DOMContentLoaded', function() {
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        if (img.dataset.src) {
                            img.src = img.dataset.src;
                            img.classList.remove('lazy');
                            observer.unobserve(img);
                        }
                    }
                });
            });

            document.querySelectorAll('img[data-src]').forEach(img => {
                imageObserver.observe(img);
            });
        }
    });

    // === RACCOURCIS CLAVIER ===
    
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + K pour focus sur la recherche
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            const searchInput = document.querySelector('input[type="text"][placeholder*="Rechercher"]');
            if (searchInput) {
                searchInput.focus();
                searchInput.select();
            }
        }
        
        // Échap pour fermer les modales
        if (e.key === 'Escape') {
            // Fermer la modale d'actions en lot si ouverte
            const clientsManager = Alpine.$data(document.querySelector('[x-data*="clientsManager"]'));
            if (clientsManager && clientsManager.showBulkActionModal) {
                clientsManager.showBulkActionModal = false;
            }
        }
    });

    // === PERSISTENCE DES PRÉFÉRENCES UTILISATEUR ===
    
    // Sauvegarder les préférences de tri et filtres dans localStorage
    window.addEventListener('beforeunload', function() {
        const clientsManager = Alpine.$data(document.querySelector('[x-data*="clientsManager"]'));
        if (clientsManager) {
            localStorage.setItem('dym_clients_preferences', JSON.stringify({
                sort: clientsManager.sort,
                filters: clientsManager.filters
            }));
        }
    });

    // Charger les préférences au démarrage
    document.addEventListener('alpine:init', () => {
        const savedPreferences = localStorage.getItem('dym_clients_preferences');
        if (savedPreferences) {
            try {
                const preferences = JSON.parse(savedPreferences);
                console.log('🔄 Préférences utilisateur chargées:', preferences);
                // Les préférences seront appliquées via les paramètres URL
            } catch (e) {
                console.warn('Erreur lors du chargement des préférences:', e);
                localStorage.removeItem('dym_clients_preferences');
            }
        }
    });

</script>

{{-- Variables JavaScript pour le backend --}}
<script>
    // Injecter les routes Laravel dans JavaScript
    window.dymRoutes = {
        clientsIndex: '{{ route("clients.index") }}',
        clientsCreate: '{{ route("clients.create") }}',
        clientsBulkAction: '{{ route("clients.bulk-action") }}',
        clientsSearch: '{{ route("clients.search") }}'
    };
    
    // Configuration globale DYM
    window.dymConfig = {
        csrfToken: '{{ csrf_token() }}',
        locale: '{{ app()->getLocale() }}',
        user: @json(auth()->user()),
        permissions: @json(auth()->user()->getAllPermissions()->pluck('name') ?? [])
    };
    
    // Debug mode (seulement en développement)
    @if(app()->environment('local'))
        window.dymDebug = true;
        console.log('🐛 Mode debug DYM activé');
        console.log('📊 Données clients:', @json($clients ?? null));
        console.log('📈 Statistiques:', @json($stats ?? null));
    @endif
</script>

@endsection

{{-- Styles CSS additionnels pour cette page --}}
@push('head-scripts')
<style>
    /* Animations personnalisées */
    @keyframes slideInFromRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideInFromLeft {
        from {
            transform: translateX(-100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes fadeInUp {
        from {
            transform: translateY(20px);
            opacity: 0;
        }
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
    
    /* Classes d'animation */
    .animate-slide-in-right {
        animation: slideInFromRight 0.3s ease-out;
    }
    
    .animate-slide-in-left {
        animation: slideInFromLeft 0.3s ease-out;
    }
    
    .animate-fade-in-up {
        animation: fadeInUp 0.3s ease-out;
    }
    
    /* Amélioration de la scrollbar */
    .dym-scrollbar::-webkit-scrollbar {
        width: 8px;
        height: 8px;
    }
    
    .dym-scrollbar::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 4px;
    }
    
    .dym-scrollbar::-webkit-scrollbar-thumb {
        background: #c1c1c1;
        border-radius: 4px;
    }
    
    .dym-scrollbar::-webkit-scrollbar-thumb:hover {
        background: #a8a8a8;
    }
    
    .dark .dym-scrollbar::-webkit-scrollbar-track {
        background: #374151;
    }
    
    .dark .dym-scrollbar::-webkit-scrollbar-thumb {
        background: #6b7280;
    }
    
    .dark .dym-scrollbar::-webkit-scrollbar-thumb:hover {
        background: #9ca3af;
    }
    
    /* Focus states améliorés */
    .dym-focus:focus {
        outline: 2px solid #3b82f6;
        outline-offset: 2px;
    }
    
    /* Loading skeleton */
    .skeleton {
        background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
        background-size: 200% 100%;
        animation: loading 1.5s infinite;
    }
    
    .dark .skeleton {
        background: linear-gradient(90deg, #374151 25%, #4b5563 50%, #374151 75%);
        background-size: 200% 100%;
    }
    
    @keyframes loading {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }
    
    /* Responsive improvements */
    @media (max-width: 640px) {
        .client-card {
            padding: 1rem;
        }
        
        .stats-card {
            padding: 0.75rem;
        }
        
        .glass-morphism {
            margin: 0.5rem;
            border-radius: 0.75rem;
        }
    }
    
    /* Print styles */
    @media print {
        .glass-morphism {
            background: white !important;
            box-shadow: none !important;
            border: 1px solid #e5e7eb !important;
        }
        
        .gradient-bg {
            background: #f9fafb !important;
            color: #111827 !important;
        }
        
        button, .filter-badge {
            display: none !important;
        }
    }
</style>
@endpush