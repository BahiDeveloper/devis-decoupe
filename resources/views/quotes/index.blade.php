{{-- resources/views/quotes/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Liste des Devis')
@section('meta_description', 'Gestion complète des devis de découpe laser DYM')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Devis', 'url' => '#']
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
    
    .status-badge {
        animation: pulse-subtle 2s infinite;
    }
    
    @keyframes pulse-subtle {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.8; }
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


    [x-cloak] { 
        display: none !important; 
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
<div class="space-y-6" x-data="quotesIndex()" x-init="init()">
    
    {{-- Header avec statistiques --}}
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        {{-- Titre principal --}}
        <div class="lg:col-span-2">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Gestion des Devis</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-400">
                <span x-text="filteredQuotes.length"></span> devis affichés sur {{ $quotes->total() }} au total
            </p>
        </div>
        
        {{-- Statistiques rapides --}}
        <div class="lg:col-span-2 grid grid-cols-2 gap-4">
        {{-- <div class="lg:col-span-2 flex gap-4"> --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center">
                    <div class="p-2 bg-blue-100 dark:bg-blue-900/30 rounded-lg">
                        <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        {{-- <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total']) }}</p> --}}
                        <p class="text-2xl font-bold text-gray-900 dark:text-white" x-text="stats.total.toLocaleString('fr-FR')"></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Total devis</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center">
                    <div class="p-2 bg-green-100 dark:bg-green-900/30 rounded-lg">
                        <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        {{-- <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total_value'], 0, ',', ' ') }}</p> --}}
                        {{-- <p class="text-2xl font-bold text-gray-900 dark:text-white" x-text="stats.total_value.toLocaleString('fr-FR')"></p> --}}
                        <p class="text-2xl font-bold text-gray-900 dark:text-white" x-text="formatCurrency(stats.total_value)"></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">FCFA (définitifs)</p>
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
            {{-- Bouton export --}}
            <div class="relative" x-data="{ open: false }">
                {{-- /on enlève les boutons d'exprotation pour les faires plus tard --}}
                {{-- <button @click="open = !open" 
                        class="flex items-center space-x-2 px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <span>Exporter</span>
                </button> --}}
                
                <div x-show="open" 
                     @click.away="open = false"
                     x-transition
                     class="absolute right-0 mt-2 w-48 bg-white dark:bg-gray-800 rounded-lg shadow-lg border border-gray-200 dark:border-gray-700 z-20">
                    <div class="py-1">
                        <a @click="exportToExcel()" class="flex items-center px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 cursor-pointer">
                            <svg class="w-4 h-4 mr-3 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M6 2a2 2 0 00-2 2v12a2 2 0 002 2h8a2 2 0 002-2V7.414A2 2 0 0015.414 6L12 2.586A2 2 0 0010.586 2H6zm2 10a1 1 0 10-2 0v3a1 1 0 102 0v-3zm2-3a1 1 0 011 1v5a1 1 0 11-2 0v-5a1 1 0 011-1zm4-1a1 1 0 10-2 0v7a1 1 0 102 0V8z" clip-rule="evenodd"></path>
                            </svg>
                            Export Excel
                        </a>
                        <a @click="exportToPdf()" class="flex items-center px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 cursor-pointer">
                            <svg class="w-4 h-4 mr-3 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z" clip-rule="evenodd"></path>
                            </svg>
                            Export PDF
                        </a>
                    </div>
                </div>
            </div>
            
            {{-- Bouton créer devis --}}
            <a href="{{ route('quotes.create') }}" 
               class="flex items-center space-x-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                <span>Nouveau Devis</span>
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
                           placeholder="Numéro, client, notes..."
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
                    <option value="">Tous les statuts</option>
                    @foreach($statuses as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Filtre mode feuilles --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Mode Feuilles
                </label>
                <select x-model="filters.sheetMode" 
                        @change="applyFilters()"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Tous les modes</option>
                    <option value="dym">DYM fournit</option>
                    <option value="client">Client fournit</option>
                </select>
            </div>
        </div>

        {{-- Filtres de date --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Date de début
                </label>
                <input type="date" 
                       x-model="filters.dateFrom"
                       @change="applyFilters()"
                       class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Date de fin
                </label>
                <input type="date" 
                       x-model="filters.dateTo"
                       @change="applyFilters()"
                       class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="flex items-end">
                <button @click="clearFilters()" 
                        class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Réinitialiser
                </button>
            </div>
        </div>

        {{-- Filtres actifs --}}
        <div x-show="activeFilters.length > 0" 
             x-transition
             class="flex flex-wrap gap-2">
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

    {{-- Actions en lot --}}
    <div x-show="selectedQuotes.length > 0" 
         x-transition
         class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-xl p-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <span class="text-sm font-medium text-blue-900 dark:text-blue-300">
                    <span x-text="selectedQuotes.length"></span> devis sélectionné(s)
                </span>
            </div>
            <div class="flex space-x-2">
                <button @click="bulkDelete()" 
                        class="px-3 py-1 text-sm text-red-700 bg-red-100 hover:bg-red-200 dark:bg-red-900/20 dark:text-red-400 dark:hover:bg-red-900/40 rounded-lg transition-colors">
                    Supprimer
                </button>
                <button @click="bulkExport()" 
                        class="px-3 py-1 text-sm text-blue-700 bg-blue-100 hover:bg-blue-200 dark:bg-blue-900/20 dark:text-blue-300 dark:hover:bg-blue-900/40 rounded-lg transition-colors">
                    Exporter
                </button>
                <button @click="clearSelection()" 
                        class="px-3 py-1 text-sm text-gray-700 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 rounded-lg transition-colors">
                    Annuler
                </button>
            </div>
        </div>
    </div>

    {{-- Table des devis --}}
    <div class="table-container overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-6 py-3 text-left">
                            <label class="flex items-center">
                                <input type="checkbox" 
                                       :checked="selectedQuotes.length === filteredQuotes.length && filteredQuotes.length > 0"
                                       @change="toggleSelectAll()"
                                       class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            </label>
                        </th>
                        <th @click="sortBy('quote_number')" 
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center space-x-1">
                                <span>Numéro</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </div>
                        </th>
                        <th @click="sortBy('client_name')" 
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center space-x-1">
                                <span>Client</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </div>
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Statut
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Mode Feuilles
                        </th>
                        <th @click="sortBy('total_ttc')" 
                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center justify-end space-x-1">
                                <span>Total TTC</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </div>
                        </th>
                        <th @click="sortBy('created_at')" 
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center space-x-1">
                                <span>Date</span>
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
                    <template x-for="quote in paginatedQuotes" :key="quote.id">
                        <tr class="table-row">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <label class="flex items-center">
                                    <input type="checkbox" 
                                           :value="quote.id"
                                           x-model="selectedQuotes"
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                </label>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-8 w-8">
                                        <div class="h-8 w-8 rounded-lg bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                                            <svg class="h-4 w-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="ml-3">
                                        <div class="text-sm font-medium text-gray-900 dark:text-white" x-text="quote.quote_number"></div>
                                        <div class="text-sm text-gray-500 dark:text-gray-400" x-text="'Créé par ' + quote.created_by"></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900 dark:text-white" x-text="quote.client_name"></div>
                                <div class="text-sm text-gray-500 dark:text-gray-400" x-text="quote.client_company"></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="status-badge inline-flex px-2 py-1 text-xs font-semibold rounded-full" 
                                      :class="getStatusBadgeClass(quote.status)"
                                      x-text="getStatusLabel(quote.status)"></span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full"
                                          :class="quote.client_provides_sheets ? 'bg-orange-100 text-orange-800 dark:bg-orange-900/20 dark:text-orange-300' : 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300'">
                                        <span x-text="quote.client_provides_sheets ? 'Client' : 'DYM'"></span>
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-900 dark:text-white">
                                <div class="font-medium" x-text="formatCurrency(quote.total_ttc)"></div>
                                <div class="text-xs text-gray-500 dark:text-gray-400" x-text="formatCurrency(quote.total_ht) + ' HT'"></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                <div x-text="formatDate(quote.created_at)"></div>
                                <div class="text-xs" x-text="formatRelativeTime(quote.created_at)"></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex items-center justify-end space-x-2">
                                    <a :href="'/quotes/' + quote.id" 
                                       class="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-200">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>
                                    <a :href="'/quotes/' + quote.id + '/edit'" 
                                       class="text-yellow-600 hover:text-yellow-900 dark:text-yellow-400 dark:hover:text-yellow-200">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </a>
                                    <button @click="openDeleteModal(quote)"
                                        class="text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-200">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                    </button>
                                    <a :href="'{{ route('quotes.pdf.preview', ':id') }}'.replace(':id', quote.id)"
                                       class="text-yellow-600 hover:text-yellow-900 dark:text-yellow-400 dark:hover:text-yellow-200">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </a>
                                    {{-- <a href="{{ route('quotes.pdf.preview', $quote) }}"  --}}
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        
        {{-- Message table vide --}}
        <div x-show="filteredQuotes.length === 0" 
             class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Aucun devis trouvé</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                <span x-show="!hasActiveFilters()">Commencez par créer un nouveau devis.</span>
                <span x-show="hasActiveFilters()">Essayez de modifier vos filtres de recherche.</span>
            </p>
            <div class="mt-6" x-show="!hasActiveFilters()">
                <a href="{{ route('quotes.create') }}" 
                   class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    Nouveau Devis
                </a>
            </div>
        </div>
    </div>

    {{-- Pagination --}}
    <div x-show="filteredQuotes.length > perPage" 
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
                    <span class="font-medium" x-text="Math.min(currentPage * perPage, filteredQuotes.length)"></span>
                    sur 
                    <span class="font-medium" x-text="filteredQuotes.length"></span>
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
    

    {{-- MODAL DE CONFIRMATION DE SUPPRESSION --}}
    <div x-cloak
        x-show="showDeleteModal" 
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 overflow-y-auto"
        style="background-color: rgba(0, 0, 0, 0.5); backdrop-filter: blur(4px);"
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
                        {{-- Informations du devis à supprimer --}}
                        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 border-l-4 border-red-500">
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center flex-shrink-0">
                                    <svg class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900 dark:text-white" x-text="deleteTarget?.quote_number || 'N/A'"></p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400" x-text="`Client: ${deleteTarget?.client_name || 'N/A'}`"></p>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white" x-text="deleteTarget ? formatCurrency(deleteTarget.total_ttc) : 'N/A'"></p>
                                </div>
                            </div>
                        </div>

                        {{-- Message de confirmation --}}
                        <p class="text-gray-700 dark:text-gray-300">
                            Êtes-vous sûr de vouloir supprimer définitivement ce devis ?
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
                            <svg class="w-4 h-4 mr-2 animate-spin" fill="none" stroke="currentColor">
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
    $quotesData = $quotes->map(function($quote) {
        return [
            'id' => $quote->id,
            'quote_number' => $quote->quote_number,
            'client_name' => $quote->client->name ?? '',
            'client_company' => $quote->client->company ?? '',
            'client_email' => $quote->client->email ?? '',
            'status' => $quote->status,
            'client_provides_sheets' => $quote->client_provides_sheets,
            'total_ht' => $quote->total_ht,
            'total_ttc' => $quote->total_ttc,
            'created_by' => $quote->user->name ?? 'Système',
            'created_at' => $quote->created_at->toISOString()
        ];
    })->values();
@endphp

<script>
    function quotesIndex() {
        return {
            // Données des devis depuis la base de données
            quotes: @json($quotesData),
            
            // État des filtres
            filters: {
                search: '',
                status: '',
                sheetMode: '',
                dateFrom: '',
                dateTo: ''
            },
            
            // Affichage des filtres
            showFilters: false,
            
            // État de tri
            sortField: 'created_at',
            sortDirection: 'desc',
            
            // État de pagination
            currentPage: 1,
            perPage: 10,
            
            // Sélection
            selectedQuotes: [],
            
            // Statistiques (mises à jour dynamiquement)
            stats: {
                total: {{ $stats['total'] }},
                total_value: {{ $stats['total_value'] }}
            },

            // Modal de suppression
            showDeleteModal: false,
            isDeleting: false,
            deleteTarget: null,

            // Données calculées
            filteredQuotes: [],
            paginatedQuotes: [],
            totalPages: 0,
            activeFilters: [],
            
            // Initialisation
            init() {
                this.applyFilters();
            },
            
            // Application des filtres
            applyFilters() {
                let filtered = [...this.quotes];
                
                // Recherche textuelle
                if (this.filters.search) {
                    const search = this.filters.search.toLowerCase();
                    filtered = filtered.filter(quote => 
                        quote.quote_number.toLowerCase().includes(search) ||
                        quote.client_name.toLowerCase().includes(search) ||
                        quote.client_email.toLowerCase().includes(search)
                    );
                }
                
                // Filtre statut
                if (this.filters.status) {
                    filtered = filtered.filter(quote => quote.status === this.filters.status);
                }
                
                // Filtre mode feuilles
                if (this.filters.sheetMode) {
                    const clientProvides = this.filters.sheetMode === 'client';
                    filtered = filtered.filter(quote => quote.client_provides_sheets === clientProvides);
                }
                
                // Filtres de date
                if (this.filters.dateFrom) {
                    filtered = filtered.filter(quote => new Date(quote.created_at) >= new Date(this.filters.dateFrom));
                }
                
                if (this.filters.dateTo) {
                    filtered = filtered.filter(quote => new Date(quote.created_at) <= new Date(this.filters.dateTo));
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
                
                this.filteredQuotes = filtered;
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
                
                if (this.filters.status) {
                    this.activeFilters.push({
                        key: 'status',
                        label: `Statut: ${this.getStatusLabel(this.filters.status)}`
                    });
                }
                
                if (this.filters.sheetMode) {
                    this.activeFilters.push({
                        key: 'sheetMode',
                        label: `Mode: ${this.filters.sheetMode === 'client' ? 'Client fournit' : 'DYM fournit'}`
                    });
                }
                
                if (this.filters.dateFrom) {
                    this.activeFilters.push({
                        key: 'dateFrom',
                        label: `Depuis: ${this.formatDate(this.filters.dateFrom)}`
                    });
                }
                
                if (this.filters.dateTo) {
                    this.activeFilters.push({
                        key: 'dateTo',
                        label: `Jusqu'à: ${this.formatDate(this.filters.dateTo)}`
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
                    status: '',
                    sheetMode: '',
                    dateFrom: '',
                    dateTo: ''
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
                this.totalPages = Math.ceil(this.filteredQuotes.length / this.perPage);
                this.currentPage = Math.min(this.currentPage, this.totalPages || 1);
                
                const start = (this.currentPage - 1) * this.perPage;
                const end = start + this.perPage;
                this.paginatedQuotes = this.filteredQuotes.slice(start, end);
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
                if (this.selectedQuotes.length === this.filteredQuotes.length) {
                    this.selectedQuotes = [];
                } else {
                    this.selectedQuotes = this.filteredQuotes.map(quote => quote.id);
                }
            },
            
            clearSelection() {
                this.selectedQuotes = [];
            },
            
            
            
            async deleteQuote(id) {
                // Trouver le devis à supprimer pour afficher des infos dans la confirmation
                const quote = this.quotes.find(q => q.id === id);
                
                if (!quote) {
                    console.error('Devis non trouvé:', id);
                    if (window.showErrorToast) {
                        window.showErrorToast('Erreur', 'Devis introuvable');
                    }
                    return;
                }

                // Confirmation avec détails
                const confirmMessage = `Êtes-vous sûr de vouloir supprimer le devis ${quote.quote_number} ?\n\nClient: ${quote.client?.company_name || 'N/A'}\nMontant: ${this.formatCurrency(quote.total_ttc)}\n\nCette action est irréversible.`;
                
                if (!confirm(confirmMessage)) {
                    return;
                }

                // Affichage toast de traitement
                const processingToastId = window.showInfoToast ? 
                    window.showInfoToast(
                        'Suppression en cours...',
                        `Suppression du devis ${quote.quote_number}`,
                        { autoClose: false }
                    ) : null;

                try {
                    const response = await fetch(`/quotes/${id}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        }
                    });

                    // Fermer le toast de traitement
                    if (window.toastManager && processingToastId) {
                        window.toastManager.hide(processingToastId);
                    }

                    const result = await response.json();

                    if (response.ok && result.success) {
                        // ✅ SUCCÈS - Suppression réussie
                        console.log('✅ Devis supprimé avec succès:', result);

                        // Retirer le devis de la liste locale
                        this.quotes = this.quotes.filter(q => q.id !== id);
                        
                        // Réappliquer les filtres pour mettre à jour l'affichage
                        this.applyFilters();
                        
                        // Mettre à jour les statistiques si elles existent
                        if (typeof this.updateStats === 'function') {
                            this.updateStats();
                        }

                        // Notification de succès avec détails
                        const successMessage = result.message || `Devis ${quote.quote_number} supprimé avec succès`;
                        
                        if (window.showSuccessToast) {
                            window.showSuccessToast(
                                'Devis supprimé ! 🗑️',
                                successMessage,
                                { duration: 4000 }
                            );
                        } else if (window.showNotification) {
                            window.showNotification('success', successMessage);
                        }

                        // Log pour debug
                        console.log(`Devis ${quote.quote_number} supprimé. Remaining quotes:`, this.quotes.length);

                    } else {
                        // ❌ ERREUR - Échec de suppression
                        console.error('❌ Erreur lors de la suppression:', result);
                        
                        let errorMessage = result.message || 'Erreur lors de la suppression du devis';
                        
                        // Traiter les erreurs spécifiques
                        if (result.errors) {
                            if (result.errors.quote) {
                                errorMessage = `Impossible de supprimer : ${result.errors.quote.join(', ')}`;
                            } else if (result.errors.system) {
                                errorMessage = `Erreur système : ${result.errors.system.join(', ')}`;
                            }
                        }

                        if (window.showErrorToast) {
                            window.showErrorToast(
                                'Suppression échouée',
                                errorMessage,
                                { duration: 6000 }
                            );
                        } else if (window.showNotification) {
                            window.showNotification('error', errorMessage);
                        }
                    }

                } catch (error) {
                    // 🚨 ERREUR RÉSEAU/TECHNIQUE
                    console.error('🚨 Erreur technique lors de la suppression:', error);
                    
                    // Fermer le toast de traitement si encore ouvert
                    if (window.toastManager && processingToastId) {
                        window.toastManager.hide(processingToastId);
                    }

                    let errorTitle = 'Erreur de connexion';
                    let errorMessage = 'Impossible de communiquer avec le serveur pour la suppression.';
                    
                    if (error.name === 'TypeError' && error.message.includes('fetch')) {
                        errorMessage = 'Vérifiez votre connexion internet et réessayez.';
                    } else if (error.name === 'SyntaxError') {
                        errorTitle = 'Erreur de format';
                        errorMessage = 'Réponse serveur invalide. Contactez le support technique.';
                    } else {
                        errorMessage = `Erreur technique : ${error.message}`;
                    }

                    if (window.showErrorToast) {
                        window.showErrorToast(errorTitle, errorMessage, {
                            duration: 8000
                        });
                    } else if (window.showNotification) {
                        window.showNotification('error', errorMessage);
                    }

                    // En cas d'erreur réseau, recharger la liste pour vérifier l'état réel
                    console.log('Rechargement de la liste des devis pour vérification...');
                    if (typeof this.loadQuotes === 'function') {
                        this.loadQuotes();
                    }
                }
            },


            // === GESTION DU MODAL DE SUPPRESSION ===
            openDeleteModal(quote) {
                this.deleteTarget = quote;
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
                    const response = await fetch(`/quotes/${this.deleteTarget.id}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        }
                    });

                    const data = await response.json();

                    if (response.ok && data.success) {
                        // Supprimer de la liste locale
                        this.quotes = this.quotes.filter(quote => quote.id !== this.deleteTarget.id);
                        this.applyFilters();
                        this.updateStats();
                        this.closeDeleteModal();
                        
                        if (window.showSuccessToast) {
                            window.showSuccessToast('Succès', data.message);
                        }
                    } else {
                        if (window.showErrorToast) {
                            window.showErrorToast('Erreur', data.message);
                        }
                        this.isDeleting = false;
                    }
                } catch (error) {
                    console.error('Erreur:', error);
                    if (window.showErrorToast) {
                        window.showErrorToast('Erreur', 'Erreur de connexion. Veuillez réessayer.');
                    }
                    this.isDeleting = false;
                }
            },

            // Mise à jour des statistiques
            updateStats() {
                this.stats.total = this.quotes.length;
                
                // Calculer la valeur totale des devis définitifs
                this.stats.total_value = this.quotes
                    .filter(quote => ['definitif', 'envoye', 'accepte'].includes(quote.status))
                    .reduce((sum, quote) => sum + (quote.total_ttc || 0), 0);
            },



            bulkDelete() {
                if (confirm(`Êtes-vous sûr de vouloir supprimer ${this.selectedQuotes.length} devis ?`)) {
                    // Appel API pour suppression en lot
                    fetch('/quotes/bulk-delete', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            quote_ids: this.selectedQuotes
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            this.quotes = this.quotes.filter(quote => !this.selectedQuotes.includes(quote.id));
                            this.selectedQuotes = [];
                            this.applyFilters();
                            
                            if (window.showNotification) {
                                window.showNotification('success', data.message);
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
            
            bulkExport() {
                const params = new URLSearchParams();
                params.append('format', 'excel');
                this.selectedQuotes.forEach(id => params.append('quote_ids[]', id));
                
                const exportUrl = `/quotes/export?${params.toString()}`;
                window.open(exportUrl, '_blank');
                
                if (window.showNotification) {
                    window.showNotification('info', `Export de ${this.selectedQuotes.length} devis en cours...`);
                }
            },
            
            exportToExcel() {
                window.open('/quotes/export?format=excel', '_blank');
                
                if (window.showNotification) {
                    window.showNotification('info', 'Export Excel en cours...');
                }
            },
            
            exportToPdf() {
                window.open('/quotes/export?format=pdf', '_blank');
                
                if (window.showNotification) {
                    window.showNotification('info', 'Export PDF en cours...');
                }
            },
            
            // Utilitaires
            formatCurrency(amount) {
                return new Intl.NumberFormat('fr-FR', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 0
                }).format(amount || 0) + ' FCFA';
            },
            
            formatDate(dateString) {
                return new Date(dateString).toLocaleDateString('fr-FR');
            },
            
            formatRelativeTime(dateString) {
                const date = new Date(dateString);
                const now = new Date();
                const diffTime = Math.abs(now - date);
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                
                if (diffDays === 1) return 'Il y a 1 jour';
                if (diffDays < 7) return `Il y a ${diffDays} jours`;
                if (diffDays < 30) return `Il y a ${Math.ceil(diffDays / 7)} semaines`;
                return `Il y a ${Math.ceil(diffDays / 30)} mois`;
            },
            
            getStatusLabel(status) {
                const labels = {
                    'brouillon': 'Brouillon',
                    'provisoire': 'Provisoire',
                    'en_attente_dxf': 'En attente DXF',
                    'en_cours': 'En cours',
                    'en_attente_temps': 'En attente analyse',
                    'definitif': 'Définitif',
                    'envoye': 'Envoyé',
                    'accepte': 'Accepté',
                    'refuse': 'Refusé',
                    'expire': 'Expiré',
                    'annule': 'Annulé'
                };
                return labels[status] || status;
            },
            
            getStatusBadgeClass(status) {
                const classes = {
                    'brouillon': 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300',
                    'provisoire': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
                    'en_attente_dxf': 'bg-orange-100 text-orange-800 dark:bg-orange-900/20 dark:text-orange-300',
                    'en_cours': 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300',
                    'en_attente_temps': 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300',
                    'definitif': 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
                    'envoye': 'bg-purple-100 text-purple-800 dark:bg-purple-900/20 dark:text-purple-300',
                    'accepte': 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-300',
                    'refuse': 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
                    'expire': 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300',
                    'annule': 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
                };
                return classes[status] || 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300';
            }
        }
    }
</script>
@endsection