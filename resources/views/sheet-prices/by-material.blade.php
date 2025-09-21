{{-- resources/views/sheet-prices/by-material.blade.php --}}
@extends('layouts.app')

@section('title', 'Prix du matériau - ' . $material->name)
@section('meta_description', 'Prix de feuilles pour le matériau ' . $material->name)

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Prix Feuilles', 'url' => route('sheet-prices.index')],
        ['label' => $material->name, 'url' => '#']
    ];
@endphp

@push('head-scripts')
<style>
    .material-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 16px;
        color: white;
    }
    
    .analysis-card {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 12px;
        box-shadow: 0 4px 25px -2px rgba(0, 0, 0, 0.1);
    }
    
    .dark .analysis-card {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }
    
    .price-card {
        background: #ffffff;
        border: 2px solid #e5e7eb;
        border-radius: 12px;
        padding: 1.5rem;
        transition: all 0.2s;
    }
    
    .dark .price-card {
        background: #1f2937;
        border-color: #374151;
    }
    
    .price-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        border-color: #3b82f6;
    }
    
    .trend-up {
        color: #ef4444;
    }
    
    .trend-down {
        color: #10b981;
    }
    
    .trend-neutral {
        color: #6b7280;
    }
    
    .action-btn {
        display: inline-flex;
        align-items: center;
        padding: 0.5rem 1rem;
        border-radius: 8px;
        font-weight: 500;
        transition: all 0.2s;
        text-decoration: none;
        font-size: 0.875rem;
    }
    
    .btn-primary {
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        color: white;
    }
    
    .btn-secondary {
        background: #6b7280;
        color: white;
    }
    
    .btn-success {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
    }
    
    .btn-warning {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        color: white;
    }
</style>
@endpush

