{{-- resources/views/sheet-prices/show.blade.php --}}
@extends('layouts.app')

@section('title', 'Prix Feuille - ' . $sheetPrice->material->name . ' ' . $sheetPrice->thickness_mm . 'mm')
@section('meta_description', 'Détails du prix de feuille ' . $sheetPrice->material->name . ' épaisseur ' . $sheetPrice->thickness_mm . 'mm - DYM Manufacture')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Prix Feuilles', 'url' => route('sheet-prices.index')],
        ['label' => $sheetPrice->material->name . ' ' . $sheetPrice->thickness_mm . 'mm', 'url' => '#']
    ];
@endphp

@push('head-scripts')
<style>
    .detail-card {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 16px;
        box-shadow: 0 4px 25px -2px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
    }
    
    .detail-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 35px -2px rgba(0, 0, 0, 0.15);
    }
    
    .dark .detail-card {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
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
    
    .price-trend-chart {
        height: 300px;
        background: linear-gradient(145deg, #f8fafc 0%, #e2e8f0 100%);
        border-radius: 12px;
        position: relative;
        overflow: hidden;
    }
    
    .dark .price-trend-chart {
        background: linear-gradient(145deg, #374151 0%, #1f2937 100%);
    }
    
    .timeline-item {
        transition: all 0.3s ease;
    }
    
    .timeline-item:hover {
        transform: translateX(4px);
        background-color: rgba(59, 130, 246, 0.05);
    }
    
    .action-button {
        transition: all 0.2s ease;
        transform: scale(1);
    }
    
    .action-button:hover {
        transform: scale(1.05);
    }
    
    .material-badge {
        position: relative;
        overflow: hidden;
    }
    
    .material-badge::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        transition: left 0.5s;
    }
    
    .material-badge:hover::before {
        left: 100%;
    }
    
    .animate-slide-in {
        animation: slideIn 0.5s ease-out;
    }
    
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .fade-in {
        animation: fadeIn 0.6s ease-out;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
</style>
@endpush

@section('content')
<div class="space-y-8" x-data="sheetPriceShow()" x-init="init()">
    
    {{-- Header avec informations principales --}}
    <div class="detail-card p-8 animate-slide-in">
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between">
            {{-- Informations principales --}}
            <div class="flex-1">
                <div class="flex items-center space-x-4 mb-4">
                    {{-- Badge matériau --}}
                    <div class="material-badge flex items-center space-x-3 px-4 py-2 rounded-xl"
                         style="background: linear-gradient(135deg, {{ $sheetPrice->material->color_code ?? '#6366f1' }}22 0%, {{ $sheetPrice->material->color_code ?? '#6366f1' }}44 100%); border: 2px solid {{ $sheetPrice->material->color_code ?? '#6366f1' }}66;">
                        <div class="w-8 h-8 rounded-full border-3 border-white shadow-lg"
                             style="background-color: {{ $sheetPrice->material->color_code ?? '#6366f1' }}"></div>
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $sheetPrice->material->name }}</h1>
                            <p class="text-sm text-gray-600 dark:text-gray-400">{{ $sheetPrice->material->slug }}</p>
                        </div>
                    </div>
                    
                    {{-- Badge statut --}}
                    <span class="inline-flex items-center px-3 py-1 text-sm font-semibold rounded-full {{ $sheetPrice->is_currently_valid ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300' : 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300' }}">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            @if($sheetPrice->is_currently_valid)
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            @else
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            @endif
                        </svg>
                        {{ $sheetPrice->is_currently_valid ? 'Prix Actif' : 'Prix Inactif' }}
                    </span>
                </div>
                
                {{-- Prix et détails --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <div class="bg-gradient-to-r from-blue-50 to-blue-100 dark:from-blue-900/20 dark:to-blue-800/20 p-4 rounded-xl border border-blue-200 dark:border-blue-700">
                        <div class="flex items-center space-x-2 mb-2">
                            <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"></path>
                            </svg>
                            <span class="text-sm font-medium text-blue-800 dark:text-blue-300">Épaisseur</span>
                        </div>
                        <div class="text-2xl font-bold text-blue-900 dark:text-blue-200">{{ $sheetPrice->thickness_mm }} mm</div>
                    </div>
                    
                    <div class="bg-gradient-to-r from-green-50 to-green-100 dark:from-green-900/20 dark:to-green-800/20 p-4 rounded-xl border border-green-200 dark:border-green-700">
                        <div class="flex items-center space-x-2 mb-2">
                            <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                            </svg>
                            <span class="text-sm font-medium text-green-800 dark:text-green-300">Prix Unitaire</span>
                        </div>
                        <div class="text-2xl font-bold text-green-900 dark:text-green-200" x-text="formatPrice({{ $sheetPrice->unit_price }})"></div>
                        <div class="text-sm text-green-700 dark:text-green-400" x-text="formatPrice({{ $sheetPrice->unit_price / 2 }}) + '/m²'"></div>
                    </div>
                    
                    <div class="bg-gradient-to-r from-purple-50 to-purple-100 dark:from-purple-900/20 dark:to-purple-800/20 p-4 rounded-xl border border-purple-200 dark:border-purple-700">
                        <div class="flex items-center space-x-2 mb-2">
                            <svg class="w-5 h-5 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                            <span class="text-sm font-medium text-purple-800 dark:text-purple-300">Période</span>
                        </div>
                        <div class="text-sm font-semibold text-purple-900 dark:text-purple-200">{{ $sheetPrice->effective_from->format('d/m/Y') }}</div>
                        @if($sheetPrice->effective_until)
                            <div class="text-sm text-purple-700 dark:text-purple-400">→ {{ $sheetPrice->effective_until->format('d/m/Y') }}</div>
                        @else
                            <div class="text-sm text-purple-700 dark:text-purple-400">→ Indéfini</div>
                        @endif
                    </div>
                </div>
                
                {{-- Variation de prix --}}
                @if($priceVariation && $priceVariation['has_previous'])
                <div class="mb-6">
                    <div class="flex items-center space-x-3 p-4 rounded-xl {{ $priceVariation['is_increase'] ? 'bg-red-50 border border-red-200 dark:bg-red-900/20 dark:border-red-800' : 'bg-green-50 border border-green-200 dark:bg-green-900/20 dark:border-green-800' }}">
                        <div class="flex-shrink-0">
                            @if($priceVariation['is_increase'])
                                <svg class="w-6 h-6 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 17l9.2-9.2M17 17V8m0 9h-9"></path>
                                </svg>
                            @else
                                <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7l9.2 9.2M17 7v9m0-9H8"></path>
                                </svg>
                            @endif
                        </div>
                        <div class="flex-1">
                            <h3 class="text-sm font-semibold {{ $priceVariation['is_increase'] ? 'text-red-900 dark:text-red-200' : 'text-green-900 dark:text-green-200' }}">
                                {{ $priceVariation['is_increase'] ? 'Augmentation' : 'Diminution' }} de prix
                            </h3>
                            <div class="flex items-center space-x-4 mt-1">
                                <span class="text-lg font-bold {{ $priceVariation['is_increase'] ? 'text-red-700 dark:text-red-300' : 'text-green-700 dark:text-green-300' }}">
                                    {{ $priceVariation['is_increase'] ? '+' : '' }}{{ number_format($priceVariation['percentage_change'], 1) }}%
                                </span>
                                <span class="text-sm {{ $priceVariation['is_increase'] ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400' }}">
                                    {{ $priceVariation['is_increase'] ? '+' : '' }}{{ number_format($priceVariation['amount_change'], 0, ',', ' ') }} FCFA
                                </span>
                                <span class="text-xs text-gray-500 dark:text-gray-400">
                                    par rapport au {{ \Carbon\Carbon::parse($priceVariation['previous_date'])->format('d/m/Y') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
                
                {{-- Notes --}}
                @if($sheetPrice->notes)
                <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700 rounded-xl p-4">
                    <div class="flex items-start space-x-3">
                        <svg class="w-5 h-5 text-amber-600 dark:text-amber-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                        </svg>
                        <div>
                            <h3 class="text-sm font-semibold text-amber-900 dark:text-amber-200 mb-1">Notes</h3>
                            <p class="text-sm text-amber-700 dark:text-amber-300">{{ $sheetPrice->notes }}</p>
                        </div>
                    </div>
                </div>
                @endif
            </div>
            
            {{-- Actions --}}
            <div class="mt-6 lg:mt-0 lg:ml-8 flex flex-col space-y-3">
                {{-- <a href="{{ route('sheet-prices.edit', $sheetPrice) }}" 
                   class="action-button flex items-center justify-center space-x-2 px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-medium transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                    <span>Modifier</span>
                </a> --}}
                
                <a href="{{ route('sheet-prices.index') }}" 
                   class="action-button flex items-center justify-center space-x-2 px-6 py-3 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 rounded-xl font-medium transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    <span>Retour</span>
                </a>
{{--                 
                <button @click="duplicatePrice()" 
                        class="action-button flex items-center justify-center space-x-2 px-6 py-3 border border-green-300 dark:border-green-600 text-green-700 dark:text-green-300 bg-green-50 dark:bg-green-900/20 hover:bg-green-100 dark:hover:bg-green-900/40 rounded-xl font-medium transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                    </svg>
                    <span>Dupliquer</span>
                </button>
                
                <button @click="deletePrice()" 
                        class="action-button flex items-center justify-center space-x-2 px-6 py-3 border border-red-300 dark:border-red-600 text-red-700 dark:text-red-300 bg-red-50 dark:bg-red-900/20 hover:bg-red-100 dark:hover:bg-red-900/40 rounded-xl font-medium transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
                    <span>Supprimer</span>
                </button> --}}
            </div>
        </div>
    </div>

    {{-- Statistiques d'utilisation --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="stat-card rounded-xl p-6 text-white fade-in">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ number_format($usageStats['total_usage']) }}</p>
                    <p class="text-sm opacity-90 mt-1">Utilisations totales</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="stat-card rounded-xl p-6 text-white fade-in" style="animation-delay: 0.1s">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ number_format($usageStats['recent_usage']) }}</p>
                    <p class="text-sm opacity-90 mt-1">Utilisations récentes</p>
                    <p class="text-xs opacity-75">(30 derniers jours)</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="stat-card rounded-xl p-6 text-white fade-in" style="animation-delay: 0.2s">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-bold" x-text="formatPrice({{ $usageStats['total_revenue'] }})"></p>
                    <p class="text-sm opacity-90 mt-1">Revenus générés</p>
                    <p class="text-xs opacity-75">(devis acceptés)</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="stat-card rounded-xl p-6 text-white fade-in" style="animation-delay: 0.3s">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-bold">{{ $usageStats['recent_usage'] > 0 ? round(($usageStats['recent_usage'] / max($usageStats['total_usage'], 1)) * 100, 1) : 0 }}%</p>
                    <p class="text-sm opacity-90 mt-1">Taux d'activité</p>
                    <p class="text-xs opacity-75">(récent vs total)</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Historique des prix --}}
    @if(count($priceHistory) > 1)
    <div class="detail-card p-8 fade-in" style="animation-delay: 0.4s">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Historique des Prix</h2>
            <span class="text-sm text-gray-500 dark:text-gray-400">{{ count($priceHistory) }} entrées</span>
        </div>
        
        {{-- Graphique des prix --}}
        <div class="price-trend-chart mb-6 flex items-center justify-center">
            <div id="priceChart" class="w-full h-full"></div>
        </div>
        
        {{-- Timeline détaillée --}}
        <div class="space-y-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Chronologie détaillée</h3>
            @foreach($priceHistory as $index => $historyItem)
            <div class="timeline-item flex items-center space-x-4 p-4 rounded-xl border border-gray-200 dark:border-gray-700 {{ $loop->first ? 'bg-blue-50 dark:bg-blue-900/20 border-blue-200 dark:border-blue-700' : 'bg-gray-50 dark:bg-gray-800' }}">
                {{-- Indicateur --}}
                <div class="flex-shrink-0">
                    @if($loop->first)
                        <div class="w-4 h-4 bg-blue-600 rounded-full animate-pulse"></div>
                    @else
                        <div class="w-4 h-4 bg-gray-400 rounded-full"></div>
                    @endif
                </div>
                
                {{-- Contenu --}}
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <span class="text-lg font-bold text-gray-900 dark:text-white">
                                {{ number_format($historyItem->unit_price, 0, ',', ' ') }} FCFA
                            </span>
                            @if(!$loop->last)
                                @php
                                    $previousPrice = $priceHistory[$index + 1]->unit_price;
                                    $change = $historyItem->unit_price - $previousPrice;
                                    $changePercent = round(($change / $previousPrice) * 100, 1);
                                @endphp
                                <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full {{ $change > 0 ? 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300' : 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300' }}">
                                    {{ $change > 0 ? '+' : '' }}{{ $changePercent }}%
                                </span>
                            @endif
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-medium text-gray-900 dark:text-white">
                                {{ $historyItem->effective_from->format('d/m/Y') }}
                            </div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $historyItem->effective_from->diffForHumans() }}
                            </div>
                        </div>
                    </div>
                    
                    {{-- Période de validité --}}
                    <div class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                        @if($historyItem->effective_until)
                            Valide jusqu'au {{ $historyItem->effective_until->format('d/m/Y') }}
                            <span class="text-xs">({{ $historyItem->effective_from->diffInDays($historyItem->effective_until) }} jours)</span>
                        @else
                            @if($loop->first)
                                <span class="text-blue-600 dark:text-blue-400 font-medium">Prix actuel</span>
                            @else
                                Durée indéfinie
                            @endif
                        @endif
                    </div>
                    
                    {{-- Notes --}}
                    @if($historyItem->notes)
                    <div class="mt-2 text-sm italic text-gray-500 dark:text-gray-400">
                        "{{ $historyItem->notes }}"
                    </div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Informations techniques --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        {{-- Détails techniques --}}
        <div class="detail-card p-6 fade-in" style="animation-delay: 0.5s">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Détails Techniques</h3>
            <div class="space-y-4">
                <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                    <span class="text-gray-600 dark:text-gray-400">ID Prix</span>
                    <span class="font-medium text-gray-900 dark:text-white">#{{ $sheetPrice->id }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                    <span class="text-gray-600 dark:text-gray-400">Format Standard</span>
                    <span class="font-medium text-gray-900 dark:text-white">1m × 2m (2m²)</span>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                    <span class="text-gray-600 dark:text-gray-400">Prix au m²</span>
                    <span class="font-medium text-gray-900 dark:text-white" x-text="formatPrice({{ $sheetPrice->unit_price / 2 }})"></span>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                    <span class="text-gray-600 dark:text-gray-400">Créé le</span>
                    <span class="font-medium text-gray-900 dark:text-white">{{ $sheetPrice->created_at->format('d/m/Y H:i') }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                    <span class="text-gray-600 dark:text-gray-400">Dernière MAJ</span>
                    <span class="font-medium text-gray-900 dark:text-white">{{ $sheetPrice->updated_at->format('d/m/Y H:i') }}</span>
                </div>
                @if($sheetPrice->created_by)
                <div class="flex justify-between py-2">
                    <span class="text-gray-600 dark:text-gray-400">Créé par</span>
                    <span class="font-medium text-gray-900 dark:text-white">{{ $sheetPrice->creator->name ?? 'N/A' }}</span>
                </div>
                @endif
            </div>
        </div>

        {{-- Actions rapides --}}
        <div class="detail-card p-6 fade-in" style="animation-delay: 0.6s">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Actions Rapides</h3>
            <div class="space-y-3">
                {{-- <a href="{{ route('sheet-prices.create', ['material_id' => $sheetPrice->material_id]) }}" 
                   class="flex items-center space-x-3 p-3 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                    <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    <span class="text-gray-900 dark:text-white">Créer un nouveau prix pour ce matériau</span>
                </a> --}}
                
                <a href="{{ route('sheet-prices.index', ['material_id' => $sheetPrice->material_id]) }}" 
                   class="flex items-center space-x-3 p-3 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                    <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path>
                    </svg>
                    <span class="text-gray-900 dark:text-white">Voir tous les prix {{ $sheetPrice->material->name }}</span>
                </a>
                
                <a href="{{ route('cutting-fees.index', ['material_id' => $sheetPrice->material_id]) }}" 
                   class="flex items-center space-x-3 p-3 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                    <svg class="w-5 h-5 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h1m4 0h1m-6 4h.01M19 10a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span class="text-gray-900 dark:text-white">Voir forfaits découpe {{ $sheetPrice->material->name }}</span>
                </a>
                
                <button @click="exportPrice()" 
                        class="flex items-center space-x-3 p-3 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors w-full text-left">
                    <svg class="w-5 h-5 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <span class="text-gray-900 dark:text-white">Exporter ce prix</span>
                </button>
            </div>
        </div>
    </div>
    
</div>

{{-- Script Alpine.js --}}
@php
    $historyData = $priceHistory->map(function($item) {
        return [
            'date' => $item->effective_from->format('Y-m-d'),
            'price' => $item->unit_price,
            'label' => $item->effective_from->format('d/m/Y')
        ];
    })->reverse()->values();
@endphp

<script>
function sheetPriceShow() {
    return {
        priceHistory: @json($historyData),
        
        init() {
            // Initialiser le graphique si il y a des données historiques
            if (this.priceHistory.length > 1) {
                this.$nextTick(() => {
                    this.initPriceChart();
                });
            }
        },
        
        initPriceChart() {
            const ctx = document.getElementById('priceChart');
            if (!ctx) return;
            
            // Graphique simple avec Canvas
            const canvas = document.createElement('canvas');
            canvas.width = ctx.offsetWidth;
            canvas.height = ctx.offsetHeight;
            ctx.appendChild(canvas);
            
            const context = canvas.getContext('2d');
            this.drawPriceChart(context, canvas.width, canvas.height);
        },
        
        drawPriceChart(ctx, width, height) {
            const padding = 40;
            const chartWidth = width - 2 * padding;
            const chartHeight = height - 2 * padding;
            
            // Données
            const prices = this.priceHistory.map(item => item.price);
            const minPrice = Math.min(...prices);
            const maxPrice = Math.max(...prices);
            const priceRange = maxPrice - minPrice || 1;
            
            // Efface le canvas
            ctx.clearRect(0, 0, width, height);
            
            // Style
            ctx.strokeStyle = '#3b82f6';
            ctx.fillStyle = '#3b82f6';
            ctx.lineWidth = 3;
            
            // Dessine les axes
            ctx.beginPath();
            ctx.strokeStyle = '#e5e7eb';
            ctx.lineWidth = 1;
            ctx.moveTo(padding, padding);
            ctx.lineTo(padding, height - padding);
            ctx.lineTo(width - padding, height - padding);
            ctx.stroke();
            
            // Dessine la ligne des prix
            ctx.beginPath();
            ctx.strokeStyle = '#3b82f6';
            ctx.lineWidth = 3;
            
            this.priceHistory.forEach((item, index) => {
                const x = padding + (index / (this.priceHistory.length - 1)) * chartWidth;
                const y = height - padding - ((item.price - minPrice) / priceRange) * chartHeight;
                
                if (index === 0) {
                    ctx.moveTo(x, y);
                } else {
                    ctx.lineTo(x, y);
                }
            });
            ctx.stroke();
            
            // Dessine les points
            this.priceHistory.forEach((item, index) => {
                const x = padding + (index / (this.priceHistory.length - 1)) * chartWidth;
                const y = height - padding - ((item.price - minPrice) / priceRange) * chartHeight;
                
                ctx.beginPath();
                ctx.fillStyle = '#3b82f6';
                ctx.arc(x, y, 6, 0, 2 * Math.PI);
                ctx.fill();
                
                // Point actuel en surbrillance
                if (index === this.priceHistory.length - 1) {
                    ctx.beginPath();
                    ctx.strokeStyle = '#ffffff';
                    ctx.lineWidth = 3;
                    ctx.arc(x, y, 8, 0, 2 * Math.PI);
                    ctx.stroke();
                }
            });
        },
        
        formatPrice(price) {
            return new Intl.NumberFormat('fr-FR').format(price) + ' FCFA';
        },
        
        duplicatePrice() {
            if (confirm('Voulez-vous créer un nouveau prix basé sur celui-ci ?')) {
                window.location.href = '{{ route("sheet-prices.create") }}?' + 
                    'material_id={{ $sheetPrice->material_id }}&' +
                    'thickness_mm={{ $sheetPrice->thickness_mm }}&' +
                    'unit_price={{ $sheetPrice->unit_price }}';
            }
        },
        
        deletePrice() {
            if (confirm('Êtes-vous sûr de vouloir supprimer ce prix ?\n\nCette action est irréversible.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '{{ route("sheet-prices.destroy", $sheetPrice) }}';
                
                const csrf = document.createElement('input');
                csrf.type = 'hidden';
                csrf.name = '_token';
                csrf.value = '{{ csrf_token() }}';
                form.appendChild(csrf);
                
                const method = document.createElement('input');
                method.type = 'hidden';
                method.name = '_method';
                method.value = 'DELETE';
                form.appendChild(method);
                
                document.body.appendChild(form);
                form.submit();
            }
        },
        
        exportPrice() {
            const data = {
                id: {{ $sheetPrice->id }},
                material: '{{ $sheetPrice->material->name }}',
                thickness: {{ $sheetPrice->thickness_mm }},
                price: {{ $sheetPrice->unit_price }},
                effective_from: '{{ $sheetPrice->effective_from->format('Y-m-d') }}',
                @if($sheetPrice->effective_until)
                effective_until: '{{ $sheetPrice->effective_until->format('Y-m-d') }}',
                @endif
                notes: '{{ $sheetPrice->notes }}',
                export_date: new Date().toISOString()
            };
            
            const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `prix-feuille-${data.material}-${data.thickness}mm.json`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }
    }
}
</script>
@endsection