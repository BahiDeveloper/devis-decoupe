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

    /* Styles pour le modal */
    .modal-backdrop {
        backdrop-filter: blur(4px);
    }

    .form-field {
        transition: all 0.2s ease;
    }
    
    .form-field:focus-within {
        transform: translateY(-1px);
    }

    .preview-card {
        background: linear-gradient(145deg, #dbeafe 0%, #bfdbfe 100%);
        transition: all 0.3s ease;
    }
    
    .dark .preview-card {
        background: linear-gradient(145deg, #1e3a8a 0%, #1e40af 100%);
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
                {{ $materials->total() }} matériaux au total
                @if($materials->hasPages())
                    • Page {{ $materials->currentPage() }} sur {{ $materials->lastPage() }}
                @endif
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
                <span x-show="hasActiveFilters()" 
                      class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300">
                    {{ collect([request('search'), request('active'), request('has_pricing')])->filter()->count() }}
                </span>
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
            
            {{-- Bouton créer matériau (ouvre le modal) --}}
            <button @click="openCreateModal()" 
                    class="flex items-center space-x-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                <span>Nouveau Matériau</span>
            </button>
        </div>
    </div>

    {{-- Filtres et recherche (formulaire GET pour pagination serveur) --}}
    <div x-show="showFilters" 
         x-transition
         class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
        
        <form method="GET" action="{{ route('materials.index') }}" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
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
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="Nom, description, slug..."
                               class="block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                {{-- Filtre statut --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Statut
                    </label>
                    <select name="active" class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Tous les statuts</option>
                        <option value="true" {{ request('active') === 'true' ? 'selected' : '' }}>Actifs uniquement</option>
                        <option value="false" {{ request('active') === 'false' ? 'selected' : '' }}>Inactifs uniquement</option>
                    </select>
                </div>

                {{-- Filtre tarification --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Tarification
                    </label>
                    <select name="has_pricing" class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Tous</option>
                        <option value="complete" {{ request('has_pricing') === 'complete' ? 'selected' : '' }}>Tarification complète</option>
                        <option value="incomplete" {{ request('has_pricing') === 'incomplete' ? 'selected' : '' }}>Tarification incomplète</option>
                    </select>
                </div>
            </div>

            {{-- Boutons d'action --}}
            <div class="flex justify-between">
                <div class="flex space-x-2">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                        Filtrer
                    </button>
                    <a href="{{ route('materials.index') }}" class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Réinitialiser
                    </a>
                </div>
                
                {{-- Indicateur de filtres actifs --}}
                @php
                    $activeFilters = collect([
                        request('search') ? 'Recherche' : null,
                        request('active') ? 'Statut' : null,
                        request('has_pricing') ? 'Tarification' : null,
                    ])->filter()->count();
                @endphp
                
                @if($activeFilters > 0)
                <div class="flex items-center text-sm text-blue-600 dark:text-blue-400">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                    </svg>
                    {{ $activeFilters }} filtre(s) actif(s)
                </div>
                @endif
            </div>
        </form>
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
                                       :checked="selectedMaterials.length === materials.length && materials.length > 0"
                                       @change="toggleSelectAll()"
                                       class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            </label>
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'name', 'sort_direction' => request('sort_direction') === 'asc' ? 'desc' : 'asc']) }}" 
                               class="flex items-center space-x-1 hover:text-gray-700 dark:hover:text-gray-200">
                                <span>Matériau</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </a>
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
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    {{-- Utilisation des données paginées du serveur au lieu d'Alpine.js --}}
                    @forelse($materials as $material)
                    <tr class="table-row">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <label class="flex items-center">
                                <input type="checkbox" 
                                       value="{{ $material->id }}"
                                       x-model="selectedMaterials"
                                       class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            </label>
                        </td>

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
                                        <a href="{{ route('materials.show', $material) }}" class="hover:text-blue-600 dark:hover:text-blue-400">
                                            {{ $material->name }}
                                        </a>
                                    </div>
                                    @if($material->description)
                                    <div class="text-sm text-gray-500 dark:text-gray-400">{{ Str::limit($material->description, 50) }}</div>
                                    @endif
                                    <div class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                                        {{ $material->slug }}
                                    </div>
                                </div>
                            </div>
                        </td>

                        {{-- Statut --}}
                        <td class="px-6 py-4 whitespace-nowrap">
                            <button @click="toggleStatus({{ $material->id }}, {{ $material->active ? 'false' : 'true' }})" 
                                    class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full transition-colors {{ $material->active ? 'bg-green-100 text-green-800 hover:bg-green-200 dark:bg-green-900/20 dark:text-green-300 dark:hover:bg-green-900/40' : 'bg-gray-100 text-gray-800 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600' }}">
                                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    @if($material->active)
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    @else
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    @endif
                                </svg>
                                {{ $material->active ? 'Actif' : 'Inactif' }}
                            </button>
                        </td>

                        {{-- Prix feuilles --}}
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full {{ $material->sheet_prices_count > 0 ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300' }}">
                                {{ $material->sheet_prices_count }}
                            </span>
                        </td>

                        {{-- Forfaits découpe --}}
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full {{ $material->cutting_fees_count > 0 ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300' }}">
                                {{ $material->cutting_fees_count }}
                            </span>
                        </td>

                        {{-- Utilisation en devis --}}
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full {{ $material->quote_lines_count > 0 ? 'bg-purple-100 text-purple-800 dark:bg-purple-900/20 dark:text-purple-300' : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' }}">
                                {{ $material->quote_lines_count }}
                            </span>
                        </td>

                        {{-- Actions --}}
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <div class="flex items-center justify-end space-x-2">
                                <a href="{{ route('materials.show', $material) }}" 
                                   class="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-200"
                                   title="Voir les détails">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                </a>
                                {{-- <a href="{{ route('materials.edit', $material) }}" 
                                   class="text-yellow-600 hover:text-yellow-900 dark:text-yellow-400 dark:hover:text-yellow-200"
                                   title="Modifier">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                    </svg>
                                </a> --}}
                                <button @click="openEditModal(material)" 
                                        class="text-yellow-600 hover:text-yellow-900 dark:text-yellow-400 dark:hover:text-yellow-200"
                                        title="Modifier">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                    </svg>
                                </button>
                               <button @click="openDeleteModal(material)" 
                                    class="text-red-600 hover:text-red-900"
                                    title="Supprimer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Aucun matériau trouvé</h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                @if(request()->hasAny(['search', 'active', 'has_pricing']))
                                    Modifiez vos filtres ou créez un nouveau matériau.
                                @else
                                    Commencez par créer votre premier matériau.
                                @endif
                            </p>
                            <div class="mt-6">
                                <button @click="openCreateModal()" 
                                        class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                    </svg>
                                    Nouveau Matériau
                                </button>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination Laravel standard --}}
    @if($materials->hasPages())
    <div class="flex items-center justify-between px-4 py-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl">
        <div class="flex-1 flex justify-between sm:hidden">
            @if($materials->previousPageUrl())
                <a href="{{ $materials->previousPageUrl() }}" class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                    Précédent
                </a>
            @endif
            @if($materials->nextPageUrl())
                <a href="{{ $materials->nextPageUrl() }}" class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                    Suivant
                </a>
            @endif
        </div>
        <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
            <div>
                <p class="text-sm text-gray-700 dark:text-gray-300">
                    Affichage de {{ $materials->firstItem() }} à {{ $materials->lastItem() }} sur {{ $materials->total() }} résultats
                </p>
            </div>
            <div>
                {{ $materials->links() }}
            </div>
        </div>
    </div>
    @endif

    {{-- MODAL DE CRÉATION --}}
    <div x-show="showCreateModal" 
         x-transition.opacity.duration.300ms
         class="fixed inset-0 z-50 overflow-y-auto"
         style="display: none;">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            {{-- Fond semi-transparent (plus subtil) --}}
            <div class="fixed inset-0 bg-black bg-opacity-25 transition-opacity" @click="closeCreateModal()"></div>

            {{-- Modal --}}
            <div class="inline-block align-bottom bg-white dark:bg-gray-800 rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
                {{-- Header du modal --}}
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white flex items-center">
                        <svg class="w-5 h-5 mr-2 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                        </svg>
                        Nouveau Matériau
                    </h3>
                    <button @click="closeCreateModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                {{-- Formulaire --}}
                <form @submit="submitCreateForm" class="space-y-4">
                    {{-- Nom du matériau --}}
                    <div class="form-field">
                        <label for="create_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Nom du matériau <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               id="create_name" 
                               x-model="createForm.name"
                               @input="generateCreateSlug(); validateCreateField('name')"
                               placeholder="Ex: Acier noir, Aluminium, Inox 304..."
                               maxlength="100"
                               required
                               class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                               :class="{ 'border-red-500 dark:border-red-400': createErrors.name, 'border-green-500 dark:border-green-400': createForm.name && !createErrors.name }">
                        
                        <div x-show="createErrors.name" x-text="createErrors.name" class="mt-1 text-sm text-red-600 dark:text-red-400"></div>
                    </div>

                    {{-- Slug auto-généré --}}
                    <div class="form-field">
                        <label for="create_slug" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Slug (auto-généré)
                        </label>
                        <input type="text" 
                               id="create_slug" 
                               x-model="createForm.slug"
                               readonly
                               class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white font-mono text-sm">
                    </div>

                    {{-- Description --}}
                    <div class="form-field">
                        <label for="create_description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Description <span class="text-gray-500 text-sm">(optionnelle)</span>
                        </label>
                        <textarea id="create_description" 
                                  x-model="createForm.description"
                                  @input="updateCreateCharCount()"
                                  rows="3" 
                                  maxlength="500"
                                  placeholder="Description du matériau..."
                                  class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                        
                        <div class="flex justify-end mt-1">
                            <span class="text-sm text-gray-500 dark:text-gray-400" 
                                  x-text="`${createCharCount} / 500`"
                                  :class="{ 'text-yellow-600': createCharCount > 400, 'text-red-600': createCharCount > 450 }"></span>
                        </div>
                    </div>

                    {{-- Statut d'activation --}}
                    <div class="form-field">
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

                    {{-- Aperçu --}}
                    <div x-show="createForm.name" 
                         x-transition
                         class="preview-card rounded-lg p-3 border border-blue-200 dark:border-blue-800">
                        <h4 class="text-sm font-medium text-blue-900 dark:text-blue-100 mb-2">Aperçu</h4>
                        <div class="flex items-center space-x-3">
                            <div class="flex-shrink-0 h-8 w-8">
                                <div class="h-8 w-8 rounded-lg bg-blue-100 dark:bg-blue-900 flex items-center justify-center">
                                    <svg class="h-4 w-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="flex-1">
                                <h5 class="text-sm font-medium text-blue-900 dark:text-blue-100" 
                                    x-text="createForm.name || 'Nom du matériau'"></h5>
                                <div class="flex items-center space-x-2 text-xs text-blue-700 dark:text-blue-200">
                                    <span x-text="createForm.slug || 'slug-automatique'"></span>
                                    <span class="inline-flex items-center px-1 py-0.5 rounded text-xs font-medium"
                                          :class="createForm.active ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300' : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300'">
                                        <span x-text="createForm.active ? 'Actif' : 'Inactif'"></span>
                                    </span>
                                </div>
                                <p x-show="createForm.description" 
                                   x-text="createForm.description" 
                                   class="mt-1 text-xs text-blue-600 dark:text-blue-200 italic"></p>
                            </div>
                        </div>
                    </div>

                    {{-- Messages d'erreur --}}
                    <div x-show="Object.keys(createErrors).length > 0" 
                         x-transition
                         class="bg-red-50 border border-red-200 rounded-lg p-3 dark:bg-red-900/20 dark:border-red-800">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-red-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                                </svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-red-800 dark:text-red-200">
                                    Erreurs de validation :
                                </h3>
                                <div class="mt-2 text-sm text-red-700 dark:text-red-300">
                                    <ul class="list-disc list-inside space-y-1">
                                        <template x-for="(error, field) in createErrors" :key="field">
                                            <li x-text="error"></li>
                                        </template>
                                    </ul>
                                </div>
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
                                :disabled="!isCreateFormValid || createSubmitting"
                                class="flex items-center space-x-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-gray-400 text-white rounded-lg transition-colors disabled:cursor-not-allowed">
                            <svg x-show="!createSubmitting" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                            <svg x-show="createSubmitting" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span x-text="createSubmitting ? 'Création...' : 'Créer'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
</div>

{{-- Script Alpine.js adapté --}}

@php
    //données complètes pour la mise à jour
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
            'created_at' => $material->created_at->toISOString(),
            'updated_at' => $material->updated_at->toISOString(),
            'created_at_human' => $material->created_at->diffForHumans(),
        ];
    })->values();
@endphp



<script>
function materialsIndex() {
    return {
        // Données simplifiées des matériaux (pour les sélections)
        // materials: @json($materialsData),
        materials: @json($materialsData),
        originalMaterials: @json($materialsData), // Sauvegarde pour les filtres côté client
        currentPage: {{ $materials->currentPage() }},
        totalItems: {{ $materials->total() }},
        perPage: {{ $materials->perPage() }},
        
        // État d'affichage
        showFilters: {{ request()->hasAny(['search', 'active', 'has_pricing']) ? 'true' : 'false' }},
        
        // Sélection multiple
        selectedMaterials: [],

        // État du modal de création
        showCreateModal: false,
        createSubmitting: false,
        createCharCount: 0,
        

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

        // Modal de suppression
        showDeleteModal: false,
        isDeleting: false,
        deleteTarget: null,



        // Données du formulaire de création
        createForm: {
            name: '',
            slug: '',
            description: '',
            active: true
        },
        
        // Erreurs de validation du formulaire de création
        createErrors: {},


        // Initialisation
        init() {
            console.log('Materials index initialisé');
        },
        
        // Vérification des filtres actifs
        hasActiveFilters() {
            return {{ collect([request('search'), request('active'), request('has_pricing')])->filter()->count() > 0 ? 'true' : 'false' }};
        },
        
        // === GESTION DU TOAST ===
       showToast(type, message, title = null) {
            // Utilisation du système centralisé ToastManager
            if (window.toastManager) {
                const toastTitle = title || this.getDefaultToastTitle(type);
                window.toastManager.show(type, toastTitle, message);
            } else {
                // Fallback si le système n'est pas chargé
                console.warn('ToastManager non disponible:', message);
                alert(message);
            }
        },

        getDefaultToastTitle(type) {
            const titles = {
                'success': 'Succès',
                'error': 'Erreur',
                'warning': 'Attention',
                'info': 'Information'
            };
            return titles[type] || 'Notification';
        },

        hideToast() {
            this.toast.show = false;
        },

        // === GESTION DU MODAL ===
        openCreateModal() {
            this.showCreateModal = true;
            this.resetCreateForm();
            // Focus sur le premier champ après ouverture
            this.$nextTick(() => {
                document.getElementById('create_name')?.focus();
            });
        },

        closeCreateModal() {
            this.showCreateModal = false;
            this.resetCreateForm();
        },

        resetCreateForm() {
            this.createForm = {
                name: '',
                slug: '',
                description: '',
                active: true
            };
            this.createErrors = {};
            this.createCharCount = 0;
            this.createSubmitting = false;
        },


         // === GESTION DU MODAL D'ÉDITION ===
        openEditModal(material) {
            this.editForm = {
                id: material.id,
                name: material.name,
                slug: material.slug,
                description: material.description,
                active: material.active
            };
            this.editFormErrors = {};
            this.showEditModal = true;
        },

        closeEditModal() {
            this.showEditModal = false;
            this.resetEditForm();
            if (this.modalKeydownHandler) {
                document.removeEventListener('keydown', this.modalKeydownHandler);
                this.modalKeydownHandler = null;
            }
        },

        async submitEditForm() {
            if (!this.validateEditForm()) {
                return;
            }

            this.isSubmittingEdit = true;

            try {
                const response = await fetch(`/cutting-fees/${this.editForm.id}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        material_id: this.editForm.material_id,
                        thickness_from: parseFloat(this.editForm.thickness_from),
                        thickness_to: parseFloat(this.editForm.thickness_to),
                        fee_amount: parseFloat(this.editForm.fee_amount),
                        active: this.editForm.active,
                        notes: this.editForm.notes
                    })
                });

                const data = await response.json();

                if (response.ok) {
                    // Mettre à jour le forfait dans la liste
                    const index = this.fees.findIndex(f => f.id === this.editForm.id);
                    if (index !== -1) {
                        this.fees[index] = {
                            id: data.fee.id,
                            material_id: data.fee.material_id,
                            material_name: data.fee.material.name,
                            material_slug: data.fee.material.slug,
                            material_color: data.fee.material.color_code || '#gray',
                            thickness_from: data.fee.thickness_from,
                            thickness_to: data.fee.thickness_to,
                            thickness_range: data.fee.thickness_range,
                            fee_amount: data.fee.fee_amount,
                            active: data.fee.active,
                            effective_from: data.fee.effective_from,
                            effective_until: data.fee.effective_until,
                            notes: data.fee.notes,
                            created_at: data.fee.created_at
                        };
                    }

                    this.applyFilters();
                    this.closeEditModal();
                    
                    this.showToast('success', data.message || 'Forfait modifié avec succès !');
                } else {
                    if (data.errors) {
                        this.editFormErrors = data.errors;
                    } else {
                        this.showToast('error', data.message || 'Erreur lors de la modification du forfait.');
                    }
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('error', 'Erreur de connexion. Veuillez réessayer.');
            } finally {
                this.isSubmittingEdit = false;
            }
        },
        // === FIN GESTION MODAL D'EDITION ===

        // === DEBUT GESTION DU MODAL DE SUPPRESSION ===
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
                    const response = await fetch(`/cutting-fees/${this.deleteTarget.id}`, {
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
                            // Si le forfait est utilisé, ne pas fermer le modal pour que l'utilisateur voit l'info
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
        // === FIN GESTION DU MODAL DE SUPPRESSION ===

        // === LOGIQUE DE CRÉATION ===
        generateCreateSlug() {
            if (this.createForm.name) {
                this.createForm.slug = this.slugFromName(this.createForm.name);
            } else {
                this.createForm.slug = '';
            }
        },

        slugFromName(text) {
            return text
                .toLowerCase()
                .trim()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '') // Supprime les accents
                .replace(/[^a-z0-9\s-]/g, '') // Garde lettres, chiffres, espaces et tirets
                .replace(/\s+/g, '-') // Remplace espaces par tirets
                .replace(/-+/g, '-') // Supprime tirets multiples
                .replace(/^-|-$/g, ''); // Supprime tirets début/fin
        },

        validateCreateField(fieldName) {
            switch (fieldName) {
                case 'name':
                    if (!this.createForm.name || this.createForm.name.trim().length < 2) {
                        this.createErrors.name = 'Le nom doit contenir au moins 2 caractères';
                    } else {
                        delete this.createErrors.name;
                    }
                    break;
            }
        },

        updateCreateCharCount() {
            this.createCharCount = this.createForm.description.length;
        },

        get isCreateFormValid() {
            return this.createForm.name.trim().length >= 2 && 
                   Object.keys(this.createErrors).length === 0;
        },

        submitCreateForm(event) {
            event.preventDefault();
            
            // Validation finale
            this.validateCreateField('name');
            
            if (!this.isCreateFormValid) {
                return;
            }
            
            this.createSubmitting = true;
            
            // Création d'un FormData
            const formData = new FormData();
            formData.append('_token', '{{ csrf_token() }}');
            formData.append('name', this.createForm.name.trim());
            formData.append('slug', this.createForm.slug.trim());
            formData.append('description', this.createForm.description.trim());
            formData.append('active', this.createForm.active ? '1' : '0');
            // Valeurs par défaut pour les champs ignorés
            formData.append('color_code', '#4A5568'); // Couleur par défaut
            formData.append('sort_order', '0'); // Ordre par défaut
            
            // Soumission via fetch
            fetch('{{ route('materials.store') }}', {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(async response => {
                const data = await response.json();
                
                // if (response.ok && data.success) {
                //     // ✅ Succès
                //     this.closeCreateModal();
                    
                //     // Toast de succès
                //     this.showToast('success', 'Matériau créé avec succès !');
                    
                //     // Ajouter le nouveau matériau à la liste (si on est sur la première page)
                //     if (data.material) {
                //         // Ajouter aux données locales pour les sélections
                //         this.materials.unshift({
                //             id: data.material.id,
                //             name: data.material.name,
                //             active: data.material.active
                //         });
                //     }
                    
                //     // Actualiser uniquement les données sans rechargement complet
                //     // Dans un vrai cas, il faudrait recharger les données depuis le serveur
                //     // ou mieux, utiliser une approche AJAX pour mettre à jour la pagination
                //     setTimeout(() => {
                //         window.location.href = window.location.href;
                //     }, 1000);
                // } 

                if (response.ok && data.success) {
                    // ✅ Succès
                    this.closeCreateModal();
                    
                    // Toast de succès
                    this.showToast('success', 'Matériau créé avec succès !');
                    
                    // 🔥 NOUVEAU : Ajouter le nouveau matériau directement au tableau
                    if (data.material && this.currentPage === 1) {
                        // Créer l'objet matériau complet pour l'affichage
                        const newMaterial = {
                            id: data.material.id,
                            name: data.material.name,
                            slug: data.material.slug,
                            description: data.material.description,
                            color_code: data.material.color_code,
                            active: data.material.active,
                            sort_order: data.material.sort_order,
                            sheet_prices_count: data.material.sheet_prices_count,
                            cutting_fees_count: data.material.cutting_fees_count,
                            quote_lines_count: data.material.quote_lines_count,
                            created_at: data.material.created_at,
                            updated_at: data.material.updated_at,
                            created_at_human: data.material.created_at_human
                        };
                        
                        // Ajouter en début de liste
                        this.materials.unshift(newMaterial);
                        this.originalMaterials.unshift(newMaterial);
                        
                        // Mettre à jour le total
                        this.totalItems = data.meta?.total_materials_now || this.totalItems + 1;
                        
                        // 🔥 NOUVEAU : Injecter dynamiquement la ligne dans le DOM
                        this.injectNewMaterialRow(newMaterial);
                    } else if (this.currentPage !== 1) {
                        // Si pas sur la première page, afficher un message
                        this.showToast('info', 'Matériau créé ! Allez à la page 1 pour le voir.');
                    }
                    
                    // NE PLUS recharger la page !
                }
                
                else {
                    // ❌ Erreur
                    if (data.errors) {
                        this.createErrors = data.errors;
                    } else {
                        this.createErrors = { general: data.message || 'Erreur lors de la création' };
                    }
                    
                    this.showToast('error', data.message || 'Erreur lors de la création du matériau');
                }
            })
            .catch(error => {
                console.error('Erreur de réseau:', error);
                this.createErrors = { general: 'Erreur de connexion. Veuillez réessayer.' };
                this.showToast('error', 'Erreur de connexion. Veuillez réessayer.');
            })
            .finally(() => {
                this.createSubmitting = false;
            });
        },
        
        // === GESTION DES SÉLECTIONS ===
        toggleSelectAll() {
            if (this.selectedMaterials.length === this.materials.length) {
                this.selectedMaterials = [];
            } else {
                this.selectedMaterials = this.materials.map(material => material.id);
            }
        },
        
        clearSelection() {
            this.selectedMaterials = [];
        },
        
        // === ACTIONS INDIVIDUELLES ===
        toggleStatus(materialId, newStatus) {
            fetch(`/materials/${materialId}/toggle-status`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur lors du changement de statut');
            });
        },
        
        deleteMaterial(id) {
            const material = this.materials.find(m => m.id === id);
            if (confirm(`Êtes-vous sûr de vouloir supprimer le matériau "${material.name}" ?`)) {
                fetch(`/materials/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                })
                .then(response => {
                    if (response.ok) {
                        window.location.reload();
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    alert('Erreur lors de la suppression');
                });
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
                    window.location.reload();
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur lors de l\'opération');
            });
        },










        // === INJECTION DYNAMIQUE DE LIGNE ===
        injectNewMaterialRow(material) {
            // Créer la nouvelle ligne HTML
            const newRowHTML = this.createMaterialRowHTML(material);
            
            // Trouver le tbody et insérer la nouvelle ligne
            const tbody = document.querySelector('table tbody');
            if (tbody) {
                // Supprimer la ligne "aucun matériau" si elle existe
                const emptyRow = tbody.querySelector('td[colspan="7"]');
                if (emptyRow) {
                    emptyRow.closest('tr').remove();
                }
                
                // Insérer la nouvelle ligne en première position
                tbody.insertAdjacentHTML('afterbegin', newRowHTML);
                
                // Animation d'apparition
                const newRow = tbody.querySelector('tr:first-child');
                if (newRow) {
                    newRow.classList.add('animate-slide-in');
                    newRow.style.backgroundColor = '#dbeafe'; // Bleu clair temporaire
                    
                    // Retirer la couleur après 2 secondes
                    setTimeout(() => {
                        newRow.style.backgroundColor = '';
                    }, 2000);
                }
            }
        },

        createMaterialRowHTML(material) {
            return `
                <tr class="table-row">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <label class="flex items-center">
                            <input type="checkbox" 
                                   value="${material.id}"
                                   x-model="selectedMaterials"
                                   class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        </label>
                    </td>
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
                                    <a href="/materials/${material.id}" class="hover:text-blue-600 dark:hover:text-blue-400">
                                        ${material.name}
                                    </a>
                                </div>
                                ${material.description ? `<div class="text-sm text-gray-500 dark:text-gray-400">${material.description.substring(0, 50)}${material.description.length > 50 ? '...' : ''}</div>` : ''}
                                <div class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                                    ${material.slug}
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <button onclick="toggleStatus(${material.id}, ${!material.active})" 
                                class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full transition-colors ${material.active ? 'bg-green-100 text-green-800 hover:bg-green-200 dark:bg-green-900/20 dark:text-green-300 dark:hover:bg-green-900/40' : 'bg-gray-100 text-gray-800 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600'}">
                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                ${material.active ? 
                                    '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>' :
                                    '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>'
                                }
                            </svg>
                            ${material.active ? 'Actif' : 'Inactif'}
                        </button>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-center">
                        <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full ${material.sheet_prices_count > 0 ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300'}">
                            ${material.sheet_prices_count}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-center">
                        <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full ${material.cutting_fees_count > 0 ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300'}">
                            ${material.cutting_fees_count}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-center">
                        <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full ${material.quote_lines_count > 0 ? 'bg-purple-100 text-purple-800 dark:bg-purple-900/20 dark:text-purple-300' : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300'}">
                            ${material.quote_lines_count}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <div class="flex items-center justify-end space-x-2">
                            <a href="/materials/${material.id}" 
                               class="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-200"
                               title="Voir les détails">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                            </a>
                            <a href="/materials/${material.id}/edit" 
                               class="text-yellow-600 hover:text-yellow-900 dark:text-yellow-400 dark:hover:text-yellow-200"
                               title="Modifier">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                            </a>
                            <button onclick="deleteMaterial(${material.id})" 
                                    class="text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-200"
                                    title="Supprimer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                </svg>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        },
    }
}

// Fonction de notification globale
if (typeof window.showNotification === 'undefined') {
    window.showNotification = function(type, message) {
        alert(message);
    };
}

window.toggleStatus = function(materialId, newStatus) {
    // Utiliser l'instance Alpine.js
    const alpineInstance = Alpine.$data(document.querySelector('[x-data="materialsIndex()"]'));
    if (alpineInstance) {
        alpineInstance.toggleStatus(materialId, newStatus);
    }
};

window.deleteMaterial = function(materialId) {
    // Utiliser l'instance Alpine.js
    const alpineInstance = Alpine.$data(document.querySelector('[x-data="materialsIndex()"]'));
    if (alpineInstance) {
        alpineInstance.deleteMaterial(materialId);
    }
};
</script>
@endsection