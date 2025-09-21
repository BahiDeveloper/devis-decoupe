{{-- resources/views/materials/index.blade.php - VERSION ALPINE.JS COMPLÈTE --}}
@extends('layouts.app')

@section('title', 'Gestion des Matériaux')
@section('meta_description', 'Gestion complète des matériaux pour découpe laser DYM')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Matériaux', 'url' => '#']
    ];
@endphp

@push('head-scripts')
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
    
    .material-badge {
        transition: all 0.2s ease;
        transform: scale(1);
    }
    
    .material-badge:hover {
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

    /* Styles pour le modal */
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
<div class="space-y-6" x-data="materialsIndex()" x-init="init()">
    
    {{-- Header avec statistiques --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Titre principal --}}
        <div class="lg:col-span-1">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Gestion des Matériaux</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-400">
                <span x-text="filteredMaterials.length"></span> matériaux affichés sur {{ $materials->count() }} au total
            </p>
        </div>
        
        {{-- Statistiques rapides --}}
        <div class="lg:col-span-2 grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="stat-card rounded-lg p-4 text-white">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-2xl font-bold">{{ $stats['total_materials'] }}</p>
                        <p class="text-sm opacity-90">Total matériaux</p>
                    </div>
                    <div class="p-2 bg-white bg-opacity-20 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                        </svg>
                    </div>
                </div>
            </div>
            
            <div class="stat-card rounded-lg p-4 text-white">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-2xl font-bold">{{ $stats['active_materials'] }}</p>
                        <p class="text-sm opacity-90">Matériaux actifs</p>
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
                        <p class="text-2xl font-bold">{{ $stats['with_complete_pricing'] }}</p>
                        <p class="text-sm opacity-90">Tarif complet</p>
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
                        <p class="text-2xl font-bold">{{ $stats['with_sheet_prices'] }}</p>
                        <p class="text-sm opacity-90">Prix feuilles</p>
                    </div>
                    <div class="p-2 bg-white bg-opacity-20 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="stat-card rounded-lg p-4 text-white">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-2xl font-bold">{{ $stats['with_cutting_fees'] }}</p>
                        <p class="text-sm opacity-90">Forfaits découpe</p>
                    </div>
                    <div class="p-2 bg-white bg-opacity-20 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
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
            <div x-show="selectedMaterials.length > 0" 
                 x-transition
                 class="flex items-center space-x-2">
                <button @click="bulkActivate()" 
                        class="flex items-center space-x-2 px-3 py-1 text-sm text-green-700 bg-green-100 hover:bg-green-200 dark:bg-green-900/20 dark:text-green-400 dark:hover:bg-green-900/40 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span>Activer</span>
                </button>
                <button @click="bulkDeactivate()" 
                        class="flex items-center space-x-2 px-3 py-1 text-sm text-yellow-700 bg-yellow-100 hover:bg-yellow-200 dark:bg-yellow-900/20 dark:text-yellow-400 dark:hover:bg-yellow-900/40 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span>Désactiver</span>
                </button>
                <button @click="bulkDelete()" 
                        class="flex items-center space-x-2 px-3 py-1 text-sm text-red-700 bg-red-100 hover:bg-red-200 dark:bg-red-900/20 dark:text-red-400 dark:hover:bg-red-900/40 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
                    <span>Supprimer</span>
                </button>
            </div>
            
            {{-- Bouton créer matériau (modal) --}}
            <button @click="openCreateModal()" 
                    class="flex items-center space-x-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                <span>Nouveau Matériau</span>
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
                           placeholder="Nom, description, slug..."
                           class="block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            {{-- Filtre statut --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Statut
                </label>
                <select x-model="filters.active" 
                        @change="applyFilters()"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Tous</option>
                    <option value="true">Actifs</option>
                    <option value="false">Inactifs</option>
                </select>
            </div>

            {{-- Filtre tarification --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Tarification
                </label>
                <select x-model="filters.has_pricing" 
                        @change="applyFilters()"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Tous</option>
                    <option value="complete">Tarification complète</option>
                    <option value="incomplete">Tarification incomplète</option>
                </select>
            </div>
        </div>

        {{-- Bouton reset --}}
        <div class="flex justify-end">
            <button @click="clearFilters()" 
                    class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                Réinitialiser les filtres
            </button>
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

    {{-- Table des matériaux --}}
    <div class="table-container overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-6 py-3 text-left">
                            <label class="flex items-center">
                                <input type="checkbox" 
                                       :checked="selectedMaterials.length === filteredMaterials.length && filteredMaterials.length > 0"
                                       @change="toggleSelectAll()"
                                       class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            </label>
                        </th>
                        <th @click="sortBy('name')" 
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center space-x-1">
                                <span>Matériau</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </div>
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Statut
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Prix Feuilles
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Forfaits Découpe
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Utilisé en Devis
                        </th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    <template x-for="material in paginatedMaterials" :key="material.id">
                        <tr class="table-row fade-in">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <label class="flex items-center">
                                    <input type="checkbox" 
                                           :value="material.id"
                                           x-model="selectedMaterials"
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                </label>
                            </td>
                            
                            {{-- Nom et description --}}
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <div class="w-8 h-8 rounded-lg mr-3 border-2 border-gray-200 flex items-center justify-center"
                                         :style="`background-color: ${material.color_code}`">
                                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                        </svg>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-gray-900 dark:text-white">
                                            <a :href="`/materials/${material.id}`" class="hover:text-blue-600 dark:hover:text-blue-400" x-text="material.name"></a>
                                        </div>
                                        <div x-show="material.description" class="text-sm text-gray-500 dark:text-gray-400" x-text="truncateText(material.description, 50)"></div>
                                        <div class="text-xs text-gray-400 dark:text-gray-500 mt-1" x-text="material.slug"></div>
                                    </div>
                                </div>
                            </td>

                            {{-- Statut --}}
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <button @click="toggleStatus(material.id, !material.active)" 
                                        class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full transition-colors"
                                        :class="material.active ? 'bg-green-100 text-green-800 hover:bg-green-200 dark:bg-green-900/20 dark:text-green-300' : 'bg-gray-100 text-gray-800 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300'">
                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path x-show="material.active" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        <path x-show="!material.active" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <span x-text="material.active ? 'Actif' : 'Inactif'"></span>
                                </button>
                            </td>

                            {{-- Prix feuilles --}}
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full"
                                      :class="material.sheet_prices_count > 0 ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300'"
                                      x-text="material.sheet_prices_count"></span>
                            </td>

                            {{-- Forfaits découpe --}}
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full"
                                      :class="material.cutting_fees_count > 0 ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300'"
                                      x-text="material.cutting_fees_count"></span>
                            </td>

                            {{-- Utilisation en devis --}}
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full"
                                      :class="material.quote_lines_count > 0 ? 'bg-purple-100 text-purple-800 dark:bg-purple-900/20 dark:text-purple-300' : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300'"
                                      x-text="material.quote_lines_count"></span>
                            </td>

                            {{-- Actions --}}
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex items-center justify-end space-x-2">
                                    <a :href="`/materials/${material.id}`" 
                                       class="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-200"
                                       title="Voir les détails">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>
                                    <button @click="openEditModal(material)" 
                                            class="text-yellow-600 hover:text-yellow-900 dark:text-yellow-400 dark:hover:text-yellow-200"
                                            title="Modifier">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </button>
                                    <button @click="openDeleteModal(material)" 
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
        <div x-show="filteredMaterials.length === 0" 
             class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Aucun matériau trouvé</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                <span x-show="!hasActiveFilters()">Commencez par créer un nouveau matériau.</span>
                <span x-show="hasActiveFilters()">Essayez de modifier vos filtres de recherche.</span>
            </p>
            <div class="mt-6" x-show="!hasActiveFilters()">
                <button @click="openCreateModal()" 
                        class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    Nouveau Matériau
                </button>
            </div>
        </div>
    </div>

    {{-- Pagination complète --}}
    <div x-show="filteredMaterials.length > perPage" 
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
                    <span class="font-medium" x-text="Math.min(currentPage * perPage, filteredMaterials.length)"></span>
                    sur 
                    <span class="font-medium" x-text="filteredMaterials.length"></span>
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
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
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
                    
                    {{-- First page if needed --}}
                    <template x-if="visiblePages[0] > 1">
                        <div class="flex items-center">
                            <button @click="goToPage(1)" 
                                    class="relative inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm font-medium text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                1
                            </button>
                            <template x-if="visiblePages[0] > 2">
                                <span class="relative inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm font-medium text-gray-700 dark:text-gray-300">
                                    ...
                                </span>
                            </template>
                        </div>
                    </template>
                    
                    {{-- Page numbers --}}
                    <template x-for="page in visiblePages" :key="page">
                        <button @click="goToPage(page)" 
                                :class="page === currentPage ? 
                                    'bg-blue-50 border-blue-500 text-blue-600 dark:bg-blue-900/20 dark:border-blue-400 dark:text-blue-300 relative inline-flex items-center px-4 py-2 border text-sm font-medium' : 
                                    'bg-white border-gray-300 text-gray-500 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-600 dark:text-gray-400 dark:hover:bg-gray-700 relative inline-flex items-center px-4 py-2 border text-sm font-medium transition-colors'"
                                x-text="page">
                        </button>
                    </template>
                    
                    {{-- Last page if needed --}}
                    <template x-if="visiblePages[visiblePages.length - 1] < totalPages">
                        <div class="flex items-center">
                            <template x-if="visiblePages[visiblePages.length - 1] < totalPages - 1">
                                <span class="relative inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm font-medium text-gray-700 dark:text-gray-300">
                                    ...
                                </span>
                            </template>
                            <button @click="goToPage(totalPages)" 
                                    class="relative inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm font-medium text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                                    x-text="totalPages">
                            </button>
                        </div>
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
                
                {{-- Quick page jump --}}
                <div class="flex items-center space-x-2 ml-4">
                    <label class="text-sm text-gray-700 dark:text-gray-300">Aller à:</label>
                    <input type="number" 
                           x-model="jumpToPage"
                           @keyup.enter="goToPage(parseInt(jumpToPage))"
                           :min="1" 
                           :max="totalPages"
                           class="w-16 text-sm border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-2 py-1 focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="1">
                    <button @click="goToPage(parseInt(jumpToPage))"
                            :disabled="!jumpToPage || jumpToPage < 1 || jumpToPage > totalPages"
                            class="px-2 py-1 text-sm bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                        OK
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL DE CRÉATION --}}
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
                            Créer un nouveau matériau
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
                    
                    {{-- Nom du matériau --}}
                    <div class="mb-4">
                        <label for="modal_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Nom du matériau <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               id="modal_name"
                               x-model="createForm.name"
                               @input="generateCreateSlug(); validateCreateField('name')"
                               placeholder="Ex: Acier noir, Aluminium, Inox 304..."
                               maxlength="100"
                               class="input-field" 
                               :class="{ 'error': createFormErrors.name }"
                               required>
                        <div x-show="createFormErrors.name" 
                             class="text-red-500 text-sm mt-1" 
                             x-text="createFormErrors.name"></div>
                    </div>

                    {{-- Slug auto-généré --}}
                    <div class="mb-4">
                        <label for="modal_slug" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Slug (auto-généré)
                        </label>
                        <input type="text" 
                               id="modal_slug"
                               x-model="createForm.slug"
                               readonly
                               class="input-field bg-gray-50 dark:bg-gray-700 font-mono text-sm">
                    </div>

                    {{-- Description --}}
                    <div class="mb-4">
                        <label for="modal_description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Description <span class="text-gray-500 text-sm">(optionnelle)</span>
                        </label>
                        <textarea id="modal_description" 
                                  x-model="createForm.description"
                                  @input="updateCreateCharCount()"
                                  rows="3" 
                                  maxlength="500"
                                  placeholder="Description du matériau..."
                                  class="input-field"></textarea>
                        
                        <div class="flex justify-end mt-1">
                            <span class="text-sm text-gray-500 dark:text-gray-400" 
                                  x-text="`${createCharCount} / 500`"
                                  :class="{ 'text-yellow-600': createCharCount > 400, 'text-red-600': createCharCount > 450 }"></span>
                        </div>
                    </div>

                    {{-- Statut d'activation --}}
                    <div class="mb-4">
                        <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                            <div>
                                <h4 class="text-sm font-medium text-gray-900 dark:text-white">Matériau actif</h4>
                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                    Peut être utilisé pour créer des devis
                                </p>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="text-sm font-medium" 
                                      :class="createForm.active ? 'text-green-600 dark:text-green-400' : 'text-gray-500 dark:text-gray-400'">
                                    <span x-text="createForm.active ? 'Actif' : 'Inactif'"></span>
                                </span>
                                <button type="button" 
                                        @click="createForm.active = !createForm.active"
                                        class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                                        :class="createForm.active ? 'bg-green-600' : 'bg-gray-200 dark:bg-gray-600'">
                                    <span class="inline-block h-4 w-4 transform rounded-full bg-white transition-transform"
                                          :class="createForm.active ? 'translate-x-6' : 'translate-x-1'"></span>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Actions du modal --}}
                    <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <button type="button" 
                                @click="closeCreateModal()"
                                class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                            Annuler
                        </button>
                        
                        <button type="submit" 
                                :disabled="!isCreateFormValid || isSubmittingCreate"
                                class="btn-primary"
                                :class="{ 'opacity-50 cursor-not-allowed': !isCreateFormValid || isSubmittingCreate }">
                            <span x-show="!isSubmittingCreate" class="flex items-center">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                </svg>
                                Créer le matériau
                            </span>
                            <span x-show="isSubmittingCreate" class="flex items-center">
                                <svg class="w-4 h-4 mr-2 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                Création...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL D'ÉDITION --}}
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
                            Modifier le matériau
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
                    
                    {{-- Nom du matériau --}}
                    <div class="mb-4">
                        <label for="edit_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Nom du matériau <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               id="edit_name"
                               x-model="editForm.name"
                               @input="generateEditSlug(); validateEditField('name')"
                               maxlength="100"
                               class="input-field" 
                               :class="{ 'error': editFormErrors.name }"
                               required>
                        <div x-show="editFormErrors.name" 
                             class="text-red-500 text-sm mt-1" 
                             x-text="editFormErrors.name"></div>
                    </div>

                    {{-- Slug auto-généré --}}
                    <div class="mb-4">
                        <label for="edit_slug" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Slug
                        </label>
                        <input type="text" 
                               id="edit_slug"
                               x-model="editForm.slug"
                               readonly
                               class="input-field bg-gray-50 dark:bg-gray-700 font-mono text-sm">
                    </div>

                    {{-- Description --}}
                    <div class="mb-4">
                        <label for="edit_description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Description
                        </label>
                        <textarea id="edit_description"
                                  x-model="editForm.description"
                                  rows="3"
                                  maxlength="500"
                                  class="input-field"></textarea>
                    </div>

                    {{-- Statut --}}
                    <div class="mb-4">
                        <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                            <div>
                                <h4 class="text-sm font-medium text-gray-900 dark:text-white">Matériau actif</h4>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Peut être utilisé pour créer des devis</p>
                            </div>
                            <button type="button" 
                                    @click="editForm.active = !editForm.active"
                                    class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    :class="editForm.active ? 'bg-green-600' : 'bg-gray-200 dark:bg-gray-600'">
                                <span class="inline-block h-4 w-4 transform rounded-full bg-white transition-transform"
                                      :class="editForm.active ? 'translate-x-6' : 'translate-x-1'"></span>
                            </button>
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <button type="button" @click="closeEditModal()" 
                                class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                            Annuler
                        </button>
                        <button type="submit" 
                                :disabled="isSubmittingEdit"
                                class="btn-primary">
                            <span x-show="!isSubmittingEdit" class="flex items-center">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                                Modifier
                            </span>
                            <span x-show="isSubmittingEdit" class="flex items-center">
                                <svg class="w-4 h-4 mr-2 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                Modification...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL DE CONFIRMATION DE SUPPRESSION --}}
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
                        {{-- Informations du matériau à supprimer --}}
                        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 border-l-4 border-red-500">
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 rounded-full border-2 flex-shrink-0 flex items-center justify-center"
                                     :style="`background-color: ${deleteTarget.color_code}; border-color: ${deleteTarget.color_code}`">
                                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900 dark:text-white" x-text="deleteTarget.name"></p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400" x-text="deleteTarget.slug"></p>
                                    <div class="text-xs text-gray-500 mt-1">
                                        <span x-text="deleteTarget.sheet_prices_count"></span> prix feuilles • 
                                        <span x-text="deleteTarget.cutting_fees_count"></span> forfaits découpe
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Message de confirmation --}}
                        <p class="text-gray-700 dark:text-gray-300">
                            Êtes-vous sûr de vouloir supprimer définitivement ce matériau ?
                        </p>

                        {{-- Avertissement si utilisé dans des devis --}}
                        <div x-show="deleteTarget.quote_lines_count > 0" class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg p-3">
                            <div class="flex">
                                <svg class="w-5 h-5 text-red-400 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                </svg>
                                <div>
                                    <p class="text-sm font-medium text-red-800 dark:text-red-200">
                                        Ce matériau est utilisé dans <span x-text="deleteTarget.quote_lines_count"></span> ligne(s) de devis.
                                    </p>
                                    <p class="text-sm text-red-700 dark:text-red-300 mt-1">
                                        La suppression pourrait affecter des devis existants.
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Avertissement si des notes existent --}}
                        <div x-show="deleteTarget.description" class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-3">
                            <div class="flex">
                                <svg class="w-5 h-5 text-yellow-400 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                </svg>
                                <div>
                                    <p class="text-sm font-medium text-yellow-800 dark:text-yellow-200">
                                        Ce matériau contient une description :
                                    </p>
                                    <p class="text-sm text-yellow-700 dark:text-yellow-300 mt-1" x-text="deleteTarget.description"></p>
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
                            <svg class="w-4 h-4 mr-2 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Suppression...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- Script Alpine.js avec données réelles --}}
