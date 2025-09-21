{{-- resources/views/materials/index.blade.php --}}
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
    
    .material-color-badge {
        transition: all 0.2s ease;
        transform: scale(1);
    }
    
    .material-color-badge:hover {
        transform: scale(1.1);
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
</style>
@endpush

@section('content')
<div class="space-y-6" x-data="materialsIndex()" x-init="init()">
    
    {{-- Header avec statistiques --}}
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        {{-- Titre principal --}}
        <div class="lg:col-span-2">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Gestion des Matériaux</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-400">
                <span x-text="filteredMaterials.length"></span> matériaux affichés sur {{ $materials->total() }} au total
            </p>
        </div>
        
        {{-- Statistiques rapides --}}
        <div class="lg:col-span-2 grid grid-cols-2 gap-4">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center">
                    <div class="p-2 bg-blue-100 dark:bg-blue-900/30 rounded-lg">
                        <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $materials->total() }}</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Total matériaux</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center">
                    <div class="p-2 bg-green-100 dark:bg-green-900/30 rounded-lg">
                        <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $materials->where('active', true)->count() }}</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Matériaux actifs</p>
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
            
            {{-- Bouton créer matériau --}}
            <a href="{{ route('materials.create') }}" 
               class="flex items-center space-x-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                <span>Nouveau Matériau</span>
            </a>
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
                    <option value="">Tous les statuts</option>
                    <option value="true">Actifs uniquement</option>
                    <option value="false">Inactifs uniquement</option>
                </select>
            </div>

            {{-- Filtre tarification --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Tarification
                </label>
                <select x-model="filters.hasPricing" 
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

    {{-- Sélection en lot --}}
    <div x-show="selectedMaterials.length > 0" 
         x-transition
         class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-xl p-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <span class="text-sm font-medium text-blue-900 dark:text-blue-300">
                    <span x-text="selectedMaterials.length"></span> matériau(x) sélectionné(s)
                </span>
            </div>
            <div class="flex space-x-2">
                <button @click="clearSelection()" 
                        class="px-3 py-1 text-sm text-gray-700 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 rounded-lg transition-colors">
                    Annuler
                </button>
            </div>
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
                        {{-- <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Couleur
                        </th> --}}
                        <th @click="sortBy('name')" 
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center space-x-1">
                                <span>Matériau</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </div>
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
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
                        {{-- <th @click="sortBy('sort_order')" 
                            class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center justify-center space-x-1">
                                <span>Ordre</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </div>
                        </th> --}}
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    <template x-for="material in paginatedMaterials" :key="material.id">
                        <tr class="table-row">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <label class="flex items-center">
                                    <input type="checkbox" 
                                           :value="material.id"
                                           x-model="selectedMaterials"
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                </label>
                            </td>
                            
                            {{-- Couleur --}}
                            {{-- <td class="px-6 py-4 whitespace-nowrap">
                                <div class="material-color-badge w-8 h-8 rounded-full border-2 border-gray-200 dark:border-gray-600"
                                     :style="`background-color: ${material.color_code}`"
                                     :title="material.color_code">
                                </div>
                            </td> --}}

                            {{-- Nom et description --}}
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-8 w-8">
                                        <div class="h-8 w-8 rounded-lg bg-gray-100 dark:bg-gray-700 flex items-center justify-center">
                                            <svg class="h-4 w-4 text-gray-600 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="ml-3">
                                        <div class="text-sm font-medium text-gray-900 dark:text-white">
                                            <a :href="`/materials/${material.id}`" class="hover:text-blue-600 dark:hover:text-blue-400" x-text="material.name"></a>
                                        </div>
                                        <div class="text-sm text-gray-500 dark:text-gray-400" x-text="material.description" x-show="material.description"></div>
                                        <div class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                                            <span class="inline-flex items-center">
                                                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path>
                                                </svg>
                                                <span x-text="material.slug"></span>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- Statut --}}
                            <td class="px-6 py-4 whitespace-nowrap">
                                <button @click="toggleStatus(material)" 
                                        class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full transition-colors"
                                        :class="material.active ? 'bg-green-100 text-green-800 hover:bg-green-200 dark:bg-green-900/20 dark:text-green-300 dark:hover:bg-green-900/40' : 'bg-gray-100 text-gray-800 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600'">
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
                                      :class="material.sheet_prices_count > 0 ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300'">
                                    <span x-text="material.sheet_prices_count"></span>
                                </span>
                            </td>

                            {{-- Forfaits découpe --}}
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full"
                                      :class="material.cutting_fees_count > 0 ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300'">
                                    <span x-text="material.cutting_fees_count"></span>
                                </span>
                            </td>

                            {{-- Utilisation en devis --}}
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full"
                                      :class="material.quote_lines_count > 0 ? 'bg-purple-100 text-purple-800 dark:bg-purple-900/20 dark:text-purple-300' : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300'">
                                    <span x-text="material.quote_lines_count"></span>
                                </span>
                            </td>

                            {{-- Ordre --}}
                            {{-- <td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-500 dark:text-gray-400">
                                <span x-text="material.sort_order"></span>
                            </td> --}}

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
                                    <a :href="`/materials/${material.id}/edit`" 
                                       class="text-yellow-600 hover:text-yellow-900 dark:text-yellow-400 dark:hover:text-yellow-200"
                                       title="Modifier">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </a>
                                    <button @click="deleteMaterial(material.id)" 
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
                <a href="{{ route('materials.create') }}" 
                   class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    Nouveau Matériau
                </a>
            </div>
        </div>
    </div>

    {{-- Pagination --}}
    <div x-show="filteredMaterials.length > perPage" 
         x-transition
         class="flex items-center justify-between px-4 py-3 bg-white dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 sm:px-6 rounded-xl border border-gray-200 dark:border-gray-700">
        <div class="flex-1 flex justify-between sm:hidden">
            <button @click="previousPage()" 
                    :disabled="currentPage === 1"
                    class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                Précédent
            </button>
            <button @click="nextPage()" 
                    :disabled="currentPage === totalPages"
                    class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                Suivant
            </button>
        </div>
        <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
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
            <div>
                <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
                    <button @click="previousPage()" 
                            :disabled="currentPage === 1"
                            class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm font-medium text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                        </svg>
                    </button>
                    
                    <template x-for="page in visiblePages" :key="page">
                        <button @click="goToPage(page)" 
                                :class="page === currentPage ? 'bg-blue-50 border-blue-500 text-blue-600 dark:bg-blue-900/20 dark:border-blue-400 dark:text-blue-300' : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-600 dark:text-gray-400 dark:hover:bg-gray-700'"
                                class="relative inline-flex items-center px-4 py-2 border text-sm font-medium"
                                x-text="page"></button>
                    </template>
                    
                    <button @click="nextPage()" 
                            :disabled="currentPage === totalPages"
                            class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm font-medium text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"></path>
                        </svg>
                    </button>
                </nav>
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
            'created_at' => $material->created_at->toISOString()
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
            hasPricing: ''
        },
        
        // Affichage des filtres
        showFilters: false,
        
        // État de tri
        sortField: 'sort_order',
        sortDirection: 'asc',
        
        // État de pagination
        currentPage: 1,
        perPage: 10,
        
        // Sélection
        selectedMaterials: [],
        
        // Données calculées
        filteredMaterials: [],
        paginatedMaterials: [],
        totalPages: 0,
        activeFilters: [],
        
        // Initialisation
        init() {
            this.applyFilters();
        },
        
        // Application des filtres
        applyFilters() {
            let filtered = [...this.materials];
            
            // Recherche textuelle
            if (this.filters.search) {
                const search = this.filters.search.toLowerCase();
                filtered = filtered.filter(material => 
                    material.name.toLowerCase().includes(search) ||
                    material.slug.toLowerCase().includes(search) ||
                    (material.description && material.description.toLowerCase().includes(search))
                );
            }
            
            // Filtre statut
            if (this.filters.active !== '') {
                const isActive = this.filters.active === 'true';
                filtered = filtered.filter(material => material.active === isActive);
            }
            
            // Filtre tarification
            if (this.filters.hasPricing) {
                if (this.filters.hasPricing === 'complete') {
                    filtered = filtered.filter(material => 
                        material.sheet_prices_count > 0 && material.cutting_fees_count > 0
                    );
                } else if (this.filters.hasPricing === 'incomplete') {
                    filtered = filtered.filter(material => 
                        material.sheet_prices_count === 0 || material.cutting_fees_count === 0
                    );
                }
            }
            
            // Tri
            filtered.sort((a, b) => {
                let aVal = a[this.sortField];
                let bVal = b[this.sortField];
                
                if (this.sortField === 'created_at') {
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
        
        // Mise à jour des filtres actifs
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
            
            if (this.filters.hasPricing) {
                this.activeFilters.push({
                    key: 'hasPricing',
                    label: `Tarification: ${this.filters.hasPricing === 'complete' ? 'Complète' : 'Incomplète'}`
                });
            }
        },
        
        // Suppression d'un filtre
        removeFilter(key) {
            this.filters[key] = '';
            this.applyFilters();
        },
        
        // Réinitialisation des filtres
        clearFilters() {
            this.filters = {
                search: '',
                active: '',
                hasPricing: ''
            };
            this.applyFilters();
        },
        
        // Vérification si des filtres sont actifs
        hasActiveFilters() {
            return this.activeFilters.length > 0;
        },
        
        // Tri
        sortBy(field) {
            if (this.sortField === field) {
                this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
            } else {
                this.sortField = field;
                this.sortDirection = 'asc';
            }
            this.applyFilters();
        },
        
        // Pagination
        updatePagination() {
            this.totalPages = Math.ceil(this.filteredMaterials.length / this.perPage);
            this.currentPage = Math.min(this.currentPage, this.totalPages || 1);
            
            const start = (this.currentPage - 1) * this.perPage;
            const end = start + this.perPage;
            this.paginatedMaterials = this.filteredMaterials.slice(start, end);
        },
        
        goToPage(page) {
            this.currentPage = page;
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
        
        // Sélection
        toggleSelectAll() {
            if (this.selectedMaterials.length === this.filteredMaterials.length) {
                this.selectedMaterials = [];
            } else {
                this.selectedMaterials = this.filteredMaterials.map(material => material.id);
            }
        },
        
        clearSelection() {
            this.selectedMaterials = [];
        },
        
        // Actions individuelles
        toggleStatus(material) {
            fetch(`/materials/${material.id}/toggle-status`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    material.active = data.active;
                    this.applyFilters();
                    
                    if (window.showNotification) {
                        window.showNotification('success', data.message);
                    }
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                if (window.showNotification) {
                    window.showNotification('error', 'Erreur lors du changement de statut');
                }
            });
        },
        
        deleteMaterial(id) {
            const material = this.materials.find(m => m.id === id);
            let message = `Êtes-vous sûr de vouloir supprimer le matériau "${material.name}" ?`;
            
            if (material.quote_lines_count > 0) {
                message += '\n\nAttention : Ce matériau est utilisé dans des devis existants.';
            }
            
            if (confirm(message)) {
                fetch(`/materials/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                })
                .then(response => {
                    if (response.ok) {
                        this.materials = this.materials.filter(material => material.id !== id);
                        this.applyFilters();
                        
                        if (window.showNotification) {
                            window.showNotification('success', 'Matériau supprimé avec succès');
                        }
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    if (window.showNotification) {
                        window.showNotification('error', 'Erreur lors de la suppression');
                    }
                });
            }
        },
        
        // Actions groupées
        bulkActivate() {
            this.bulkAction('activate');
        },
        
        bulkDeactivate() {
            this.bulkAction('deactivate');
        },
        
        bulkDelete() {
            if (confirm(`Êtes-vous sûr de vouloir supprimer ${this.selectedMaterials.length} matériau(x) ?\n\nCette action est irréversible.`)) {
                this.bulkAction('delete');
            }
        },
        
        bulkAction(action) {
            fetch('/materials/bulk-action', {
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
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Mise à jour des données selon l'action
                    if (action === 'delete') {
                        this.materials = this.materials.filter(material => !this.selectedMaterials.includes(material.id));
                    } else {
                        const isActive = action === 'activate';
                        this.materials.forEach(material => {
                            if (this.selectedMaterials.includes(material.id)) {
                                material.active = isActive;
                            }
                        });
                    }
                    
                    this.selectedMaterials = [];
                    this.applyFilters();
                    
                    if (window.showNotification) {
                        window.showNotification('success', data.message);
                    }
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                if (window.showNotification) {
                    window.showNotification('error', 'Erreur lors de l\'opération');
                }
            });
        }
    }
}
</script>
@endsection