{{-- resources/views/reports/financial.blade.php --}}
@extends('layouts.app')

@section('title', 'Rapports Financiers')
@section('meta_description', 'Analyses financières et rentabilité - DYM Manufacture')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Rapports', 'url' => route('reports.index')],
        ['label' => 'Financier', 'url' => '#']
    ];
@endphp

@push('head-scripts')
<style>
    .report-container {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 16px;
        box-shadow: 0 4px 25px -2px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
    }
    
    .dark .report-container {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }
    
    .chart-container {
        background: linear-gradient(145deg, #f8fafc 0%, #e2e8f0 100%);
        border-radius: 12px;
        min-height: 350px;
        position: relative;
    }
    
    .dark .chart-container {
        background: linear-gradient(145deg, #374151 0%, #1f2937 100%);
    }
    
    .financial-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .financial-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
    }

    .financial-card:nth-child(2) {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    }

    .financial-card:nth-child(3) {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }

    .financial-card:nth-child(4) {
        background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
    }

    .financial-card:nth-child(5) {
        background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
    }

    .financial-card:nth-child(6) {
        background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
        color: #1f2937 !important;
    }
    
    .financial-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        transition: left 0.5s;
    }
    
    .financial-card:hover::before {
        left: 100%;
    }
    
    .trend-indicator {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.75rem;
        border-radius: 0.5rem;
        font-size: 0.75rem;
        font-weight: 600;
        transition: all 0.2s ease;
    }
    
    .trend-indicator:hover {
        transform: scale(1.1);
    }
    
    .trend-up {
        background-color: rgba(16, 185, 129, 0.2);
        color: #059669;
        border: 1px solid rgba(16, 185, 129, 0.3);
    }
    
    .trend-down {
        background-color: rgba(239, 68, 68, 0.2);
        color: #dc2626;
        border: 1px solid rgba(239, 68, 68, 0.3);
    }
    
    .trend-stable {
        background-color: rgba(107, 114, 128, 0.2);
        color: #4b5563;
        border: 1px solid rgba(107, 114, 128, 0.3);
    }
    
    .payment-timeline {
        position: relative;
    }
    
    .payment-timeline::before {
        content: '';
        position: absolute;
        left: 20px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: linear-gradient(180deg, #3b82f6, #e5e7eb);
    }
    
    .payment-item {
        position: relative;
        padding-left: 50px;
        margin-bottom: 20px;
        transition: all 0.3s ease;
    }
    
    .payment-item:hover {
        transform: translateX(5px);
    }
    
    .payment-dot {
        position: absolute;
        left: 14px;
        top: 6px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        border: 3px solid white;
        z-index: 10;
    }
    
    .forecast-chart {
        position: relative;
        height: 200px;
        background: linear-gradient(45deg, #f3f4f6, #e5e7eb);
        border-radius: 8px;
        overflow: hidden;
    }
    
    .dark .forecast-chart {
        background: linear-gradient(45deg, #374151, #1f2937);
    }
    
    .forecast-bar {
        position: absolute;
        bottom: 0;
        background: linear-gradient(0deg, #3b82f6, #60a5fa);
        border-radius: 4px 4px 0 0;
        transition: all 0.3s ease;
    }
    
    .forecast-bar:hover {
        background: linear-gradient(0deg, #2563eb, #3b82f6);
        transform: scaleY(1.1);
    }
    
    .profit-gauge {
        position: relative;
        width: 200px;
        height: 100px;
        margin: 0 auto;
    }
    
    .gauge-arc {
        stroke-width: 20;
        fill: none;
        stroke-linecap: round;
    }
    
    .gauge-background {
        stroke: #e5e7eb;
    }
    
    .dark .gauge-background {
        stroke: #374151;
    }
    
    .gauge-progress {
        stroke: url(#gaugeGradient);
        stroke-dasharray: 157;
        stroke-dashoffset: 157;
        transition: stroke-dashoffset 2s ease-in-out;
    }
    
    .animate-slide-in {
        animation: slideIn 0.6s ease-out;
    }
    
    @keyframes slideIn {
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
        40% { opacity: 0; transform: translateY(20px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    
    .counter-animation {
        animation: countUp 2s ease-out;
    }
    
    @keyframes countUp {
        from { transform: scale(0.8); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }
</style>
@endpush

@section('content')
<div class="space-y-8" x-data="reportsFinancial()" x-init="init()">
    
    {{-- Header avec contrôles --}}
    <div class="report-container p-8 animate-slide-in">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Rapports Financiers</h1>
                <p class="text-gray-600 dark:text-gray-400">
                    Période : {{ $startDate->format('d/m/Y') }} - {{ $endDate->format('d/m/Y') }}
                    ({{ $startDate->diffInDays($endDate) }} jours)
                </p>
            </div>
            
            <div class="mt-4 lg:mt-0 flex items-center space-x-4">
                {{-- Bouton filtres --}}
                <button @click="showFilters = !showFilters" 
                        class="flex items-center space-x-2 px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                    </svg>
                    <span>Filtres</span>
                </button>
                
                {{-- Export --}}
                <button @click="exportReport()" 
                        class="flex items-center space-x-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <span>Exporter</span>
                </button>
            </div>
        </div>
        
        {{-- Filtres --}}
        <div x-show="showFilters" 
             x-transition
             class="mt-6 p-6 bg-gray-50 dark:bg-gray-800 rounded-xl">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                {{-- Période --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Période</label>
                    <select name="period" class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="30" {{ ($filters['period'] ?? '') == '30' ? 'selected' : '' }}>30 derniers jours</option>
                        <option value="90" {{ ($filters['period'] ?? '') == '90' ? 'selected' : '' }}>90 derniers jours</option>
                        <option value="365" {{ ($filters['period'] ?? '') == '365' ? 'selected' : '' }}>Dernière année</option>
                        <option value="custom" {{ ($filters['period'] ?? '') == 'custom' ? 'selected' : '' }}>Personnalisée</option>
                    </select>
                </div>
                
                {{-- Dates personnalisées --}}
                <div x-show="filters.period === 'custom'">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Date début</label>
                    <input type="date" 
                           name="start_date" 
                           value="{{ $filters['start_date'] ?? '' }}"
                           class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div x-show="filters.period === 'custom'">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Date fin</label>
                    <input type="date" 
                           name="end_date" 
                           value="{{ $filters['end_date'] ?? '' }}"
                           class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                {{-- Inclure en attente --}}
                <div class="flex items-center">
                    <input type="checkbox" 
                           name="include_pending" 
                           value="1"
                           {{ ($filters['include_pending'] ?? false) ? 'checked' : '' }}
                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    <label class="ml-2 text-sm text-gray-700 dark:text-gray-300">Inclure devis en attente</label>
                </div>
                
                {{-- Groupement --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Grouper par</label>
                    <select name="group_by" class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="day" {{ ($filters['group_by'] ?? '') == 'day' ? 'selected' : '' }}>Jour</option>
                        <option value="week" {{ ($filters['group_by'] ?? '') == 'week' ? 'selected' : '' }}>Semaine</option>
                        <option value="month" {{ ($filters['group_by'] ?? '') == 'month' ? 'selected' : '' }}>Mois</option>
                    </select>
                </div>
                
                {{-- Boutons --}}
                <div class="md:col-span-2 lg:col-span-4 flex justify-end space-x-3 pt-4">
                    <button type="button" @click="resetFilters()" 
                            class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Réinitialiser
                    </button>
                    <button type="submit" 
                            class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                        Appliquer
                    </button>
                </div>
            </form>
        </div>
    </div>


    





    {{-- Métriques financières principales --}}
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 fade-in-delayed">
    <div class="financial-card rounded-xl p-6 text-white counter-animation">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-3xl font-bold" x-text="formatPrice({{ $reportData['summary']['confirmed_revenue'] ?? 0 }})"></p>
                <p class="text-sm opacity-90 mt-1">CA Confirmé</p>
                <div class="trend-indicator trend-up mt-2">
                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                    </svg>
                    +{{ number_format($reportData['summary']['growth_rate'] ?? 0, 1) }}%
                </div>
            </div>
            <div class="p-4 bg-white bg-opacity-20 rounded-lg">
                <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                </svg>
            </div>
        </div>
    </div>
    
    <div class="financial-card rounded-xl p-6 text-white counter-animation" style="animation-delay: 0.1s">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-3xl font-bold" x-text="formatPrice({{ $reportData['summary']['pending_revenue'] ?? 0 }})"></p>
                <p class="text-sm opacity-90 mt-1">CA En Attente</p>
                <div class="trend-indicator trend-stable mt-2">
                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    En cours
                </div>
            </div>
            <div class="p-4 bg-white bg-opacity-20 rounded-lg">
                <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
        </div>
    </div>
    
    <div class="financial-card rounded-xl p-6 text-white counter-animation" style="animation-delay: 0.2s">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-3xl font-bold" x-text="formatPrice({{ $reportData['summary']['average_quote_value'] ?? 0 }})"></p>
                <p class="text-sm opacity-90 mt-1">Valeur Moyenne</p>
                <div class="text-xs opacity-75 mt-2">
                    Par devis accepté
                </div>
            </div>
            <div class="p-4 bg-white bg-opacity-20 rounded-lg">
                <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 00-2 2h2a2 2 0 002-2V9a2 2 0 00-2-2V5a2 2 0 00-2-2h-2a2 2 0 00-2 2v6"></path>
                </svg>
            </div>
        </div>
    </div>
</div>

{{-- Métriques secondaires --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 fade-in-delayed" style="animation-delay: 0.3s">
    <div class="financial-card rounded-xl p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-2xl font-bold">{{ number_format($reportData['summary']['total_quotes'] ?? 0) }}</p>
                <p class="text-sm opacity-90 mt-1">Devis Acceptés</p>
            </div>
            <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
        </div>
    </div>
    
    <div class="financial-card rounded-xl p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-2xl font-bold">{{ number_format($reportData['summary']['growth_rate'] ?? 0, 1) }}%</p>
                <p class="text-sm opacity-90 mt-1">Croissance</p>
                <p class="text-xs opacity-75 mt-1">vs période précédente</p>
            </div>
            <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                </svg>
            </div>
        </div>
    </div>
    
    <div class="financial-card rounded-xl p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-2xl font-bold" x-text="formatPrice({{ (($reportData['summary']['confirmed_revenue'] ?? 0) + ($reportData['summary']['pending_revenue'] ?? 0)) }})"></p>
                <p class="text-sm opacity-90 mt-1">CA Total Potentiel</p>
                <p class="text-xs opacity-75 mt-1">Confirmé + En attente</p>
            </div>
            <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
            </div>
        </div>
    </div>
</div>









    {{-- Graphiques d'évolution --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 fade-in-delayed" style="animation-delay: 0.5s">
        {{-- Évolution du chiffre d'affaires --}}
        <div class="report-container p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Évolution du Chiffre d'Affaires</h3>
            <div class="chart-container p-4">
                <canvas id="revenueEvolutionChart" class="w-full h-80"></canvas>
            </div>
        </div>
        
        {{-- Analyse de rentabilité --}}
        <div class="report-container p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Analyse de Rentabilité</h3>
            <div class="chart-container p-4 flex items-center justify-center">
                {{-- Jauge de rentabilité --}}
                <div class="profit-gauge">
                    <svg viewBox="0 0 200 100" class="w-full h-full">
                        <defs>
                            <linearGradient id="gaugeGradient" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" style="stop-color:#ef4444"/>
                                <stop offset="50%" style="stop-color:#f59e0b"/>
                                <stop offset="100%" style="stop-color:#10b981"/>
                            </linearGradient>
                        </defs>
                        <path d="M 20 80 A 80 80 0 0 1 180 80" class="gauge-arc gauge-background"/>
                        <path d="M 20 80 A 80 80 0 0 1 180 80" class="gauge-arc gauge-progress" :style="`stroke-dashoffset: ${157 - (profitabilityRate * 157 / 100)}`"/>
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <div class="text-3xl font-bold text-gray-900 dark:text-white" x-text="profitabilityRate + '%'"></div>
                        <div class="text-sm text-gray-600 dark:text-gray-400">Rentabilité</div>
                    </div>
                </div>
            </div>
            
            {{-- Détails de rentabilité --}}
            <div class="mt-6 grid grid-cols-2 gap-4">
                @if(isset($reportData['profitability']) && count($reportData['profitability']) > 0)
                    @foreach($reportData['profitability'] as $key => $value)
                        <div class="text-center p-3 bg-gray-50 dark:bg-gray-800 rounded-lg">
                            <div class="text-lg font-bold text-gray-900 dark:text-white">
                                @if(str_contains($key, 'rate') || str_contains($key, 'margin'))
                                    {{ number_format($value, 1) }}%
                                @else
                                    <span x-text="formatPrice({{ $value }})"></span>
                                @endif
                            </div>
                            <div class="text-sm text-gray-600 dark:text-gray-400">
                                {{ ucfirst(str_replace('_', ' ', $key)) }}
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="col-span-2 text-center text-gray-500 dark:text-gray-400 py-8">
                        <svg class="w-12 h-12 mx-auto mb-4 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 00-2 2h2a2 2 0 002-2V9a2 2 0 00-2-2V5a2 2 0 00-2-2h-2a2 2 0 00-2 2v6"></path>
                        </svg>
                        <p>Données de rentabilité non disponibles</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Analyse des paiements --}}
    <div class="report-container p-8 fade-in-delayed" style="animation-delay: 0.7s">
        <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-6">Analyse des Paiements</h3>
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            {{-- Timeline des paiements --}}
            <div>
                <h4 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Paiements Récents</h4>
                <div class="payment-timeline">
                    @if(isset($reportData['payment_analysis']['recent_payments']) && count($reportData['payment_analysis']['recent_payments']) > 0)
                        @foreach($reportData['payment_analysis']['recent_payments'] as $payment)
                            <div class="payment-item">
                                <div class="payment-dot bg-green-500"></div>
                                <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <h5 class="font-semibold text-gray-900 dark:text-white">{{ $payment['client_name'] ?? 'Client' }}</h5>
                                            <p class="text-sm text-gray-600 dark:text-gray-400">{{ $payment['reference'] ?? 'N/A' }}</p>
                                        </div>
                                        <div class="text-right">
                                            <div class="font-bold text-green-600 dark:text-green-400" x-text="formatPrice({{ $payment['amount'] ?? 0 }})"></div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ $payment['date'] ?? 'N/A' }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="text-center py-8">
                            <svg class="w-12 h-12 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            </svg>
                            <p class="text-gray-500 dark:text-gray-400">Aucun paiement récent</p>
                        </div>
                    @endif
                </div>
            </div>
            
            {{-- Statistiques de paiement --}}
            <div>
                <h4 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Statistiques de Paiement</h4>
                <div class="space-y-4">
                    @if(isset($reportData['payment_analysis']['stats']) && count($reportData['payment_analysis']['stats']) > 0)
                        @foreach($reportData['payment_analysis']['stats'] as $stat)
                            <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700">
                                <div class="flex justify-between items-center">
                                    <div>
                                        <h5 class="font-medium text-gray-900 dark:text-white">{{ $stat['label'] ?? 'Statistique' }}</h5>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $stat['description'] ?? '' }}</p>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-2xl font-bold text-gray-900 dark:text-white">
                                            @if(isset($stat['is_currency']) && $stat['is_currency'])
                                                <span x-text="formatPrice({{ $stat['value'] ?? 0 }})"></span>
                                            @elseif(isset($stat['is_percentage']) && $stat['is_percentage'])
                                                {{ number_format($stat['value'] ?? 0, 1) }}%
                                            @else
                                                {{ number_format($stat['value'] ?? 0) }}
                                            @endif
                                        </div>
                                        @if(isset($stat['trend']))
                                            <div class="trend-indicator {{ $stat['trend'] > 0 ? 'trend-up' : ($stat['trend'] < 0 ? 'trend-down' : 'trend-stable') }}">
                                                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    @if($stat['trend'] > 0)
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                                                    @elseif($stat['trend'] < 0)
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 17l9.2-9.2M17 17V8m0 9h-9"></path>
                                                    @else
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14"></path>
                                                    @endif
                                                </svg>
                                                {{ number_format(abs($stat['trend']), 1) }}%
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="bg-white dark:bg-gray-800 p-8 rounded-lg border border-gray-200 dark:border-gray-700 text-center">
                            <svg class="w-12 h-12 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 00-2 2h2a2 2 0 002-2V9a2 2 0 00-2-2V5a2 2 0 00-2-2h-2a2 2 0 00-2 2v6"></path>
                            </svg>
                            <p class="text-gray-500 dark:text-gray-400">Statistiques de paiement non disponibles</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Prévisions --}}
    <div class="report-container p-8 fade-in-delayed" style="animation-delay: 0.9s">
        <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-6">Prévisions de Chiffre d'Affaires</h3>
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            {{-- Graphique de prévisions --}}
            <div class="lg:col-span-2">
                <h4 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Projection 6 Mois</h4>
                <div class="forecast-chart relative">
                    @if(isset($reportData['forecasting']) && count($reportData['forecasting']) > 0)
                        @foreach($reportData['forecasting'] as $index => $forecast)
                            <div class="forecast-bar" 
                                 style="left: {{ ($index * 14) + 5 }}%; width: 12%; height: {{ ($forecast['projected_amount'] ?? 0) / 10000000 * 100 }}%;"
                                 title="{{ $forecast['month'] ?? 'Mois' }} : {{ number_format($forecast['projected_amount'] ?? 0, 0, ',', ' ') }} FCFA">
                            </div>
                        @endforeach
                        
                        {{-- Légendes des mois --}}
                        <div class="absolute bottom-0 left-0 right-0 flex justify-around text-xs text-gray-600 dark:text-gray-400 mt-2">
                            @foreach($reportData['forecasting'] as $forecast)
                                <span>{{ substr($forecast['month'] ?? 'M', 0, 3) }}</span>
                            @endforeach
                        </div>
                    @else
                        <div class="flex items-center justify-center h-full">
                            <div class="text-center">
                                <svg class="w-16 h-16 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 00-2 2h2a2 2 0 002-2V9a2 2 0 00-2-2V5a2 2 0 00-2-2h-2a2 2 0 00-2 2v6"></path>
                                </svg>
                                <p class="text-gray-500 dark:text-gray-400">Prévisions non disponibles</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
            
            {{-- Métriques de prévision --}}
            <div>
                <h4 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Métriques Prévisionnelles</h4>
                <div class="space-y-4">
                    @if(isset($reportData['forecasting']) && count($reportData['forecasting']) > 0)
                        @php
                            $totalForecast = collect($reportData['forecasting'])->sum('projected_amount');
                            $avgMonthly = $totalForecast / count($reportData['forecasting']);
                            $bestMonth = collect($reportData['forecasting'])->max('projected_amount');
                        @endphp
                        
                        <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg border border-blue-200 dark:border-blue-700">
                            <div class="text-2xl font-bold text-blue-900 dark:text-blue-200" x-text="formatPrice({{ $totalForecast }})"></div>
                            <div class="text-sm text-blue-700 dark:text-blue-400">CA Prévisionnel Total</div>
                        </div>
                        
                        <div class="bg-green-50 dark:bg-green-900/20 p-4 rounded-lg border border-green-200 dark:border-green-700">
                            <div class="text-2xl font-bold text-green-900 dark:text-green-200" x-text="formatPrice({{ $avgMonthly }})"></div>
                            <div class="text-sm text-green-700 dark:text-green-400">Moyenne Mensuelle</div>
                        </div>
                        
                        <div class="bg-purple-50 dark:bg-purple-900/20 p-4 rounded-lg border border-purple-200 dark:border-purple-700">
                            <div class="text-2xl font-bold text-purple-900 dark:text-purple-200" x-text="formatPrice({{ $bestMonth }})"></div>
                            <div class="text-sm text-purple-700 dark:text-purple-400">Meilleur Mois Prévu</div>
                        </div>
                    @else
                        <div class="text-center py-8">
                            <svg class="w-12 h-12 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <p class="text-gray-500 dark:text-gray-400">Métriques non disponibles</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    
</div>

{{-- Script Alpine.js --}}
@php
    $revenueEvolutionData = json_encode($reportData['revenue_evolution'] ?? []);
    $profitabilityData = $reportData['profitability'] ?? [];
@endphp

<script>
function reportsFinancial() {
    return {
        showFilters: false,
        revenueEvolutionData: @json($revenueEvolutionData),
        profitabilityRate: {{ isset($profitabilityData['profit_margin']) ? $profitabilityData['profit_margin'] : 75 }},
        
        init() {
            this.$nextTick(() => {
                this.initCharts();
                this.animateGauge();
            });
        },
        
        initCharts() {
            this.initRevenueEvolutionChart();
        },
        
        initRevenueEvolutionChart() {
            const canvas = document.getElementById('revenueEvolutionChart');
            if (!canvas) return;
            
            const ctx = canvas.getContext('2d');
            this.drawRevenueEvolutionChart(ctx, canvas.width, canvas.height);
        },
        
        drawRevenueEvolutionChart(ctx, width, height) {
            const data = this.revenueEvolutionData;
            if (!data || data.length === 0) {
                this.drawNoDataMessage(ctx, width, height, 'Données d\'évolution non disponibles');
                return;
            }
            
            const padding = 60;
            const chartWidth = width - 2 * padding;
            const chartHeight = height - 2 * padding;
            
            // Données
            const revenues = data.map(item => parseFloat(item.confirmed_revenue || 0));
            const pendings = data.map(item => parseFloat(item.pending_revenue || 0));
            const maxRevenue = Math.max(...revenues, ...pendings);
            
            // Efface le canvas
            ctx.clearRect(0, 0, width, height);
            
            // Configuration
            const isDark = document.documentElement.classList.contains('dark');
            const confirmedColor = '#10b981';
            const pendingColor = '#f59e0b';
            const gridColor = isDark ? '#374151' : '#e5e7eb';
            const textColor = isDark ? '#f9fafb' : '#374151';
            
            // Dessine la grille
            ctx.strokeStyle = gridColor;
            ctx.lineWidth = 1;
            ctx.setLineDash([2, 2]);
            
            for (let i = 0; i <= 5; i++) {
                const y = padding + (i / 5) * chartHeight;
                ctx.beginPath();
                ctx.moveTo(padding, y);
                ctx.lineTo(width - padding, y);
                ctx.stroke();
            }
            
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
            
            // Labels Y
            ctx.fillStyle = textColor;
            ctx.font = '12px sans-serif';
            ctx.textAlign = 'right';
            
            for (let i = 0; i <= 5; i++) {
                const y = height - padding - (i / 5) * chartHeight;
                const value = (i / 5) * maxRevenue;
                ctx.fillText(this.formatPrice(Math.round(value)), padding - 10, y + 4);
            }
            
            // Dessine les aires
            this.drawAreaChart(ctx, data, revenues, 'confirmed_revenue', confirmedColor, padding, chartWidth, chartHeight, maxRevenue);
            this.drawAreaChart(ctx, data, pendings, 'pending_revenue', pendingColor, padding, chartWidth, chartHeight, maxRevenue);
            
            // Légende
            this.drawLegend(ctx, width, height, [
                {color: confirmedColor, label: 'CA Confirmé'},
                {color: pendingColor, label: 'CA En Attente'}
            ]);
        },
        
        drawAreaChart(ctx, data, values, key, color, padding, chartWidth, chartHeight, maxValue) {
            const height = ctx.canvas.height;
            
            // Aire
            ctx.globalAlpha = 0.3;
            ctx.fillStyle = color;
            ctx.beginPath();
            ctx.moveTo(padding, height - padding);
            
            values.forEach((value, index) => {
                const x = padding + (index / (values.length - 1)) * chartWidth;
                const y = height - padding - (value / maxValue) * chartHeight;
                ctx.lineTo(x, y);
            });
            
            ctx.lineTo(padding + chartWidth, height - padding);
            ctx.closePath();
            ctx.fill();
            ctx.globalAlpha = 1;
            
            // Ligne
            ctx.strokeStyle = color;
            ctx.lineWidth = 3;
            ctx.beginPath();
            
            values.forEach((value, index) => {
                const x = padding + (index / (values.length - 1)) * chartWidth;
                const y = height - padding - (value / maxValue) * chartHeight;
                
                if (index === 0) {
                    ctx.moveTo(x, y);
                } else {
                    ctx.lineTo(x, y);
                }
            });
            ctx.stroke();
            
            // Points
            values.forEach((value, index) => {
                const x = padding + (index / (values.length - 1)) * chartWidth;
                const y = height - padding - (value / maxValue) * chartHeight;
                
                ctx.beginPath();
                ctx.fillStyle = color;
                ctx.arc(x, y, 4, 0, 2 * Math.PI);
                ctx.fill();
                
                ctx.beginPath();
                ctx.strokeStyle = '#ffffff';
                ctx.lineWidth = 2;
                ctx.arc(x, y, 4, 0, 2 * Math.PI);
                ctx.stroke();
            });
        },
        
        drawLegend(ctx, width, height, items) {
            const startX = width - 200;
            const startY = 30;
            
            items.forEach((item, index) => {
                const y = startY + (index * 25);
                
                // Carré de couleur
                ctx.fillStyle = item.color;
                ctx.fillRect(startX, y, 15, 15);
                
                // Texte
                ctx.fillStyle = document.documentElement.classList.contains('dark') ? '#f9fafb' : '#374151';
                ctx.font = '14px sans-serif';
                ctx.textAlign = 'left';
                ctx.fillText(item.label, startX + 25, y + 12);
            });
        },
        
        drawNoDataMessage(ctx, width, height, message) {
            ctx.fillStyle = document.documentElement.classList.contains('dark') ? '#6b7280' : '#9ca3af';
            ctx.font = '16px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(message, width / 2, height / 2);
        },
        
        animateGauge() {
            // Animation de la jauge de rentabilité
            const gauge = document.querySelector('.gauge-progress');
            if (gauge) {
                setTimeout(() => {
                    gauge.style.strokeDashoffset = `${157 - (this.profitabilityRate * 157 / 100)}`;
                }, 500);
            }
        },
        
        formatPrice(price) {
            return new Intl.NumberFormat('fr-FR').format(price) + ' FCFA';
        },
        
        resetFilters() {
            const form = document.querySelector('form');
            if (form) {
                form.reset();
            }
        },
        
        exportReport() {
            if (confirm('Voulez-vous exporter ce rapport financier ?')) {
                fetch('/reports/export', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        report_type: 'financial',
                        format: 'excel',
                        filters: @json($filters),
                        include_charts: true
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (window.showNotification) {
                            window.showNotification('success', data.message);
                        }
                    } else {
                        if (window.showNotification) {
                            window.showNotification('error', data.message);
                        }
                    }
                })
                .catch(error => {
                    console.error('Erreur export:', error);
                    if (window.showNotification) {
                        window.showNotification('error', 'Erreur lors de l\'export');
                    }
                });
            }
        }
    }
}
</script>
@endsection