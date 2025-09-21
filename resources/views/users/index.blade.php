@extends('layouts.app')

@section('title', 'Gestion des Utilisateurs')
@section('meta_description', 'Gestion complète des utilisateurs et de leurs rôles pour la plateforme DYM')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Utilisateurs', 'url' => '#']
    ];
@endphp

@push('head-scripts')
<meta name="csrf-token" content="{{ csrf_token() }}">
<style>
    /* Directive pour éviter l'affichage flash */
    [x-cloak] { 
        display: none !important; 
    }

    .table-container {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 12px;
        box-shadow: 0 4px 25px -2px rgba(0, 0, 0, 0.1);
    }
    
    .dark .table-container {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }
    
    .filter-chip {
        transition: all 0.2s ease;
        transform: scale(1);
    }
    
    .filter-chip:hover {
        transform: scale(1.05);
    }
    
    .user-badge {
        transition: all 0.2s ease;
        transform: scale(1);
    }
    
    .user-badge:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }
    
    .table-row {
        transition: all 0.2s ease;
    }
    
    .table-row:hover {
        background-color: rgba(59, 130, 246, 0.05);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }
    
    .dark .table-row:hover {
        background-color: rgba(59, 130, 246, 0.1);
    }
    
    .animate-slide-in {
        animation: slideIn 0.3s ease-out;
    }
    
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .stat-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }

    .stat-card:nth-child(2) {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    }

    .stat-card:nth-child(3) {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }

    .stat-card:nth-child(4) {
        background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
    }

    .stat-card:nth-child(5) {
        background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
    }

    /* Styles pour les modaux */
    .modal-backdrop {
        background-color: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(4px);
    }

    .modal-content {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    }

    .dark .modal-content {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }

    .input-field {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        background-color: #ffffff;
        font-size: 0.875rem;
        transition: all 0.2s;
        outline: none;
    }

    .dark .input-field {
        background-color: #374151;
        border-color: #4b5563;
        color: #ffffff;
    }

    .input-field:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .input-field.error {
        border-color: #ef4444;
        box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
    }

    .btn-primary {
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        color: white;
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.2s;
        cursor: pointer;
    }

    .btn-primary:hover:not(:disabled) {
        transform: translateY(-1px);
        box-shadow: 0 8px 16px rgba(59, 130, 246, 0.3);
    }

    .btn-primary:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    /* Rôles multi-select */
    .roles-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 0.5rem;
        max-height: 200px;
        overflow-y: auto;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 1rem;
        background-color: #f9fafb;
    }

    .dark .roles-grid {
        background-color: #374151;
        border-color: #4b5563;
    }

    .role-item {
        display: flex;
        align-items: center;
        padding: 0.5rem;
        border-radius: 6px;
        transition: background-color 0.2s;
    }

    .role-item:hover {
        background-color: #e5e7eb;
    }

    .dark .role-item:hover {
        background-color: #4b5563;
    }

    .fade-in {
        animation: fadeIn 0.3s ease-in;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* Status badges */
    .status-verified { @apply bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300; }
    .status-unverified { @apply bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300; }
    .status-active { @apply bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300; }
    .status-inactive { @apply bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300; }
    .status-new { @apply bg-purple-100 text-purple-800 dark:bg-purple-900/20 dark:text-purple-300; }
    .status-normal { @apply bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300; }
</style>
@endpush

@section('content')
<div class="space-y-6" x-data="usersIndex()" x-init="init()">
    
    {{-- Header avec statistiques --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Titre principal --}}
        <div class="lg:col-span-1">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Gestion des Utilisateurs</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-400">
                <span x-text="filteredUsers.length"></span> utilisateurs affichés sur {{ $users->total() }} au total
            </p>
        </div>
        
        {{-- Statistiques rapides --}}
        <div class="lg:col-span-2 grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="stat-card rounded-lg p-4 text-white">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-2xl font-bold">{{ number_format($stats['total_users']) }}</p>
                        <p class="text-sm opacity-90">Total utilisateurs</p>
                    </div>
                    <div class="p-2 bg-white bg-opacity-20 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>
            
            <div class="stat-card rounded-lg p-4 text-white">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-2xl font-bold">{{ number_format($stats['verified_users']) }}</p>
                        <p class="text-sm opacity-90">Vérifiés</p>
                    </div>
                    <div class="p-2 bg-white bg-opacity-20 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="stat-card rounded-lg p-4 text-white">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-2xl font-bold">{{ number_format($stats['recent_users']) }}</p>
                        <p class="text-sm opacity-90">Récents (30j)</p>
                    </div>
                    <div class="p-2 bg-white bg-opacity-20 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 100 4m0-4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 100 4m0-4v2m0-6V4"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="stat-card rounded-lg p-4 text-white">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-2xl font-bold">{{ number_format($stats['active_users']) }}</p>
                        <p class="text-sm opacity-90">Actifs</p>
                    </div>
                    <div class="p-2 bg-white bg-opacity-20 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="stat-card rounded-lg p-4 text-white">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-xs font-bold">{{ $stats['most_active_role']['name'] ?? 'N/A' }}</p>
                        <p class="text-sm opacity-90">Rôle principal</p>
                        <p class="text-xs opacity-75">{{ $stats['most_active_role']['users_count'] ?? 0 }} users</p>
                    </div>
                    <div class="p-2 bg-white bg-opacity-20 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Actions principales --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
        <div class="flex items-center space-x-3">
            {{-- Bouton toggle filtres --}}
            <button @click="showFilters = !showFilters" 
                    class="flex items-center space-x-2 px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                </svg>
                <span>Filtres</span>
                <span x-show="activeFilters.length > 0" 
                      class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300"
                      x-text="activeFilters.length"></span>
            </button>
        </div>
        
        <div class="mt-4 lg:mt-0 flex items-center space-x-3">
            {{-- Actions groupées --}}
            <div x-show="selectedUsers.length > 0" 
                 x-transition
                 class="flex items-center space-x-2">
                <span class="text-sm text-gray-600 dark:text-gray-400" x-text="`${selectedUsers.length} sélectionné(s)`"></span>
                
                <button @click="bulkVerify()" 
                        class="flex items-center space-x-2 px-3 py-1 text-sm text-green-700 bg-green-100 hover:bg-green-200 dark:bg-green-900/20 dark:text-green-400 dark:hover:bg-green-900/40 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span>Vérifier</span>
                </button>
                
                <button @click="bulkExport()" 
                        class="flex items-center space-x-2 px-3 py-1 text-sm text-blue-700 bg-blue-100 hover:bg-blue-200 dark:bg-blue-900/20 dark:text-blue-400 dark:hover:bg-blue-900/40 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <span>Exporter</span>
                </button>
                
                <button @click="bulkDelete()" 
                        class="flex items-center space-x-2 px-3 py-1 text-sm text-red-700 bg-red-100 hover:bg-red-200 dark:bg-red-900/20 dark:text-red-400 dark:hover:bg-red-900/40 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
                    <span>Supprimer</span>
                </button>
            </div>
            
            {{-- Bouton créer utilisateur --}}
            <button @click="openCreateModal()" 
                    class="flex items-center space-x-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                <span>Nouvel Utilisateur</span>
            </button>
        </div>
    </div>

    {{-- Filtres et recherche --}}
    <div x-show="showFilters" 
         x-transition
         class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
            {{-- Recherche globale --}}
            <div class="lg:col-span-2">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Recherche
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                    <input type="text" 
                           x-model="filters.search"
                           @input.debounce.300ms="applyFilters()"
                           placeholder="Nom, email..."
                           class="block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            {{-- Filtre statut --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Statut
                </label>
                <select x-model="filters.status" 
                        @change="applyFilters()"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Tous</option>
                    <option value="verified">Vérifiés</option>
                    <option value="unverified">Non vérifiés</option>
                    <option value="active">Actifs</option>
                    <option value="inactive">Inactifs</option>
                    <option value="recent">Récents (30j)</option>
                </select>
            </div>

            {{-- Filtre rôle --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Rôle
                </label>
                <select x-model="filters.role" 
                        @change="applyFilters()"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Tous</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->name }}">{{ ucfirst($role->name) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Boutons action --}}
        <div class="flex justify-between items-center">
            <button @click="clearFilters()" 
                    class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                Réinitialiser les filtres
            </button>
            
            <div class="text-sm text-gray-500 dark:text-gray-400">
                <span x-text="filteredUsers.length"></span> utilisateur(s) trouvé(s)
            </div>
        </div>

        {{-- Filtres actifs --}}
        <div x-show="activeFilters.length > 0" 
             x-transition
             class="flex flex-wrap gap-2 mt-4">
            <template x-for="filter in activeFilters" :key="filter.key">
                <span class="filter-chip inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300">
                    <span x-text="filter.label"></span>
                    <button @click="removeFilter(filter.key)" class="ml-2 text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-200">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                        </svg>
                    </button>
                </span>
            </template>
        </div>
    </div>

    {{-- Table des utilisateurs --}}
    <div class="table-container overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-6 py-3 text-left">
                            <label class="flex items-center">
                                <input type="checkbox" 
                                       :checked="selectedUsers.length === filteredUsers.length && filteredUsers.length > 0"
                                       @change="toggleSelectAll()"
                                       class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            </label>
                        </th>
                        <th @click="sortBy('name')" 
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center space-x-1">
                                <span>Utilisateur</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </div>
                        </th>
                        <th @click="sortBy('email')" 
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center space-x-1">
                                <span>Email</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </div>
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Statut
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Rôles
                        </th>
                        <th @click="sortBy('created_at')" 
                            class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center justify-center space-x-1">
                                <span>Inscription</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </div>
                        </th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>
                
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    <template x-for="user in paginatedUsers" :key="user.id">
                        <tr class="table-row fade-in">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <label class="flex items-center">
                                    <input type="checkbox" 
                                           :value="user.id"
                                           x-model="selectedUsers"
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                </label>
                            </td>
                            
                            {{-- Nom et avatar --}}
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 rounded-full mr-3 flex items-center justify-center text-white font-semibold text-sm"
                                         :style="`background: ${getUserColor(user.name)}`">
                                        <span x-text="getUserInitials(user.name)"></span>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-gray-900 dark:text-white" x-text="user.name"></div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">
                                            ID: <span x-text="user.id"></span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- Email --}}
                            <td class="px-6 py-4">
                                <div class="flex items-center space-x-2">
                                    <div class="text-sm text-gray-900 dark:text-white" x-text="user.email"></div>
                                    <span x-show="user.is_verified" 
                                          class="inline-flex items-center px-1.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300"
                                          title="Email vérifié">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                        </svg>
                                    </span>
                                    <span x-show="!user.is_verified" 
                                          class="inline-flex items-center px-1.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300"
                                          title="Email non vérifié">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                        </svg>
                                    </span>
                                </div>
                            </td>

                            {{-- Statut --}}
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                      :class="getStatusClass(user.status)"
                                      x-text="getStatusLabel(user.status)"></span>
                            </td>

                            {{-- Rôles --}}
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <div class="user-badge">
                                    <div class="text-lg font-bold text-blue-600 dark:text-blue-400" x-text="user.roles_count || 0"></div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">rôle(s)</div>
                                    <div x-show="user.roles_names && user.roles_names.length > 0" class="text-xs text-gray-400 mt-1">
                                        <span x-text="user.roles_names.slice(0, 2).join(', ')"></span>
                                        <span x-show="user.roles_names.length > 2" x-text="`+${user.roles_names.length - 2}`"></span>
                                    </div>
                                </div>
                            </td>

                            {{-- Date inscription --}}
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <div class="text-sm text-gray-900 dark:text-white" x-text="formatDate(user.created_at)"></div>
                                <div class="text-xs text-gray-500 dark:text-gray-400" x-text="getTimeAgo(user.created_at)"></div>
                            </td>

                            {{-- Actions --}}
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex items-center justify-end space-x-2">
                                    {{-- <button @click="viewUser(user.id)" 
                                       class="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-200"
                                       title="Voir détails">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </button> --}}
                                     
                                    <button @click="openEditModal(user.id)"
                                        class="text-yellow-600 hover:text-yellow-900 dark:text-yellow-400 dark:hover:text-yellow-200"
                                        title="Modifier">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </button>

                                    <button @click="toggleVerification(user)"
                                            :class="user.is_verified ? 'text-yellow-600 hover:text-yellow-900 dark:text-yellow-400 dark:hover:text-yellow-200' : 'text-green-600 hover:text-green-900 dark:text-green-400 dark:hover:text-green-200'"
                                            :title="user.is_verified ? 'Annuler vérification' : 'Vérifier email'">
                                        <svg x-show="!user.is_verified" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        <svg x-show="user.is_verified" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728L5.636 5.636m12.728 12.728L18.364 5.636M5.636 18.364l12.728-12.728"></path>
                                        </svg>
                                    </button>

                                    <button @click="openDeleteModal(user)"
                                            class="text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-200"
                                            title="Supprimer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        
        {{-- Message table vide --}}
        <div x-show="filteredUsers.length === 0" 
             class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Aucun utilisateur trouvé</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                <span x-show="!hasActiveFilters()">Commencez par créer un nouvel utilisateur.</span>
                <span x-show="hasActiveFilters()">Essayez de modifier vos filtres de recherche.</span>
            </p>
            <div class="mt-6" x-show="!hasActiveFilters()">
                <button @click="openCreateModal()" 
                        class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    Nouvel Utilisateur
                </button>
            </div>
        </div>
    </div>

    {{-- Pagination --}}
    <div x-show="filteredUsers.length > perPage" 
         x-transition
         class="flex items-center justify-between px-4 py-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 sm:px-6 rounded-xl">
        
        {{-- Mobile pagination --}}
        <div class="flex-1 flex justify-between sm:hidden">
            <button @click="previousPage()" 
                    :disabled="currentPage === 1"
                    class="relative inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-sm font-medium rounded-md text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
                Précédent
            </button>
            <div class="flex items-center px-4 py-2">
                <span class="text-sm text-gray-700 dark:text-gray-300">
                    Page <span class="font-medium" x-text="currentPage"></span> sur <span class="font-medium" x-text="totalPages"></span>
                </span>
            </div>
            <button @click="nextPage()" 
                    :disabled="currentPage === totalPages"
                    class="relative inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-sm font-medium rounded-md text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                Suivant
                <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                </svg>
            </button>
        </div>
        
        {{-- Desktop pagination --}}
        <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
            <div>
                <p class="text-sm text-gray-700 dark:text-gray-300">
                    Affichage de 
                    <span class="font-medium" x-text="((currentPage - 1) * perPage) + 1"></span>
                    à 
                    <span class="font-medium" x-text="Math.min(currentPage * perPage, filteredUsers.length)"></span>
                    sur 
                    <span class="font-medium" x-text="filteredUsers.length"></span>
                    résultats
                </p>
            </div>
            
            <div class="flex items-center space-x-2">
                {{-- Page size selector --}}
                <div class="flex items-center space-x-2">
                    <label class="text-sm text-gray-700 dark:text-gray-300">Afficher:</label>
                    <select x-model="perPage" 
                            @change="updatePagination()"
                            class="text-sm border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-2 py-1 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                </div>
                
                {{-- Navigation --}}
                <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
                    {{-- Previous button --}}
                    <button @click="previousPage()" 
                            :disabled="currentPage === 1"
                            class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm font-medium text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                        <span class="sr-only">Précédent</span>
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                        </svg>
                    </button>
                    
                    {{-- Page numbers --}}
                    <template x-for="page in visiblePages" :key="page">
                        <button @click="goToPage(page)" 
                                :class="page === currentPage ? 
                                    'bg-blue-50 border-blue-500 text-blue-600 dark:bg-blue-900/20 dark:border-blue-400 dark:text-blue-300 relative inline-flex items-center px-4 py-2 border text-sm font-medium' : 
                                    'bg-white border-gray-300 text-gray-500 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-600 dark:text-gray-400 dark:hover:bg-gray-700 relative inline-flex items-center px-4 py-2 border text-sm font-medium transition-colors'"
                                x-text="page">
                        </button>
                    </template>
                    
                    {{-- Next button --}}
                    <button @click="nextPage()" 
                            :disabled="currentPage === totalPages"
                            class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm font-medium text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                        <span class="sr-only">Suivant</span>
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"></path>
                        </svg>
                    </button>
                </nav>
            </div>
        </div>
    </div>

    {{-- MODAL DE CREATION --}}
    <div x-cloak
        x-show="showCreateModal" 
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 overflow-y-auto modal-backdrop"
        @click.self="closeCreateModal()"
        style="display: none;">
        
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
            </div>
            
            {{-- Modal Panel --}}
            <div x-show="showCreateModal"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="inline-block align-bottom modal-content rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                
                {{-- Header --}}
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                            Créer un nouvel utilisateur
                        </h3>
                        <button @click="closeCreateModal()" 
                                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Body --}}
                <form @submit.prevent="submitCreateForm()" class="px-6 py-4">
    
                    {{-- Rôles (EN PREMIER) --}}
                    {{-- <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Rôles <span class="text-red-500">*</span>
                        </label>
                        <div class="roles-grid">
                            <template x-for="role in roles" :key="role.id">
                                <label class="role-item cursor-pointer">
                                    <input type="checkbox" 
                                        :value="role.id"
                                        x-model="createForm.roles"
                                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 mr-2">
                                    <div class="flex-1">
                                        <div class="text-sm font-medium text-gray-900 dark:text-white" x-text="role.name"></div>
                                    </div>
                                </label>
                            </template>
                        </div>
                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                            <span x-text="createForm.roles.length"></span> rôle(s) sélectionné(s)
                        </div>
                    </div> --}}

                    <div class="mb-6">
                        <label for="create_role" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Rôle <span class="text-red-500">*</span>
                        </label>
                        <select id="create_role"
                                x-model="createForm.role_id"
                                class="input-field"
                                :class="{ 'error': createFormErrors.role_id }"
                                required>
                            <option value="">Sélectionner un rôle</option>
                            <template x-for="role in roles" :key="role.id">
                                <option :value="role.id" x-text="role.name"></option>
                            </template>
                        </select>
                        <div x-show="createFormErrors.role_id" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="createFormErrors.role_id"></div>
                    </div>

                    {{-- Nom (une ligne complète) --}}
                    <div class="mb-4">
                        <label for="create_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Nom complet <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                            id="create_name"
                            x-model="createForm.name"
                            class="input-field" 
                            :class="{ 'error': createFormErrors.name }"
                            placeholder="Ex: Jean Dupont"
                            required>
                        <div x-show="createFormErrors.name" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="createFormErrors.name"></div>
                    </div>

                    {{-- Email (une ligne complète) --}}
                    <div class="mb-4">
                        <label for="create_email" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Adresse email <span class="text-red-500">*</span>
                        </label>
                        <input type="email" 
                            id="create_email"
                            x-model="createForm.email"
                            class="input-field" 
                            :class="{ 'error': createFormErrors.email }"
                            placeholder="Ex: jean@example.com"
                            required>
                        <div x-show="createFormErrors.email" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="createFormErrors.email"></div>
                    </div>

                    {{-- Mot de passe (une ligne complète) --}}
                    <div class="mb-4">
                        <label for="create_password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Mot de passe <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input :type="createForm.showPassword ? 'text' : 'password'" 
                                id="create_password"
                                x-model="createForm.password"
                                class="input-field pr-10" 
                                :class="{ 'error': createFormErrors.password }"
                                placeholder="Minimum 8 caractères"
                                required>
                            <button type="button" 
                                    @click="createForm.showPassword = !createForm.showPassword"
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                                <svg x-show="!createForm.showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                                <svg x-show="createForm.showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L6.464 6.464m3.414 3.414L13.5 13.5m2.475-2.475l3.515-3.515m-3.515 3.515l-2.475 2.475"></path>
                                </svg>
                            </button>
                        </div>
                        <div x-show="createFormErrors.password" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="createFormErrors.password"></div>
                    </div>

                    {{-- Confirmer mot de passe (une ligne complète) --}}
                    <div class="mb-4">
                        <label for="create_password_confirmation" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Confirmer le mot de passe <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input :type="createForm.showPasswordConfirm ? 'text' : 'password'" 
                                id="create_password_confirmation"
                                x-model="createForm.password_confirmation"
                                class="input-field pr-10" 
                                placeholder="Répétez le mot de passe"
                                required>
                            <button type="button" 
                                    @click="createForm.showPasswordConfirm = !createForm.showPasswordConfirm"
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                                <svg x-show="!createForm.showPasswordConfirm" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                                <svg x-show="createForm.showPasswordConfirm" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L6.464 6.464m3.414 3.414L13.5 13.5m2.475-2.475l3.515-3.515m-3.515 3.515l-2.475 2.475"></path>
                                </svg>
                            </button>
                        </div>
                    </div>

                    {{-- Options --}}
                    <div class="mb-4 space-y-3">
                        <label class="flex items-center">
                            <input type="checkbox" 
                                x-model="createForm.verify_email"
                                class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Vérifier l'email automatiquement</span>
                        </label>
                        
                        <label class="flex items-center">
                            <input type="checkbox" 
                                x-model="createForm.send_notification"
                                class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Envoyer une notification de bienvenue</span>
                        </label>
                    </div>

                    {{-- Actions --}}
                    <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <button type="button" 
                                @click="closeCreateModal()" 
                                class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                            Annuler
                        </button>
                        <button type="submit" 
                                class="btn-primary"
                                :disabled="isSubmittingCreate">
                            <span x-show="!isSubmittingCreate">
                                <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                </svg>
                                Créer l'utilisateur
                            </span>
                            <span x-show="isSubmittingCreate">
                                <svg class="w-4 h-4 mr-2 inline animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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

    {{-- MODAL DE MODIFICATION --}}
    <div x-cloak
         x-show="showEditModal" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto modal-backdrop"
         @click.self="closeEditModal()"
         style="display: none;">
        
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
            </div>
            
            {{-- Modal Panel --}}
            <div x-show="showEditModal"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="inline-block align-bottom modal-content rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                
                {{-- Header --}}
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                            Modifier
                        </h3>
                        <button @click="closeEditModal()" 
                                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Body --}}
                <form @submit.prevent="submitEditForm()" class="px-6 py-4">
    
                    {{-- Rôles (EN PREMIER) --}}
                   <div class="mb-6">
                        <label for="edit_role" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Rôle
                        </label>
                        <select id="edit_role"
                                x-model="editForm.role_id"
                                class="input-field"
                                :class="{ 'error': editFormErrors.role_id }">
                            <option value="">Aucun rôle</option>
                            <template x-for="role in roles" :key="role.id">
                                <option :value="role.id" x-text="role.name"></option>
                            </template>
                        </select>
                        <div x-show="editFormErrors.role_id" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="editFormErrors.role_id"></div>
                    </div>

                    {{-- Nom (une ligne complète) --}}
                    <div class="mb-4">
                        <label for="edit_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Nom complet <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                            id="edit_name"
                            x-model="editForm.name"
                            class="input-field" 
                            :class="{ 'error': editFormErrors.name }"
                            placeholder="Ex: Jean Dupont"
                            required>
                        <div x-show="editFormErrors.name" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="editFormErrors.name"></div>
                    </div>

                    {{-- Email (une ligne complète) --}}
                    <div class="mb-4">
                        <label for="edit_email" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Adresse email <span class="text-red-500">*</span>
                        </label>
                        <input type="email" 
                            id="edit_email"
                            x-model="editForm.email"
                            class="input-field" 
                            :class="{ 'error': editFormErrors.email }"
                            placeholder="Ex: jean@example.com"
                            required>
                        <div x-show="editFormErrors.email" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="editFormErrors.email"></div>
                    </div>

                    {{-- Nouveau mot de passe (une ligne complète) --}}
                    <div class="mb-4">
                        <label for="edit_password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Nouveau mot de passe <span class="text-gray-400">(optionnel)</span>
                        </label>
                        <div class="relative">
                            <input :type="editForm.showPassword ? 'text' : 'password'" 
                                id="edit_password"
                                x-model="editForm.password"
                                class="input-field pr-10" 
                                :class="{ 'error': editFormErrors.password }"
                                placeholder="Laisser vide pour ne pas changer">
                            <button type="button" 
                                    @click="editForm.showPassword = !editForm.showPassword"
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                                <svg x-show="!editForm.showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                                <svg x-show="editForm.showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L6.464 6.464m3.414 3.414L13.5 13.5m2.475-2.475l3.515-3.515m-3.515 3.515l-2.475 2.475"></path>
                                </svg>
                            </button>
                        </div>
                        <div x-show="editFormErrors.password" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="editFormErrors.password"></div>
                    </div>

                    {{-- Confirmer mot de passe (une ligne complète) --}}
                    <div class="mb-4">
                        <label for="edit_password_confirmation" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Confirmer le mot de passe
                        </label>
                        <div class="relative">
                            <input :type="editForm.showPasswordConfirm ? 'text' : 'password'" 
                                id="edit_password_confirmation"
                                x-model="editForm.password_confirmation"
                                class="input-field pr-10" 
                                placeholder="Confirmation">
                            <button type="button" 
                                    @click="editForm.showPasswordConfirm = !editForm.showPasswordConfirm"
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                                <svg x-show="!editForm.showPasswordConfirm" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                                <svg x-show="editForm.showPasswordConfirm" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L6.464 6.464m3.414 3.414L13.5 13.5m2.475-2.475l3.515-3.515m-3.515 3.515l-2.475 2.475"></path>
                                </svg>
                            </button>
                        </div>
                    </div>

                    {{-- Options --}}
                    <div class="mb-4">
                        <label class="flex items-center">
                            <input type="checkbox" 
                                x-model="editForm.verify_email"
                                class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Email vérifié</span>
                        </label>
                    </div>

                    {{-- Actions --}}
                    <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <button type="button" 
                                @click="closeEditModal()" 
                                class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                            Annuler
                        </button>
                        <button type="submit" 
                                class="btn-primary"
                                :disabled="isSubmittingEdit">
                            <span x-show="!isSubmittingEdit">
                                <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                                Modifier l'utilisateur
                            </span>
                            <span x-show="isSubmittingEdit">
                                <svg class="w-4 h-4 mr-2 inline animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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

    {{-- MODAL DE SUPPRESSION --}}
    <div x-cloak
         x-show="showDeleteModal" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto modal-backdrop"
         @click.self="closeDeleteModal()"
         style="display: none;">
        
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
            </div>
            
            {{-- Modal Panel --}}
            <div x-show="showDeleteModal"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="inline-block align-bottom modal-content rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full">
                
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
                        {{-- Informations de l'utilisateur à supprimer --}}
                        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 border-l-4 border-red-500">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center text-white font-semibold text-sm flex-shrink-0"
                                     :style="`background: ${getUserColor(deleteTarget?.name)}`">
                                    <span x-text="getUserInitials(deleteTarget?.name)"></span>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900 dark:text-white" x-text="deleteTarget?.name || 'N/A'"></p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400" x-text="deleteTarget?.email || 'N/A'"></p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        <span x-text="deleteTarget?.roles_count || 0"></span> rôle(s) • 
                                        Inscrit le <span x-text="formatDate(deleteTarget?.created_at)"></span>
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Message de confirmation --}}
                        <p class="text-gray-700 dark:text-gray-300">
                            Êtes-vous sûr de vouloir supprimer définitivement cet utilisateur ?
                        </p>

                        {{-- Avertissement utilisateur actuel --}}
                        <div x-show="deleteTarget?.id === currentUserId" class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg p-3">
                            <div class="flex">
                                <svg class="w-5 h-5 text-red-400 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                                </svg>
                                <div>
                                    <p class="text-sm font-medium text-red-800 dark:text-red-200">
                                        Attention ! Vous ne pouvez pas supprimer votre propre compte.
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Avertissement super-admin --}}
                        <div x-show="deleteTarget?.roles_names?.includes('super-admin')" class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-3">
                            <div class="flex">
                                <svg class="w-5 h-5 text-yellow-400 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                </svg>
                                <div>
                                    <p class="text-sm font-medium text-yellow-800 dark:text-yellow-200">
                                        Utilisateur super-administrateur !
                                    </p>
                                    <p class="text-sm text-yellow-700 dark:text-yellow-300 mt-1">
                                        Cet utilisateur dispose de tous les privilèges sur l'application.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="px-6 py-4 bg-gray-50 dark:bg-gray-800 flex justify-end space-x-3">
                    <button type="button" 
                            @click="closeDeleteModal()" 
                            class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-600 transition-colors">
                        Annuler
                    </button>
                    <button type="button" 
                            @click="confirmDelete()"
                            :disabled="isDeleting || deleteTarget?.id === currentUserId"
                            class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                        <span x-show="!isDeleting" class="flex items-center">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                            Supprimer
                        </span>
                        <span x-show="isDeleting" class="flex items-center">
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

