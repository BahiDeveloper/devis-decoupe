{{-- resources/views/sheet-sizes/index.blade.php - AVEC MODALS DE CRÉATION ET ÉDITION --}}
@extends('layouts.app')

@section('title', 'Gestion des Tailles de Feuilles')
@section('meta_description', 'Gestion complète des tailles de feuilles pour découpe laser DYM')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Tailles Feuilles', 'url' => '#']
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
    
    .size-badge {
        transition: all 0.2s ease;
        transform: scale(1);
    }
    
    .size-badge:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }
    
    .table-row {
        transition: all 0.2s ease;
    }
    
    .table-row:hover {
        background-color: rgba(16, 185, 129, 0.05);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }
    
    .dark .table-row:hover {
        background-color: rgba(16, 185, 129, 0.1);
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
        background: linear-gradient(135deg, #10b981 0%, #065f46 100%);
    }

    .stat-card:nth-child(2) {
        background: linear-gradient(135deg, #3b82f6 0%, #1e40af 100%);
    }

    .stat-card:nth-child(3) {
        background: linear-gradient(135deg, #8b5cf6 0%, #5b21b6 100%);
    }

    .stat-card:nth-child(4) {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    }

    .stat-card:nth-child(5) {
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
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
        border-color: #10b981;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
    }

    .input-field.error {
        border-color: #ef4444;
        box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
    }

    .btn-primary {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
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
        box-shadow: 0 8px 16px rgba(16, 185, 129, 0.3);
    }

    .btn-primary:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    /* Toast notifications */
    .toast {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        min-width: 300px;
        max-width: 500px;
        padding: 16px;
        border-radius: 8px;
        color: white;
        font-weight: 500;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        transform: translateX(100%);
        transition: transform 0.3s ease-in-out;
    }

    .toast.show {
        transform: translateX(0);
    }

    .toast.success {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    }

    .toast.error {
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    }

    .toast.warning {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    }

    .fade-in {
        animation: fadeIn 0.3s ease-in;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .format-badge {
        padding: 0.25rem 0.5rem;
        border-radius: 0.375rem;
        font-size: 0.75rem;
        font-weight: 500;
    }

    .format-small { @apply bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300; }
    .format-medium { @apply bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300; }
    .format-large { @apply bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300; }
    .format-unknown { @apply bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300; }
</style>
@endpush

@section('content')
<div class="space-y-6" x-data="sheetSizesIndex()" x-init="init()">
    
    {{-- Header avec statistiques --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Titre principal --}}
        <div class="lg:col-span-1">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Tailles de Feuilles</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-400">
                <span x-text="filteredSizes.length"></span> tailles affichées sur {{ $sheetSizes->total() }} au total
            </p>
        </div>
        
        {{-- Statistiques rapides --}}
        <div class="lg:col-span-2 grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="stat-card rounded-lg p-4 text-white">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-2xl font-bold">{{ number_format($stats['total_sizes']) }}</p>
                        <p class="text-sm opacity-90">Total tailles</p>
                    </div>
                    <div class="p-2 bg-white bg-opacity-20 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"></path>
                        </svg>
                    </div>
                </div>
            </div>
            
            <div class="stat-card rounded-lg p-4 text-white">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-2xl font-bold">{{ number_format($stats['active_sizes']) }}</p>
                        <p class="text-sm opacity-90">Tailles actives</p>
                    </div>
                    <div class="p-2 bg-white bg-opacity-20 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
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
                      class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300"
                      x-text="activeFilters.length"></span>
            </button>
        </div>
        
        <div class="mt-4 lg:mt-0 flex items-center space-x-3">
            {{-- Actions groupées --}}
            <div x-show="selectedSizes.length > 0" 
                 x-transition
                 class="flex items-center space-x-2">
                <button @click="bulkUpdate()" 
                        class="flex items-center space-x-2 px-3 py-1 text-sm text-green-700 bg-green-100 hover:bg-green-200 dark:bg-green-900/20 dark:text-green-400 dark:hover:bg-green-900/40 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                    <span>Modifier</span>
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
            
            {{-- Bouton créer taille (modal) --}}
            <button @click="openCreateModal()" 
                    class="flex items-center space-x-2 px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                <span>Nouvelle Taille</span>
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
                           placeholder="Désignation, dimensions..."
                           class="block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500">
                </div>
            </div>

            {{-- Filtre statut --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Statut
                </label>
                <select x-model="filters.active" 
                        @change="applyFilters()"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                    <option value="">Tous</option>
                    <option value="true">Actifs</option>
                    <option value="false">Inactifs</option>
                </select>
            </div>

            {{-- Filtre format --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Format
                </label>
                <select x-model="filters.format_type" 
                        @change="applyFilters()"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500">
                    <option value="">Tous</option>
                    <option value="small">Petit (< 2m²)</option>
                    <option value="medium">Moyen (2-6m²)</option>
                    <option value="large">Grand (> 6m²)</option>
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
                <span class="filter-chip inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300">
                    <span x-text="filter.label"></span>
                    <button @click="removeFilter(filter.key)" class="ml-2 text-green-600 hover:text-green-800 dark:text-green-400 dark:hover:text-green-200">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                        </svg>
                    </button>
                </span>
            </template>
        </div>
    </div>

    {{-- Table des tailles --}}
    <div class="table-container overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-6 py-3 text-left">
                            <label class="flex items-center">
                                <input type="checkbox" 
                                       :checked="selectedSizes.length === filteredSizes.length && filteredSizes.length > 0"
                                       @change="toggleSelectAll()"
                                       class="rounded border-gray-300 text-green-600 focus:ring-green-500">
                            </label>
                        </th>
                        <th @click="sortBy('designation')" 
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center space-x-1">
                                <span>Désignation</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </div>
                        </th>
                        <th @click="sortBy('width_mm')" 
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center space-x-1">
                                <span>Dimensions</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </div>
                        </th>
                        {{-- <th @click="sortBy('surface_m2')" 
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center space-x-1">
                                <span>Surface</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </div>
                        </th> --}}
                        {{-- <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Format
                        </th> --}}
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Statut
                        </th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    <template x-for="size in paginatedSizes" :key="size.id">
                        <tr class="table-row fade-in">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <label class="flex items-center">
                                    <input type="checkbox" 
                                           :value="size.id"
                                           x-model="selectedSizes"
                                           class="rounded border-gray-300 text-green-600 focus:ring-green-500">
                                </label>
                            </td>
                            
                            {{-- Désignation --}}
                            <td class="px-6 py-4">
                                <div class="text-sm font-medium text-gray-900 dark:text-white" x-text="size.designation"></div>
                                <div class="text-xs text-gray-500 dark:text-gray-400" x-text="`Ratio: ${size.aspect_ratio || 'N/A'}`"></div>
                            </td>

                            {{-- Dimensions --}}
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold text-gray-900 dark:text-white" x-text="`${size.width_mm}mm × ${size.height_mm}mm`"></div>
                                <div class="text-xs text-gray-500 dark:text-gray-400" x-text="`${(size.width_mm/1000).toFixed(1)}m × ${(size.height_mm/1000).toFixed(1)}m`"></div>
                            </td>

                            {{-- Surface --}}
                            {{-- <td class="px-6 py-4 whitespace-nowrap">
                                <div class="size-badge">
                                    <div class="text-sm font-bold text-gray-900 dark:text-white" x-text="`${size.surface_m2.toFixed(2)} m²`"></div>
                                </div>
                            </td> --}}

                            {{-- Format --}}
                            {{-- <td class="px-6 py-4 whitespace-nowrap text-center">
                                <span class="format-badge" 
                                      :class="{
                                          'format-small': size.format_type === 'small',
                                          'format-medium': size.format_type === 'medium', 
                                          'format-large': size.format_type === 'large',
                                          'format-unknown': size.format_type === 'unknown'
                                      }"
                                      x-text="getFormatLabel(size.format_type)">
                                </span>
                            </td> --}}

                            {{-- Statut --}}
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full"
                                      :class="size.active ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300' : 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300'">
                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path x-show="size.active" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        <path x-show="!size.active" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <span x-text="size.active ? 'Actif' : 'Inactif'"></span>
                                </span>
                            </td>

                            {{-- Actions --}}
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex items-center justify-end space-x-2">
                                    {{-- <a :href="`/sheet-sizes/${size.id}`" 
                                       class="text-green-600 hover:text-green-900 dark:text-green-400 dark:hover:text-green-200"
                                       title="Voir">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a> --}}
                                     
                                    <button @click="openEditModal(size.id)" 
                                            class="text-yellow-600 hover:text-yellow-900 dark:text-yellow-400 dark:hover:text-yellow-200"
                                            title="Modifier">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </button>

                                    <button @click="openDeleteModal(size)"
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
        <div x-show="filteredSizes.length === 0" 
             class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Aucune taille trouvée</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                <span x-show="!hasActiveFilters()">Commencez par créer une nouvelle taille.</span>
                <span x-show="hasActiveFilters()">Essayez de modifier vos filtres de recherche.</span>
            </p>
            <div class="mt-6" x-show="!hasActiveFilters()">
                <button @click="openCreateModal()" 
                        class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    Nouvelle Taille
                </button>
            </div>
        </div>
    </div>

    {{-- Pagination complète (même code que pour les prix) --}}
    <div x-show="filteredSizes.length > perPage" 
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
                    <span class="font-medium" x-text="Math.min(currentPage * perPage, filteredSizes.length)"></span>
                    sur 
                    <span class="font-medium" x-text="filteredSizes.length"></span>
                    résultats
                </p>
            </div>
            
            <div class="flex items-center space-x-2">
                {{-- Page size selector --}}
                <div class="flex items-center space-x-2">
                    <label class="text-sm text-gray-700 dark:text-gray-300">Afficher:</label>
                    <select x-model="perPage" 
                            @change="updatePagination()"
                            class="text-sm border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-2 py-1 focus:outline-none focus:ring-2 focus:ring-green-500">
                        <option value="10">10</option>
                        <option value="15">15</option>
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
                                    'bg-green-50 border-green-500 text-green-600 dark:bg-green-900/20 dark:border-green-400 dark:text-green-300 relative inline-flex items-center px-4 py-2 border text-sm font-medium' : 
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
                           class="w-16 text-sm border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-2 py-1 focus:outline-none focus:ring-2 focus:ring-green-500"
                           placeholder="1">
                    <button @click="goToPage(parseInt(jumpToPage))"
                            :disabled="!jumpToPage || jumpToPage < 1 || jumpToPage > totalPages"
                            class="px-2 py-1 text-sm bg-green-600 text-white rounded-md hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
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
                            Créer une nouvelle taille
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
                    
                    {{-- Désignation --}}
                    <div class="mb-4">
                        <label for="modal_designation" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Désignation <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               id="modal_designation"
                               x-model="createForm.designation"
                               @input="extractDimensionsFromDesignation()"
                               class="input-field" 
                               :class="{ 'error': createFormErrors.designation }"
                               placeholder="Ex: 1m×2m, 1.5m×3m, 1200×2400"
                               required>
                        <div x-show="createFormErrors.designation" 
                             class="text-red-500 text-sm mt-1" 
                             x-text="createFormErrors.designation"></div>
                        <div class="text-gray-500 text-xs mt-1">Formats supportés: "1m×2m", "1.5m×3m" ou "1200×2400"</div>
                    </div>

                    {{-- Dimensions en grille --}}
                    <div class="grid grid-cols-2 gap-4 mb-4">
                        {{-- Largeur --}}
                        {{-- <div>
                            <label for="modal_width_mm" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Largeur (mm) <span class="text-red-500">*</span>
                            </label>
                            <input type="number" 
                                   id="modal_width_mm"
                                   x-model="createForm.width_mm"
                                   @input="calculateModalPreview()"
                                   step="1" 
                                   min="100" 
                                   max="5000"
                                   class="input-field" 
                                   :class="{ 'error': createFormErrors.width_mm }"
                                   placeholder="Ex: 1000"
                                   required>
                            <div x-show="createFormErrors.width_mm" 
                                 class="text-red-500 text-sm mt-1" 
                                 x-text="createFormErrors.width_mm"></div>
                        </div> --}}
                        <div>
                            <label for="modal_width_mm" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Largeur (mm)
                            </label>
                            <input type="number" 
                                id="modal_width_mm"
                                x-model="createForm.width_mm"
                                @input="calculateModalPreview()"
                                step="1" 
                                min="100" 
                                max="5000"
                                class="input-field" 
                                :class="{ 'error': createFormErrors.width_mm }"
                                placeholder="Ex: 1000">
                            <div x-show="createFormErrors.width_mm" 
                                class="text-red-500 text-sm mt-1" 
                                x-text="createFormErrors.width_mm"></div>
                        </div>
    
                        {{-- Hauteur --}}
                        {{-- <div>
                            <label for="modal_height_mm" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Hauteur (mm) <span class="text-red-500">*</span>
                            </label>
                            <input type="number" 
                                   id="modal_height_mm"
                                   x-model="createForm.height_mm"
                                   @input="calculateModalPreview()"
                                   step="1" 
                                   min="100" 
                                   max="5000"
                                   class="input-field" 
                                   :class="{ 'error': createFormErrors.height_mm }"
                                   placeholder="Ex: 2000"
                                   required>
                            <div x-show="createFormErrors.height_mm" 
                                 class="text-red-500 text-sm mt-1" 
                                 x-text="createFormErrors.height_mm"></div>
                        </div> --}}

                        <div>
                            <label for="modal_height_mm" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Hauteur (mm)
                            </label>
                            <input type="number" 
                                id="modal_height_mm"
                                x-model="createForm.height_mm"
                                @input="calculateModalPreview()"
                                step="1" 
                                min="100" 
                                max="5000"
                                class="input-field" 
                                :class="{ 'error': createFormErrors.height_mm }"
                                placeholder="Ex: 2000">
                            <div x-show="createFormErrors.height_mm" 
                                class="text-red-500 text-sm mt-1" 
                                x-text="createFormErrors.height_mm"></div>
                        </div>
                    </div>

                    {{-- Aperçu des propriétés calculées --}}
                    {{-- <div x-show="showModalPreview" 
                         x-transition
                         class="mb-4 p-4 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-800">
                        <h4 class="font-medium text-green-900 dark:text-green-300 mb-2">Propriétés calculées</h4>
                        <div class="grid grid-cols-2 gap-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-green-700 dark:text-green-400">Surface:</span>
                                <span class="font-semibold text-green-900 dark:text-green-300" x-text="`${modalPreview.surface} m²`"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-green-700 dark:text-green-400">Format:</span>
                                <span class="font-semibold text-green-900 dark:text-green-300" x-text="getFormatLabel(modalPreview.formatType)"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-green-700 dark:text-green-400">Ratio:</span>
                                <span class="font-semibold text-green-900 dark:text-green-300" x-text="modalPreview.aspectRatio"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-green-700 dark:text-green-400">Dimensions:</span>
                                <span class="font-semibold text-green-900 dark:text-green-300" x-text="`${modalPreview.width}m × ${modalPreview.height}m`"></span>
                            </div>
                        </div>
                    </div> --}}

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
                                Créer la taille
                            </span>
                            <span x-show="isSubmittingCreate">
                                <svg class="w-4 h-4 mr-2 inline animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path>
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
                            Modifier la taille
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
                    
                    {{-- Désignation --}}
                    <div class="mb-4">
                        <label for="edit_designation" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Désignation <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               id="edit_designation"
                               x-model="editForm.designation"
                               @input="extractEditDimensionsFromDesignation()"
                               class="input-field" 
                               :class="{ 'error': editFormErrors.designation }"
                               placeholder="Ex: 1m×2m, 1.5m×3m, 1200×2400"
                               required>
                        <div x-show="editFormErrors.designation" 
                             class="text-red-500 text-sm mt-1" 
                             x-text="editFormErrors.designation"></div>
                        <div class="text-gray-500 text-xs mt-1">Formats supportés: "1m×2m", "1.5m×3m" ou "1200×2400"</div>
                    </div>

                    {{-- Dimensions en grille --}}
                    <div class="grid grid-cols-2 gap-4 mb-4">
                        {{-- Largeur --}}
                        <div>
                            <label for="edit_width_mm" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Largeur (mm)
                            </label>
                            <input type="number" 
                                   id="edit_width_mm"
                                   x-model="editForm.width_mm"
                                   @input="calculateEditPreview()"
                                   step="1" 
                                   min="100" 
                                   max="5000"
                                   class="input-field" 
                                   :class="{ 'error': editFormErrors.width_mm }"
                                   >
                            <div x-show="editFormErrors.width_mm" 
                                 class="text-red-500 text-sm mt-1" 
                                 x-text="editFormErrors.width_mm"></div>
                        </div>

                        {{-- Hauteur --}}
                        <div>
                            <label for="edit_height_mm" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Hauteur (mm)
                            </label>
                            <input type="number" 
                                   id="edit_height_mm"
                                   x-model="editForm.height_mm"
                                   @input="calculateEditPreview()"
                                   step="1" 
                                   min="100" 
                                   max="5000"
                                   class="input-field" 
                                   :class="{ 'error': editFormErrors.height_mm }"
                                   >
                            <div x-show="editFormErrors.height_mm" 
                                 class="text-red-500 text-sm mt-1" 
                                 x-text="editFormErrors.height_mm"></div>
                        </div>
                    </div>

                    {{-- Statut --}}
                    <div class="mb-4">
                        <label for="edit_active" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Statut
                        </label>
                        <select id="edit_active" 
                                x-model="editForm.active"
                                class="input-field">
                            <option value="true">Actif</option>
                            <option value="false">Inactif</option>
                        </select>
                    </div>

                    {{-- Aperçu des propriétés calculées --}}
                    {{-- <div x-show="showEditPreview" 
                         x-transition
                         class="mb-4 p-4 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-800">
                        <h4 class="font-medium text-green-900 dark:text-green-300 mb-2">Propriétés calculées</h4>
                        <div class="grid grid-cols-2 gap-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-green-700 dark:text-green-400">Surface:</span>
                                <span class="font-semibold text-green-900 dark:text-green-300" x-text="`${editPreview.surface} m²`"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-green-700 dark:text-green-400">Format:</span>
                                <span class="font-semibold text-green-900 dark:text-green-300" x-text="getFormatLabel(editPreview.formatType)"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-green-700 dark:text-green-400">Ratio:</span>
                                <span class="font-semibold text-green-900 dark:text-green-300" x-text="editPreview.aspectRatio"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-green-700 dark:text-green-400">Dimensions:</span>
                                <span class="font-semibold text-green-900 dark:text-green-300" x-text="`${editPreview.width}m × ${editPreview.height}m`"></span>
                            </div>
                        </div>
                    </div> --}}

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
                                Modifier
                            </span>
                            <span x-show="isSubmittingEdit">
                                <svg class="w-4 h-4 mr-2 inline animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path>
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
                        {{-- Informations de la taille à supprimer --}}
                        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 border-l-4 border-red-500">
                            <div>
                                <p class="font-medium text-gray-900 dark:text-white" x-text="deleteTarget?.designation || 'N/A'"></p>
                                {{-- <p class="text-sm text-gray-600 dark:text-gray-400" x-text="`Dimensions: ${deleteTarget?.width_mm || 'N/A'}mm × ${deleteTarget?.height_mm || 'N/A'}mm`"></p> --}}
                                {{-- <p class="text-sm text-gray-600 dark:text-gray-400" x-text="`Surface: ${deleteTarget?.surface_m2?.toFixed(2) || 'N/A'} m²`"></p> --}}
                            </div>
                        </div>

                        {{-- Message de confirmation --}}
                        <p class="text-gray-700 dark:text-gray-300">
                            Êtes-vous sûr de vouloir supprimer définitivement cette taille de feuille ?
                        </p>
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
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path>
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
    $sizesData = $sheetSizes->map(function($size) {
        return [
            'id' => $size->id,
            'designation' => $size->designation,
            'width_mm' => $size->width_mm,
            'height_mm' => $size->height_mm,
            'active' => $size->active,
            'surface_m2' => ($size->width_mm && $size->height_mm) ? round(($size->width_mm * $size->height_mm) / 1000000, 3) : 0,
            'format_type' => $size->width_mm && $size->height_mm ? 
                (($size->width_mm * $size->height_mm) / 1000000 < 2 ? 'small' : 
                (($size->width_mm * $size->height_mm) / 1000000 <= 6 ? 'medium' : 'large')) : 'unknown',
            'aspect_ratio' => ($size->width_mm && $size->height_mm && $size->height_mm > 0) ? 
                round($size->width_mm / $size->height_mm, 2) : null,
            'created_at' => $size->created_at->toISOString()
        ];
    })->values();
@endphp

<script>
function sheetSizesIndex() {
    return {
        // Données des tailles depuis la base de données
        sizes: @json($sizesData),
        
        // État des filtres
        filters: {
            search: '',
            active: '',
            format_type: ''
        },
        
        // Affichage des filtres
        showFilters: false,
        
        // État de tri
        sortField: 'designation',
        sortDirection: 'asc',
        
        // État de pagination
        currentPage: 1,
        perPage: 15,
        jumpToPage: null,
        
        // Sélection
        selectedSizes: [],
        
        // Modal de création
        showCreateModal: false,
        isSubmittingCreate: false,
        modalKeydownHandler: null,
        createForm: {
            designation: '',
            width_mm: '',
            height_mm: ''
        },
        createFormErrors: {},
        showModalPreview: false,
        modalPreview: {
            surface: 0,
            formatType: '',
            aspectRatio: '',
            width: 0,
            height: 0
        },

        // Modal d'édition
        showEditModal: false,
        isSubmittingEdit: false,
        editModalKeydownHandler: null,
        editForm: {
            id: null,
            designation: '',
            width_mm: '',
            height_mm: '',
            active: true
        },
        editFormErrors: {},
        showEditPreview: false,
        editPreview: {
            surface: 0,
            formatType: '',
            aspectRatio: '',
            width: 0,
            height: 0
        },

        // Modal de suppression
        showDeleteModal: false,
        isDeleting: false,
        deleteTarget: null,
        
        // Données calculées
        filteredSizes: [],
        paginatedSizes: [],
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
                designation: '',
                width_mm: '',
                height_mm: ''
            };
            this.createFormErrors = {};
            this.showModalPreview = false;
            this.isSubmittingCreate = false;
        },

        extractDimensionsFromDesignation() {
            const designation = this.createForm.designation.trim().toLowerCase();
            
            // Patterns de reconnaissance
            const patterns = [
                // Format "1m×2m" ou "1.5m×3m"
                { regex: /(\d+(?:\.\d+)?)m\s*[×x]\s*(\d+(?:\.\d+)?)m/i, multiplier: 1000 },
                // Format "1000×2000" (déjà en mm)
                { regex: /(\d+(?:\.\d+)?)\s*[×x]\s*(\d+(?:\.\d+)?)(?:\s*mm)?/i, multiplier: 1 }
            ];

            for (const pattern of patterns) {
                const match = designation.match(pattern.regex);
                if (match) {
                    const width = parseFloat(match[1]) * pattern.multiplier;
                    const height = parseFloat(match[2]) * pattern.multiplier;
                    
                    this.createForm.width_mm = width;
                    this.createForm.height_mm = height;
                    this.calculateModalPreview();
                    break;
                }
            }
        },

        calculateModalPreview() {
            if (this.createForm.width_mm && this.createForm.height_mm) {
                const width = parseFloat(this.createForm.width_mm);
                const height = parseFloat(this.createForm.height_mm);
                
                if (width > 0 && height > 0) {
                    const surface = (width * height) / 1000000;
                    const formatType = surface < 2 ? 'small' : (surface <= 6 ? 'medium' : 'large');
                    const aspectRatio = (width / height).toFixed(2);
                    
                    this.modalPreview = {
                        surface: surface.toFixed(2),
                        formatType: formatType,
                        aspectRatio: aspectRatio,
                        width: (width / 1000).toFixed(1),
                        height: (height / 1000).toFixed(1)
                    };
                    this.showModalPreview = true;
                    return;
                }
            }
            this.showModalPreview = false;
        },

        validateCreateForm() {
            this.createFormErrors = {};

            if (!this.createForm.designation.trim()) {
                this.createFormErrors.designation = 'La désignation est obligatoire.';
            }

            // if (!this.createForm.width_mm) {
            //     this.createFormErrors.width_mm = 'La largeur est obligatoire.';
            // } else {
            //     const width = parseFloat(this.createForm.width_mm);
            //     if (isNaN(width) || width < 100 || width > 5000) {
            //         this.createFormErrors.width_mm = 'La largeur doit être entre 100 et 5000 mm.';
            //     }
            // }

            // if (!this.createForm.height_mm) {
            //     this.createFormErrors.height_mm = 'La hauteur est obligatoire.';
            // } else {
            //     const height = parseFloat(this.createForm.height_mm);
            //     if (isNaN(height) || height < 100 || height > 5000) {
            //         this.createFormErrors.height_mm = 'La hauteur doit être entre 100 et 5000 mm.';
            //     }
            // }

            return Object.keys(this.createFormErrors).length === 0;
        },

        async submitCreateForm() {
            if (!this.validateCreateForm()) {
                return;
            }

            this.isSubmittingCreate = true;

            try {
                const response = await fetch('{{ route("sheet-sizes.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        designation: this.createForm.designation.trim(),
                        width_mm: parseFloat(this.createForm.width_mm),
                        height_mm: parseFloat(this.createForm.height_mm),
                        active: true
                    })
                });

                const data = await response.json();

                if (response.ok) {
                    // Ajouter la nouvelle taille à la liste
                    const newSize = {
                        id: data.size.id,
                        designation: data.size.designation,
                        width_mm: data.size.width_mm,
                        height_mm: data.size.height_mm,
                        active: data.size.active,
                        // surface_m2: data.size.surface_m2,
                        format_type: data.size.format_type,
                        aspect_ratio: data.size.aspect_ratio,
                        created_at: data.size.created_at
                    };

                    this.sizes.unshift(newSize);
                    this.applyFilters();
                    this.closeCreateModal();
                    
                    this.showToast('success', data.message || 'Taille créée avec succès !');
                } else {
                    if (data.errors) {
                        this.createFormErrors = data.errors;
                    } else {
                        this.showToast('error', data.message || 'Erreur lors de la création de la taille.');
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
        
        openEditModal(sizeId) {
            const size = this.sizes.find(s => s.id === sizeId);
            if (!size) {
                this.showToast('error', 'Taille non trouvée');
                return;
            }
            
            // Pré-remplir le formulaire avec les données existantes
            this.editForm = {
                id: size.id,
                designation: size.designation,
                width_mm: size.width_mm,
                height_mm: size.height_mm,
                active: size.active
            };
            
            // Calculer l'aperçu
            this.calculateEditPreview();
            
            this.showEditModal = true;
            this.editFormErrors = {};
            
            // Ajouter listener pour la touche Escape
            this.editModalKeydownHandler = (event) => {
                if (event.key === 'Escape' && this.showEditModal) {
                    this.closeEditModal();
                }
            };
            document.addEventListener('keydown', this.editModalKeydownHandler);
        },

        closeEditModal() {
            this.showEditModal = false;
            this.resetEditForm();
            // Retirer listener pour la touche Escape
            if (this.editModalKeydownHandler) {
                document.removeEventListener('keydown', this.editModalKeydownHandler);
                this.editModalKeydownHandler = null;
            }
        },

        resetEditForm() {
            this.editForm = {
                id: null,
                designation: '',
                width_mm: '',
                height_mm: '',
                active: true
            };
            this.editFormErrors = {};
            this.showEditPreview = false;
            this.isSubmittingEdit = false;
        },

        extractEditDimensionsFromDesignation() {
            const designation = this.editForm.designation.trim().toLowerCase();
            
            // Patterns de reconnaissance
            const patterns = [
                // Format "1m×2m" ou "1.5m×3m"
                { regex: /(\d+(?:\.\d+)?)m\s*[×x]\s*(\d+(?:\.\d+)?)m/i, multiplier: 1000 },
                // Format "1000×2000" (déjà en mm)
                { regex: /(\d+(?:\.\d+)?)\s*[×x]\s*(\d+(?:\.\d+)?)(?:\s*mm)?/i, multiplier: 1 }
            ];

            for (const pattern of patterns) {
                const match = designation.match(pattern.regex);
                if (match) {
                    const width = parseFloat(match[1]) * pattern.multiplier;
                    const height = parseFloat(match[2]) * pattern.multiplier;
                    
                    this.editForm.width_mm = width;
                    this.editForm.height_mm = height;
                    this.calculateEditPreview();
                    break;
                }
            }
        },

        calculateEditPreview() {
            if (this.editForm.width_mm && this.editForm.height_mm) {
                const width = parseFloat(this.editForm.width_mm);
                const height = parseFloat(this.editForm.height_mm);
                
                if (width > 0 && height > 0) {
                    const surface = (width * height) / 1000000;
                    const formatType = surface < 2 ? 'small' : (surface <= 6 ? 'medium' : 'large');
                    const aspectRatio = (width / height).toFixed(2);
                    
                    this.editPreview = {
                        surface: surface.toFixed(2),
                        formatType: formatType,
                        aspectRatio: aspectRatio,
                        width: (width / 1000).toFixed(1),
                        height: (height / 1000).toFixed(1)
                    };
                    this.showEditPreview = true;
                    return;
                }
            }
            this.showEditPreview = false;
        },

        validateEditForm() {
            this.editFormErrors = {};

            if (!this.editForm.designation.trim()) {
                this.editFormErrors.designation = 'La désignation est obligatoire.';
            }

            // if (!this.editForm.width_mm) {
            //     this.editFormErrors.width_mm = 'La largeur est obligatoire.';
            // } else {
            //     const width = parseFloat(this.editForm.width_mm);
            //     if (isNaN(width) || width < 100 || width > 5000) {
            //         this.editFormErrors.width_mm = 'La largeur doit être entre 100 et 5000 mm.';
            //     }
            // }

            // if (!this.editForm.height_mm) {
            //     this.editFormErrors.height_mm = 'La hauteur est obligatoire.';
            // } else {
            //     const height = parseFloat(this.editForm.height_mm);
            //     if (isNaN(height) || height < 100 || height > 5000) {
            //         this.editFormErrors.height_mm = 'La hauteur doit être entre 100 et 5000 mm.';
            //     }
            // }

            return Object.keys(this.editFormErrors).length === 0;
        },

        async submitEditForm() {
            if (!this.validateEditForm()) {
                return;
            }

            this.isSubmittingEdit = true;

            try {
                const response = await fetch(`/sheet-sizes/${this.editForm.id}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        designation: this.editForm.designation.trim(),
                        width_mm: parseFloat(this.editForm.width_mm),
                        height_mm: parseFloat(this.editForm.height_mm),
                        active: this.editForm.active
                    })
                });

                const data = await response.json();

                if (response.ok) {
                    // Mettre à jour la taille dans la liste
                    const updatedSize = {
                        id: data.size.id,
                        designation: data.size.designation,
                        width_mm: data.size.width_mm,
                        height_mm: data.size.height_mm,
                        active: data.size.active,
                        surface_m2: data.size.surface_m2,
                        format_type: data.size.format_type,
                        aspect_ratio: data.size.aspect_ratio,
                        created_at: data.size.created_at
                    };

                    // Remplacer dans la liste
                    const index = this.sizes.findIndex(s => s.id === updatedSize.id);
                    if (index !== -1) {
                        this.sizes[index] = updatedSize;
                    }

                    this.applyFilters();
                    this.closeEditModal();
                    
                    this.showToast('success', data.message || 'Taille modifiée avec succès !');
                } else {
                    if (data.errors) {
                        this.editFormErrors = data.errors;
                    } else {
                        this.showToast('error', data.message || 'Erreur lors de la modification de la taille.');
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
        
        openDeleteModal(size) {
            this.deleteTarget = size;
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
                const response = await fetch(`/sheet-sizes/${this.deleteTarget.id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    // Supprimer de la liste locale
                    this.sizes = this.sizes.filter(size => size.id !== this.deleteTarget.id);
                    this.applyFilters();
                    this.closeDeleteModal();
                    
                    this.showToast('success', data.message);
                } else {
                    // Gérer les erreurs (utilisation dans des prix, etc.)
                    this.showToast('error', data.message);
                    
                    if (data.usage_count) {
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

        // === GESTION DES FILTRES ET TABLEAU ===
        
        // Application des filtres
        applyFilters() {
            let filtered = [...this.sizes];
            
            // Recherche textuelle
            if (this.filters.search) {
                const search = this.filters.search.toLowerCase();
                filtered = filtered.filter(size => 
                    size.designation.toLowerCase().includes(search) ||
                    size.width_mm.toString().includes(search) ||
                    size.height_mm.toString().includes(search) ||
                    size.surface_m2.toString().includes(search)
                );
            }
            
            // Filtre statut
            if (this.filters.active !== '') {
                const isActive = this.filters.active === 'true';
                filtered = filtered.filter(size => size.active === isActive);
            }
            
            // Filtre format
            if (this.filters.format_type) {
                filtered = filtered.filter(size => size.format_type === this.filters.format_type);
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
            
            this.filteredSizes = filtered;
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
            
            if (this.filters.format_type) {
                const formats = {
                    'small': 'Petit (< 2m²)',
                    'medium': 'Moyen (2-6m²)',
                    'large': 'Grand (> 6m²)'
                };
                this.activeFilters.push({
                    key: 'format_type',
                    label: `Format: ${formats[this.filters.format_type]}`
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
                format_type: ''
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
            this.totalPages = Math.ceil(this.filteredSizes.length / this.perPage);
            this.currentPage = Math.min(this.currentPage, this.totalPages || 1);
            
            const start = (this.currentPage - 1) * this.perPage;
            const end = start + this.perPage;
            this.paginatedSizes = this.filteredSizes.slice(start, end);
        },
        
        goToPage(page) {
            // Valider la page
            const pageNum = parseInt(page);
            if (isNaN(pageNum) || pageNum < 1 || pageNum > this.totalPages) {
                return;
            }
            
            this.currentPage = pageNum;
            this.jumpToPage = null; // Reset le champ de saut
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
            if (this.selectedSizes.length === this.filteredSizes.length) {
                this.selectedSizes = [];
            } else {
                this.selectedSizes = this.filteredSizes.map(size => size.id);
            }
        },
        
        clearSelection() {
            this.selectedSizes = [];
        },
        
        // Utilitaires de formatage
        getFormatLabel(formatType) {
            const formats = {
                'small': 'Petit',
                'medium': 'Moyen', 
                'large': 'Grand',
                'unknown': 'Inconnu'
            };
            return formats[formatType] || 'Inconnu';
        },
        
        formatDate(date) {
            if (!date) return '';
            return new Date(date).toLocaleDateString('fr-FR');
        },
        
        // Actions groupées
        bulkUpdate() {
            if (this.selectedSizes.length === 0) {
                this.showToast('warning', 'Veuillez sélectionner au moins une taille.');
                return;
            }
            this.showToast('warning', 'Fonctionnalité en développement.');
        },
        
        bulkExport() {
            if (this.selectedSizes.length === 0) {
                this.showToast('warning', 'Veuillez sélectionner au moins une taille.');
                return;
            }
            this.showToast('warning', 'Fonctionnalité en développement.');
        },
        
        bulkDelete() {
            if (this.selectedSizes.length === 0) {
                this.showToast('warning', 'Veuillez sélectionner au moins une taille.');
                return;
            }
            this.showToast('warning', 'Fonctionnalité en développement.');
        }
    }
}
</script>
@endsection