{{-- resources/views/sheet-prices/history.blade.php --}}
@extends('layouts.app')

@section('title', 'Historique - ' . $sheetPrice->material->name . ' ' . $sheetPrice->thickness_mm . 'mm')
@section('meta_description', 'Historique complet des prix pour ' . $sheetPrice->material->name . ' épaisseur ' . $sheetPrice->thickness_mm . 'mm - DYM Manufacture')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Prix Feuilles', 'url' => route('sheet-prices.index')],
        ['label' => $sheetPrice->material->name . ' ' . $sheetPrice->thickness_mm . 'mm', 'url' => route('sheet-prices.show', $sheetPrice)],
        ['label' => 'Historique', 'url' => '#']
    ];
@endphp

@push('head-scripts')
<style>
    .history-container {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 16px;
        box-shadow: 0 4px 25px -2px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
    }
    
    .dark .history-container {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }
    
    .chart-container {
        background: linear-gradient(145deg, #f8fafc 0%, #e2e8f0 100%);
        border-radius: 16px;
        position: relative;
        overflow: hidden;
        min-height: 400px;
    }
    
    .dark .chart-container {
        background: linear-gradient(145deg, #374151 0%, #1f2937 100%);
    }
    
    .timeline-item {
        transition: all 0.3s ease;
        position: relative;
    }
    
    .timeline-item:hover {
        transform: translateX(8px);
        background-color: rgba(59, 130, 246, 0.05);
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    }
    
    .dark .timeline-item:hover {
        background-color: rgba(59, 130, 246, 0.1);
    }
    
    .timeline-line {
        position: absolute;
        left: 27px;
        top: 60px;
        bottom: -20px;
        width: 2px;
        background: linear-gradient(180deg, #3b82f6 0%, #e5e7eb 100%);
    }
    
    .dark .timeline-line {
        background: linear-gradient(180deg, #3b82f6 0%, #374151 100%);
    }
    
    .timeline-dot {
        width: 16px;
        height: 16px;
        border-radius: 50%;
        border: 3px solid white;
        position: relative;
        z-index: 10;
        transition: all 0.3s ease;
    }
    
    .timeline-dot.current {
        width: 20px;
        height: 20px;
        box-shadow: 0 0 20px rgba(59, 130, 246, 0.6);
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.1); }
    }
    
    .stat-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        transform: translateY(0);
        transition: all 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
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
    
    .period-badge {
        transition: all 0.2s ease;
    }
    
    .period-badge:hover {
        transform: scale(1.05);
    }
    
    .variation-indicator {
        position: relative;
        overflow: hidden;
    }
    
    .variation-indicator::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
        transition: left 0.5s;
    }
    
    .variation-indicator:hover::before {
        left: 100%;
    }
    
    .filter-chip {
        transition: all 0.2s ease;
        transform: scale(1);
    }
    
    .filter-chip:hover {
        transform: scale(1.05);
    }
    
    .animate-slide-up {
        animation: slideUp 0.6s ease-out;
    }
    
    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .fade-in-delayed {
        animation: fadeInDelayed 0.8s ease-out;
    }
    
    @keyframes fadeInDelayed {
        0% { opacity: 0; transform: translateY(20px); }
        60% { opacity: 0; transform: translateY(20px); }
        100% { opacity: 1; transform: translateY(0); }
    }
</style>
@endpush

@section('content')
<div class="space-y-8" x-data="sheetPriceHistory()" x-init="init()">
    
    {{-- Header avec informations du prix actuel --}}
    <div class="history-container p-8 animate-slide-up">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
            {{-- Informations principales --}}
            <div class="flex-1">
                <div class="flex items-center space-x-4 mb-4">
                    {{-- Badge matériau --}}
                    <div class="flex items-center space-x-3 px-4 py-2 rounded-xl"
                         style="background: linear-gradient(135deg, {{ $sheetPrice->material->color_code ?? '#6366f1' }}22 0%, {{ $sheetPrice->material->color_code ?? '#6366f1' }}44 100%); border: 2px solid {{ $sheetPrice->material->color_code ?? '#6366f1' }}66;">
                        <div class="w-8 h-8 rounded-full border-3 border-white shadow-lg"
                             style="background-color: {{ $sheetPrice->material->color_code ?? '#6366f1' }}"></div>
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Historique des Prix</h1>
                            <p class="text-lg text-gray-600 dark:text-gray-400">{{ $sheetPrice->material->name }} - {{ $sheetPrice->thickness_mm }}mm</p>
                        </div>
                    </div>
                    
                    {{-- Badge période --}}
                    <div class="period-badge bg-blue-100 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-700 px-4 py-2 rounded-xl">
                        <div class="text-sm font-medium text-blue-900 dark:text-blue-300">Période suivie</div>
                        <div class="text-lg font-bold text-blue-800 dark:text-blue-200">
                            {{ count($history) > 1 ? \Carbon\Carbon::parse($history->last()->effective_from)->diffInDays(\Carbon\Carbon::parse($history->first()->effective_from)) . ' jours' : 'N/A' }}
                        </div>
                    </div>
                </div>
                
                {{-- Prix actuel --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-gradient-to-r from-green-50 to-green-100 dark:from-green-900/20 dark:to-green-800/20 p-4 rounded-xl border border-green-200 dark:border-green-700">
                        <div class="flex items-center space-x-2 mb-2">
                            <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                            </svg>
                            <span class="text-sm font-medium text-green-800 dark:text-green-300">Prix Actuel</span>
                        </div>
                        <div class="text-2xl font-bold text-green-900 dark:text-green-200" x-text="formatPrice({{ $sheetPrice->unit_price }})"></div>
                    </div>
                    
                    <div class="bg-gradient-to-r from-blue-50 to-blue-100 dark:from-blue-900/20 dark:to-blue-800/20 p-4 rounded-xl border border-blue-200 dark:border-blue-700">
                        <div class="flex items-center space-x-2 mb-2">
                            <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 00-2 2h2a2 2 0 002-2V9a2 2 0 00-2-2V5a2 2 0 00-2-2h-2a2 2 0 00-2 2v6"></path>
                            </svg>
                            <span class="text-sm font-medium text-blue-800 dark:text-blue-300">Versions</span>
                        </div>
                        <div class="text-2xl font-bold text-blue-900 dark:text-blue-200">{{ count($history) }}</div>
                    </div>
                    
                    <div class="bg-gradient-to-r from-purple-50 to-purple-100 dark:from-purple-900/20 dark:to-purple-800/20 p-4 rounded-xl border border-purple-200 dark:border-purple-700">
                        <div class="flex items-center space-x-2 mb-2">
                            <svg class="w-5 h-5 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                            </svg>
                            <span class="text-sm font-medium text-purple-800 dark:text-purple-300">Variation Totale</span>
                        </div>
                        @if(count($history) > 1)
                            @php
                                $firstPrice = $history->last()->unit_price;
                                $lastPrice = $history->first()->unit_price;
                                $totalVariation = (($lastPrice - $firstPrice) / $firstPrice) * 100;
                            @endphp
                            <div class="text-xl font-bold {{ $totalVariation >= 0 ? 'text-red-900 dark:text-red-200' : 'text-green-900 dark:text-green-200' }}">
                                {{ $totalVariation >= 0 ? '+' : '' }}{{ number_format($totalVariation, 1) }}%
                            </div>
                        @else
                            <div class="text-xl font-bold text-gray-600 dark:text-gray-400">N/A</div>
                        @endif
                    </div>
                </div>
            </div>
            
            {{-- Actions --}}
            <div class="mt-6 lg:mt-0 lg:ml-8 flex flex-col space-y-3">
                <a href="{{ route('sheet-prices.show', $sheetPrice) }}" 
                   class="flex items-center justify-center space-x-2 px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-medium transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                    </svg>
                    <span>Voir Détails</span>
                </a>
                
                <a href="{{ route('sheet-prices.index') }}" 
                   class="flex items-center justify-center space-x-2 px-6 py-3 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 rounded-xl font-medium transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    <span>Retour Liste</span>
                </a>
                
                <button @click="exportHistory()" 
                        class="flex items-center justify-center space-x-2 px-6 py-3 border border-green-300 dark:border-green-600 text-green-700 dark:text-green-300 bg-green-50 dark:bg-green-900/20 hover:bg-green-100 dark:hover:bg-green-900/40 rounded-xl font-medium transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <span>Exporter</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Statistiques détaillées --}}
    @if(count($history) > 1)
    <div class="grid grid-cols-1 md:grid-cols-5 gap-6 fade-in-delayed">
        @php
            $prices = $history->pluck('unit_price');
            $minPrice = $prices->min();
            $maxPrice = $prices->max();
            $avgPrice = $prices->avg();
            $increases = 0;
            $decreases = 0;
            
            for($i = 0; $i < count($history) - 1; $i++) {
                if($history[$i]->unit_price > $history[$i + 1]->unit_price) {
                    $increases++;
                } elseif($history[$i]->unit_price < $history[$i + 1]->unit_price) {
                    $decreases++;
                }
            }
        @endphp
        
        <div class="stat-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-bold" x-text="formatPrice({{ $minPrice }})"></p>
                    <p class="text-sm opacity-90 mt-1">Prix minimum</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 17l9.2-9.2M17 17V8m0 9h-9"></path>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="stat-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-bold" x-text="formatPrice({{ $maxPrice }})"></p>
                    <p class="text-sm opacity-90 mt-1">Prix maximum</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7l9.2 9.2M17 7v9m0-9H8"></path>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="stat-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-bold" x-text="formatPrice({{ round($avgPrice) }})"></p>
                    <p class="text-sm opacity-90 mt-1">Prix moyen</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 00-2 2h2a2 2 0 002-2V9a2 2 0 00-2-2V5a2 2 0 00-2-2h-2a2 2 0 00-2 2v6"></path>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="stat-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ $increases }}</p>
                    <p class="text-sm opacity-90 mt-1">Augmentations</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="stat-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ $decreases }}</p>
                    <p class="text-sm opacity-90 mt-1">Diminutions</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 17l9.2-9.2M17 17V8m0 9h-9"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Filtres et contrôles --}}
    <div class="history-container p-6 fade-in-delayed" style="animation-delay: 0.2s">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
            {{-- Filtres --}}
            <div class="flex flex-wrap items-center gap-3">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Filtrer par :</span>
                
                <select x-model="filters.period" @change="applyFilters()" 
                        class="px-3 py-1 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Toutes les périodes</option>
                    <option value="last_year">Dernière année</option>
                    <option value="last_6_months">6 derniers mois</option>
                    <option value="last_3_months">3 derniers mois</option>
                    <option value="last_month">Dernier mois</option>
                </select>
                
                <select x-model="filters.variation" @change="applyFilters()" 
                        class="px-3 py-1 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Toutes variations</option>
                    <option value="increases">Augmentations seulement</option>
                    <option value="decreases">Diminutions seulement</option>
                    <option value="significant">Variations > 5%</option>
                </select>
                
                <button @click="clearFilters()" 
                        class="px-3 py-1 text-sm text-gray-600 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200">
                    Réinitialiser
                </button>
            </div>
            
            {{-- Options d'affichage --}}
            <div class="flex items-center space-x-4">
                <span class="text-sm text-gray-600 dark:text-gray-400">
                    <span x-text="filteredHistory.length"></span> entrée(s) affichée(s)
                </span>
                
                <div class="flex items-center space-x-2">
                    <button @click="toggleChart()" 
                            :class="showChart ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400'"
                            class="px-3 py-1 text-sm rounded-lg transition-colors">
                        <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 00-2 2h2a2 2 0 002-2V9a2 2 0 00-2-2V5a2 2 0 00-2-2h-2a2 2 0 00-2 2v6"></path>
                        </svg>
                        Graphique
                    </button>
                </div>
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

    {{-- Graphique d'évolution --}}
    <div x-show="showChart && filteredHistory.length > 1" 
         x-transition
         class="chart-container p-6 fade-in-delayed" style="animation-delay: 0.3s">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Évolution des Prix</h3>
        <div id="priceEvolutionChart" class="w-full h-80"></div>
    </div>

    {{-- Timeline de l'historique --}}
    <div class="history-container p-8 fade-in-delayed" style="animation-delay: 0.4s">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-8">Chronologie Complète</h2>
        
        <div class="relative">
            <template x-for="(item, index) in filteredHistory" :key="item.id">
                <div class="timeline-item relative mb-8 last:mb-0 pl-16 pr-4 py-6 rounded-xl border border-gray-200 dark:border-gray-700">
                    {{-- Ligne de connexion --}}
                    <div x-show="index < filteredHistory.length - 1" class="timeline-line"></div>
                    
                    {{-- Point de timeline --}}
                    <div class="absolute left-6 top-8">
                        <div class="timeline-dot"
                             :class="index === 0 ? 'bg-blue-600 current' : 'bg-gray-400'"
                             style="box-shadow: 0 0 0 4px white, 0 0 0 6px #e5e7eb;"></div>
                    </div>
                    
                    {{-- Contenu --}}
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                        {{-- Informations principales --}}
                        <div class="flex-1">
                            <div class="flex items-center space-x-4 mb-3">
                                {{-- Prix --}}
                                <div class="bg-gray-50 dark:bg-gray-800 px-4 py-2 rounded-lg">
                                    <div class="text-2xl font-bold text-gray-900 dark:text-white" x-text="formatPrice(item.unit_price)"></div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">Prix unitaire</div>
                                </div>
                                
                                {{-- Variation --}}
                                <div x-show="item.variation && item.variation.has_previous" 
                                     class="variation-indicator px-3 py-2 rounded-lg"
                                     :class="item.variation.is_increase ? 'bg-red-50 border border-red-200 dark:bg-red-900/20 dark:border-red-700' : 'bg-green-50 border border-green-200 dark:bg-green-900/20 dark:border-green-700'">
                                    <div class="flex items-center space-x-2">
                                        <svg class="w-4 h-4" 
                                             :class="item.variation.is_increase ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400'"
                                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path x-show="item.variation.is_increase" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 17l9.2-9.2M17 17V8m0 9h-9"></path>
                                            <path x-show="!item.variation.is_increase" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7l9.2 9.2M17 7v9m0-9H8"></path>
                                        </svg>
                                        <span class="font-semibold" 
                                              :class="item.variation.is_increase ? 'text-red-700 dark:text-red-300' : 'text-green-700 dark:text-green-300'"
                                              x-text="(item.variation.is_increase ? '+' : '') + item.variation.percentage_change + '%'"></span>
                                    </div>
                                    <div class="text-xs mt-1" 
                                         :class="item.variation.is_increase ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400'"
                                         x-text="(item.variation.is_increase ? '+' : '') + formatPrice(item.variation.amount_change)"></div>
                                </div>
                                
                                {{-- Badge statut --}}
                                <span x-show="index === 0" 
                                      class="inline-flex items-center px-3 py-1 text-xs font-semibold bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300 rounded-full">
                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    Prix Actuel
                                </span>
                            </div>
                            
                            {{-- Détails de la période --}}
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                                <div>
                                    <span class="text-gray-500 dark:text-gray-400">Date d'entrée en vigueur :</span>
                                    <div class="font-medium text-gray-900 dark:text-white" x-text="formatDate(item.effective_from)"></div>
                                </div>
                                <div>
                                    <span class="text-gray-500 dark:text-gray-400">Date de fin :</span>
                                    <div class="font-medium text-gray-900 dark:text-white">
                                        <span x-show="item.effective_until" x-text="formatDate(item.effective_until)"></span>
                                        <span x-show="!item.effective_until" :class="index === 0 ? 'text-blue-600 dark:text-blue-400' : 'text-gray-500 dark:text-gray-400'">
                                            <span x-text="index === 0 ? 'En cours' : 'Indéfinie'"></span>
                                        </span>
                                    </div>
                                </div>
                                <div>
                                    <span class="text-gray-500 dark:text-gray-400">Durée :</span>
                                    <div class="font-medium text-gray-900 dark:text-white">
                                        <span x-show="item.effective_until" x-text="calculateDuration(item.effective_from, item.effective_until)"></span>
                                        <span x-show="!item.effective_until && index === 0" x-text="calculateDuration(item.effective_from, new Date().toISOString())"></span>
                                        <span x-show="!item.effective_until && index !== 0" class="text-gray-500 dark:text-gray-400">N/A</span>
                                    </div>
                                </div>
                            </div>
                            
                            {{-- Notes --}}
                            <div x-show="item.notes" class="mt-4 p-3 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700 rounded-lg">
                                <div class="flex items-start space-x-2">
                                    <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-1l-4 4z"></path>
                                    </svg>
                                    <div>
                                        <div class="text-xs font-medium text-amber-800 dark:text-amber-300 mb-1">Notes :</div>
                                        <div class="text-sm text-amber-700 dark:text-amber-400" x-text="item.notes"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        {{-- Métadonnées --}}
                        <div class="mt-4 lg:mt-0 lg:ml-6 text-right">
                            <div class="text-sm text-gray-500 dark:text-gray-400">
                                <div x-text="'Il y a ' + timeAgo(item.effective_from)"></div>
                                <div class="text-xs mt-1" x-text="'ID: #' + item.id"></div>
                                <div x-show="item.created_by" class="text-xs mt-1" x-text="'Par: ' + item.created_by"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
        
        {{-- Message si aucun historique --}}
        <div x-show="filteredHistory.length === 0" 
             class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Aucun historique trouvé</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                <span x-show="!hasActiveFilters()">Aucun historique de prix disponible pour ce produit.</span>
                <span x-show="hasActiveFilters()">Aucun historique ne correspond aux filtres sélectionnés.</span>
            </p>
        </div>
    </div>
    
</div>

{{-- Script Alpine.js avec données réelles --}}
@php
    $historyData = $history->map(function($item, $index) use ($history) {
        $variation = null;
        if($index < count($history) - 1) {
            $previousPrice = $history[$index + 1]->unit_price;
            $change = $item->unit_price - $previousPrice;
            $changePercent = round(($change / $previousPrice) * 100, 1);
            
            $variation = [
                'has_previous' => true,
                'is_increase' => $change > 0,
                'amount_change' => $change,
                'percentage_change' => $changePercent,
                'previous_price' => $previousPrice
            ];
        }
        
        return [
            'id' => $item->id,
            'unit_price' => $item->unit_price,
            'effective_from' => $item->effective_from->toISOString(),
            'effective_until' => $item->effective_until?->toISOString(),
            'notes' => $item->notes,
            'created_by' => $item->creator?->name,
            'variation' => $variation
        ];
    })->values();
@endphp

<script>
function sheetPriceHistory() {
    return {
        // Données historiques depuis la base
        historyData: @json($historyData),
        
        // Données filtrées
        filteredHistory: [],
        
        // Filtres
        filters: {
            period: '',
            variation: ''
        },
        
        // État d'affichage
        showChart: true,
        activeFilters: [],
        
        // Initialisation
        init() {
            this.filteredHistory = [...this.historyData];
            this.updateActiveFilters();
            
            this.$nextTick(() => {
                if (this.showChart && this.filteredHistory.length > 1) {
                    this.initChart();
                }
            });
        },
        
        // Application des filtres
        applyFilters() {
            let filtered = [...this.historyData];
            
            // Filtre par période
            if (this.filters.period) {
                const now = new Date();
                let dateThreshold;
                
                switch(this.filters.period) {
                    case 'last_month':
                        dateThreshold = new Date(now.getFullYear(), now.getMonth() - 1, now.getDate());
                        break;
                    case 'last_3_months':
                        dateThreshold = new Date(now.getFullYear(), now.getMonth() - 3, now.getDate());
                        break;
                    case 'last_6_months':
                        dateThreshold = new Date(now.getFullYear(), now.getMonth() - 6, now.getDate());
                        break;
                    case 'last_year':
                        dateThreshold = new Date(now.getFullYear() - 1, now.getMonth(), now.getDate());
                        break;
                }
                
                if (dateThreshold) {
                    filtered = filtered.filter(item => new Date(item.effective_from) >= dateThreshold);
                }
            }
            
            // Filtre par type de variation
            if (this.filters.variation) {
                filtered = filtered.filter(item => {
                    if (!item.variation || !item.variation.has_previous) return false;
                    
                    switch(this.filters.variation) {
                        case 'increases':
                            return item.variation.is_increase;
                        case 'decreases':
                            return !item.variation.is_increase;
                        case 'significant':
                            return Math.abs(item.variation.percentage_change) > 5;
                        default:
                            return true;
                    }
                });
            }
            
            this.filteredHistory = filtered;
            this.updateActiveFilters();
            
            // Mise à jour du graphique
            if (this.showChart && this.filteredHistory.length > 1) {
                this.$nextTick(() => this.initChart());
            }
        },
        
        // Mise à jour des filtres actifs
        updateActiveFilters() {
            this.activeFilters = [];
            
            if (this.filters.period) {
                const periodLabels = {
                    'last_month': 'Dernier mois',
                    'last_3_months': '3 derniers mois',
                    'last_6_months': '6 derniers mois',
                    'last_year': 'Dernière année'
                };
                this.activeFilters.push({
                    key: 'period',
                    label: `Période: ${periodLabels[this.filters.period]}`
                });
            }
            
            if (this.filters.variation) {
                const variationLabels = {
                    'increases': 'Augmentations seulement',
                    'decreases': 'Diminutions seulement',
                    'significant': 'Variations significatives (> 5%)'
                };
                this.activeFilters.push({
                    key: 'variation',
                    label: `Variation: ${variationLabels[this.filters.variation]}`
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
                period: '',
                variation: ''
            };
            this.applyFilters();
        },
        
        // Vérification si des filtres sont actifs
        hasActiveFilters() {
            return this.activeFilters.length > 0;
        },
        
        // Toggle du graphique
        toggleChart() {
            this.showChart = !this.showChart;
            if (this.showChart && this.filteredHistory.length > 1) {
                this.$nextTick(() => this.initChart());
            }
        },
        
        // Initialisation du graphique
        initChart() {
            const container = document.getElementById('priceEvolutionChart');
            if (!container || this.filteredHistory.length < 2) return;
            
            // Nettoie le conteneur
            container.innerHTML = '';
            
            // Crée le canvas
            const canvas = document.createElement('canvas');
            canvas.width = container.offsetWidth;
            canvas.height = 320;
            container.appendChild(canvas);
            
            this.drawChart(canvas.getContext('2d'), canvas.width, canvas.height);
        },
        
        // Dessin du graphique
        drawChart(ctx, width, height) {
            const padding = 60;
            const chartWidth = width - 2 * padding;
            const chartHeight = height - 2 * padding;
            
            const prices = this.filteredHistory.map(item => item.unit_price).reverse();
            const minPrice = Math.min(...prices);
            const maxPrice = Math.max(...prices);
            const priceRange = maxPrice - minPrice || 1;
            
            // Efface le canvas
            ctx.clearRect(0, 0, width, height);
            
            // Configuration du style
            const isDark = document.documentElement.classList.contains('dark');
            const lineColor = '#3b82f6';
            const gridColor = isDark ? '#374151' : '#e5e7eb';
            const textColor = isDark ? '#f9fafb' : '#374151';
            
            // Dessine la grille
            ctx.strokeStyle = gridColor;
            ctx.lineWidth = 1;
            ctx.setLineDash([5, 5]);
            
            // Lignes horizontales
            for (let i = 0; i <= 5; i++) {
                const y = padding + (i / 5) * chartHeight;
                ctx.beginPath();
                ctx.moveTo(padding, y);
                ctx.lineTo(width - padding, y);
                ctx.stroke();
            }
            
            // Lignes verticales
            for (let i = 0; i <= 4; i++) {
                const x = padding + (i / 4) * chartWidth;
                ctx.beginPath();
                ctx.moveTo(x, padding);
                ctx.lineTo(x, height - padding);
                ctx.stroke();
            }
            
            ctx.setLineDash([]);
            
            // Dessine les axes
            ctx.strokeStyle = textColor;
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.moveTo(padding, padding);
            ctx.lineTo(padding, height - padding);
            ctx.lineTo(width - padding, height - padding);
            ctx.stroke();
            
            // Labels des prix
            ctx.fillStyle = textColor;
            ctx.font = '12px sans-serif';
            ctx.textAlign = 'right';
            
            for (let i = 0; i <= 5; i++) {
                const y = height - padding - (i / 5) * chartHeight;
                const price = minPrice + (i / 5) * priceRange;
                ctx.fillText(this.formatPrice(Math.round(price)), padding - 10, y + 4);
            }
            
            // Dessine la ligne des prix
            ctx.strokeStyle = lineColor;
            ctx.lineWidth = 3;
            ctx.beginPath();
            
            prices.forEach((price, index) => {
                const x = padding + (index / (prices.length - 1)) * chartWidth;
                const y = height - padding - ((price - minPrice) / priceRange) * chartHeight;
                
                if (index === 0) {
                    ctx.moveTo(x, y);
                } else {
                    ctx.lineTo(x, y);
                }
            });
            ctx.stroke();
            
            // Dessine l'aire sous la courbe
            ctx.globalAlpha = 0.1;
            ctx.fillStyle = lineColor;
            ctx.beginPath();
            ctx.moveTo(padding, height - padding);
            prices.forEach((price, index) => {
                const x = padding + (index / (prices.length - 1)) * chartWidth;
                const y = height - padding - ((price - minPrice) / priceRange) * chartHeight;
                ctx.lineTo(x, y);
            });
            ctx.lineTo(width - padding, height - padding);
            ctx.closePath();
            ctx.fill();
            ctx.globalAlpha = 1;
            
            // Dessine les points
            prices.forEach((price, index) => {
                const x = padding + (index / (prices.length - 1)) * chartWidth;
                const y = height - padding - ((price - minPrice) / priceRange) * chartHeight;
                
                ctx.beginPath();
                ctx.fillStyle = lineColor;
                ctx.arc(x, y, 5, 0, 2 * Math.PI);
                ctx.fill();
                
                // Point actuel en surbrillance
                if (index === prices.length - 1) {
                    ctx.beginPath();
                    ctx.strokeStyle = '#ffffff';
                    ctx.lineWidth = 3;
                    ctx.arc(x, y, 8, 0, 2 * Math.PI);
                    ctx.stroke();
                }
            });
        },
        
        // Utilitaires de formatage
        formatPrice(price) {
            return new Intl.NumberFormat('fr-FR').format(price) + ' FCFA';
        },
        
        formatDate(dateString) {
            return new Date(dateString).toLocaleDateString('fr-FR');
        },
        
        timeAgo(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const diffInSeconds = Math.floor((now - date) / 1000);
            
            if (diffInSeconds < 60) return diffInSeconds + ' secondes';
            if (diffInSeconds < 3600) return Math.floor(diffInSeconds / 60) + ' minutes';
            if (diffInSeconds < 86400) return Math.floor(diffInSeconds / 3600) + ' heures';
            if (diffInSeconds < 2592000) return Math.floor(diffInSeconds / 86400) + ' jours';
            if (diffInSeconds < 31536000) return Math.floor(diffInSeconds / 2592000) + ' mois';
            return Math.floor(diffInSeconds / 31536000) + ' ans';
        },
        
        calculateDuration(startDate, endDate) {
            const start = new Date(startDate);
            const end = new Date(endDate);
            const diffInDays = Math.floor((end - start) / (1000 * 60 * 60 * 24));
            
            if (diffInDays < 7) return diffInDays + ' jours';
            if (diffInDays < 30) return Math.floor(diffInDays / 7) + ' semaines';
            if (diffInDays < 365) return Math.floor(diffInDays / 30) + ' mois';
            return Math.floor(diffInDays / 365) + ' ans';
        },
        
        // Export de l'historique
        exportHistory() {
            const data = {
                sheet_price: {
                    id: {{ $sheetPrice->id }},
                    material: '{{ $sheetPrice->material->name }}',
                    thickness: {{ $sheetPrice->thickness_mm }}
                },
                history: this.filteredHistory,
                export_date: new Date().toISOString(),
                filters_applied: this.activeFilters
            };
            
            const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `historique-prix-{{ $sheetPrice->material->name }}-{{ $sheetPrice->thickness_mm }}mm.json`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }
    }
}
</script>
@endsection