@php
    $materialsData = $materials->map(function($material) {
        return [
            'id' => $material->id,
            'name' => $material->name,
            'slug' => $material->slug,
            'description' => $material->description,
            'color_code' => $material->color_code,
            'active' => $material->active,
            'sort_order' => $material->sort_order,
            'sheet_prices_count' => $material->sheet_prices_count ?? 0,
            'cutting_fees_count' => $material->cutting_fees_count ?? 0,
            'quote_lines_count' => $material->quote_lines_count ?? 0,
            'has_complete_pricing' => $material->hasPricing(),
            'created_at' => $material->created_at->toISOString(),
            'updated_at' => $material->updated_at->toISOString(),
            'created_at_human' => $material->created_at->diffForHumans(),
        ];
    })->values();
@endphp

<script>
function materialsIndex() {
    return {
        // Données des matériaux depuis la base de données
        materials: @json($materialsData),
        
        // État des filtres
        filters: {
            search: '',
            active: '',
            has_pricing: ''
        },
        
        // Affichage des filtres
        showFilters: false,
        
        // État de tri
        sortField: 'name',
        sortDirection: 'asc',
        
        // État de pagination
        currentPage: 1,
        perPage: 15,
        jumpToPage: null,
        
        // Sélection
        selectedMaterials: [],
        
        // Modal de création
        showCreateModal: false,
        isSubmittingCreate: false,
        createCharCount: 0,
        modalKeydownHandler: null,
        createForm: {
            name: '',
            slug: '',
            description: '',
            active: true
        },
        createFormErrors: {},
        
        // Modal d'édition
        showEditModal: false,
        isSubmittingEdit: false,
        editForm: {
            id: '',
            name: '',
            slug: '',
            description: '',
            active: true
        },
        editFormErrors: {},
        currentEditingMaterial: null,

        // Modal de suppression
        showDeleteModal: false,
        isDeleting: false,
        deleteTarget: null,

        // Données calculées
        filteredMaterials: [],
        paginatedMaterials: [],
        totalPages: 0,
        activeFilters: [],
        
        // Initialisation
        init() {
            this.showCreateModal = false;
            this.applyFilters();
        },

        // === GESTION DU MODAL DE CRÉATION ===
        openCreateModal() {
            this.showCreateModal = true;
            this.resetCreateForm();
            this.modalKeydownHandler = (event) => {
                if (event.key === 'Escape' && this.showCreateModal) {
                    this.closeCreateModal();
                }
            };
            document.addEventListener('keydown', this.modalKeydownHandler);
        },

        closeCreateModal() {
            this.showCreateModal = false;
            this.resetCreateForm();
            if (this.modalKeydownHandler) {
                document.removeEventListener('keydown', this.modalKeydownHandler);
                this.modalKeydownHandler = null;
            }
        },

        resetCreateForm() {
            this.createForm = {
                name: '',
                slug: '',
                description: '',
                active: true
            };
            this.createFormErrors = {};
            this.createCharCount = 0;
            this.isSubmittingCreate = false;
        },

        generateCreateSlug() {
            if (this.createForm.name) {
                this.createForm.slug = this.slugFromName(this.createForm.name);
            } else {
                this.createForm.slug = '';
            }
        },

        validateCreateField(fieldName) {
            switch (fieldName) {
                case 'name':
                    if (!this.createForm.name || this.createForm.name.trim().length < 2) {
                        this.createFormErrors.name = 'Le nom doit contenir au moins 2 caractères';
                    } else {
                        delete this.createFormErrors.name;
                    }
                    break;
            }
        },

        updateCreateCharCount() {
            this.createCharCount = this.createForm.description.length;
        },

        get isCreateFormValid() {
            return this.createForm.name.trim().length >= 2 && 
                   Object.keys(this.createFormErrors).length === 0;
        },

        async submitCreateForm() {
            this.validateCreateField('name');
            
            if (!this.isCreateFormValid) {
                return;
            }
            
            this.isSubmittingCreate = true;
            
            try {
                const response = await fetch('{{ route('materials.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        name: this.createForm.name.trim(),
                        slug: this.createForm.slug.trim(),
                        description: this.createForm.description.trim(),
                        active: this.createForm.active,
                        color_code: '#4A5568',
                        sort_order: 0
                    })
                });

                const data = await response.json();
                
                if (response.ok && data.success) {
                    const newMaterial = data.material;
                    
                    this.materials.unshift(newMaterial);
                    this.applyFilters();
                    this.closeCreateModal();
                    
                    this.showToast('success', data.message || 'Matériau créé avec succès !');
                } else {
                    if (data.errors) {
                        this.createFormErrors = data.errors;
                    } else {
                        this.showToast('error', data.message || 'Erreur lors de la création du matériau');
                    }
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('error', 'Erreur de connexion. Veuillez réessayer.');
            } finally {
                this.isSubmittingCreate = false;
            }
        },

        // === GESTION DU MODAL D'ÉDITION ===
        openEditModal(material) {
            this.currentEditingMaterial = material;
            this.editForm = {
                id: material.id,
                name: material.name,
                slug: material.slug,
                description: material.description || '',
                active: material.active
            };
            this.editFormErrors = {};
            this.showEditModal = true;
            
            this.modalKeydownHandler = (event) => {
                if (event.key === 'Escape' && this.showEditModal) {
                    this.closeEditModal();
                }
            };
            document.addEventListener('keydown', this.modalKeydownHandler);
        },

        closeEditModal() {
            this.showEditModal = false;
            this.resetEditForm();
            if (this.modalKeydownHandler) {
                document.removeEventListener('keydown', this.modalKeydownHandler);
                this.modalKeydownHandler = null;
            }
        },

        resetEditForm() {
            this.editForm = {
                id: '',
                name: '',
                slug: '',
                description: '',
                active: true
            };
            this.editFormErrors = {};
            this.currentEditingMaterial = null;
            this.isSubmittingEdit = false;
        },

        generateEditSlug() {
            if (this.editForm.name) {
                this.editForm.slug = this.slugFromName(this.editForm.name);
            }
        },

        validateEditField(fieldName) {
            switch (fieldName) {
                case 'name':
                    if (!this.editForm.name || this.editForm.name.trim().length < 2) {
                        this.editFormErrors.name = 'Le nom doit contenir au moins 2 caractères';
                    } else {
                        delete this.editFormErrors.name;
                    }
                    break;
            }
        },

        async submitEditForm() {
            this.validateEditField('name');
            
            if (Object.keys(this.editFormErrors).length > 0) {
                return;
            }

            this.isSubmittingEdit = true;

            try {
                const response = await fetch(`/materials/${this.editForm.id}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        name: this.editForm.name.trim(),
                        slug: this.editForm.slug.trim(),
                        description: this.editForm.description.trim(),
                        active: this.editForm.active
                    })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    // Mettre à jour dans la liste
                    const index = this.materials.findIndex(m => m.id === this.editForm.id);
                    if (index !== -1) {
                        this.materials[index] = data.material;
                    }

                    this.applyFilters();
                    this.closeEditModal();
                    
                    this.showToast('success', data.message || 'Matériau modifié avec succès !');
                } else {
                    if (data.errors) {
                        this.editFormErrors = data.errors;
                    } else {
                        this.showToast('error', data.message || 'Erreur lors de la modification du matériau.');
                    }
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('error', 'Erreur de connexion. Veuillez réessayer.');
            } finally {
                this.isSubmittingEdit = false;
            }
        },

        // === GESTION DU MODAL DE SUPPRESSION ===
        openDeleteModal(material) {
            this.deleteTarget = material;
            this.showDeleteModal = true;
            
            this.modalKeydownHandler = (event) => {
                if (event.key === 'Escape' && this.showDeleteModal) {
                    this.closeDeleteModal();
                }
            };
            document.addEventListener('keydown', this.modalKeydownHandler);
        },

        closeDeleteModal() {
            this.showDeleteModal = false;
            this.deleteTarget = null;
            this.isDeleting = false;
            
            if (this.modalKeydownHandler) {
                document.removeEventListener('keydown', this.modalKeydownHandler);
                this.modalKeydownHandler = null;
            }
        },

        async confirmDelete() {
            if (!this.deleteTarget || this.isDeleting) return;
            
            this.isDeleting = true;
            
            try {
                const response = await fetch(`/materials/${this.deleteTarget.id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    // Supprimer de la liste locale
                    this.materials = this.materials.filter(material => material.id !== this.deleteTarget.id);
                    this.applyFilters();
                    this.closeDeleteModal();
                    
                    this.showToast('success', data.message);
                } else {
                    // Gérer les erreurs (utilisation dans des devis, etc.)
                    this.showToast('error', data.message);
                    
                    if (data.usage_count) {
                        // Si le matériau est utilisé, ne pas fermer le modal pour que l'utilisateur voit l'info
                        // Mais désactiver le bouton supprimer et changer le message
                        this.isDeleting = false;
                    } else {
                        this.closeDeleteModal();
                    }
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('error', 'Erreur de connexion. Veuillez réessayer.');
                this.isDeleting = false;
            }
        },

        // === GESTION DES FILTRES ET TABLEAU ===
        applyFilters() {
            let filtered = [...this.materials];
            
            if (this.filters.search) {
                const search = this.filters.search.toLowerCase();
                filtered = filtered.filter(material => 
                    material.name.toLowerCase().includes(search) ||
                    material.slug.toLowerCase().includes(search) ||
                    (material.description && material.description.toLowerCase().includes(search))
                );
            }
            
            if (this.filters.active !== '') {
                const isActive = this.filters.active === 'true';
                filtered = filtered.filter(material => material.active === isActive);
            }
            
            if (this.filters.has_pricing !== '') {
                if (this.filters.has_pricing === 'complete') {
                    filtered = filtered.filter(material => 
                        material.sheet_prices_count > 0 && material.cutting_fees_count > 0
                    );
                } else if (this.filters.has_pricing === 'incomplete') {
                    filtered = filtered.filter(material => 
                        material.sheet_prices_count === 0 || material.cutting_fees_count === 0
                    );
                }
            }
            
            filtered.sort((a, b) => {
                let aVal = a[this.sortField];
                let bVal = b[this.sortField];
                
                if (this.sortField === 'created_at' || this.sortField === 'updated_at') {
                    aVal = new Date(aVal);
                    bVal = new Date(bVal);
                }
                
                if (this.sortDirection === 'asc') {
                    return aVal > bVal ? 1 : -1;
                } else {
                    return aVal < bVal ? 1 : -1;
                }
            });
            
            this.filteredMaterials = filtered;
            this.updateActiveFilters();
            this.updatePagination();
        },
        
        updateActiveFilters() {
            this.activeFilters = [];
            
            if (this.filters.search) {
                this.activeFilters.push({
                    key: 'search',
                    label: `Recherche: "${this.filters.search}"`
                });
            }
            
            if (this.filters.active !== '') {
                this.activeFilters.push({
                    key: 'active',
                    label: `Statut: ${this.filters.active === 'true' ? 'Actifs' : 'Inactifs'}`
                });
            }
            
            if (this.filters.has_pricing !== '') {
                const labels = {
                    'complete': 'Tarification complète',
                    'incomplete': 'Tarification incomplète'
                };
                this.activeFilters.push({
                    key: 'has_pricing',
                    label: `Tarification: ${labels[this.filters.has_pricing]}`
                });
            }
        },
        
        removeFilter(key) {
            this.filters[key] = '';
            this.applyFilters();
        },
        
        clearFilters() {
            this.filters = {
                search: '',
                active: '',
                has_pricing: ''
            };
            this.applyFilters();
        },
        
        hasActiveFilters() {
            return this.activeFilters.length > 0;
        },
        
        sortBy(field) {
            if (this.sortField === field) {
                this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
            } else {
                this.sortField = field;
                this.sortDirection = 'asc';
            }
            this.applyFilters();
        },
        
        // === PAGINATION ===
        updatePagination() {
            this.totalPages = Math.ceil(this.filteredMaterials.length / this.perPage);
            this.currentPage = Math.min(this.currentPage, this.totalPages || 1);
            
            const start = (this.currentPage - 1) * this.perPage;
            const end = start + this.perPage;
            this.paginatedMaterials = this.filteredMaterials.slice(start, end);
        },
        
        goToPage(page) {
            const pageNum = parseInt(page);
            if (isNaN(pageNum) || pageNum < 1 || pageNum > this.totalPages) {
                return;
            }
            
            this.currentPage = pageNum;
            this.jumpToPage = null;
            this.updatePagination();
        },
        
        previousPage() {
            if (this.currentPage > 1) {
                this.currentPage--;
                this.updatePagination();
            }
        },
        
        nextPage() {
            if (this.currentPage < this.totalPages) {
                this.currentPage++;
                this.updatePagination();
            }
        },
        
        get visiblePages() {
            const pages = [];
            const start = Math.max(1, this.currentPage - 2);
            const end = Math.min(this.totalPages, this.currentPage + 2);
            
            for (let i = start; i <= end; i++) {
                pages.push(i);
            }
            
            return pages;
        },
        
        // === SÉLECTION ===
        toggleSelectAll() {
            if (this.selectedMaterials.length === this.filteredMaterials.length) {
                this.selectedMaterials = [];
            } else {
                this.selectedMaterials = this.filteredMaterials.map(material => material.id);
            }
        },
        
        // === SYSTÈME DE NOTIFICATIONS TOAST ===
        showToast(type, message) {
            switch(type) {
                case 'success':
                    showSuccessToast('Succès', message);
                    break;
                case 'error':
                    showErrorToast('Erreur', message);
                    break;
                case 'warning':
                    showWarningToast('Attention', message);
                    break;
                default:
                    showInfoToast('Information', message);
            }
        },

        // === ACTIONS INDIVIDUELLES ===
        async toggleStatus(materialId, newStatus) {
            try {
                const response = await fetch(`/materials/${materialId}/toggle-status`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();

                if (data.success) {
                    // Mettre à jour le statut dans la liste locale
                    const materialIndex = this.materials.findIndex(m => m.id === materialId);
                    
                    if (materialIndex !== -1) {
                        this.materials[materialIndex] = data.material;
                    }
                    
                    this.applyFilters();
                    
                    this.showToast('success', `Matériau ${data.material.active ? 'activé' : 'désactivé'} avec succès`);
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('error', 'Erreur lors du changement de statut');
            }
        },
        
        // === ACTIONS GROUPÉES ===
        bulkActivate() {
            this.bulkAction('activate');
        },
        
        bulkDeactivate() {
            this.bulkAction('deactivate');
        },
        
        bulkDelete() {
            if (confirm(`Êtes-vous sûr de vouloir supprimer ${this.selectedMaterials.length} matériau(x) ?`)) {
                this.bulkAction('delete');
            }
        },
        
        async bulkAction(action) {
            try {
                const response = await fetch('/materials/bulk-action', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        action: action,
                        materials: this.selectedMaterials
                    })
                });

                const data = await response.json();

                if (data.success) {
                    // Recharger les données depuis le serveur ou mettre à jour localement
                    // selon l'action effectuée
                    if (action === 'delete') {
                        this.materials = this.materials.filter(m => !this.selectedMaterials.includes(m.id));
                    } else if (action === 'activate') {
                        this.selectedMaterials.forEach(id => {
                            const material = this.materials.find(m => m.id === id);
                            if (material) material.active = true;
                        });
                    } else if (action === 'deactivate') {
                        this.selectedMaterials.forEach(id => {
                            const material = this.materials.find(m => m.id === id);
                            if (material) material.active = false;
                        });
                    }
                    
                    this.selectedMaterials = [];
                    this.applyFilters();
                    this.showToast('success', data.message);
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('error', 'Erreur lors de l\'opération');
            }
        },

        // === UTILITAIRES ===
        slugFromName(text) {
            return text
                .toLowerCase()
                .trim()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/[^a-z0-9\s-]/g, '')
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-')
                .replace(/^-|-$/g, '');
        },

        truncateText(text, limit) {
            if (!text) return '';
            return text.length > limit ? text.substring(0, limit) + '...' : text;
        }
    }
}
</script>
@endsection