{{-- 
    Vue: Gestion des Permissions
    Fichier: resources/views/permissions/index.blade.php
    
    Description: Interface d'administration des permissions Spatie
    Fonctionnalités:
    - Consultation et monitoring des permissions
    - Statistiques détaillées
    - Filtrage et recherche avancée
    - Synchronisation depuis configuration
    - Audit et validation
    - Interface read-only sécurisée
--}}

@extends('layouts.app')

@section('title', 'Gestion des Permissions')
@section('meta_description', 'Administration et monitoring des permissions système')

@php
    $breadcrumbs = [
        ['label' => 'Administration', 'url' => route('dashboard')],
        ['label' => 'Permissions', 'url' => '#']
    ];
@endphp

@push('head-scripts')
<style>
    .permission-card {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        transform: translateY(0);
    }
    
    .permission-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    }
    
    .stat-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        transition: all 0.3s ease;
    }
    
    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.15);
    }
    
    .stat-card.green { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
    .stat-card.yellow { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); }
    .stat-card.red { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); }
    .stat-card.purple { background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); }
    .stat-card.blue { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); }
    
    .filter-chip {
        transition: all 0.2s ease;
    }
    
    .filter-chip:hover {
        transform: scale(1.05);
    }
    
    .permission-badge {
        position: relative;
        overflow: hidden;
    }
    
    .permission-badge::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        transition: left 0.5s;
    }
    
    .permission-badge:hover::before {
        left: 100%;
    }
    
    .usage-indicator {
        height: 4px;
        background: linear-gradient(90deg, #ef4444, #f59e0b, #10b981);
        border-radius: 2px;
        overflow: hidden;
    }
    
    .usage-bar {
        height: 100%;
        transition: width 0.8s ease-out;
        background: rgba(255,255,255,0.3);
    }
    
    .animate-fade-in {
        animation: fadeIn 0.6s ease-out forwards;
        opacity: 0;
    }
    
    .animate-fade-in-delay-1 { animation-delay: 0.1s; }
    .animate-fade-in-delay-2 { animation-delay: 0.2s; }
    .animate-fade-in-delay-3 { animation-delay: 0.3s; }
    .animate-fade-in-delay-4 { animation-delay: 0.4s; }
    
    @keyframes fadeIn {
        to { opacity: 1; }
    }
    
    .sync-button {
        background: linear-gradient(45deg, #06b6d4, #0891b2);
        transition: all 0.3s ease;
    }
    
    .sync-button:hover {
        background: linear-gradient(45deg, #0891b2, #0e7490);
        transform: translateY(-1px);
        box-shadow: 0 10px 20px rgba(6, 182, 212, 0.3);
    }
    
    .sync-button:active {
        transform: translateY(0);
    }
    
    .loading-spinner {
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
</style>
@endpush

@section('content')
<div class="space-y-6" x-data="permissionsManager()" x-init="init()">
    
    {{-- Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
        <div class="animate-fade-in">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white flex items-center">
                <svg class="w-8 h-8 mr-3 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.031 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                </svg>
                Gestion des Permissions
            </h1>
            <p class="mt-1 text-gray-600 dark:text-gray-400">
                Monitoring et administration des permissions système
            </p>
        </div>
        
        <div class="mt-4 lg:mt-0 flex items-center space-x-3 animate-fade-in animate-fade-in-delay-1">
            {{-- Bouton Synchronisation --}}
            @can('permissions.sync')
            <button @click="syncPermissions()" 
                    :disabled="syncing"
                    class="sync-button flex items-center space-x-2 px-4 py-2 text-white rounded-lg transition-all disabled:opacity-50 disabled:cursor-not-allowed">
                <svg class="w-4 h-4" :class="syncing && 'loading-spinner'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
                <span x-show="!syncing">Synchroniser</span>
                <span x-show="syncing">Synchronisation...</span>
            </button>
            @endcan
            
            {{-- Bouton Audit --}}
            @can('permissions.audit')
            <button @click="showAuditModal = true" 
                    class="flex items-center space-x-2 px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                </svg>
                <span>Audit</span>
            </button>
            @endcan
            
            {{-- Bouton Export --}}
            <button @click="exportPermissions()" 
                    class="flex items-center space-x-2 px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <span>Export</span>
            </button>
        </div>
    </div>

    {{-- Statistiques --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6 gap-4">
        
        {{-- Total Permissions --}}
        <div class="stat-card text-white rounded-xl p-4 animate-fade-in animate-fade-in-delay-1">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium opacity-90">Total</p>
                    <p class="text-2xl font-bold">{{ $stats['total_permissions'] }}</p>
                </div>
                <svg class="w-8 h-8 opacity-80" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M3 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z"></path>
                </svg>
            </div>
        </div>

        {{-- Web Permissions --}}
        <div class="stat-card blue text-white rounded-xl p-4 animate-fade-in animate-fade-in-delay-2">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium opacity-90">Web</p>
                    <p class="text-2xl font-bold">{{ $stats['web_permissions'] }}</p>
                </div>
                <svg class="w-8 h-8 opacity-80" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M4.083 9h1.946c.089-1.546.383-2.97.837-4.118A6.004 6.004 0 004.083 9zM10 2a8 8 0 100 16 8 8 0 000-16zm0 2c-.076 0-.232.032-.465.262-.238.234-.497.623-.737 1.182-.389.907-.673 2.142-.766 3.556h3.936c-.093-1.414-.377-2.649-.766-3.556-.24-.56-.5-.948-.737-1.182C10.232 4.032 10.076 4 10 4zm3.971 5c-.089-1.546-.383-2.97-.837-4.118A6.004 6.004 0 0115.917 9h-1.946zm-2.003 2H8.032c.093 1.414.377 2.649.766 3.556.24.56.5.948.737 1.182.233.23.389.262.465.262.076 0 .232-.032.465-.262.238-.234.498-.623.737-1.182.389-.907.673-2.142.766-3.556zm1.166 4.118c.454-1.147.748-2.572.837-4.118h1.946a6.004 6.004 0 01-2.783 4.118zm-6.268 0C6.412 13.97 6.118 12.546 6.03 11H4.083a6.004 6.004 0 002.783 4.118z"></path>
                </svg>
            </div>
        </div>

        {{-- API Permissions --}}
        <div class="stat-card green text-white rounded-xl p-4 animate-fade-in animate-fade-in-delay-3">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium opacity-90">API</p>
                    <p class="text-2xl font-bold">{{ $stats['api_permissions'] }}</p>
                </div>
                <svg class="w-8 h-8 opacity-80" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M3 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z"></path>
                </svg>
            </div>
        </div>

        {{-- Permissions Inutilisées --}}
        <div class="stat-card red text-white rounded-xl p-4 animate-fade-in animate-fade-in-delay-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium opacity-90">Inutilisées</p>
                    <p class="text-2xl font-bold">{{ $stats['unused_permissions'] }}</p>
                </div>
                <svg class="w-8 h-8 opacity-80" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M13.477 14.89A6 6 0 015.11 6.524l8.367 8.368zm1.414-1.414L6.524 5.11a6 6 0 018.367 8.367zM18 10a8 8 0 11-16 0 8 8 0 0116 0z"></path>
                </svg>
            </div>
        </div>

        {{-- Catégories --}}
        <div class="stat-card yellow text-white rounded-xl p-4 animate-fade-in animate-fade-in-delay-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium opacity-90">Catégories</p>
                    <p class="text-2xl font-bold">{{ $stats['categories_count'] }}</p>
                </div>
                <svg class="w-8 h-8 opacity-80" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M7 3a1 1 0 000 2h6a1 1 0 100-2H7zM4 7a1 1 0 011-1h10a1 1 0 110 2H5a1 1 0 01-1-1zM2 11a2 2 0 012-2h12a2 2 0 012 2v4a2 2 0 01-2 2H4a2 2 0 01-2-2v-4z"></path>
                </svg>
            </div>
        </div>

        {{-- Plus Utilisée --}}
        @if($stats['most_used_permission'])
        <div class="stat-card purple text-white rounded-xl p-4 animate-fade-in animate-fade-in-delay-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium opacity-90">Top Usage</p>
                    <p class="text-lg font-bold truncate">{{ $stats['most_used_permission']['name'] }}</p>
                    <p class="text-xs opacity-75">{{ $stats['most_used_permission']['total_usage'] }} utilisations</p>
                </div>
                <svg class="w-8 h-8 opacity-80" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z"></path>
                </svg>
            </div>
        </div>
        @endif
    </div>

    {{-- Filtres et Recherche --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700 animate-fade-in">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
            
            {{-- Recherche --}}
            <div class="flex-1 lg:mr-6">
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <input type="text" 
                           x-model="filters.search"
                           @input.debounce.500ms="applyFilters()"
                           placeholder="Rechercher une permission..."
                           class="w-full pl-10 pr-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>
            
            {{-- Filtres --}}
            <div class="flex flex-wrap items-center space-x-2 space-y-2 lg:space-y-0">
                
                {{-- Guard Filter --}}
                <select x-model="filters.guard_name" 
                        @change="applyFilters()"
                        class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Tous les guards</option>
                    @foreach($guards as $guard)
                        <option value="{{ $guard }}">{{ ucfirst($guard) }}</option>
                    @endforeach
                </select>
                
                {{-- Usage Filter --}}
                <select x-model="filters.usage" 
                        @change="applyFilters()"
                        class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Tous les usages</option>
                    <option value="unused">Inutilisées</option>
                    <option value="roles_only">Rôles uniquement</option>
                    <option value="users_only">Utilisateurs uniquement</option>
                    <option value="both">Rôles et utilisateurs</option>
                </select>
                
                {{-- Reset Filters --}}
                <button @click="resetFilters()" 
                        class="px-3 py-2 text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- Liste des Permissions --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 animate-fade-in">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    Permissions Système
                    <span class="ml-2 text-sm font-normal text-gray-500 dark:text-gray-400" x-text="'(' + filteredPermissions.length + ')'"></span>
                </h3>
                
                {{-- Tri --}}
                <div class="flex items-center space-x-2">
                    <label class="text-sm text-gray-600 dark:text-gray-400">Trier par:</label>
                    <select x-model="sortField" 
                            @change="applySorting()"
                            class="px-3 py-1 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                        <option value="name">Nom</option>
                        <option value="guard_name">Guard</option>
                        <option value="total_usage">Usage</option>
                        <option value="created_at">Date création</option>
                    </select>
                    
                    <button @click="toggleSortDirection()" 
                            class="p-1 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <svg class="w-4 h-4" :class="sortDirection === 'desc' && 'transform rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <div class="divide-y divide-gray-200 dark:divide-gray-700">
            <template x-for="permission in paginatedPermissions" :key="permission.id">
                <div class="permission-card p-6 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                    <div class="flex items-center justify-between">
                        
                        {{-- Informations Permission --}}
                        <div class="flex-1">
                            <div class="flex items-start space-x-4">
                                
                                {{-- Icône et Nom --}}
                                <div class="flex-shrink-0">
                                    <div class="w-10 h-10 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-lg flex items-center justify-center">
                                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.031 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                                        </svg>
                                    </div>
                                </div>
                                
                                {{-- Détails --}}
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center space-x-3">
                                        <h4 class="text-lg font-semibold text-gray-900 dark:text-white" x-text="permission.name"></h4>
                                        
                                        {{-- Badges --}}
                                        <span class="permission-badge px-2 py-1 text-xs font-medium rounded-full"
                                              :class="permission.guard_name === 'web' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300' : 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300'"
                                              x-text="permission.guard_name.toUpperCase()">
                                        </span>
                                        
                                        <span x-show="permission.is_system_permission"
                                              class="permission-badge px-2 py-1 text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300 rounded-full">
                                            SYSTÈME
                                        </span>
                                        
                                        <span x-show="permission.category"
                                              class="permission-badge px-2 py-1 text-xs font-medium bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300 rounded-full"
                                              x-text="permission.category">
                                        </span>
                                    </div>
                                    
                                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1" x-text="permission.description || 'Aucune description'"></p>
                                    
                                    {{-- Indicateur d'usage --}}
                                    <div class="mt-3">
                                        <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400 mb-1">
                                            <span>Usage</span>
                                            <span x-text="permission.total_usage + ' utilisation(s)'"></span>
                                        </div>
                                        <div class="usage-indicator">
                                            <div class="usage-bar" 
                                                 :style="'width: ' + Math.min((permission.total_usage / maxUsage) * 100, 100) + '%'">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        {{-- Statistiques Usage --}}
                        <div class="flex items-center space-x-6 text-sm">
                            <div class="text-center">
                                <div class="font-semibold text-gray-900 dark:text-white" x-text="permission.roles_count"></div>
                                <div class="text-gray-500 dark:text-gray-400">Rôles</div>
                            </div>
                            <div class="text-center">
                                <div class="font-semibold text-gray-900 dark:text-white" x-text="permission.users_count"></div>
                                <div class="text-gray-500 dark:text-gray-400">Utilisateurs</div>
                            </div>
                            <div class="text-center">
                                <div class="font-semibold text-gray-900 dark:text-white" x-text="formatDate(permission.created_at)"></div>
                                <div class="text-gray-500 dark:text-gray-400">Créée</div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
            
            {{-- État vide --}}
            <div x-show="filteredPermissions.length === 0" class="p-12 text-center">
                <svg class="w-16 h-16 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.031 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                </svg>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">Aucune permission trouvée</h3>
                <p class="text-gray-500 dark:text-gray-400">Essayez de modifier vos critères de filtrage.</p>
            </div>
        </div>

        {{-- Pagination --}}
        <div x-show="totalPages > 1" class="p-6 border-t border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <div class="text-sm text-gray-500 dark:text-gray-400">
                    Affichage de <span x-text="((currentPage - 1) * perPage) + 1"></span> à 
                    <span x-text="Math.min(currentPage * perPage, filteredPermissions.length)"></span> 
                    sur <span x-text="filteredPermissions.length"></span> résultats
                </div>
                
                <div class="flex items-center space-x-2">
                    <button @click="goToPage(currentPage - 1)" 
                            :disabled="currentPage === 1"
                            class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Précédent
                    </button>
                    
                    <template x-for="page in visiblePages" :key="page">
                        <button @click="goToPage(page)" 
                                :class="page === currentPage ? 'bg-blue-600 text-white' : 'border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700'"
                                class="px-3 py-2 text-sm rounded-lg transition-colors"
                                x-text="page">
                        </button>
                    </template>
                    
                    <button @click="goToPage(currentPage + 1)" 
                            :disabled="currentPage === totalPages"
                            class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Suivant
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Notifications --}}
<div x-show="notification.show" 
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0 transform translate-y-2"
     x-transition:enter-end="opacity-100 transform translate-y-0"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100 transform translate-y-0"
     x-transition:leave-end="opacity-0 transform translate-y-2"
     class="fixed top-4 right-4 z-50 max-w-sm">
    <div class="rounded-lg shadow-lg p-4" 
         :class="notification.type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'">
        <div class="flex items-center justify-between">
            <p class="font-medium" x-text="notification.message"></p>
            <button @click="notification.show = false" class="ml-4 text-white hover:text-gray-200">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
function permissionsManager() {
    return {
        // État des données
        permissions: @json($permissions->items()),
        filteredPermissions: [],
        paginatedPermissions: [],
        
        // Filtres
        filters: {
            search: '',
            guard_name: '',
            usage: ''
        },
        
        // Tri
        sortField: 'name',
        sortDirection: 'asc',
        
        // Pagination
        currentPage: 1,
        perPage: 10,
        totalPages: 1,
        
        // État
        syncing: false,
        maxUsage: 0,
        
        // Notifications
        notification: {
            show: false,
            message: '',
            type: 'success'
        },
        
        // Initialisation
        init() {
            this.filteredPermissions = [...this.permissions];
            this.calculateMaxUsage();
            this.applyPagination();
        },
        
        // Calcul usage maximum pour les indicateurs
        calculateMaxUsage() {
            this.maxUsage = Math.max(...this.permissions.map(p => p.total_usage || 1), 1);
        },
        
        // Application des filtres
        applyFilters() {
            this.filteredPermissions = this.permissions.filter(permission => {
                // Filtre recherche
                if (this.filters.search) {
                    const search = this.filters.search.toLowerCase();
                    const matchName = permission.name.toLowerCase().includes(search);
                    const matchDescription = (permission.description || '').toLowerCase().includes(search);
                    if (!matchName && !matchDescription) return false;
                }
                
                // Filtre guard
                if (this.filters.guard_name && permission.guard_name !== this.filters.guard_name) {
                    return false;
                }
                
                // Filtre usage
                if (this.filters.usage) {
                    const rolesCount = permission.roles_count || 0;
                    const usersCount = permission.users_count || 0;
                    
                    switch (this.filters.usage) {
                        case 'unused':
                            if (rolesCount > 0 || usersCount > 0) return false;
                            break;
                        case 'roles_only':
                            if (rolesCount === 0 || usersCount > 0) return false;
                            break;
                        case 'users_only':
                            if (rolesCount > 0 || usersCount === 0) return false;
                            break;
                        case 'both':
                            if (rolesCount === 0 || usersCount === 0) return false;
                            break;
                    }
                }
                
                return true;
            });
            
            this.applySorting();
            this.currentPage = 1;
            this.applyPagination();
        },
        
        // Reset des filtres
        resetFilters() {
            this.filters = {
                search: '',
                guard_name: '',
                usage: ''
            };
            this.applyFilters();
        },
        
        // Application du tri
        applySorting() {
            this.filteredPermissions.sort((a, b) => {
                let aVal = a[this.sortField];
                let bVal = b[this.sortField];
                
                // Gestion des valeurs nulles
                if (aVal === null || aVal === undefined) aVal = '';
                if (bVal === null || bVal === undefined) bVal = '';
                
                // Tri numérique pour certains champs
                if (['total_usage', 'roles_count', 'users_count'].includes(this.sortField)) {
                    aVal = parseInt(aVal) || 0;
                    bVal = parseInt(bVal) || 0;
                }
                
                // Tri des dates
                if (this.sortField === 'created_at') {
                    aVal = new Date(aVal);
                    bVal = new Date(bVal);
                }
                
                if (aVal < bVal) return this.sortDirection === 'asc' ? -1 : 1;
                if (aVal > bVal) return this.sortDirection === 'asc' ? 1 : -1;
                return 0;
            });
            
            this.applyPagination();
        },
        
        // Inversion direction tri
        toggleSortDirection() {
            this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
            this.applySorting();
        },
        
        // Application pagination
        applyPagination() {
            this.totalPages = Math.ceil(this.filteredPermissions.length / this.perPage);
            const startIndex = (this.currentPage - 1) * this.perPage;
            const endIndex = startIndex + this.perPage;
            this.paginatedPermissions = this.filteredPermissions.slice(startIndex, endIndex);
        },
        
        // Navigation pagination
        goToPage(page) {
            if (page >= 1 && page <= this.totalPages) {
                this.currentPage = page;
                this.applyPagination();
            }
        },
        
        // Pages visibles pour pagination
        get visiblePages() {
            const pages = [];
            const start = Math.max(1, this.currentPage - 2);
            const end = Math.min(this.totalPages, this.currentPage + 2);
            
            for (let i = start; i <= end; i++) {
                pages.push(i);
            }
            
            return pages;
        },
        
        // Synchronisation des permissions
        async syncPermissions() {
            this.syncing = true;
            
            try {
                const response = await fetch('/admin/permissions/sync', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.showNotification(data.message, 'success');
                    // Recharger la page pour voir les changements
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    this.showNotification(data.message, 'error');
                }
            } catch (error) {
                this.showNotification('Erreur lors de la synchronisation', 'error');
                console.error('Sync error:', error);
            } finally {
                this.syncing = false;
            }
        },
        
        // Export des permissions
        exportPermissions() {
            // Créer CSV des permissions
            const csvContent = this.generateCSV();
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', `permissions_${new Date().toISOString().split('T')[0]}.csv`);
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            this.showNotification('Export terminé avec succès', 'success');
        },
        
        // Génération CSV
        generateCSV() {
            const headers = ['Nom', 'Guard', 'Description', 'Catégorie', 'Rôles', 'Utilisateurs', 'Date création'];
            const rows = this.filteredPermissions.map(permission => [
                permission.name,
                permission.guard_name,
                permission.description || '',
                permission.category || '',
                permission.roles_count || 0,
                permission.users_count || 0,
                this.formatDate(permission.created_at)
            ]);
            
            return [headers, ...rows].map(row => 
                row.map(field => `"${String(field).replace(/"/g, '""')}"`).join(',')
            ).join('\n');
        },
        
        // Formatage date
        formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('fr-FR');
        },
        
        // Affichage notifications
        showNotification(message, type = 'success') {
            this.notification = {
                show: true,
                message: message,
                type: type
            };
            
            // Auto-hide après 5 secondes
            setTimeout(() => {
                this.notification.show = false;
            }, 5000);
        }
    }
}
</script>
@endpush
@endsection