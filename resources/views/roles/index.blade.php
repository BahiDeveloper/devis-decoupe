@extends('layouts.app')

@section('title', 'Gestion des Rôles')
@section('meta_description', 'Gestion complète des rôles et permissions pour la plateforme DYM')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Rôles', 'url' => '#']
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
    
    .role-badge {
        transition: all 0.2s ease;
        transform: scale(1);
    }
    
    .role-badge:hover {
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

    /* Permissions multi-select */
    .permissions-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 0.5rem;
        max-height: 300px;
        overflow-y: auto;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 1rem;
        background-color: #f9fafb;
    }

    .dark .permissions-grid {
        background-color: #374151;
        border-color: #4b5563;
    }

    .permission-item {
        display: flex;
        items-center;
        padding: 0.5rem;
        border-radius: 6px;
        transition: background-color 0.2s;
    }

    .permission-item:hover {
        background-color: #e5e7eb;
    }

    .dark .permission-item:hover {
        background-color: #4b5563;
    }

    .fade-in {
        animation: fadeIn 0.3s ease-in;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>
@endpush

@section('content')
<div class="space-y-6" x-data="rolesIndex()" x-init="init()">
    
    {{-- Header avec statistiques --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Titre principal --}}
        <div class="lg:col-span-1">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Gestion des Rôles</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-400">
                <span x-text="filteredRoles.length"></span> rôles affichés sur {{ $roles->total() }} au total
            </p>
        </div>
        
        {{-- Statistiques rapides --}}
        <div class="lg:col-span-2 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="stat-card rounded-lg p-4 text-white">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-2xl font-bold">{{ number_format($stats['total_roles']) }}</p>
                        <p class="text-sm opacity-90">Total rôles</p>
                    </div>
                    <div class="p-2 bg-white bg-opacity-20 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>
            
            <div class="stat-card rounded-lg p-4 text-white">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-2xl font-bold">{{ number_format($stats['roles_with_users']) }}</p>
                        <p class="text-sm opacity-90">Avec utilisateurs</p>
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
                        <p class="text-base font-bold">{{ $stats['most_used_role']['name'] ?? 'N/A' }}</p>
                        <p class="text-sm opacity-90">Plus utilisé</p>
                        <p class="text-xs opacity-75">{{ $stats['most_used_role']['users_count'] ?? 0 }} utilisateurs</p>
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
            <div x-show="selectedRoles.length > 0" 
                 x-transition
                 class="flex items-center space-x-2">
                <span class="text-sm text-gray-600 dark:text-gray-400" x-text="`${selectedRoles.length} sélectionné(s)`"></span>
                
                {{-- <button @click="bulkDuplicate()" 
                        class="flex items-center space-x-2 px-3 py-1 text-sm text-blue-700 bg-blue-100 hover:bg-blue-200 dark:bg-blue-900/20 dark:text-blue-400 dark:hover:bg-blue-900/40 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                    </svg>
                    <span>Dupliquer</span>
                </button> --}}
                
                <button @click="bulkExport()" 
                        class="flex items-center space-x-2 px-3 py-1 text-sm text-green-700 bg-green-100 hover:bg-green-200 dark:bg-green-900/20 dark:text-green-400 dark:hover:bg-green-900/40 rounded-lg transition-colors">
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
            
            {{-- Bouton créer rôle --}}
            <button @click="openCreateModal()" 
                    class="flex items-center space-x-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                <span>Nouveau Rôle</span>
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
                           placeholder="Nom du rôle, description..."
                           class="block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            {{-- Filtre guard --}}
            {{-- <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Guard
                </label>
                <select x-model="filters.guard_name" 
                        @change="applyFilters()"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Tous</option>
                    @foreach($guards as $guard)
                        <option value="{{ $guard }}">{{ ucfirst($guard) }}</option>
                    @endforeach
                </select>
            </div> --}}

            {{-- Filtre utilisateurs --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Utilisation
                </label>
                <select x-model="filters.users_count" 
                        @change="applyFilters()"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Tous</option>
                    <option value="empty">Sans utilisateurs</option>
                    <option value="low">1-5 utilisateurs</option>
                    <option value="medium">6-20 utilisateurs</option>
                    <option value="high">20+ utilisateurs</option>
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
                <span x-text="filteredRoles.length"></span> rôle(s) trouvé(s)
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

    {{-- Table des rôles --}}
    <div class="table-container overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-6 py-3 text-left">
                            <label class="flex items-center">
                                <input type="checkbox" 
                                       :checked="selectedRoles.length === filteredRoles.length && filteredRoles.length > 0"
                                       @change="toggleSelectAll()"
                                       class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            </label>
                        </th>
                        <th @click="sortBy('name')" 
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center space-x-1">
                                <span>Nom du Rôle</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </div>
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Description
                        </th>
                        {{-- <th @click="sortBy('guard_name')" 
                            class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center justify-center space-x-1">
                                <span>Guard</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </div>
                        </th> --}}
                        <th @click="sortBy('users_count')" 
                            class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center justify-center space-x-1">
                                <span>Utilisateurs</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </div>
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Permissions
                        </th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>
                
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    <template x-for="role in paginatedRoles" :key="role.id">
                        <tr class="table-row fade-in">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <label class="flex items-center">
                                    <input type="checkbox" 
                                           :value="role.id"
                                           x-model="selectedRoles"
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                </label>
                            </td>
                            
                            {{-- Nom du rôle --}}
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 rounded-full mr-3 flex items-center justify-center text-white font-semibold text-sm"
                                         :style="`background: ${getRoleColor(role.name)}`">
                                        <span x-text="getRoleInitials(role.name)"></span>
                                    </div>
                                    <div>
                                        <div class="flex items-center space-x-2">
                                            <div class="text-sm font-medium text-gray-900 dark:text-white" x-text="role.name"></div>
                                            <span x-show="role.is_system_role" 
                                                  class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-400">
                                                Système
                                            </span>
                                        </div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400" x-text="'Créé le ' + formatDate(role.created_at)"></div>
                                    </div>
                                </div>
                            </td>

                            {{-- Description --}}
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900 dark:text-white max-w-xs">
                                    <p x-text="role.description || 'Aucune description'" 
                                       :class="role.description ? '' : 'italic text-gray-500 dark:text-gray-400'"></p>
                                </div>
                            </td>

                            {{-- Guard --}}
                            {{-- <td class="px-6 py-4 whitespace-nowrap text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                      :class="role.guard_name === 'web' ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300' : 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300'"
                                      x-text="role.guard_name.toUpperCase()"></span>
                            </td> --}}

                            {{-- Utilisateurs --}}
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <div class="role-badge">
                                    <div class="text-lg font-bold text-gray-900 dark:text-white" x-text="role.users_count || 0"></div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">utilisateur(s)</div>
                                </div>
                            </td>

                            {{-- Permissions --}}
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <div class="role-badge">
                                    <div class="text-lg font-bold text-blue-600 dark:text-blue-400" x-text="role.permissions_count || 0"></div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">permission(s)</div>
                                </div>
                            </td>

                            {{-- Actions --}}
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex items-center justify-end space-x-2">
                                    <a :href="`/roles/${role.id}`" 
                                       class="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-200"
                                       title="Voir détails">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>
                                     
                                    <button @click="openEditModal(role.id)"
                                        class="text-yellow-600 hover:text-yellow-900 dark:text-yellow-400 dark:hover:text-yellow-200"
                                        title="Modifier">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </button>

                                    {{-- <button @click="duplicateRole(role.id)"
                                            class="text-purple-600 hover:text-purple-900 dark:text-purple-400 dark:hover:text-purple-200"
                                            title="Dupliquer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                                        </svg>
                                    </button> --}}

                                    <button @click="openDeleteModal(role)"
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
        <div x-show="filteredRoles.length === 0" 
             class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Aucun rôle trouvé</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                <span x-show="!hasActiveFilters()">Commencez par créer un nouveau rôle.</span>
                <span x-show="hasActiveFilters()">Essayez de modifier vos filtres de recherche.</span>
            </p>
            <div class="mt-6" x-show="!hasActiveFilters()">
                <button @click="openCreateModal()" 
                        class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    Nouveau Rôle
                </button>
            </div>
        </div>
    </div>

    {{-- Pagination --}}
    <div x-show="filteredRoles.length > perPage" 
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
                    <span class="font-medium" x-text="Math.min(currentPage * perPage, filteredRoles.length)"></span>
                    sur 
                    <span class="font-medium" x-text="filteredRoles.length"></span>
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
                            Créer un nouveau rôle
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
                    
                    {{-- Nom du rôle --}}
                    <div class="mb-4">
                        <label for="create_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Nom du rôle <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                            id="create_name"
                            x-model="createForm.name"
                            class="input-field" 
                            :class="{ 'error': createFormErrors.name }"
                            placeholder="Ex: admin, éditeur, modérateur"
                            required>
                        <div x-show="createFormErrors.name" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="createFormErrors.name"></div>
                    </div>

                    {{-- Description --}}
                    <div class="mb-4">
                        <label for="create_description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Description <span class="text-red-500">*</span>
                        </label>
                        <textarea id="create_description"
                                x-model="createForm.description"
                                rows="3"
                                class="input-field" 
                                :class="{ 'error': createFormErrors.description }"
                                placeholder="Décrivez le rôle et ses responsabilités..."
                                required></textarea>
                        <div x-show="createFormErrors.description" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="createFormErrors.description"></div>
                    </div>

                    {{-- Permissions --}}
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Permissions
                        </label>
                        <div class="permissions-grid">
                            <template x-for="permission in permissions" :key="permission.id">
                                <label class="permission-item cursor-pointer">
                                    <input type="checkbox" 
                                        :value="permission.id"
                                        x-model="createForm.permissions"
                                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 mr-2">
                                    <div class="flex-1">
                                        <div class="text-sm font-medium text-gray-900 dark:text-white" x-text="permission.name"></div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400" x-text="permission.description"></div>
                                    </div>
                                </label>
                            </template>
                        </div>
                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                            <span x-text="createForm.permissions.length"></span> permission(s) sélectionnée(s)
                        </div>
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
                                Créer le rôle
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
                            Modifier le rôle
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
                    
                    <div class="grid grid-cols-1 md:grid-cols-1 gap-4 mb-4">
                        {{-- Nom du rôle --}}
                        <div>
                            <label for="edit_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Nom du rôle <span class="text-red-500">*</span>
                            </label>
                            <input type="text" 
                                   id="edit_name"
                                   x-model="editForm.name"
                                   class="input-field" 
                                   :class="{ 'error': editFormErrors.name }"
                                   placeholder="Ex: admin, éditeur, modérateur"
                                   required>
                            <div x-show="editFormErrors.name" 
                                 class="text-red-500 text-sm mt-1" 
                                 x-text="editFormErrors.name"></div>
                        </div>

                        {{-- Guard --}}
                        {{-- <div>
                            <label for="edit_guard_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Guard <span class="text-red-500">*</span>
                            </label>
                            <select id="edit_guard_name" 
                                    x-model="editForm.guard_name"
                                    class="input-field" 
                                    :class="{ 'error': editFormErrors.guard_name }"
                                    required>
                                <option value="">Sélectionnez un guard</option>
                                @foreach($guards as $guard)
                                    <option value="{{ $guard }}">{{ ucfirst($guard) }}</option>
                                @endforeach
                            </select>
                            <div x-show="editFormErrors.guard_name" 
                                 class="text-red-500 text-sm mt-1" 
                                 x-text="editFormErrors.guard_name"></div>
                        </div> --}}
                    </div>

                    {{-- Description --}}
                    <div class="mb-4">
                        <label for="edit_description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Description <span class="text-red-500">*</span>
                        </label>
                        <textarea id="edit_description"
                                  x-model="editForm.description"
                                  rows="3"
                                  class="input-field" 
                                  :class="{ 'error': editFormErrors.description }"
                                  placeholder="Décrivez le rôle et ses responsabilités..."
                                  required></textarea>
                        <div x-show="editFormErrors.description" 
                             class="text-red-500 text-sm mt-1" 
                             x-text="editFormErrors.description"></div>
                    </div>

                    {{-- Permissions --}}
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Permissions
                        </label>
                        <div class="permissions-grid">
                            <template x-for="permission in permissions" :key="permission.id">
                                <label class="permission-item cursor-pointer">
                                    <input type="checkbox" 
                                           :value="permission.id"
                                           x-model="editForm.permissions"
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 mr-2">
                                    <div class="flex-1">
                                        <div class="text-sm font-medium text-gray-900 dark:text-white" x-text="permission.name"></div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400" x-text="permission.description"></div>
                                    </div>
                                </label>
                            </template>
                        </div>
                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                            <span x-text="editForm.permissions.length"></span> permission(s) sélectionnée(s)
                        </div>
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
                                Modifier le rôle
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
                        {{-- Informations du rôle à supprimer --}}
                        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 border-l-4 border-red-500">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center text-white font-semibold text-sm flex-shrink-0"
                                     :style="`background: ${getRoleColor(deleteTarget?.name)}`">
                                    <span x-text="getRoleInitials(deleteTarget?.name)"></span>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900 dark:text-white" x-text="deleteTarget?.name || 'N/A'"></p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400" x-text="deleteTarget?.description || 'Aucune description'"></p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        <span x-text="deleteTarget?.users_count || 0"></span> utilisateur(s) • 
                                        <span x-text="deleteTarget?.permissions_count || 0"></span> permission(s)
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Message de confirmation --}}
                        <p class="text-gray-700 dark:text-gray-300">
                            Êtes-vous sûr de vouloir supprimer définitivement ce rôle ?
                        </p>

                        {{-- Avertissement si le rôle a des utilisateurs --}}
                        <div x-show="deleteTarget?.users_count > 0" class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-3">
                            <div class="flex">
                                <svg class="w-5 h-5 text-yellow-400 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                </svg>
                                <div>
                                    <p class="text-sm font-medium text-yellow-800 dark:text-yellow-200">
                                        Attention ! Ce rôle est assigné à des utilisateurs :
                                    </p>
                                    <p class="text-sm text-yellow-700 dark:text-yellow-300 mt-1">
                                        <span x-text="deleteTarget?.users_count"></span> utilisateur(s) perdront ce rôle.
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Avertissement rôle système --}}
                        <div x-show="deleteTarget?.is_system_role" class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg p-3">
                            <div class="flex">
                                <svg class="w-5 h-5 text-red-400 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                                </svg>
                                <div>
                                    <p class="text-sm font-medium text-red-800 dark:text-red-200">
                                        Rôle système critique !
                                    </p>
                                    <p class="text-sm text-red-700 dark:text-red-300 mt-1">
                                        Ce rôle est essentiel au fonctionnement de l'application.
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
                            :disabled="isDeleting"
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
function rolesIndex() {
    return {
        // État des données
        roles: @json($roles->items()),
        permissions: @json($permissions),
        guards: @json($guards),
        stats: @json($stats),
        
        // État des filtres
        showFilters: false,
        filters: {
            search: '',
            guard_name: '',
            users_count: ''
        },
        
        // État de la pagination
        currentPage: 1,
        perPage: 15,
        
        // État du tri
        sortField: 'name',
        sortDirection: 'asc',
        
        // Données traitées
        filteredRoles: [],
        paginatedRoles: [],
        totalPages: 1,
        visiblePages: [],
        
        // Sélection multiple
        selectedRoles: [],
        
        // État des modaux
        showCreateModal: false,
        showEditModal: false,
        showDeleteModal: false,
        
        // Formulaires
        createForm: {
            name: '',
            guard_name: 'web',
            description: '',
            permissions: []
        },
        editForm: {
            id: null,
            name: '',
            guard_name: 'web',
            description: '',
            permissions: []
        },
        
        // État des erreurs
        createFormErrors: {},
        editFormErrors: {},
        
        // État de soumission
        isSubmittingCreate: false,
        isSubmittingEdit: false,
        isDeleting: false,
        
        // Rôle à supprimer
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
                const roleId = hash.replace('#edit/', '');
                this.openEditModal(roleId);
            } else if (hash === '') {
                this.closeAllModals();
            }
        },
        
        // Gestion des filtres
        applyFilters() {
            let filtered = [...this.roles];
            
            // Filtre par recherche
            if (this.filters.search) {
                const search = this.filters.search.toLowerCase();
                filtered = filtered.filter(role => 
                    role.name.toLowerCase().includes(search) ||
                    (role.description && role.description.toLowerCase().includes(search))
                );
            }
            
            // Filtre par guard
            if (this.filters.guard_name) {
                filtered = filtered.filter(role => role.guard_name === this.filters.guard_name);
            }
            
            // Filtre par nombre d'utilisateurs
            if (this.filters.users_count) {
                switch (this.filters.users_count) {
                    case 'empty':
                        filtered = filtered.filter(role => role.users_count === 0);
                        break;
                    case 'low':
                        filtered = filtered.filter(role => role.users_count > 0 && role.users_count <= 5);
                        break;
                    case 'medium':
                        filtered = filtered.filter(role => role.users_count > 5 && role.users_count <= 20);
                        break;
                    case 'high':
                        filtered = filtered.filter(role => role.users_count > 20);
                        break;
                }
            }
            
            this.filteredRoles = filtered;
            this.updatePagination();
        },
        
        clearFilters() {
            this.filters = {
                search: '',
                guard_name: '',
                users_count: ''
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
            if (this.filters.guard_name) {
                filters.push({ key: 'guard_name', label: `Guard: ${this.filters.guard_name}` });
            }
            if (this.filters.users_count) {
                const labels = {
                    empty: 'Sans utilisateurs',
                    low: '1-5 utilisateurs',
                    medium: '6-20 utilisateurs',
                    high: '20+ utilisateurs'
                };
                filters.push({ key: 'users_count', label: `Utilisation: ${labels[this.filters.users_count]}` });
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
            
            this.filteredRoles.sort((a, b) => {
                let aVal = a[field];
                let bVal = b[field];
                
                // Traitement spécial pour les champs numériques
                if (field === 'users_count' || field === 'permissions_count') {
                    aVal = parseInt(aVal) || 0;
                    bVal = parseInt(bVal) || 0;
                }
                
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
            this.totalPages = Math.ceil(this.filteredRoles.length / this.perPage);
            if (this.currentPage > this.totalPages) {
                this.currentPage = Math.max(1, this.totalPages);
            }
            
            const startIndex = (this.currentPage - 1) * this.perPage;
            const endIndex = startIndex + this.perPage;
            this.paginatedRoles = this.filteredRoles.slice(startIndex, endIndex);
            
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
            if (this.selectedRoles.length === this.filteredRoles.length) {
                this.selectedRoles = [];
            } else {
                this.selectedRoles = this.filteredRoles.map(role => role.id);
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
        
        openEditModal(roleId) {
            const role = this.roles.find(r => r.id == roleId);
            if (!role) {
                this.showToast('Rôle non trouvé', 'error');
                return;
            }
            
            this.editForm = {
                id: role.id,
                name: role.name,
                guard_name: role.guard_name,
                description: role.description,
                permissions: role.permissions.map(p => p.id)
            };
            
            this.showEditModal = true;
            window.location.hash = `#edit/${roleId}`;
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
        
        openDeleteModal(role) {
            this.deleteTarget = role;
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
                guard_name: 'web',
                description: '',
                permissions: []
            };
            this.createFormErrors = {};
        },
        
        resetEditForm() {
            this.editForm = {
                id: null,
                name: '',
                guard_name: 'web',
                description: '',
                permissions: []
            };
            this.editFormErrors = {};
        },
        
        // Soumission des formulaires
        async submitCreateForm() {
            if (this.isSubmittingCreate) return;
            
            this.isSubmittingCreate = true;
            this.createFormErrors = {};
            
            try {
                const response = await fetch('/roles', {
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
                    this.roles.push(data.role);
                    this.applyFilters();
                    this.closeCreateModal();
                    this.showToast('Rôle créé avec succès !', 'success');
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
                const response = await fetch(`/roles/${this.editForm.id}`, {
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
                    const index = this.roles.findIndex(r => r.id === this.editForm.id);
                    if (index !== -1) {
                        this.roles.splice(index, 1, data.role);
                    }
                    this.applyFilters();
                    this.closeEditModal();
                    this.showToast('Rôle modifié avec succès !', 'success');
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
                const response = await fetch(`/roles/${this.deleteTarget.id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    }
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.roles = this.roles.filter(r => r.id !== this.deleteTarget.id);
                    this.selectedRoles = this.selectedRoles.filter(id => id !== this.deleteTarget.id);
                    this.applyFilters();
                    this.closeDeleteModal();
                    this.showToast('Rôle supprimé avec succès !', 'success');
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
        
        // Duplication
        async duplicateRole(roleId) {
            const role = this.roles.find(r => r.id === roleId);
            if (!role) return;
            
            try {
                const response = await fetch('/roles/bulk-action', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'duplicate',
                        roles: [roleId]
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.showToast('Rôle dupliqué avec succès !', 'success');
                    this.refreshRoles();
                } else {
                    this.showToast(data.message || 'Erreur lors de la duplication', 'error');
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('Erreur de connexion', 'error');
            }
        },
        
        // Actions en lot
        async bulkDelete() {
            if (this.selectedRoles.length === 0) {
                this.showToast('Veuillez sélectionner au moins un rôle', 'warning');
                return;
            }
            
            if (!confirm(`Êtes-vous sûr de vouloir supprimer ${this.selectedRoles.length} rôle(s) ?`)) {
                return;
            }
            
            try {
                const response = await fetch('/roles/bulk-action', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'delete',
                        roles: this.selectedRoles
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.roles = this.roles.filter(r => !this.selectedRoles.includes(r.id));
                    this.selectedRoles = [];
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
        
        async bulkDuplicate() {
            if (this.selectedRoles.length === 0) {
                this.showToast('Veuillez sélectionner au moins un rôle', 'warning');
                return;
            }
            
            try {
                const response = await fetch('/roles/bulk-action', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'duplicate',
                        roles: this.selectedRoles
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.showToast(data.message, 'success');
                    this.selectedRoles = [];
                    this.refreshRoles();
                } else {
                    this.showToast(data.message || 'Erreur lors de la duplication', 'error');
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('Erreur de connexion', 'error');
            }
        },
        
        async bulkExport() {
            if (this.selectedRoles.length === 0) {
                this.showToast('Veuillez sélectionner au moins un rôle', 'warning');
                return;
            }
            
            this.showToast('Fonctionnalité d\'export en cours de développement', 'info');
        },
        
        // Méthodes utilitaires
        async refreshRoles() {
            try {
                const response = await fetch('/roles', {
                    headers: {
                        'Accept': 'application/json'
                    }
                });
                
                const data = await response.json();
                
                if (data.roles) {
                    this.roles = data.roles.data;
                    this.stats = data.stats;
                    this.applyFilters();
                }
            } catch (error) {
                console.error('Erreur lors du rechargement:', error);
            }
        },
        
        getRoleColor(roleName) {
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
            for (let i = 0; i < roleName.length; i++) {
                hash = roleName.charCodeAt(i) + ((hash << 5) - hash);
            }
            
            return colors[Math.abs(hash) % colors.length];
        },
        
        getRoleInitials(roleName) {
            return roleName.split(' ')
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