@section('content')
<div class="max-w-7xl mx-auto space-y-6" x-data="materialPrices()" x-init="init()">
    
    {{-- Header du matériau --}}
    <div class="material-header p-8">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center">
                <div class="w-16 h-16 rounded-full mr-6 border-4 border-white border-opacity-30"
                     style="background-color: {{ $material->color_code ?? '#gray' }}"></div>
                <div>
                    <h1 class="text-3xl font-bold">{{ $material->name }}</h1>
                    <p class="text-lg opacity-90">{{ $material->slug }}</p>
                    @if($material->description)
                        <p class="mt-2 opacity-80">{{ $material->description }}</p>
                    @endif
                </div>
            </div>
            
            <div class="mt-6 lg:mt-0 flex flex-wrap gap-3">
                <a href="{{ route('sheet-prices.create', ['material_id' => $material->id]) }}" 
                   class="action-btn btn-primary">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    Nouveau Prix
                </a>
                <button @click="showImportModal = true" class="action-btn btn-secondary">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10"></path>
                    </svg>
                    Importer
                </button>
                <button @click="exportPrices()" class="action-btn btn-success">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                    </svg>
                    Exporter
                </button>
                <a href="{{ route('sheet-prices.index') }}" class="action-btn btn-secondary">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Retour à la liste
                </a>
            </div>
        </div>
    </div>

    {{-- Messages --}}
    @if (session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg">
            {{ session('error') }}
        </div>
    @endif

    {{-- Informations et statistiques --}}
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <div class="analysis-card p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-bold text-blue-600">{{ $sheetPrices->total() }}</p>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Prix total</p>
                </div>
                <div class="p-3 bg-blue-100 dark:bg-blue-900/20 rounded-lg">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div class="analysis-card p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-bold text-green-600">{{ $sheetPrices->where('active', true)->count() }}</p>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Prix actifs</p>
                </div>
                <div class="p-3 bg-green-100 dark:bg-green-900/20 rounded-lg">
                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div class="analysis-card p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-bold text-purple-600">{{ $priceAnalysis['total_variations'] }}</p>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Variations détectées</p>
                </div>
                <div class="p-3 bg-purple-100 dark:bg-purple-900/20 rounded-lg">
                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div class="analysis-card p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-bold {{ $priceAnalysis['average_increase'] > 0 ? 'text-red-600' : ($priceAnalysis['average_increase'] < 0 ? 'text-green-600' : 'text-gray-600') }}">
                        {{ $priceAnalysis['average_increase'] > 0 ? '+' : '' }}{{ number_format($priceAnalysis['average_increase'], 1) }}%
                    </p>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Variation moyenne</p>
                </div>
                <div class="p-3 bg-orange-100 dark:bg-orange-900/20 rounded-lg">
                    <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Analyse des tendances --}}
    @if(count($priceAnalysis['price_trends']) > 0)
        <div class="analysis-card p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                Analyse des tendances par épaisseur
            </h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                @foreach($priceAnalysis['price_trends'] as $trend)
                    <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 hover:shadow-md transition-shadow">
                        <div class="flex justify-between items-center mb-2">
                            <span class="font-semibold text-gray-900 dark:text-white">{{ $trend['thickness'] }} mm</span>
                            <span class="text-sm font-medium {{ $trend['variation']['is_increase'] ? 'trend-up' : 'trend-down' }}">
                                <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    @if($trend['variation']['is_increase'])
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"></path>
                                    @else
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
                                    @endif
                                </svg>
                                {{ $trend['variation']['is_increase'] ? '+' : '' }}{{ number_format($trend['variation']['percentage_change'], 1) }}%
                            </span>
                        </div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">
                            {{ number_format($trend['variation']['previous_price'], 0, ',', ' ') }} → 
                            {{ number_format($trend['variation']['previous_price'] + $trend['variation']['amount_change'], 0, ',', ' ') }} FCFA
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Filtres --}}
    <div class="analysis-card p-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
            <div class="flex items-center space-x-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Statut</label>
                    <select x-model="filters.active" 
                            @change="applyFilters()"
                            class="border-gray-300 dark:border-gray-600 rounded-md shadow-sm bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                        <option value="">Tous</option>
                        <option value="true">Actifs seulement</option>
                        <option value="false">Inactifs seulement</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Tri</label>
                    <select x-model="sortBy" 
                            @change="applyFilters()"
                            class="border-gray-300 dark:border-gray-600 rounded-md shadow-sm bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                        <option value="thickness_asc">Épaisseur (croissant)</option>
                        <option value="thickness_desc">Épaisseur (décroissant)</option>
                        <option value="price_asc">Prix (croissant)</option>
                        <option value="price_desc">Prix (décroissant)</option>
                        <option value="date_desc">Plus récent</option>
                        <option value="date_asc">Plus ancien</option>
                    </select>
                </div>
            </div>
            
            <div class="flex items-center space-x-2">
                <button @click="clearFilters()" 
                        class="action-btn btn-secondary">
                    Réinitialiser filtres
                </button>
                <button @click="duplicateAllPrices()" 
                        class="action-btn btn-warning">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                    </svg>
                    Dupliquer avec nouveau tarif
                </button>
            </div>
        </div>
    </div>

    {{-- Liste des prix --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <template x-for="price in filteredPrices" :key="price.id">
            <div class="price-card">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <h4 class="text-xl font-bold text-gray-900 dark:text-white" x-text="price.thickness_mm + ' mm'"></h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Épaisseur</p>
                    </div>
                    <div class="text-right">
                        <span :class="price.is_active ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300' : 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300'" 
                              class="px-2 py-1 text-xs font-semibold rounded-full">
                            <span x-text="price.is_active ? 'Actif' : 'Inactif'"></span>
                        </span>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="text-2xl font-bold text-blue-600 dark:text-blue-400" x-text="formatPrice(price.unit_price)"></div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">Feuille 1m × 2m</div>
                    <div class="text-xs text-gray-400 dark:text-gray-500" x-text="formatPrice(price.unit_price / 2) + '/m²'"></div>
                </div>

                <div class="mb-4 space-y-2">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600 dark:text-gray-400">Effet:</span>
                        <span class="font-medium text-gray-900 dark:text-white" x-text="formatDate(price.effective_from)"></span>
                    </div>
                    <div class="flex justify-between text-sm" x-show="price.effective_until">
                        <span class="text-gray-600 dark:text-gray-400">Fin:</span>
                        <span class="font-medium text-red-600" x-text="price.effective_until ? formatDate(price.effective_until) : ''"></span>
                    </div>
                    <div class="flex justify-between text-sm" x-show="!price.effective_until">
                        <span class="text-gray-600 dark:text-gray-400">Fin:</span>
                        <span class="font-medium text-green-600">Indéfinie</span>
                    </div>
                </div>

                <div class="mb-4" x-show="price.variation && price.variation.has_previous">
                    <div class="text-sm">
                        <span class="text-gray-600 dark:text-gray-400">Variation:</span>
                        <span :class="price.variation.is_increase ? 'text-red-600' : 'text-green-600'" 
                              class="font-medium ml-2">
                            <span x-text="(price.variation.is_increase ? '+' : '') + price.variation.percentage_change + '%'"></span>
                        </span>
                    </div>
                    <div class="text-xs text-gray-500 dark:text-gray-400" 
                         x-text="(price.variation.is_increase ? '+' : '') + formatPrice(price.variation.amount_change)"></div>
                </div>

                <div class="flex space-x-2">
                    <a :href="`/sheet-prices/${price.id}`" 
                       class="flex-1 text-center action-btn btn-primary">
                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        Voir
                    </a>
                    <a :href="`/sheet-prices/${price.id}/edit`" 
                       class="flex-1 text-center action-btn btn-secondary">
                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                        </svg>
                        Modifier
                    </a>
                </div>
            </div>
        </template>
    </div>

    {{-- Message si aucun prix --}}
    <div x-show="filteredPrices.length === 0" 
         class="text-center py-12">
        <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
        </svg>
        <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">Aucun prix trouvé</h3>
        <p class="text-gray-500 dark:text-gray-400 mb-4">
            <span x-show="!hasActiveFilters()">Aucun prix n'a encore été défini pour ce matériau.</span>
            <span x-show="hasActiveFilters()">Aucun prix ne correspond aux filtres sélectionnés.</span>
        </p>
        <a href="{{ route('sheet-prices.create', ['material_id' => $material->id]) }}" 
           class="action-btn btn-primary">
            Créer le premier prix
        </a>
    </div>

    {{-- Modal d'import --}}
    <div x-show="showImportModal" 
         x-transition:enter="transition ease-out duration-300" 
         x-transition:enter-start="opacity-0" 
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200" 
         x-transition:leave-start="opacity-100" 
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50"
         @click.away="showImportModal = false">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white dark:bg-gray-800">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Importer des prix</h3>
                <form action="{{ route('sheet-prices.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="material_id" value="{{ $material->id }}">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Fichier Excel/CSV</label>
                            <input type="file" name="file" accept=".xlsx,.csv" required 
                                   class="w-full border-gray-300 dark:border-gray-600 rounded-md shadow-sm bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                Format attendu: épaisseur (mm), prix unitaire (FCFA)
                            </p>
                        </div>
                    </div>
                    <div class="flex justify-end space-x-2 mt-6">
                        <button type="button" @click="showImportModal = false" 
                                class="action-btn btn-secondary">
                            Annuler
                        </button>
                        <button type="submit" 
                                class="action-btn btn-primary">
                            Importer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Données pour Alpine.js --}}
@php
    $pricesData = $sheetPrices->map(function($price) {
        $variation = $price->getPriceVariation();
        return [
            'id' => $price->id,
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
@endphp

<script>
function materialPrices() {
    return {
        prices: @json($pricesData),
        filteredPrices: [],
        
        filters: {
            active: ''
        },
        
        sortBy: 'thickness_asc',
        showImportModal: false,
        
        init() {
            this.applyFilters();
        },
        
        applyFilters() {
            let filtered = [...this.prices];
            
            // Filtre par statut
            if (this.filters.active !== '') {
                const isActive = this.filters.active === 'true';
                filtered = filtered.filter(price => price.is_active === isActive);
            }
            
            // Tri
            filtered.sort((a, b) => {
                switch(this.sortBy) {
                    case 'thickness_asc':
                        return a.thickness_mm - b.thickness_mm;
                    case 'thickness_desc':
                        return b.thickness_mm - a.thickness_mm;
                    case 'price_asc':
                        return a.unit_price - b.unit_price;
                    case 'price_desc':
                        return b.unit_price - a.unit_price;
                    case 'date_desc':
                        return new Date(b.created_at) - new Date(a.created_at);
                    case 'date_asc':
                        return new Date(a.created_at) - new Date(b.created_at);
                    default:
                        return a.thickness_mm - b.thickness_mm;
                }
            });
            
            this.filteredPrices = filtered;
        },
        
        clearFilters() {
            this.filters = { active: '' };
            this.sortBy = 'thickness_asc';
            this.applyFilters();
        },
        
        hasActiveFilters() {
            return this.filters.active !== '';
        },
        
        formatPrice(price) {
            return new Intl.NumberFormat('fr-FR').format(price) + ' FCFA';
        },
        
        formatDate(date) {
            if (!date) return '';
            return new Date(date).toLocaleDateString('fr-FR');
        },
        
        exportPrices() {
            window.location.href = '{{ route("sheet-prices.export", ["material_id" => $material->id]) }}';
        },
        
        duplicateAllPrices() {
            const percentage = prompt('Entrez le pourcentage de variation (ex: 5 pour +5%, -10 pour -10%):');
            
            if (percentage !== null && !isNaN(percentage)) {
                const newDate = prompt('Date d\'effet (YYYY-MM-DD):', new Date().toISOString().split('T')[0]);
                
                if (newDate) {
                    // Création d'un formulaire pour dupliquer
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '{{ route("sheet-prices.duplicate") }}';
                    
                    const csrf = document.createElement('input');
                    csrf.type = 'hidden';
                    csrf.name = '_token';
                    csrf.value = '{{ csrf_token() }}';
                    form.appendChild(csrf);
                    
                    const materialInput = document.createElement('input');
                    materialInput.type = 'hidden';
                    materialInput.name = 'material_id';
                    materialInput.value = '{{ $material->id }}';
                    form.appendChild(materialInput);
                    
                    const percentageInput = document.createElement('input');
                    percentageInput.type = 'hidden';
                    percentageInput.name = 'percentage_change';
                    percentageInput.value = percentage;
                    form.appendChild(percentageInput);
                    
                    const dateInput = document.createElement('input');
                    dateInput.type = 'hidden';
                    dateInput.name = 'effective_from';
                    dateInput.value = newDate;
                    form.appendChild(dateInput);
                    
                    document.body.appendChild(form);
                    form.submit();
                    document.body.removeChild(form);
                }
            }
        }
    }
}
</script>
@endsection