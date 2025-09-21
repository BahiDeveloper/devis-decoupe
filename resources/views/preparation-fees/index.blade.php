{{-- resources/views/preparation-fees/index.blade.php - Vue Index Frais de Préparation --}}
@extends('layouts.app')

@section('title', 'Gestion des Frais de Préparation')
@section('meta_description', 'Gestion complète des frais de préparation de fichiers DYM')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Frais de Préparation', 'url' => '#']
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
    
    .fee-badge {
        transition: all 0.2s ease;
        transform: scale(1);
    }
    
    .fee-badge:hover {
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

    /* Gradients personnalisés pour les cartes de statistiques */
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

    /* Styles spécifiques aux niveaux de préparation */
    .level-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.375rem 0.75rem;
        border-radius: 0.375rem;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .level-ready {
        background-color: rgba(34, 197, 94, 0.1);
        color: rgb(34, 197, 94);
        border: 1px solid rgba(34, 197, 94, 0.2);
    }

    .level-adjustment {
        background-color: rgba(251, 191, 36, 0.1);
        color: rgb(251, 191, 36);
        border: 1px solid rgba(251, 191, 36, 0.2);
    }

    .level-vectorization {
        background-color: rgba(239, 68, 68, 0.1);
        color: rgb(239, 68, 68);
        border: 1px solid rgba(239, 68, 68, 0.2);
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
<div class="space-y-6" x-data="preparationFeesIndex()" x-init="init()">
    
    {{-- Header avec statistiques --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Titre principal --}}
        <div class="lg:col-span-1">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Frais de Préparation</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-400">
                <span x-text="filteredFees.length"></span> frais affichés sur {{ $preparationFees->total() }} au total
            </p>
        </div>
        
        {{-- Statistiques rapides --}}
        <div class="lg:col-span-2 grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="stat-card rounded-lg p-4 text-white">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-2xl font-bold">{{ number_format($stats['total_fees']) }}</p>
                        <p class="text-sm opacity-90">Total frais</p>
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
                        <p class="text-2xl font-bold">{{ number_format($stats['active_fees']) }}</p>
                        <p class="text-sm opacity-90">Frais actifs</p>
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
                        <p class="text-lg font-bold">{{ number_format($stats['average_fee'], 0, ',', ' ') }}</p>
                        <p class="text-sm opacity-90">Tarif moyen FCFA</p>
                    </div>
                    <div class="p-2 bg-white bg-opacity-20 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="stat-card rounded-lg p-4 text-white">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-xs font-bold">{{ number_format($stats['fee_range']['min'], 0, ',', ' ') }} - {{ number_format($stats['fee_range']['max'], 0, ',', ' ') }}</p>
                        <p class="text-sm opacity-90">Plage tarifs FCFA</p>
                    </div>
                    <div class="p-2 bg-white bg-opacity-20 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="stat-card rounded-lg p-4 text-white">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-2xl font-bold">{{ number_format($stats['usage_count']) }}</p>
                        <p class="text-sm opacity-90">Utilisations</p>
                    </div>
                    <div class="p-2 bg-white bg-opacity-20 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 00-2 2h2a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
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
            <div x-show="selectedFees.length > 0" 
                 x-transition
                 class="flex items-center space-x-2">
                <button @click="bulkUpdate()" 
                        class="flex items-center space-x-2 px-3 py-1 text-sm text-blue-700 bg-blue-100 hover:bg-blue-200 dark:bg-blue-900/20 dark:text-blue-400 dark:hover:bg-blue-900/40 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                    <span>Modifier</span>
                </button>
                <button @click="bulkDelete()" 
                        class="flex items-center space-x-2 px-3 py-1 text-sm text-red-700 bg-red-100 hover:bg-red-200 dark:bg-red-900/20 dark:text-red-400 dark:hover:bg-red-900/40 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
                    <span>Supprimer</span>
                </button>
            </div>
            
            {{-- Actions spéciales --}}
            {{-- <a href="{{ route('preparation-fees.usage-report') }}"  --}}
            <a href="#" 
               class="flex items-center space-x-2 px-3 py-1 text-sm text-green-700 bg-green-100 hover:bg-green-200 dark:bg-green-900/20 dark:text-green-400 dark:hover:bg-green-900/40 rounded-lg transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 00-2 2h2a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                </svg>
                <span>Rapport</span>
            </a>
            
            {{-- Bouton créer frais (modal) --}}
            <button @click="openCreateModal()" 
                    class="flex items-center space-x-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                <span>Nouveau Frais</span>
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
                           placeholder="Nom, niveau, description..."
                           class="block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            {{-- Filtre par niveau --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Désignation
                </label>
                <select x-model="filters.level" 
                        @change="applyFilters()"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Tous</option>
                    @if(isset($levels))
                        @foreach($levels as $level)
                            <option value="{{ $level }}">{{ $level }}</option>
                        @endforeach
                    @endif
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

    {{-- Table des frais de préparation --}}
    <div class="table-container overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                {{-- <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Période validité
                        </th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead> --}}


                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            <input type="checkbox" 
                                @change="toggleSelectAll()"
                                :checked="selectedFees.length === filteredFees.length && filteredFees.length > 0"
                                :indeterminate="selectedFees.length > 0 && selectedFees.length < filteredFees.length"
                                class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Désignation
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Description
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Montant
                        </th>
                        {{-- <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            utilisation
                        </th> --}}
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Statut
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Période validité
                        </th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>






                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    <template x-for="fee in paginatedFees" :key="fee.id">
                        <tr class="table-row fade-in">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <label class="flex items-center">
                                    <input type="checkbox" 
                                           :value="fee.id"
                                           x-model="selectedFees"
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                </label>
                            </td>
                            
                            {{-- Niveau --}}
                            <td class="px-6 py-4 whitespace-nowrap  font-bold">
                                <span class="level-badge"
                                      :class="{
                                          'level-ready': fee.level === 'ready',
                                          'level-adjustment': fee.level === 'adjustment',
                                          'level-vectorization': fee.level === 'vectorization'
                                      }"
                                      x-text="getLevelLabel(fee.level)"></span>
                            </td>

                            {{-- Nom & Description --}}
                            <td class="px-6 py-4">
                                <div>
                                    <div class="text-sm font-medium text-gray-900 dark:text-white" x-text="fee.display_name"></div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400 mt-1" x-text="fee.description || 'Aucune description'"></div>
                                </div>
                            </td>

                            {{-- Montant --}}
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="fee-badge">
                                    <div class="text-sm" 
                                         :class="fee.fee_amount == 0 ? 'text-green-600 dark:text-green-400' : 'text-gray-900 dark:text-white'" 
                                         x-text="fee.fee_amount == 0 ? 'GRATUIT' : formatPrice(fee.fee_amount)"></div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400" x-show="fee.fee_amount > 0">FCFA HT</div>
                                </div>
                            </td>

                            {{-- Ordre d'affichage --}}
                            {{-- <td class="px-6 py-4 whitespace-nowrap text-center">
                                <span class="inline-flex items-center justify-center w-8 h-8 text-sm font-medium text-gray-600 dark:text-gray-400 bg-gray-100 dark:bg-gray-700 rounded-full"
                                      x-text="fee.sort_order"></span>
                            </td> --}}

                            {{-- Statut --}}
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full"
                                      :class="fee.active ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300' : 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300'">
                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path x-show="fee.active" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        <path x-show="!fee.active" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <span x-text="fee.active ? 'Actif' : 'Inactif'"></span>
                                </span>
                            </td>

                            {{-- Période --}}
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-500 dark:text-gray-400">
                                <div x-text="formatDate(fee.effective_from)"></div>
                                <div x-show="fee.effective_until" x-text="'→ ' + formatDate(fee.effective_until)" class="text-red-500"></div>
                                <div x-show="!fee.effective_until" class="text-green-500">∞</div>
                            </td>

                            {{-- Actions --}}
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex items-center justify-end space-x-2">
                                    <a :href="`/preparation-fees/${fee.id}`" 
                                       class="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-200"
                                       title="Voir">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>
                                    <button @click="openEditModal(fee)" 
                                            class="text-yellow-600 hover:text-yellow-900 dark:text-yellow-400 dark:hover:text-yellow-200"
                                            title="Modifier">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </button>
                                    <button @click="openDeleteModal(fee)" 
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
        <div x-show="filteredFees.length === 0" 
             class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Aucun frais trouvé</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                <span x-show="!hasActiveFilters()">Commencez par créer un nouveau frais de préparation.</span>
                <span x-show="hasActiveFilters()">Essayez de modifier vos filtres de recherche.</span>
            </p>
            <div class="mt-6" x-show="!hasActiveFilters()">
                <button @click="openCreateModal()" 
                        class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    Nouveau Frais
                </button>
            </div>
        </div>
    </div>

    {{-- Pagination complète --}}
    <div x-show="filteredFees.length > perPage" 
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
                    <span class="font-medium" x-text="Math.min(currentPage * perPage, filteredFees.length)"></span>
                    sur 
                    <span class="font-medium" x-text="filteredFees.length"></span>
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
                            Créer un nouveau frais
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
    
                    {{-- Niveau - maintenant un champ de saisie --}}
                    <div class="mb-4">
                        <label for="modal_level" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Désignation <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                            id="modal_level"
                            x-model="createForm.level"
                            class="input-field" 
                            :class="{ 'error': createFormErrors.level }"
                            placeholder="Ex: ready, adjustment, vectorization..."
                            required>
                        <div x-show="createFormErrors.level" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="createFormErrors.level"></div>
                        <div class="text-gray-500 text-xs mt-1">Niveau de préparation du fichier</div>
                    </div>

                    {{-- Description --}}
                    <div class="mb-4">
                        <label for="modal_description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Description <span class="text-red-500">*</span>
                        </label>
                        <textarea id="modal_description"
                                x-model="createForm.description"
                                rows="3"
                                class="input-field"
                                :class="{ 'error': createFormErrors.description }"
                                placeholder="Description détaillée du niveau de préparation..."
                                required></textarea>
                        <div x-show="createFormErrors.description" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="createFormErrors.description"></div>
                    </div>

                    {{-- Montant forfait --}}
                    <div class="mb-4">
                        <label for="modal_fee_amount" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Montant du frais (FCFA HT) <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="number" 
                                id="modal_fee_amount"
                                x-model="createForm.fee_amount"
                                min="0"
                                step="1"
                                class="input-field pr-16" 
                                :class="{ 'error': createFormErrors.fee_amount }"
                                placeholder="Ex: 10000 (0 pour gratuit)"
                                required>
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                <span class="text-gray-500 text-sm">FCFA</span>
                            </div>
                        </div>
                        <div x-show="createFormErrors.fee_amount" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="createFormErrors.fee_amount"></div>
                        <div class="text-gray-500 text-xs mt-1">Frais fixe pour ce niveau de préparation (0 = gratuit)</div>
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
                                Créer le frais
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
                            Modifier le frais de préparation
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
                {{-- <form @submit.prevent="submitEditForm()" class="px-6 py-4">
    
                    <div class="mb-4">
                        <label for="edit_level" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Niveau <span class="text-red-500">*</span>
                        </label>
                        <select id="edit_level" 
                                x-model="editForm.level"
                                @change="onEditLevelChange()"
                                class="input-field" 
                                :class="{ 'error': editFormErrors.level }"
                                required>
                            <option value="">Sélectionnez un niveau</option>
                            <option value="ready">Fichier prêt</option>
                            <option value="adjustment">Ajustements nécessaires</option>
                            <option value="vectorization">Vectorisation complexe</option>
                        </select>
                        <div x-show="editFormErrors.level" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="editFormErrors.level"></div>
                    </div>

                    <div class="mb-4">
                        <label for="edit_display_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Nom d'affichage <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                            id="edit_display_name"
                            x-model="editForm.display_name"
                            class="input-field" 
                            :class="{ 'error': editFormErrors.display_name }"
                            placeholder="Ex: Fichier prêt à utiliser"
                            required>
                        <div x-show="editFormErrors.display_name" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="editFormErrors.display_name"></div>
                    </div>

                    <div class="mb-4">
                        <label for="edit_description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Description
                        </label>
                        <textarea id="edit_description"
                                x-model="editForm.description"
                                rows="3"
                                class="input-field"
                                placeholder="Description détaillée du niveau de préparation..."></textarea>
                        <div x-show="editFormErrors.description" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="editFormErrors.description"></div>
                    </div>

                    <div class="mb-4">
                        <label for="edit_fee_amount" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Montant du frais (FCFA HT) <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="number" 
                                id="edit_fee_amount"
                                x-model="editForm.fee_amount"
                                min="0"
                                step="1"
                                class="input-field pr-16" 
                                :class="{ 'error': editFormErrors.fee_amount }"
                                placeholder="Ex: 10000"
                                required>
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                <span class="text-gray-500 text-sm">FCFA</span>
                            </div>
                        </div>
                        <div x-show="editFormErrors.fee_amount" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="editFormErrors.fee_amount"></div>
                    </div>

                    <div class="mb-4">
                        <label for="edit_sort_order" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Ordre d'affichage
                        </label>
                        <input type="number" 
                            id="edit_sort_order"
                            x-model="editForm.sort_order"
                            min="0"
                            step="1"
                            class="input-field"
                            placeholder="Ex: 1, 2, 3...">
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Statut
                        </label>
                        <label class="flex items-center">
                            <input type="checkbox" 
                                x-model="editForm.active"
                                class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Frais actif</span>
                        </label>
                    </div>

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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                                Modifier le frais
                            </span>
                            <span x-show="isSubmittingEdit">
                                <svg class="w-4 h-4 mr-2 inline animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path>
                                </svg>
                                Modification...
                            </span>
                        </button>
                    </div>
                </form> --}}
                <form @submit.prevent="submitEditForm()" class="px-6 py-4">
                    {{-- Niveau - maintenant un champ de saisie --}}
                    <div class="mb-4">
                        <label for="edit_level" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Niveau <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                            id="edit_level"
                            x-model="editForm.level"
                            class="input-field" 
                            :class="{ 'error': editFormErrors.level }"
                            placeholder="Ex: ready, adjustment, vectorization..."
                            required>
                        <div x-show="editFormErrors.level" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="editFormErrors.level"></div>
                        <div class="text-gray-500 text-xs mt-1">Niveau de préparation du fichier</div>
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
                                placeholder="Description détaillée du niveau de préparation..."
                                required></textarea>
                        <div x-show="editFormErrors.description" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="editFormErrors.description"></div>
                    </div>

                    {{-- Montant frais --}}
                    <div class="mb-4">
                        <label for="edit_fee_amount" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Montant du frais (FCFA HT) <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="number" 
                                id="edit_fee_amount"
                                x-model="editForm.fee_amount"
                                min="0"
                                step="1"
                                class="input-field pr-16" 
                                :class="{ 'error': editFormErrors.fee_amount }"
                                placeholder="Ex: 10000"
                                required>
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                <span class="text-gray-500 text-sm">FCFA</span>
                            </div>
                        </div>
                        <div x-show="editFormErrors.fee_amount" 
                            class="text-red-500 text-sm mt-1" 
                            x-text="editFormErrors.fee_amount"></div>
                    </div>

                    {{-- Statut --}}
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Statut
                        </label>
                        <label class="flex items-center">
                            <input type="checkbox" 
                                x-model="editForm.active"
                                class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Frais actif</span>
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                                Modifier le frais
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
                        {{-- Informations du frais à supprimer --}}
                        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 border-l-4 border-red-500">
                            <div class="flex items-center space-x-3">
                                <div class="level-badge"
                                     :class="{
                                         'level-ready': deleteTarget.level === 'ready',
                                         'level-adjustment': deleteTarget.level === 'adjustment',
                                         'level-vectorization': deleteTarget.level === 'vectorization'
                                     }"
                                     x-text="getLevelLabel(deleteTarget.level)"></div>
                                <div>
                                    <p class="font-medium text-gray-900 dark:text-white" x-text="deleteTarget.display_name"></p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400" x-text="deleteTarget.description"></p>
                                    <p class="text-sm font-medium" 
                                       :class="deleteTarget.fee_amount == 0 ? 'text-green-600 dark:text-green-400' : 'text-gray-900 dark:text-white'"
                                       x-text="deleteTarget.fee_amount == 0 ? 'GRATUIT' : formatPrice(deleteTarget.fee_amount)"></p>
                                </div>
                            </div>
                        </div>

                        {{-- Message de confirmation --}}
                        <p class="text-gray-700 dark:text-gray-300">
                            Êtes-vous sûr de vouloir supprimer définitivement ce frais de préparation ?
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
    $feesData = $preparationFees->map(function($fee) {
        return [
            'id' => $fee->id,
            'level' => $fee->level,
            'display_name' => $fee->display_name,
            'description' => $fee->description,
            'fee_amount' => $fee->fee_amount,
            'active' => $fee->active,
            'sort_order' => $fee->sort_order,
            'effective_from' => $fee->effective_from->toISOString(),
            'effective_until' => $fee->effective_until?->toISOString(),
            'created_at' => $fee->created_at->toISOString()
        ];
    })->values();
@endphp

<script>
function preparationFeesIndex() {
    return {
        // Données des frais depuis la base de données
        fees: @json($feesData),
        
        // État des filtres
        filters: {
            search: '',
            level: '',
            active: ''
        },
        
        // Affichage des filtres
        showFilters: false,
        
        // État de tri
        sortField: 'sort_order',
        sortDirection: 'asc',
        
        // État de pagination
        currentPage: 1,
        perPage: 15,
        jumpToPage: null,
        
        // Sélection
        selectedFees: [],
        
        // Modal de création
        showCreateModal: false,
        isSubmittingCreate: false,
        modalKeydownHandler: null,
        createForm: {
            level: '',
            display_name: '',
            description: '',
            fee_amount: '',
            sort_order: ''
        },
        createFormErrors: {},
        
        // Modal d'édition
        showEditModal: false,
        isSubmittingEdit: false,
        editForm: {
            id: '',
            level: '',
            display_name: '',
            description: '',
            fee_amount: '',
            sort_order: '',
            active: true
        },
        editFormErrors: {},
        currentEditingFee: null,

        // Modal de suppression
        showDeleteModal: false,
        isDeleting: false,
        deleteTarget: null,

        // Données calculées
        filteredFees: [],
        paginatedFees: [],
        totalPages: 0,
        activeFilters: [],
        
        // Initialisation
        init() {
            this.showCreateModal = false;
            this.applyFilters();
        },

        // === GESTION DES NIVEAUX ===
        getLevelLabel(level) {
            const levels = {
                'ready': 'Fichier prêt',
                'adjustment': 'Ajustements',
                'vectorization': 'Vectorisation'
            };
            return levels[level] || level;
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

        // resetCreateForm() {
        //     this.createForm = {
        //         level: '',
        //         display_name: '',
        //         description: '',
        //         fee_amount: '',
        //         sort_order: ''
        //     };
        //     this.createFormErrors = {};
        //     this.isSubmittingCreate = false;
        // },
        resetCreateForm() {
            this.createForm = {
                level: '',
                description: '',
                fee_amount: ''
            };
            this.createFormErrors = {};
            this.isSubmittingCreate = false;
        },

        onModalLevelChange() {
            this.validateCreateForm();
            // Auto-remplir les champs selon le niveau sélectionné
            const levelDefaults = {
                'ready': {
                    display_name: 'Fichier prêt',
                    description: 'Fichier DXF prêt à l\'utilisation, aucune préparation nécessaire',
                    fee_amount: 0
                },
                'adjustment': {
                    display_name: 'Ajustements / Imbrication',
                    description: 'Ajustements mineurs et optimisation de l\'imbrication des pièces',
                    fee_amount: 10000
                },
                'vectorization': {
                    display_name: 'Vectorisation complexe',
                    description: 'Vectorisation complète et préparation avancée du fichier',
                    fee_amount: 15000
                }
            };

            if (levelDefaults[this.createForm.level]) {
                const defaults = levelDefaults[this.createForm.level];
                this.createForm.display_name = defaults.display_name;
                this.createForm.description = defaults.description;
                this.createForm.fee_amount = defaults.fee_amount;
            }
        },

        // validateCreateForm() {
        //     this.createFormErrors = {};

        //     if (!this.createForm.level) {
        //         this.createFormErrors.level = 'Le niveau est obligatoire.';
        //     }

        //     if (!this.createForm.display_name) {
        //         this.createFormErrors.display_name = 'Le nom d\'affichage est obligatoire.';
        //     }

        //     if (!this.createForm.fee_amount && this.createForm.fee_amount !== 0) {
        //         this.createFormErrors.fee_amount = 'Le montant du frais est obligatoire.';
        //     } else {
        //         const amount = parseFloat(this.createForm.fee_amount);
        //         if (isNaN(amount) || amount < 0) {
        //             this.createFormErrors.fee_amount = 'Le montant du frais doit être positif ou nul.';
        //         }
        //     }

        //     return Object.keys(this.createFormErrors).length === 0;
        // },
        validateCreateForm() {
            this.createFormErrors = {};

            if (!this.createForm.level) {
                this.createFormErrors.level = 'Le niveau est obligatoire.';
            }

            if (!this.createForm.description) {
                this.createFormErrors.description = 'La description est obligatoire.';
            }

            if (!this.createForm.fee_amount && this.createForm.fee_amount !== 0) {
                this.createFormErrors.fee_amount = 'Le montant du frais est obligatoire.';
            } else {
                const amount = parseFloat(this.createForm.fee_amount);
                if (isNaN(amount) || amount < 0) {
                    this.createFormErrors.fee_amount = 'Le montant du frais doit être positif ou nul.';
                }
            }

            return Object.keys(this.createFormErrors).length === 0;
        },

        // async submitCreateForm() {
        //     if (!this.validateCreateForm()) {
        //         return;
        //     }

        //     this.isSubmittingCreate = true;

        //     try {
        //         const response = await fetch('{{ route("preparation-fees.store") }}', {
        //             method: 'POST',
        //             headers: {
        //                 'Content-Type': 'application/json',
        //                 'X-CSRF-TOKEN': '{{ csrf_token() }}',
        //                 'Accept': 'application/json'
        //             },
        //             // body: JSON.stringify({
        //             //     level: this.createForm.level,
        //             //     display_name: this.createForm.display_name,
        //             //     description: this.createForm.description,
        //             //     fee_amount: parseFloat(this.createForm.fee_amount),
        //             //     sort_order: this.createForm.sort_order ? parseInt(this.createForm.sort_order) : null,
        //             //     active: true,
        //             //     effective_from: new Date().toISOString().split('T')[0]
        //             // })
        //             body: JSON.stringify({
        //                 level: this.createForm.level,
        //                 description: this.createForm.description,
        //                 fee_amount: parseFloat(this.createForm.fee_amount),
        //                 active: true,
        //                 effective_from: new Date().toISOString().split('T')[0]
        //             })
        //         });

        //         const data = await response.json();

        //         if (response.ok) {
        //             const newFee = {
        //                 id: data.fee.id,
        //                 level: data.fee.level,
        //                 display_name: data.fee.display_name,
        //                 description: data.fee.description,
        //                 fee_amount: data.fee.fee_amount,
        //                 active: data.fee.active,
        //                 sort_order: data.fee.sort_order,
        //                 effective_from: data.fee.effective_from,
        //                 effective_until: data.fee.effective_until,
        //                 created_at: data.fee.created_at
        //             };

        //             this.fees.unshift(newFee);
        //             this.applyFilters();
        //             this.closeCreateModal();
                    
        //             this.showToast('success', data.message || 'Frais créé avec succès !');
        //         } else {
        //             if (data.errors) {
        //                 this.createFormErrors = data.errors;
        //             } else {
        //                 this.showToast('error', data.message || 'Erreur lors de la création du frais.');
        //             }
        //         }
        //     } catch (error) {
        //         console.error('Erreur:', error);
        //         this.showToast('error', 'Erreur de connexion. Veuillez réessayer.');
        //     } finally {
        //         this.isSubmittingCreate = false;
        //     }
        // },
        async submitCreateForm() {
            if (!this.validateCreateForm()) {
                return;
            }

            this.isSubmittingCreate = true;

            try {
                const response = await fetch('{{ route("preparation-fees.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        level: this.createForm.level,
                        description: this.createForm.description,
                        fee_amount: parseFloat(this.createForm.fee_amount),
                        active: true,
                        effective_from: new Date().toISOString().split('T')[0]
                    })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    const newFee = {
                        id: data.fee.id,
                        level: data.fee.level,
                        description: data.fee.description,
                        fee_amount: data.fee.fee_amount,
                        active: data.fee.active,
                        effective_from: data.fee.effective_from,
                        effective_until: data.fee.effective_until,
                        created_at: data.fee.created_at
                    };

                    this.fees.unshift(newFee);
                    this.applyFilters();
                    this.closeCreateModal();
                    
                    this.showToast('success', data.message);
                } else {
                    // Gestion des erreurs de validation et autres erreurs
                    if (response.status === 422 && data.errors) {
                        // Erreurs de validation : afficher dans les champs ET dans un toast
                        this.createFormErrors = data.errors;
                        
                        // Créer un message d'erreur pour le toast
                        const errorMessages = Object.values(data.errors).flat();
                        this.showToast('error', 'Erreurs de validation : ' + errorMessages.join(', '));
                    } else {
                        // Autres erreurs : afficher uniquement dans le toast
                        this.showToast('error', data.message || 'Erreur lors de la création du frais.');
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
        openEditModal(fee) {
            this.currentEditingFee = fee;
            this.editForm = {
                id: fee.id,
                level: fee.level,
                description: fee.description || '',
                fee_amount: fee.fee_amount,
                active: fee.active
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

        // resetEditForm() {
        //     this.editForm = {
        //         id: '',
        //         level: '',
        //         display_name: '',
        //         description: '',
        //         fee_amount: '',
        //         sort_order: '',
        //         active: true
        //     };
        //     this.editFormErrors = {};
        //     this.currentEditingFee = null;
        //     this.isSubmittingEdit = false;
        // },
        resetEditForm() {
            this.editForm = {
                id: '',
                level: '',
                description: '',
                fee_amount: '',
                active: true
            };
            this.editFormErrors = {};
            this.currentEditingFee = null;
            this.isSubmittingEdit = false;
        },

        onEditLevelChange() {
            this.validateEditForm();
        },

        // validateEditForm() {
        //     this.editFormErrors = {};

        //     if (!this.editForm.level) {
        //         this.editFormErrors.level = 'Le niveau est obligatoire.';
        //     }

        //     if (!this.editForm.display_name) {
        //         this.editFormErrors.display_name = 'Le nom d\'affichage est obligatoire.';
        //     }

        //     if (!this.editForm.fee_amount && this.editForm.fee_amount !== 0) {
        //         this.editFormErrors.fee_amount = 'Le montant du frais est obligatoire.';
        //     } else {
        //         const amount = parseFloat(this.editForm.fee_amount);
        //         if (isNaN(amount) || amount < 0) {
        //             this.editFormErrors.fee_amount = 'Le montant du frais doit être positif ou nul.';
        //         }
        //     }

        //     return Object.keys(this.editFormErrors).length === 0;
        // },

        validateEditForm() {
            this.editFormErrors = {};

            if (!this.editForm.level) {
                this.editFormErrors.level = 'Le niveau est obligatoire.';
            }

            if (!this.editForm.description) {
                this.editFormErrors.description = 'La description est obligatoire.';
            }

            if (!this.editForm.fee_amount && this.editForm.fee_amount !== 0) {
                this.editFormErrors.fee_amount = 'Le montant du frais est obligatoire.';
            } else {
                const amount = parseFloat(this.editForm.fee_amount);
                if (isNaN(amount) || amount < 0) {
                    this.editFormErrors.fee_amount = 'Le montant du frais doit être positif ou nul.';
                }
            }

            return Object.keys(this.editFormErrors).length === 0;
        },


        // async submitEditForm() {
        //     if (!this.validateEditForm()) {
        //         return;
        //     }

        //     this.isSubmittingEdit = true;

        //     try {
        //         const response = await fetch(`/preparation-fees/${this.editForm.id}`, {
        //             method: 'PUT',
        //             headers: {
        //                 'Content-Type': 'application/json',
        //                 'X-CSRF-TOKEN': '{{ csrf_token() }}',
        //                 'Accept': 'application/json'
        //             },
        //             // body: JSON.stringify({
        //             //     level: this.editForm.level,
        //             //     display_name: this.editForm.display_name,
        //             //     description: this.editForm.description,
        //             //     fee_amount: parseFloat(this.editForm.fee_amount),
        //             //     sort_order: this.editForm.sort_order ? parseInt(this.editForm.sort_order) : null,
        //             //     active: this.editForm.active
        //             // })

        //             body: JSON.stringify({
        //                 level: this.editForm.level,
        //                 description: this.editForm.description,
        //                 fee_amount: parseFloat(this.editForm.fee_amount),
        //                 active: this.editForm.active
        //             })
        //         });

        //         const data = await response.json();

        //         if (response.ok) {
        //             // Mettre à jour le frais dans la liste
        //             const index = this.fees.findIndex(f => f.id === this.editForm.id);
        //             if (index !== -1) {
        //                 this.fees[index] = {
        //                     id: data.fee.id,
        //                     level: data.fee.level,
        //                     display_name: data.fee.display_name,
        //                     description: data.fee.description,
        //                     fee_amount: data.fee.fee_amount,
        //                     active: data.fee.active,
        //                     sort_order: data.fee.sort_order,
        //                     effective_from: data.fee.effective_from,
        //                     effective_until: data.fee.effective_until,
        //                     created_at: data.fee.created_at
        //                 };
        //             }

        //             this.applyFilters();
        //             this.closeEditModal();
                    
        //             this.showToast('success', data.message || 'Frais modifié avec succès !');
        //         } else {
        //             if (data.errors) {
        //                 this.editFormErrors = data.errors;
        //             } else {
        //                 this.showToast('error', data.message || 'Erreur lors de la modification du frais.');
        //             }
        //         }
        //     } catch (error) {
        //         console.error('Erreur:', error);
        //         this.showToast('error', 'Erreur de connexion. Veuillez réessayer.');
        //     } finally {
        //         this.isSubmittingEdit = false;
        //     }
        // },

        
        async submitEditForm() {
            if (!this.validateEditForm()) {
                return;
            }

            this.isSubmittingEdit = true;

            try {
                const response = await fetch(`/preparation-fees/${this.editForm.id}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        level: this.editForm.level,
                        description: this.editForm.description,
                        fee_amount: parseFloat(this.editForm.fee_amount),
                        active: this.editForm.active
                    })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    // Mettre à jour le frais dans la liste
                    const index = this.fees.findIndex(f => f.id === this.editForm.id);
                    if (index !== -1) {
                        this.fees[index] = {
                            id: data.fee.id,
                            level: data.fee.level,
                            description: data.fee.description,
                            fee_amount: data.fee.fee_amount,
                            active: data.fee.active,
                            effective_from: data.fee.effective_from,
                            effective_until: data.fee.effective_until,
                            created_at: data.fee.created_at
                        };
                    }

                    this.applyFilters();
                    this.closeEditModal();
                    
                    this.showToast('success', data.message);
                } else {
                    // Gestion des erreurs de validation et autres erreurs
                    if (response.status === 422 && data.errors) {
                        // Erreurs de validation : afficher dans les champs ET dans un toast
                        this.editFormErrors = data.errors;
                        
                        // Créer un message d'erreur pour le toast
                        const errorMessages = Object.values(data.errors).flat();
                        this.showToast('error', 'Erreurs de validation : ' + errorMessages.join(', '));
                    } else {
                        // Autres erreurs : afficher uniquement dans le toast
                        this.showToast('error', data.message || 'Erreur lors de la modification du frais.');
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
        openDeleteModal(fee) {
            this.deleteTarget = fee;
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
                const response = await fetch(`/preparation-fees/${this.deleteTarget.id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    // Supprimer de la liste locale
                    this.fees = this.fees.filter(fee => fee.id !== this.deleteTarget.id);
                    this.applyFilters();
                    this.closeDeleteModal();
                    
                    this.showToast('success', data.message);
                } else {
                    // Gérer les erreurs (utilisation dans des devis, etc.)
                    this.showToast('error', data.message);
                    
                    if (data.usage_count) {
                        // Si le frais est utilisé, ne pas fermer le modal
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
        applyFilters() {
            let filtered = [...this.fees];
            
            if (this.filters.search) {
                const search = this.filters.search.toLowerCase();
                filtered = filtered.filter(fee => 
                    fee.level.toLowerCase().includes(search) ||
                    fee.display_name.toLowerCase().includes(search) ||
                    (fee.description && fee.description.toLowerCase().includes(search)) ||
                    fee.fee_amount.toString().includes(search)
                );
            }
            
            if (this.filters.level !== '') {
                filtered = filtered.filter(fee => fee.level === this.filters.level);
            }
            
            if (this.filters.active !== '') {
                const isActive = this.filters.active === 'true';
                filtered = filtered.filter(fee => fee.active === isActive);
            }
            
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
            
            this.filteredFees = filtered;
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
            
            if (this.filters.level !== '') {
                this.activeFilters.push({
                    key: 'level',
                    label: `Niveau: ${this.getLevelLabel(this.filters.level)}`
                });
            }
            
            if (this.filters.active !== '') {
                this.activeFilters.push({
                    key: 'active',
                    label: `Statut: ${this.filters.active === 'true' ? 'Actifs' : 'Inactifs'}`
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
                level: '',
                active: ''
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
            this.totalPages = Math.ceil(this.filteredFees.length / this.perPage);
            this.currentPage = Math.min(this.currentPage, this.totalPages || 1);
            
            const start = (this.currentPage - 1) * this.perPage;
            const end = start + this.perPage;
            this.paginatedFees = this.filteredFees.slice(start, end);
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
            if (this.selectedFees.length === this.filteredFees.length) {
                this.selectedFees = [];
            } else {
                this.selectedFees = this.filteredFees.map(fee => fee.id);
            }
        },
        
        // === UTILITAIRES DE FORMATAGE ===
        formatPrice(price) {
            return new Intl.NumberFormat('fr-FR').format(price) + ' FCFA';
        },
        
        formatDate(date) {
            if (!date) return '';
            return new Date(date).toLocaleDateString('fr-FR');
        },
        
        // === ACTIONS GROUPÉES ===
        bulkUpdate() {
            if (this.selectedFees.length === 0) {
                this.showToast('warning', 'Veuillez sélectionner au moins un frais.');
                return;
            }
            this.showToast('warning', 'Fonctionnalité en développement.');
        },
        
        bulkDelete() {
            if (this.selectedFees.length === 0) {
                this.showToast('warning', 'Veuillez sélectionner au moins un frais.');
                return;
            }
            this.showToast('warning', 'Fonctionnalité en développement.');
        }
    }
}
</script>
@endsection
