{{-- resources/views/sheet-prices/index.blade.php - AVEC MODAL DE CRÉATION --}}
@extends('layouts.app')

@section('title', 'Gestion des Prix de Feuilles')
@section('meta_description', 'Gestion complète des prix de feuilles pour découpe laser DYM')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Prix Feuilles', 'url' => '#']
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
    
    .price-badge {
        transition: all 0.2s ease;
        transform: scale(1);
    }
    
    .price-badge:hover {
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
</style>
@endpush

@section('content')
<div class="space-y-6" x-data="sheetPricesIndex()" x-init="init()">
    
    {{-- Header avec statistiques --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Titre principal --}}
        <div class="lg:col-span-1">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Prix des Feuilles</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-400">
                <span x-text="filteredPrices.length"></span> prix affichés sur {{ $sheetPrices->total() }} au total
            </p>
        </div>
        
        {{-- Statistiques rapides --}}
        {{-- <div class="lg:col-span-2 grid grid-cols-3 lg:grid-cols-5 gap-4"> --}}
            <div class="lg:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4">

            <div class="stat-card rounded-lg p-4 text-white">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-2xl font-bold">{{ number_format($stats['total_prices']) }}</p>
                        <p class="text-sm opacity-90">Total prix</p>
                    </div>
                    <div class="p-2 bg-white bg-opacity-20 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                </div>
            </div>
            
            {{-- <div class="stat-card rounded-lg p-4 text-white">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-2xl font-bold">{{ number_format($stats['active_prices']) }}</p>
                        <p class="text-sm opacity-90">Prix actifs</p>
                    </div>
                    <div class="p-2 bg-white bg-opacity-20 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>
            </div> --}}

            <div class="stat-card rounded-lg p-4 text-white">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-2xl font-bold">{{ number_format($stats['materials_count']) }}</p>
                        <p class="text-sm opacity-90">Matériaux</p>
                    </div>
                    <div class="p-2 bg-white bg-opacity-20 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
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
            <div x-show="selectedPrices.length > 0" 
                 x-transition
                 class="flex items-center space-x-2">
                <button @click="bulkUpdate()" 
                        class="flex items-center space-x-2 px-3 py-1 text-sm text-blue-700 bg-blue-100 hover:bg-blue-200 dark:bg-blue-900/20 dark:text-blue-400 dark:hover:bg-blue-900/40 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                    <span>Modifier</span>
                </button>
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
            
            {{-- Bouton créer prix (modal) --}}
            <button @click="openCreateModal()" 
                    class="flex items-center space-x-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                <span>Nouveau Prix</span>
            </button>
        </div>
    </div>

    {{-- Filtres et recherche (même code que précédemment) --}}
    <div x-show="showFilters" 
         x-transition
         class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-4">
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
                           placeholder="Matériau, épaisseur, prix..."
                           class="block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            {{-- Filtre matériau --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Matériau
                </label>
                <select x-model="filters.material_id" 
                        @change="applyFilters()"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Tous</option>
                    @foreach($materials as $material)
                        <option value="{{ $material->id }}">{{ $material->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Filtre taille --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Taille
                </label>
                <select x-model="filters.size_id" 
                        @change="applyFilters()"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Toutes</option>
                    @foreach($sheetSizes as $size)
                        <option value="{{ $size->id }}">{{ $size->designation }}</option>
                    @endforeach
                </select>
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

            {{-- Filtre épaisseur --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Épaisseur (mm)
                </label>
                <select x-model="filters.thickness_range" 
                        @change="applyFilters()"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Toutes</option>
                    <option value="thin">Fines (≤ 2mm)</option>
                    <option value="medium">Moyennes (2-10mm)</option>
                    <option value="thick">Épaisses (> 10mm)</option>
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

    {{-- Table des prix (code identique à la version précédente) --}}
    <div class="table-container overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-6 py-3 text-left">
                            <label class="flex items-center">
                                <input type="checkbox" 
                                       :checked="selectedPrices.length === filteredPrices.length && filteredPrices.length > 0"
                                       @change="toggleSelectAll()"
                                       class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            </label>
                        </th>
                        <th @click="sortBy('material_name')" 
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center space-x-1">
                                <span>Matériau</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </div>
                        </th>
                        
                        {{-- épaisseur --}}
                        <th @click="sortBy('thickness_mm')" 
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center space-x-1">
                                <span>Épaisseur</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </div>
                        </th>

                        {{-- taille --}}
                        <th @click="sortBy('sheet_size_designation')" 
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center space-x-1">
                                <span>Taille</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </div>
                        </th>

                        {{-- prix unitaire --}}
                        <th @click="sortBy('unit_price')" 
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center space-x-1">
                                <span>Prix Unitaire</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </div>
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Statut
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Date création
                        </th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    <template x-for="price in paginatedPrices" :key="price.id">
                        <tr class="table-row fade-in">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <label class="flex items-center">
                                    <input type="checkbox" 
                                           :value="price.id"
                                           x-model="selectedPrices"
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                </label>
                            </td>
                            
                            {{-- Matériau --}}
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <div class="w-6 h-6 rounded-full mr-3 border-2 border-gray-200"
                                         :style="`background-color: ${price.material_color}`"></div>
                                    <div>
                                        <div class="text-sm font-medium text-gray-900 dark:text-white" x-text="price.material_name"></div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400" x-text="price.material_slug"></div>
                                    </div>
                                </div>
                            </td>

                            {{-- Épaisseur --}}
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold text-gray-900 dark:text-white" x-text="price.thickness_mm + ' mm'"></div>
                            </td>

                            {{-- taille --}}
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900 dark:text-white" x-text="price.sheet_size_designation"></div>
                                <div class="text-xs text-gray-500 dark:text-gray-400" x-text="price.sheet_size_dimensions"></div>
                            </td>

                            {{-- Prix --}}
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="price-badge">
                                    <div class="text-sm font-bold text-gray-900 dark:text-white" x-text="formatPrice(price.unit_price)"></div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400" x-text="formatPrice(price.unit_price / 2) + '/m²'"></div>
                                </div>
                            </td>

                            {{-- Statut --}}
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full"
                                      :class="price.is_active ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300' : 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300'">
                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path x-show="price.is_active" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        <path x-show="!price.is_active" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <span x-text="price.is_active ? 'Actif' : 'Inactif'"></span>
                                </span>
                            </td>

                            {{-- Période --}}
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-500 dark:text-gray-400">
                                <div x-text="formatDate(price.effective_from)" class="text-red-500"></div>
                                {{-- <div x-show="price.effective_until" x-text="'→ ' + formatDate(price.effective_until)" class="text-red-500"></div> --}}
                                <div x-show="!price.effective_until" class="text-green-500">∞</div>
                            </td>

                            {{-- Actions --}}
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex items-center justify-end space-x-2">
                                    <a :href="`/sheet-prices/${price.id}`" 
                                       class="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-200"
                                       title="Voir">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>
                                     
                                    <button @click="openEditModal(price.id)" 
                                            class="text-yellow-600 hover:text-yellow-900 dark:text-yellow-400 dark:hover:text-yellow-200"
                                            title="Modifier">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </button>

                                    {{-- <button @click="deletePrice(price.id)" 
                                            class="text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-200"
                                            title="Supprimer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                    </button> --}}
                                      <button @click="openDeleteModal(price)"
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
        <div x-show="filteredPrices.length === 0" 
             class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Aucun prix trouvé</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                <span x-show="!hasActiveFilters()">Commencez par créer un nouveau prix.</span>
                <span x-show="hasActiveFilters()">Essayez de modifier vos filtres de recherche.</span>
            </p>
            <div class="mt-6" x-show="!hasActiveFilters()">
                <button @click="openCreateModal()" 
                        class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    Nouveau Prix
                </button>
            </div>
        </div>
    </div>

    {{-- Pagination complète --}}
    <div x-show="filteredPrices.length > perPage" 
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
                    <span class="font-medium" x-text="Math.min(currentPage * perPage, filteredPrices.length)"></span>
                    sur 
                    <span class="font-medium" x-text="filteredPrices.length"></span>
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
                            Créer un nouveau prix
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
                    
                    {{-- Matériau --}}
                    <div class="mb-4">
                        <label for="modal_material_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Matériau <span class="text-red-500">*</span>
                        </label>
                        <select id="modal_material_id" 
                                x-model="createForm.material_id"
                                @change="onModalMaterialChange()"
                                class="input-field" 
                                :class="{ 'error': createFormErrors.material_id }"
                                required>
                            <option value="">Sélectionnez un matériau</option>
                            @foreach($materials as $material)
                                <option value="{{ $material->id }}" 
                                        data-color="{{ $material->color_code ?? '#gray' }}"
                                        data-name="{{ $material->name }}"
                                        data-slug="{{ $material->slug }}">
                                    {{ $material->name }} ({{ $material->slug }})
                                </option>
                            @endforeach
                        </select>
                        <div x-show="createFormErrors.material_id" 
                             class="text-red-500 text-sm mt-1" 
                             x-text="createFormErrors.material_id"></div>
                    </div>

                    {{-- Taille de feuille --}}
                    <div class="mb-4">
                        <label for="modal_size_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Taille de feuille <span class="text-red-500">*</span>
                        </label>
                        <select id="modal_size_id" 
                                x-model="createForm.size_id"
                                @change="onModalSizeChange()"
                                class="input-field" 
                                :class="{ 'error': createFormErrors.size_id }"
                                required>
                            <option value="">Sélectionnez une taille</option>
                            @foreach($sheetSizes as $size)
                                <option value="{{ $size->id }}" 
                                        data-designation="{{ $size->designation }}"
                                        data-width="{{ $size->width_mm }}"
                                        data-height="{{ $size->height_mm }}">
                                    {{ $size->designation }} ({{ $size->width_mm }} × {{ $size->height_mm }} mm)
                                </option>
                            @endforeach
                        </select>
                        <div x-show="createFormErrors.size_id" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="createFormErrors.size_id"></div>
                        <div class="text-gray-500 text-xs mt-1">Taille de la feuille à découper</div>
                    </div>

                    {{-- Épaisseur --}}
                    <div class="mb-4">
                        <label for="modal_thickness_mm" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Épaisseur (mm) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" 
                               id="modal_thickness_mm"
                               x-model="createForm.thickness_mm"
                               @input="calculateModalPreview()"
                               step="0.1" 
                               min="0.1" 
                               max="50"
                               class="input-field" 
                               :class="{ 'error': createFormErrors.thickness_mm }"
                               placeholder="Ex: 2.0"
                               required>
                        <div x-show="createFormErrors.thickness_mm" 
                             class="text-red-500 text-sm mt-1" 
                             x-text="createFormErrors.thickness_mm"></div>
                        <div class="text-gray-500 text-xs mt-1">Épaisseur entre 0.1 et 50 mm</div>
                    </div>

                    {{-- Prix unitaire --}}
                    <div class="mb-4">
                        <label for="modal_unit_price" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Prix unitaire (FCFA HT) <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="number" 
                                   id="modal_unit_price"
                                   x-model="createForm.unit_price"
                                   @input="calculateModalPreview()"
                                   min="0"
                                   step="1"
                                   class="input-field pr-16" 
                                   :class="{ 'error': createFormErrors.unit_price }"
                                   placeholder="Ex: 20000"
                                   required>
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                <span class="text-gray-500 text-sm">FCFA</span>
                            </div>
                        </div>
                        <div x-show="createFormErrors.unit_price" 
                             class="text-red-500 text-sm mt-1" 
                             x-text="createFormErrors.unit_price"></div>
                        <div class="text-gray-500 text-xs mt-1">Prix pour une feuille de 1m × 2m (2m²)</div>
                    </div>

                    {{-- Aperçu prix --}}
                    <div x-show="showModalPreview" 
                         x-transition
                         class="mb-4 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
                        <h4 class="font-medium text-blue-900 dark:text-blue-300 mb-2">Aperçu du tarif</h4>
                        <div class="grid grid-cols-2 gap-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-blue-700 dark:text-blue-400">Prix au m²:</span>
                                <span class="font-semibold text-blue-900 dark:text-blue-300" x-text="formatPrice(modalPreview.pricePerM2)"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-blue-700 dark:text-blue-400">10 feuilles:</span>
                                <span class="font-semibold text-blue-900 dark:text-blue-300" x-text="formatPrice(modalPreview.priceFor10)"></span>
                            </div>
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
                                Créer le prix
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
                            Modifier le prix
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
                    
                    {{-- <div class="grid grid-cols-1 md:grid-cols-2 gap-4"> --}}
                        {{-- Matériau --}}
                        <div class="mb-4">
                            <label for="edit_material_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Matériau <span class="text-red-500">*</span>
                            </label>
                            <select id="edit_material_id" 
                                    x-model="editForm.material_id"
                                    @change="onEditMaterialChange()"
                                    class="input-field" 
                                    :class="{ 'error': editFormErrors.material_id }"
                                    required>
                                <option value="">Sélectionnez un matériau</option>
                                @foreach($materials as $material)
                                    <option value="{{ $material->id }}" 
                                            data-color="{{ $material->color_code ?? '#gray' }}"
                                            data-name="{{ $material->name }}"
                                            data-slug="{{ $material->slug }}">
                                        {{ $material->name }} ({{ $material->slug }})
                                    </option>
                                @endforeach
                            </select>
                            <div x-show="editFormErrors.material_id" 
                                class="text-red-500 text-sm mt-1" 
                                x-text="editFormErrors.material_id"></div>
                        </div>

                        {{-- Taille de feuille --}}
<div class="mb-4">
    <label for="edit_size_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
        Taille de feuille <span class="text-red-500">*</span>
    </label>
    <select id="edit_size_id" 
            x-model="editForm.size_id"
            @change="onEditSizeChange()"
            class="input-field" 
            :class="{ 'error': editFormErrors.size_id }"
            required>
        <option value="">Sélectionnez une taille</option>
        @foreach($sheetSizes as $size)
            <option value="{{ $size->id }}" 
                    data-designation="{{ $size->designation }}"
                    data-width="{{ $size->width_mm }}"
                    data-height="{{ $size->height_mm }}">
                {{ $size->designation }} ({{ $size->width_mm }} × {{ $size->height_mm }} mm)
            </option>
        @endforeach
    </select>
    <div x-show="editFormErrors.size_id" 
         class="text-red-500 text-sm mt-1" 
         x-text="editFormErrors.size_id"></div>
    <div class="text-gray-500 text-xs mt-1">Taille de la feuille à découper</div>
</div>

                        {{-- Épaisseur --}}
                        <div class="mb-4">
                            <label for="edit_thickness_mm" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Épaisseur (mm) <span class="text-red-500">*</span>
                            </label>
                            <input type="number" 
                                id="edit_thickness_mm"
                                x-model="editForm.thickness_mm"
                                @input="calculateEditPreview()"
                                step="0.1" 
                                min="0.1" 
                                max="50"
                                class="input-field" 
                                :class="{ 'error': editFormErrors.thickness_mm }"
                                placeholder="Ex: 2.0"
                                required>
                            <div x-show="editFormErrors.thickness_mm" 
                                class="text-red-500 text-sm mt-1" 
                                x-text="editFormErrors.thickness_mm"></div>
                            <div class="text-gray-500 text-xs mt-1">Épaisseur entre 0.1 et 50 mm</div>
                        </div>

                        {{-- Prix unitaire --}}
                        <div class="mb-4">
                            <label for="edit_unit_price" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Prix unitaire (FCFA HT) <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input type="number" 
                                    id="edit_unit_price"
                                    x-model="editForm.unit_price"
                                    @input="calculateEditPreview()"
                                    min="0"
                                    step="1"
                                    class="input-field pr-16" 
                                    :class="{ 'error': editFormErrors.unit_price }"
                                    placeholder="Ex: 20000"
                                    required>
                                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                    <span class="text-gray-500 text-sm">FCFA</span>
                                </div>
                            </div>
                            <div x-show="editFormErrors.unit_price" 
                                class="text-red-500 text-sm mt-1" 
                                x-text="editFormErrors.unit_price"></div>
                            <div class="text-gray-500 text-xs mt-1">Prix pour une feuille de 1m × 2m (2m²)</div>
                        </div>

                        {{-- Statut --}}
                        {{-- <div class="mb-4">
                            <label for="edit_active" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Statut
                            </label>
                            <select id="edit_active" 
                                    x-model="editForm.active"
                                    class="input-field">
                                <option value="true">Actif</option>
                                <option value="false">Inactif</option>
                            </select>
                        </div> --}}

                        {{-- Date de début --}}
                        {{-- <div class="mb-4">
                            <label for="edit_effective_from" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Date de début <span class="text-red-500">*</span>
                            </label>
                            <input type="date" 
                                id="edit_effective_from"
                                x-model="editForm.effective_from"
                                class="input-field" 
                                :class="{ 'error': editFormErrors.effective_from }"
                                required>
                            <div x-show="editFormErrors.effective_from" 
                                class="text-red-500 text-sm mt-1" 
                                x-text="editFormErrors.effective_from"></div>
                        </div> --}}

                        {{-- Date de fin --}}
                        {{-- <div class="mb-4">
                            <label for="edit_effective_until" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Date de fin
                            </label>
                            <input type="date" 
                                id="edit_effective_until"
                                x-model="editForm.effective_until"
                                class="input-field">
                            <div class="text-gray-500 text-xs mt-1">Optionnel - Laissez vide pour une validité permanente</div>
                        </div> --}}
                    {{-- </div> --}}

                    {{-- Notes --}}
                    {{-- <div class="mb-4">
                        <label for="edit_notes" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Notes
                        </label>
                        <textarea id="edit_notes"
                                x-model="editForm.notes"
                                rows="3"
                                class="input-field"
                                placeholder="Notes ou commentaires sur ce prix..."></textarea>
                    </div> --}}

                    {{-- Aperçu prix --}}
                    {{-- <div x-show="showEditPreview" 
                        x-transition
                        class="mb-4 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
                        <h4 class="font-medium text-blue-900 dark:text-blue-300 mb-2">Aperçu du tarif</h4>
                        <div class="grid grid-cols-2 gap-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-blue-700 dark:text-blue-400">Prix au m²:</span>
                                <span class="font-semibold text-blue-900 dark:text-blue-300" x-text="formatPrice(editPreview.pricePerM2)"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-blue-700 dark:text-blue-400">10 feuilles:</span>
                                <span class="font-semibold text-blue-900 dark:text-blue-300" x-text="formatPrice(editPreview.priceFor10)"></span>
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
                                Modifier le prix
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
    {{-- MODAL DE CONFIRMATION DE SUPPRESSION - remplacer entièrement le bloc cassé --}}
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
                    {{-- Informations du prix à supprimer --}}
                    <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 border-l-4 border-red-500">
                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 rounded-full border-2 flex-shrink-0"
                                :style="`background-color: ${deleteTarget?.material_color || '#gray'}; border-color: ${deleteTarget?.material_color || '#gray'}`"></div>
                            <div>
                                <p class="font-medium text-gray-900 dark:text-white" x-text="deleteTarget?.material_name || 'N/A'"></p>
                                <p class="text-sm text-gray-600 dark:text-gray-400" x-text="`Épaisseur: ${deleteTarget?.thickness_mm || 'N/A'} mm`"></p>
                                <p class="text-sm font-medium text-gray-900 dark:text-white" x-text="deleteTarget ? formatPrice(deleteTarget.unit_price) : 'N/A'"></p>
                            </div>
                        </div>
                    </div>

                    {{-- Message de confirmation --}}
                    <p class="text-gray-700 dark:text-gray-300">
                        Êtes-vous sûr de vouloir supprimer définitivement ce prix ?
                    </p>

                    {{-- Avertissement si des notes existent --}}
                    <div x-show="deleteTarget?.notes" class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-3">
                        <div class="flex">
                            <svg class="w-5 h-5 text-yellow-400 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                            </svg>
                            <div>
                                <p class="text-sm font-medium text-yellow-800 dark:text-yellow-200">
                                    Ce prix contient des notes :
                                </p>
                                <p class="text-sm text-yellow-700 dark:text-yellow-300 mt-1" x-text="deleteTarget?.notes"></p>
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
{{-- @php
    $pricesData = $sheetPrices->map(function($price) {
        $variation = $price->getPriceVariation();
        return [
            'id' => $price->id,
            'material_id' => $price->material_id,
            'material_name' => $price->material->name,
            'material_slug' => $price->material->slug,
            'material_color' => $price->material->color_code ?? '#gray',
            'thickness_mm' => $price->thickness_mm,
            'unit_price' => $price->unit_price,
            'is_active' => $price->is_currently_valid,
            'active' => $price->active,
            'effective_from' => $price->effective_from->toISOString(),
            'effective_until' => $price->effective_until?->toISOString(),
            'notes' => $price->notes,
            'variation' => $variation,
            'created_at' => $price->created_at->toISOString()
        ];
    })->values();

    $materialsData = $materials->map(function($material) {
        return [
            'id' => $material->id,
            'name' => $material->name,
            'slug' => $material->slug,
            'color' => $material->color_code ?? '#gray'
        ];
    });
@endphp --}}



@php
    $pricesData = $sheetPrices->map(function($price) {
        $variation = $price->getPriceVariation();
        return [
            'id' => $price->id,
            'material_id' => $price->material_id,
            'material_name' => $price->material->name,
            'material_slug' => $price->material->slug,
            'material_color' => $price->material->color_code ?? '#gray',
            'size_id' => $price->size_id,
            'sheet_size_designation' => $price->sheetSize->designation ?? 'N/A',
            'sheet_size_dimensions' => $price->sheetSize ? ($price->sheetSize->width_mm . ' × ' . $price->sheetSize->height_mm . ' mm') : 'N/A',
            'thickness_mm' => $price->thickness_mm,
            'unit_price' => $price->unit_price,
            'is_active' => $price->is_currently_valid,
            'active' => $price->active,
            'effective_from' => $price->effective_from->toISOString(),
            'effective_until' => $price->effective_until?->toISOString(),
            'notes' => $price->notes,
            'variation' => $variation,
            'created_at' => $price->created_at->toISOString()
        ];
    })->values();

    $materialsData = $materials->map(function($material) {
        return [
            'id' => $material->id,
            'name' => $material->name,
            'slug' => $material->slug,
            'color' => $material->color_code ?? '#gray'
        ];
    });

    $sheetSizesData = $sheetSizes->map(function($size) {
        return [
            'id' => $size->id,
            'designation' => $size->designation,
            'width_mm' => $size->width_mm,
            'height_mm' => $size->height_mm,
            'dimensions' => $size->width_mm . ' × ' . $size->height_mm . ' mm'
        ];
    });
@endphp

<script>
function sheetPricesIndex() {
    return {
        // Données des prix depuis la base de données
        prices: @json($pricesData),
        materials: @json($materialsData),
        sheetSizes: @json($sheetSizesData),
        
        // État des filtres
        filters: {
            search: '',
            material_id: '',
            size_id: '',
            active: '',
            thickness_range: ''
        },
        
        // Affichage des filtres
        showFilters: false,
        
        // État de tri
        sortField: 'material_name',
        sortDirection: 'asc',
        
        // État de pagination
        currentPage: 1,
        perPage: 15,
        jumpToPage: null,
        
        // Sélection
        selectedPrices: [],
        
        // Modal de création
        showCreateModal: false,
        isSubmittingCreate: false,
        modalKeydownHandler: null,
        createForm: {
            material_id: '',
            size_id: '', 
            thickness_mm: '',
            unit_price: ''
        },
        createFormErrors: {},
        selectedModalMaterial: null,
        selectedModalSize: null, 
        showModalPreview: false,
        modalPreview: {
            pricePerM2: 0,
            priceFor10: 0
        },


        // Modal d'édition (à ajouter après les variables du modal de création)
        showEditModal: false,
        isSubmittingEdit: false,
        editModalKeydownHandler: null,
        editForm: {
            id: null,
            material_id: '',
            size_id: '', 
            thickness_mm: '',
            unit_price: '',
            active: true,
            effective_from: '',
            effective_until: '',
            notes: ''
        },
        editFormErrors: {},
        selectedEditMaterial: null,
        selectedEditSize: null,
        showEditPreview: false,
        editPreview: {
            pricePerM2: 0,
            priceFor10: 0
        },



        // Modal de suppression
        showDeleteModal: false,
        isDeleting: false,
        deleteTarget: null,
        
        // Données calculées
        filteredPrices: [],
        paginatedPrices: [],
        totalPages: 0,
        activeFilters: [],
        
        // Initialisation
        init() {
            // S'assurer que le modal est fermé au démarrage
            this.showCreateModal = false;
            this.applyFilters();
        },

        // === GESTION DU MODAL ===
        
        openCreateModal() {
            this.showCreateModal = true;
            this.resetCreateForm();
            // Ajouter listener pour la touche Escape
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
            // Retirer listener pour la touche Escape
            if (this.modalKeydownHandler) {
                document.removeEventListener('keydown', this.modalKeydownHandler);
                this.modalKeydownHandler = null;
            }
        },

        resetCreateForm() {
            this.createForm = {
                material_id: '',
                size_id: '',  
                thickness_mm: '',
                unit_price: ''
            };
            this.createFormErrors = {};
            this.selectedModalMaterial = null;
            this.selectedModalSize = null;
            this.showModalPreview = false;
            this.isSubmittingCreate = false;
        },

        onModalMaterialChange() {
            const materialId = this.createForm.material_id;
            if (materialId) {
                this.selectedModalMaterial = this.materials.find(m => m.id == materialId);
            } else {
                this.selectedModalMaterial = null;
            }
            this.validateCreateForm();
        },


        onModalSizeChange() {
            const sizeId = this.createForm.size_id;
            if (sizeId) {
                this.selectedModalSize = this.sheetSizes.find(s => s.id == sizeId);
            } else {
                this.selectedModalSize = null;
            }
            this.validateCreateForm();
        },

        calculateModalPreview() {
            if (this.createForm.unit_price && parseFloat(this.createForm.unit_price) > 0) {
                const unitPrice = parseFloat(this.createForm.unit_price);
                this.modalPreview = {
                    pricePerM2: unitPrice / 2,
                    priceFor10: unitPrice * 10
                };
                this.showModalPreview = true;
            } else {
                this.showModalPreview = false;
            }
        },

        // validateCreateForm() {
        //     this.createFormErrors = {};

        //     if (!this.createForm.material_id) {
        //         this.createFormErrors.material_id = 'Le matériau est obligatoire.';
        //     }

        //     if (!this.createForm.thickness_mm) {
        //         this.createFormErrors.thickness_mm = 'L\'épaisseur est obligatoire.';
        //     } else {
        //         const thickness = parseFloat(this.createForm.thickness_mm);
        //         if (isNaN(thickness) || thickness < 0.1 || thickness > 50) {
        //             this.createFormErrors.thickness_mm = 'L\'épaisseur doit être entre 0.1 et 50 mm.';
        //         }
        //     }

        //     if (!this.createForm.unit_price) {
        //         this.createFormErrors.unit_price = 'Le prix unitaire est obligatoire.';
        //     } else {
        //         const price = parseFloat(this.createForm.unit_price);
        //         if (isNaN(price) || price <= 0) {
        //             this.createFormErrors.unit_price = 'Le prix unitaire doit être supérieur à 0.';
        //         }
        //     }

        //     return Object.keys(this.createFormErrors).length === 0;
        // },
        validateCreateForm() {
            this.createFormErrors = {};

            if (!this.createForm.material_id) {
                this.createFormErrors.material_id = 'Le matériau est obligatoire.';
            }

            // AJOUTER CE BLOC
            if (!this.createForm.size_id) {
                this.createFormErrors.size_id = 'La taille de feuille est obligatoire.';
            }

            if (!this.createForm.thickness_mm) {
                this.createFormErrors.thickness_mm = 'L\'épaisseur est obligatoire.';
            } else {
                const thickness = parseFloat(this.createForm.thickness_mm);
                if (isNaN(thickness) || thickness < 0.1 || thickness > 50) {
                    this.createFormErrors.thickness_mm = 'L\'épaisseur doit être entre 0.1 et 50 mm.';
                }
            }

            if (!this.createForm.unit_price) {
                this.createFormErrors.unit_price = 'Le prix unitaire est obligatoire.';
            } else {
                const price = parseFloat(this.createForm.unit_price);
                if (isNaN(price) || price <= 0) {
                    this.createFormErrors.unit_price = 'Le prix unitaire doit être supérieur à 0.';
                }
            }

            return Object.keys(this.createFormErrors).length === 0;
        },

        async submitCreateForm() {
            if (!this.validateCreateForm()) {
                return;
            }

            this.isSubmittingCreate = true;

            try {
                const response = await fetch('{{ route("sheet-prices.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    // body: JSON.stringify({
                    //     material_id: this.createForm.material_id,
                    //     thickness_mm: parseFloat(this.createForm.thickness_mm),
                    //     unit_price: parseFloat(this.createForm.unit_price),
                    //     active: true,
                    //     effective_from: new Date().toISOString().split('T')[0]
                    // })
                    body: JSON.stringify({
                        material_id: this.createForm.material_id,
                        size_id: this.createForm.size_id,
                        thickness_mm: parseFloat(this.createForm.thickness_mm),
                        unit_price: parseFloat(this.createForm.unit_price),
                        active: true,
                        effective_from: new Date().toISOString().split('T')[0]
                    })
                });

                const data = await response.json();

                if (response.ok) {
                    // Ajouter le nouveau prix à la liste
                    // const newPrice = {
                    //     id: data.price.id,
                    //     material_id: data.price.material_id,
                    //     material_name: data.price.material.name,
                    //     material_slug: data.price.material.slug,
                    //     material_color: data.price.material.color_code || '#gray',
                    //     thickness_mm: data.price.thickness_mm,
                    //     unit_price: data.price.unit_price,
                    //     is_active: data.price.is_currently_valid,
                    //     active: data.price.active,
                    //     effective_from: data.price.effective_from,
                    //     effective_until: data.price.effective_until,
                    //     notes: data.price.notes,
                    //     variation: null,
                    //     created_at: data.price.created_at
                    // };

                    const newPrice = {
                        id: data.price.id,
                        material_id: data.price.material_id,
                        material_name: data.price.material.name,
                        material_slug: data.price.material.slug,
                        material_color: data.price.material.color_code || '#gray',
                        size_id: data.price.size_id,                                           // AJOUTER
                        sheet_size_designation: data.price.sheet_size.designation,             // AJOUTER
                        sheet_size_dimensions: data.price.sheet_size.designation,              // AJOUTER (sera modifié après)
                        thickness_mm: data.price.thickness_mm,
                        unit_price: data.price.unit_price,
                        is_active: data.price.is_currently_valid,
                        active: data.price.active,
                        effective_from: data.price.effective_from,
                        effective_until: data.price.effective_until,
                        notes: data.price.notes,
                        variation: null,
                        created_at: data.price.created_at
                    };

                    this.prices.unshift(newPrice);
                    this.applyFilters();

                    // Forcer le tri par date de création pour afficher le plus récent en premier
                    // this.sortField = 'created_at';
                    // this.sortDirection = 'desc';
                    // this.applyFilters();


                    // this.applyFilters();
                    // // Forcer l'affichage à la première page pour voir le nouvel élément
                    // this.currentPage = 1;
                    // this.updatePagination();


                    this.closeCreateModal();
                    
                    this.showToast('success', data.message || 'Prix créé avec succès !');
                } else {
                    if (data.errors) {
                        this.createFormErrors = data.errors;
                    } else {
                        this.showToast('error', data.message || 'Erreur lors de la création du prix.');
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
        openEditModal(priceId) {
            const price = this.prices.find(p => p.id === priceId);
            if (!price) {
                this.showToast('error', 'Prix non trouvé');
                return;
            }
            
            // Pré-remplir le formulaire avec les données existantes
            this.editForm = {
                id: price.id,
                material_id: price.material_id,
                size_id: price.size_id, 
                thickness_mm: price.thickness_mm,
                unit_price: price.unit_price,
                active: price.active,
                effective_from: price.effective_from ? price.effective_from.split('T')[0] : '',
                effective_until: price.effective_until ? price.effective_until.split('T')[0] : '',
                notes: price.notes || ''
            };
            
            // Sélectionner le matériau
            this.selectedEditMaterial = this.materials.find(m => m.id == price.material_id);
            this.selectedEditSize = this.sheetSizes.find(s => s.id == price.size_id); 
            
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
                material_id: '',
                size_id: '',
                thickness_mm: '',
                unit_price: '',
                active: true,
                effective_from: '',
                effective_until: '',
                notes: ''
            };
            this.editFormErrors = {};
            this.selectedEditMaterial = null;
            this.selectedEditSize = null;
            this.showEditPreview = false;
            this.isSubmittingEdit = false;
        },

        onEditMaterialChange() {
            const materialId = this.editForm.material_id;
            if (materialId) {
                this.selectedEditMaterial = this.materials.find(m => m.id == materialId);
            } else {
                this.selectedEditMaterial = null;
            }
            this.validateEditForm();
        },

        onEditSizeChange() {
            const sizeId = this.editForm.size_id;
            if (sizeId) {
                this.selectedEditSize = this.sheetSizes.find(s => s.id == sizeId);
            } else {
                this.selectedEditSize = null;
            }
            this.validateEditForm();
        },

        calculateEditPreview() {
            if (this.editForm.unit_price && parseFloat(this.editForm.unit_price) > 0) {
                const unitPrice = parseFloat(this.editForm.unit_price);
                this.editPreview = {
                    pricePerM2: unitPrice / 2,
                    priceFor10: unitPrice * 10
                };
                this.showEditPreview = true;
            } else {
                this.showEditPreview = false;
            }
        },

        validateEditForm() {
            this.editFormErrors = {};

            if (!this.editForm.material_id) {
                this.editFormErrors.material_id = 'Le matériau est obligatoire.';
            }

            if (!this.editForm.size_id) {
                this.editFormErrors.size_id = 'La taille de feuille est obligatoire.';
            }

            if (!this.editForm.thickness_mm) {
                this.editFormErrors.thickness_mm = 'L\'épaisseur est obligatoire.';
            } else {
                const thickness = parseFloat(this.editForm.thickness_mm);
                if (isNaN(thickness) || thickness < 0.1 || thickness > 50) {
                    this.editFormErrors.thickness_mm = 'L\'épaisseur doit être entre 0.1 et 50 mm.';
                }
            }

            if (!this.editForm.unit_price) {
                this.editFormErrors.unit_price = 'Le prix unitaire est obligatoire.';
            } else {
                const price = parseFloat(this.editForm.unit_price);
                if (isNaN(price) || price <= 0) {
                    this.editFormErrors.unit_price = 'Le prix unitaire doit être supérieur à 0.';
                }
            }

            if (!this.editForm.effective_from) {
                this.editFormErrors.effective_from = 'La date de début est obligatoire.';
            }

            return Object.keys(this.editFormErrors).length === 0;
        },

        async submitEditForm() {
            if (!this.validateEditForm()) {
                return;
            }

            this.isSubmittingEdit = true;

            try {
                const response = await fetch(`/sheet-prices/${this.editForm.id}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        material_id: this.editForm.material_id,
                        size_id: this.editForm.size_id,  
                        thickness_mm: parseFloat(this.editForm.thickness_mm),
                        unit_price: parseFloat(this.editForm.unit_price),
                        active: this.editForm.active,
                        effective_from: this.editForm.effective_from,
                        effective_until: this.editForm.effective_until || null,
                        notes: this.editForm.notes || null
                    })
                });

                const data = await response.json();

                if (response.ok) {
                    // Mettre à jour le prix dans la liste
                    const updatedPrice = {
                        id: data.price.id,
                        material_id: data.price.material_id,
                        material_name: data.price.material.name,
                        material_slug: data.price.material.slug,
                        material_color: data.price.material.color_code || '#gray',
                        size_id: data.price.size_id,                                              
                        sheet_size_designation: data.price.sheet_size.designation, 
                        thickness_mm: data.price.thickness_mm,
                        unit_price: data.price.unit_price,
                        is_active: data.price.is_currently_valid,
                        active: data.price.active,
                        effective_from: data.price.effective_from,
                        effective_until: data.price.effective_until,
                        notes: data.price.notes,
                        variation: null,
                        created_at: data.price.created_at
                    };

                    // Remplacer dans la liste
                    const index = this.prices.findIndex(p => p.id === updatedPrice.id);
                    if (index !== -1) {
                        this.prices[index] = updatedPrice;
                    }

                    this.applyFilters();
                    this.closeEditModal();
                    
                    this.showToast('success', data.message || 'Prix modifié avec succès !');
                } else {
                    if (data.errors) {
                        this.editFormErrors = data.errors;
                    } else {
                        this.showToast('error', data.message || 'Erreur lors de la modification du prix.');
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
        openDeleteModal(price) {  // Changé "fee" en "price"
            this.deleteTarget = price;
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
                const response = await fetch(`/sheet-prices/${this.deleteTarget.id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    // Supprimer de la liste locale
                    this.prices = this.prices.filter(price => price.id !== this.deleteTarget.id);
                    this.applyFilters();
                    this.closeDeleteModal();
                    
                    this.showToast('success', data.message);
                } else {
                    // Gérer les erreurs (utilisation dans des devis, etc.)
                    this.showToast('error', data.message);
                    
                    if (data.usage_count) {
                        // Si le prix est utilisé, ne pas fermer le modal pour que l'utilisateur voit l'info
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

        // === GESTION DES FILTRES ET TABLEAU (code existant) ===
        
        // Application des filtres
        applyFilters() {
            let filtered = [...this.prices];
            
            // Recherche textuelle
            if (this.filters.search) {
                const search = this.filters.search.toLowerCase();
                filtered = filtered.filter(price => 
                    price.material_name.toLowerCase().includes(search) ||
                    price.material_slug.toLowerCase().includes(search) ||
                    price.thickness_mm.toString().includes(search) ||
                    price.unit_price.toString().includes(search) ||
                    (price.notes && price.notes.toLowerCase().includes(search))
                );
            }
            
            // Filtre matériau
            if (this.filters.material_id !== '') {
                filtered = filtered.filter(price => price.material_id == this.filters.material_id);
            }

            // Filtre taille
            if (this.filters.size_id !== '') {
                filtered = filtered.filter(price => price.size_id == this.filters.size_id);
            }
            
            // Filtre statut
            if (this.filters.active !== '') {
                const isActive = this.filters.active === 'true';
                filtered = filtered.filter(price => price.is_active === isActive);
            }
            
            // Filtre épaisseur
            if (this.filters.thickness_range) {
                if (this.filters.thickness_range === 'thin') {
                    filtered = filtered.filter(price => price.thickness_mm <= 2);
                } else if (this.filters.thickness_range === 'medium') {
                    filtered = filtered.filter(price => price.thickness_mm > 2 && price.thickness_mm <= 10);
                } else if (this.filters.thickness_range === 'thick') {
                    filtered = filtered.filter(price => price.thickness_mm > 10);
                }
            }
            
            // Tri
            filtered.sort((a, b) => {
                let aVal = a[this.sortField];
                let bVal = b[this.sortField];
                
                if (this.sortField === 'created_at' || this.sortField === 'effective_from') {
                    aVal = new Date(aVal);
                    bVal = new Date(bVal);
                }
                
                if (this.sortDirection === 'asc') {
                    return aVal > bVal ? 1 : -1;
                } else {
                    return aVal < bVal ? 1 : -1;
                }
            });
            
            this.filteredPrices = filtered;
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
            
            if (this.filters.material_id !== '') {
                const material = this.prices.find(p => p.material_id == this.filters.material_id);
                this.activeFilters.push({
                    key: 'material_id',
                    label: `Matériau: ${material ? material.material_name : 'Inconnu'}`
                });
            }

            if (this.filters.size_id !== '') {
                const size = this.sheetSizes.find(s => s.id == this.filters.size_id);
                this.activeFilters.push({
                    key: 'size_id',
                    label: `Taille: ${size ? size.designation : 'Inconnue'}`
                });
            }
            
            if (this.filters.active !== '') {
                this.activeFilters.push({
                    key: 'active',
                    label: `Statut: ${this.filters.active === 'true' ? 'Actifs' : 'Inactifs'}`
                });
            }
            
            if (this.filters.thickness_range) {
                const ranges = {
                    'thin': 'Fines (≤ 2mm)',
                    'medium': 'Moyennes (2-10mm)',
                    'thick': 'Épaisses (> 10mm)'
                };
                this.activeFilters.push({
                    key: 'thickness_range',
                    label: `Épaisseur: ${ranges[this.filters.thickness_range]}`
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
                material_id: '',
                size_id: '', 
                active: '',
                thickness_range: ''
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
            this.totalPages = Math.ceil(this.filteredPrices.length / this.perPage);
            this.currentPage = Math.min(this.currentPage, this.totalPages || 1);
            
            const start = (this.currentPage - 1) * this.perPage;
            const end = start + this.perPage;
            this.paginatedPrices = this.filteredPrices.slice(start, end);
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
            if (this.selectedPrices.length === this.filteredPrices.length) {
                this.selectedPrices = [];
            } else {
                this.selectedPrices = this.filteredPrices.map(price => price.id);
            }
        },
        
        clearSelection() {
            this.selectedPrices = [];
        },
        
        // Utilitaires de formatage
        formatPrice(price) {
            return new Intl.NumberFormat('fr-FR').format(price) + ' FCFA';
        },
        
        formatDate(date) {
            if (!date) return '';
            return new Date(date).toLocaleDateString('fr-FR');
        },
        
        // Actions individuelles
        deletePrice(id) {
            const price = this.prices.find(p => p.id === id);
            let message = `Êtes-vous sûr de vouloir supprimer le prix "${price.material_name} ${price.thickness_mm}mm" ?`;
            
            if (confirm(message)) {
                fetch(`/sheet-prices/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                })
                .then(response => {
                    if (response.ok) {
                        this.prices = this.prices.filter(price => price.id !== id);
                        this.applyFilters();
                        this.showToast('success', 'Prix supprimé avec succès');
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    this.showToast('error', 'Erreur lors de la suppression');
                });
            }
        },
        
        // Actions groupées (code existant simplifié pour l'exemple)
        bulkUpdate() {
            if (this.selectedPrices.length === 0) {
                this.showToast('warning', 'Veuillez sélectionner au moins un prix.');
                return;
            }
            this.showToast('warning', 'Fonctionnalité en développement.');
        },
        
        bulkExport() {
            if (this.selectedPrices.length === 0) {
                this.showToast('warning', 'Veuillez sélectionner au moins un prix.');
                return;
            }
            this.showToast('warning', 'Fonctionnalité en développement.');
        },
        
        bulkDelete() {
            if (this.selectedPrices.length === 0) {
                this.showToast('warning', 'Veuillez sélectionner au moins un prix.');
                return;
            }
            this.showToast('warning', 'Fonctionnalité en développement.');
        }
    }
}
</script>
@endsection