@push('scripts')
<script>
function usersIndex() {
    return {
        // État des données
        users: @json($users->items()),
        roles: @json($roles),
        stats: @json($stats),
        currentUserId: {{ auth()->id() }},
        
        // État des filtres
        showFilters: false,
        filters: {
            search: '',
            status: '',
            role: ''
        },
        
        // État de la pagination
        currentPage: 1,
        perPage: 15,
        
        // État du tri
        sortField: 'created_at',
        sortDirection: 'desc',
        
        // Données traitées
        filteredUsers: [],
        paginatedUsers: [],
        totalPages: 1,
        visiblePages: [],
        
        // Sélection multiple
        selectedUsers: [],
        
        // État des modaux
        showCreateModal: false,
        showEditModal: false,
        showDeleteModal: false,
        
        // Formulaires
        createForm: {
            name: '',
            email: '',
            password: '',
            password_confirmation: '',
            role_id: '', // Remplacer roles: [] par role_id: ''
            verify_email: false,
            send_notification: false,
            showPassword: false,
            showPasswordConfirm: false
        },
        editForm: {
            id: null,
            name: '',
            email: '',
            password: '',
            password_confirmation: '',
            role_id: '', // Remplacer roles: [] par role_id: ''
            verify_email: false,
            showPassword: false,
            showPasswordConfirm: false
        },
        
        // État des erreurs
        createFormErrors: {},
        editFormErrors: {},
        
        // État de soumission
        isSubmittingCreate: false,
        isSubmittingEdit: false,
        isDeleting: false,
        
        // Utilisateur à supprimer
        deleteTarget: null,
        
        // Initialisation
        init() {
            this.applyFilters();
            this.setupEventListeners();
        },
        
        setupEventListeners() {
            // Écouter les changements de hash pour les modaux
            window.addEventListener('hashchange', () => {
                this.handleHashChange();
            });
            
            // Écouter les événements clavier
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    this.closeAllModals();
                }
            });
        },
        
        handleHashChange() {
            const hash = window.location.hash;
            if (hash === '#create') {
                this.openCreateModal();
            } else if (hash.startsWith('#edit/')) {
                const userId = hash.replace('#edit/', '');
                this.openEditModal(userId);
            } else if (hash === '') {
                this.closeAllModals();
            }
        },
        
        // Gestion des filtres
        applyFilters() {
            let filtered = [...this.users];
            
            // Filtre par recherche
            if (this.filters.search) {
                const search = this.filters.search.toLowerCase();
                filtered = filtered.filter(user => 
                    user.name.toLowerCase().includes(search) ||
                    user.email.toLowerCase().includes(search)
                );
            }
            
            // Filtre par statut
            if (this.filters.status) {
                filtered = filtered.filter(user => {
                    switch (this.filters.status) {
                        case 'verified':
                            return user.is_verified;
                        case 'unverified':
                            return !user.is_verified;
                        case 'active':
                            return user.status === 'active';
                        case 'inactive':
                            return user.status === 'inactive';
                        case 'recent':
                            const thirtyDaysAgo = new Date();
                            thirtyDaysAgo.setDate(thirtyDaysAgo.getDate() - 30);
                            return new Date(user.created_at) >= thirtyDaysAgo;
                        default:
                            return true;
                    }
                });
            }
            
            // Filtre par rôle
            if (this.filters.role) {
                filtered = filtered.filter(user => 
                    user.roles_names && user.roles_names.includes(this.filters.role)
                );
            }
            
            this.filteredUsers = filtered;
            this.updatePagination();
        },
        
        clearFilters() {
            this.filters = {
                search: '',
                status: '',
                role: ''
            };
            this.applyFilters();
        },
        
        removeFilter(filterKey) {
            this.filters[filterKey] = '';
            this.applyFilters();
        },
        
        get activeFilters() {
            const filters = [];
            if (this.filters.search) {
                filters.push({ key: 'search', label: `Recherche: "${this.filters.search}"` });
            }
            if (this.filters.status) {
                const statusLabels = {
                    verified: 'Vérifiés',
                    unverified: 'Non vérifiés',
                    active: 'Actifs',
                    inactive: 'Inactifs',
                    recent: 'Récents (30j)'
                };
                filters.push({ key: 'status', label: `Statut: ${statusLabels[this.filters.status]}` });
            }
            if (this.filters.role) {
                filters.push({ key: 'role', label: `Rôle: ${this.filters.role}` });
            }
            return filters;
        },
        
        hasActiveFilters() {
            return this.activeFilters.length > 0;
        },
        
        // Gestion du tri
        sortBy(field) {
            if (this.sortField === field) {
                this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
            } else {
                this.sortField = field;
                this.sortDirection = 'asc';
            }
            
            this.filteredUsers.sort((a, b) => {
                let aVal = a[field];
                let bVal = b[field];
                
                // Traitement spécial pour les dates
                if (field === 'created_at' || field === 'updated_at') {
                    aVal = new Date(aVal);
                    bVal = new Date(bVal);
                }
                
                if (aVal < bVal) return this.sortDirection === 'asc' ? -1 : 1;
                if (aVal > bVal) return this.sortDirection === 'asc' ? 1 : -1;
                return 0;
            });
            
            this.updatePagination();
        },
        
        // Gestion de la pagination
        updatePagination() {
            this.totalPages = Math.ceil(this.filteredUsers.length / this.perPage);
            if (this.currentPage > this.totalPages) {
                this.currentPage = Math.max(1, this.totalPages);
            }
            
            const startIndex = (this.currentPage - 1) * this.perPage;
            const endIndex = startIndex + this.perPage;
            this.paginatedUsers = this.filteredUsers.slice(startIndex, endIndex);
            
            this.updateVisiblePages();
        },
        
        updateVisiblePages() {
            const pages = [];
            const maxVisible = 5;
            let start = Math.max(1, this.currentPage - Math.floor(maxVisible / 2));
            let end = Math.min(this.totalPages, start + maxVisible - 1);
            
            if (end - start + 1 < maxVisible) {
                start = Math.max(1, end - maxVisible + 1);
            }
            
            for (let i = start; i <= end; i++) {
                pages.push(i);
            }
            
            this.visiblePages = pages;
        },
        
        goToPage(page) {
            if (page >= 1 && page <= this.totalPages) {
                this.currentPage = page;
                this.updatePagination();
            }
        },
        
        previousPage() {
            this.goToPage(this.currentPage - 1);
        },
        
        nextPage() {
            this.goToPage(this.currentPage + 1);
        },
        
        // Gestion de la sélection multiple
        toggleSelectAll() {
            if (this.selectedUsers.length === this.filteredUsers.length) {
                this.selectedUsers = [];
            } else {
                this.selectedUsers = this.filteredUsers.map(user => user.id);
            }
        },
        
        // Gestion des modaux
        openCreateModal() {
            this.resetCreateForm();
            this.showCreateModal = true;
            window.location.hash = '#create';
            this.$nextTick(() => {
                document.getElementById('create_name')?.focus();
            });
        },
        
        closeCreateModal() {
            this.showCreateModal = false;
            this.resetCreateForm();
            if (window.location.hash === '#create') {
                window.location.hash = '';
            }
        },
        
        openEditModal(userId) {
            const user = this.users.find(u => u.id == userId);
            if (!user) {
                this.showToast('Utilisateur non trouvé', 'error');
                return;
            }
            
            this.editForm = {
                id: user.id,
                name: user.name,
                email: user.email,
                password: '',
                password_confirmation: '',
                role_id: user.roles_names && user.roles_names.length > 0 ? 
                (() => {
                    const role = this.roles.find(r => r.name === user.roles_names[0]);
                    return role ? role.id : '';
                })() : '',  // MODIFIER CETTE LIGNE
                verify_email: user.is_verified,
                showPassword: false,               // AJOUTER CETTE LIGNE
                showPasswordConfirm: false         // AJOUTER CETTE LIGNE
            };
            
            this.showEditModal = true;
            window.location.hash = `#edit/${userId}`;
            this.$nextTick(() => {
                document.getElementById('edit_name')?.focus();
            });
        },
        
        closeEditModal() {
            this.showEditModal = false;
            this.resetEditForm();
            if (window.location.hash.startsWith('#edit/')) {
                window.location.hash = '';
            }
        },
        
        openDeleteModal(user) {
            this.deleteTarget = user;
            this.showDeleteModal = true;
        },
        
        closeDeleteModal() {
            this.showDeleteModal = false;
            this.deleteTarget = null;
        },
        
        closeAllModals() {
            this.closeCreateModal();
            this.closeEditModal();
            this.closeDeleteModal();
        },
        
        // Réinitialisation des formulaires
        resetCreateForm() {
            this.createForm = {
                name: '',
                email: '',
                password: '',
                password_confirmation: '',
                role_id: '', // Remplacer roles: [] par role_id: ''
                verify_email: false,
                send_notification: false,
                showPassword: false,
                showPasswordConfirm: false     // AJOUTER CETTE LIGNE
            };
            this.createFormErrors = {};
        },
        
        resetEditForm() {
            this.editForm = {
                id: null,
                name: '',
                email: '',
                password: '',
                password_confirmation: '',
                role_id: '', // Remplacer roles: [] par role_id: ''
                verify_email: false,
                showPassword: false,
                showPasswordConfirm: false    // AJOUTER CETTE LIGNE
            };
            this.editFormErrors = {};
        },
        
        // Soumission des formulaires
        async submitCreateForm() {
            if (this.isSubmittingCreate) return;
            
            this.isSubmittingCreate = true;
            this.createFormErrors = {};
            
            try {
                const response = await fetch('/users', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(this.createForm)
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.users.push(data.user);
                    this.stats = data.stats;
                    this.applyFilters();
                    this.closeCreateModal();
                    this.showToast('Utilisateur créé avec succès !', 'success');
                } else {
                    if (data.errors) {
                        this.createFormErrors = data.errors;
                    }
                    this.showToast(data.message || 'Erreur lors de la création', 'error');
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('Erreur de connexion', 'error');
            } finally {
                this.isSubmittingCreate = false;
            }
        },
        
        async submitEditForm() {
            if (this.isSubmittingEdit) return;
            
            this.isSubmittingEdit = true;
            this.editFormErrors = {};
            
            try {
                const response = await fetch(`/users/${this.editForm.id}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(this.editForm)
                });
                
                const data = await response.json();
                
                if (data.success) {
                    const index = this.users.findIndex(u => u.id === this.editForm.id);
                    if (index !== -1) {
                        this.users.splice(index, 1, data.user);
                    }
                    this.stats = data.stats;
                    this.applyFilters();
                    this.closeEditModal();
                    this.showToast('Utilisateur modifié avec succès !', 'success');
                } else {
                    if (data.errors) {
                        this.editFormErrors = data.errors;
                    }
                    this.showToast(data.message || 'Erreur lors de la modification', 'error');
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('Erreur de connexion', 'error');
            } finally {
                this.isSubmittingEdit = false;
            }
        },
        
        // Suppression
        async confirmDelete() {
            if (this.isDeleting || !this.deleteTarget) return;
            
            this.isDeleting = true;
            
            try {
                const response = await fetch(`/users/${this.deleteTarget.id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    }
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.users = this.users.filter(u => u.id !== this.deleteTarget.id);
                    this.selectedUsers = this.selectedUsers.filter(id => id !== this.deleteTarget.id);
                    this.stats = data.stats;
                    this.applyFilters();
                    this.closeDeleteModal();
                    this.showToast('Utilisateur supprimé avec succès !', 'success');
                } else {
                    this.showToast(data.message || 'Erreur lors de la suppression', 'error');
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('Erreur de connexion', 'error');
            } finally {
                this.isDeleting = false;
            }
        },
        
        // Actions individuelles
        async toggleVerification(user) {
            try {
                const action = user.is_verified ? 'unverify' : 'verify';
                const response = await fetch('/users/bulk-action', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        action: action,
                        users: [user.id]
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    const index = this.users.findIndex(u => u.id === user.id);
                    if (index !== -1) {
                        this.users[index].is_verified = !user.is_verified;
                        this.users[index].email_verified_at = user.is_verified ? null : new Date().toISOString();
                    }
                    this.applyFilters();
                    this.showToast(action === 'verify' ? 'Email vérifié' : 'Vérification annulée', 'success');
                } else {
                    this.showToast(data.message || 'Erreur', 'error');
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('Erreur de connexion', 'error');
            }
        },
        
        viewUser(userId) {
            window.location.href = `/users/${userId}`;
        },
        
        // Actions en lot
        async bulkVerify() {
            if (this.selectedUsers.length === 0) {
                this.showToast('Veuillez sélectionner au moins un utilisateur', 'warning');
                return;
            }
            
            try {
                const response = await fetch('/users/bulk-action', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'verify',
                        users: this.selectedUsers
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // Mettre à jour les utilisateurs sélectionnés
                    this.selectedUsers.forEach(userId => {
                        const index = this.users.findIndex(u => u.id === userId);
                        if (index !== -1) {
                            this.users[index].is_verified = true;
                            this.users[index].email_verified_at = new Date().toISOString();
                        }
                    });
                    
                    this.selectedUsers = [];
                    this.stats = data.stats;
                    this.applyFilters();
                    this.showToast(data.message, 'success');
                } else {
                    this.showToast(data.message || 'Erreur lors de la vérification', 'error');
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('Erreur de connexion', 'error');
            }
        },
        
        async bulkDelete() {
            if (this.selectedUsers.length === 0) {
                this.showToast('Veuillez sélectionner au moins un utilisateur', 'warning');
                return;
            }
            
            if (!confirm(`Êtes-vous sûr de vouloir supprimer ${this.selectedUsers.length} utilisateur(s) ?`)) {
                return;
            }
            
            try {
                const response = await fetch('/users/bulk-action', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'delete',
                        users: this.selectedUsers
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.users = this.users.filter(u => !this.selectedUsers.includes(u.id));
                    this.selectedUsers = [];
                    this.stats = data.stats;
                    this.applyFilters();
                    this.showToast(data.message, 'success');
                } else {
                    this.showToast(data.message || 'Erreur lors de la suppression', 'error');
                    if (data.errors && data.errors.length > 0) {
                        console.log('Erreurs:', data.errors);
                    }
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('Erreur de connexion', 'error');
            }
        },
        
        async bulkExport() {
            if (this.selectedUsers.length === 0) {
                this.showToast('Veuillez sélectionner au moins un utilisateur', 'warning');
                return;
            }
            
            this.showToast('Fonctionnalité d\'export en cours de développement', 'info');
        },
        
        // Méthodes utilitaires
        getUserColor(userName) {
            const colors = [
                'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
                'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)',
                'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)',
                'linear-gradient(135deg, #fa709a 0%, #fee140 100%)',
                'linear-gradient(135deg, #a8edea 0%, #fed6e3 100%)',
                'linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%)',
                'linear-gradient(135deg, #a18cd1 0%, #fbc2eb 100%)'
            ];
            
            let hash = 0;
            for (let i = 0; i < userName.length; i++) {
                hash = userName.charCodeAt(i) + ((hash << 5) - hash);
            }
            
            return colors[Math.abs(hash) % colors.length];
        },
        
        getUserInitials(userName) {
            return userName.split(' ')
                .map(word => word.charAt(0).toUpperCase())
                .join('')
                .substring(0, 2);
        },
        
        formatDate(dateString) {
            return new Date(dateString).toLocaleDateString('fr-FR', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric'
            });
        },
        
        getTimeAgo(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const diffInDays = Math.floor((now - date) / (1000 * 60 * 60 * 24));
            
            if (diffInDays === 0) return 'Aujourd\'hui';
            if (diffInDays === 1) return 'Hier';
            if (diffInDays < 7) return `Il y a ${diffInDays} jours`;
            if (diffInDays < 30) return `Il y a ${Math.floor(diffInDays / 7)} semaine(s)`;
            if (diffInDays < 365) return `Il y a ${Math.floor(diffInDays / 30)} mois`;
            return `Il y a ${Math.floor(diffInDays / 365)} an(s)`;
        },
        
        getStatusClass(status) {
            const classes = {
                'verified': 'status-verified',
                'unverified': 'status-unverified',
                'active': 'status-active',
                'inactive': 'status-inactive',
                'new': 'status-new',
                'normal': 'status-normal'
            };
            return classes[status] || 'status-normal';
        },
        
        getStatusLabel(status) {
            const labels = {
                'verified': 'Vérifié',
                'unverified': 'Non vérifié',
                'active': 'Actif',
                'inactive': 'Inactif',
                'new': 'Nouveau',
                'normal': 'Normal'
            };
            return labels[status] || 'Inconnu';
        },
        
        showToast(message, type = 'info') {
            // Créer un élément toast
            const toast = document.createElement('div');
            toast.className = `fixed top-4 right-4 z-50 px-6 py-4 rounded-lg shadow-lg transform transition-all duration-300 translate-x-full`;
            
            // Styles selon le type
            const styles = {
                success: 'bg-green-500 text-white',
                error: 'bg-red-500 text-white',
                warning: 'bg-yellow-500 text-white',
                info: 'bg-blue-500 text-white'
            };
            
            toast.className += ` ${styles[type] || styles.info}`;
            toast.textContent = message;
            
            document.body.appendChild(toast);
            
            // Animation d'entrée
            setTimeout(() => {
                toast.classList.remove('translate-x-full');
            }, 100);
            
            // Auto-suppression
            setTimeout(() => {
                toast.classList.add('translate-x-full');
                setTimeout(() => {
                    document.body.removeChild(toast);
                }, 300);
            }, 3000);
        }
    };
}
</script>
@endpush

@endsection