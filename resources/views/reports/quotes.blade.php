{{-- resources/views/reports/quotes.blade.php --}}
@extends('layouts.app')

@section('title', 'Rapports Devis')
@section('meta_description', 'Analyses et statistiques des devis - DYM Manufacture')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Rapports', 'url' => route('reports.index')],
        ['label' => 'Devis', 'url' => '#']
    ];
@endphp

@push('head-scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/chart.js/3.9.1/chart.min.js"></script>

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
        min-height: 300px;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .dark .chart-container {
        background: linear-gradient(145deg, #374151 0%, #1f2937 100%);
    }

    .chart-canvas {
        width: 100% !important;
        height: 280px !important;
        max-height: 280px !important;
    }








    
    .dark .chart-container {
        background: linear-gradient(145deg, #374151 0%, #1f2937 100%);
    }
    
    .metric-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        transition: all 0.3s ease;
    }

    .metric-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 40px rgba(0, 0, 0, 0.2);
    }

    .metric-card:nth-child(2) {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    }

    .metric-card:nth-child(3) {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }

    .metric-card:nth-child(4) {
        background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
    }

    .metric-card:nth-child(5) {
        background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
    }

    .metric-card:nth-child(6) {
        background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
        color: #1f2937 !important;
    }

    .metric-card:nth-child(7) {
        background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
        color: #1f2937 !important;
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
    
    .funnel-stage {
        position: relative;
        transition: all 0.3s ease;
    }
    
    .funnel-stage:hover {
        transform: scale(1.05);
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
</style>
@endpush

@section('content')
<div class="space-y-8" x-data="reportsQuotes()" x-init="init()">
    
    {{-- Header avec contrôles --}}
    <div class="report-container p-8 animate-slide-in">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Rapports Devis</h1>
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
                        <option value="7" {{ ($filters['period'] ?? '') == '7' ? 'selected' : '' }}>7 derniers jours</option>
                        <option value="30" {{ ($filters['period'] ?? '') == '30' ? 'selected' : '' }}>30 derniers jours</option>
                        <option value="90" {{ ($filters['period'] ?? '') == '90' ? 'selected' : '' }}>90 derniers jours</option>
                        <option value="365" {{ ($filters['period'] ?? '') == '365' ? 'selected' : '' }}>Dernière année</option>
                        <option value="custom" {{ ($filters['period'] ?? '') == 'custom' ? 'selected' : '' }}>Personnalisée</option>
                    </select>
                </div>
                
                {{-- Client --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Client</label>
                    <select name="client_id" class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Tous les clients</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}" {{ ($filters['client_id'] ?? '') == $client->id ? 'selected' : '' }}>
                                {{ $client->company_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                
                {{-- Statut --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Statut</label>
                    <select name="status[]" multiple class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="provisoire" {{ in_array('provisoire', $filters['status'] ?? []) ? 'selected' : '' }}>Provisoire</option>
                        <option value="definitif" {{ in_array('definitif', $filters['status'] ?? []) ? 'selected' : '' }}>Définitif</option>
                        <option value="envoye" {{ in_array('envoye', $filters['status'] ?? []) ? 'selected' : '' }}>Envoyé</option>
                        <option value="accepte" {{ in_array('accepte', $filters['status'] ?? []) ? 'selected' : '' }}>Accepté</option>
                        <option value="refuse" {{ in_array('refuse', $filters['status'] ?? []) ? 'selected' : '' }}>Refusé</option>
                    </select>
                </div>
                
                {{-- Groupement --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Grouper par</label>
                    <select name="group_by" class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="day" {{ ($filters['group_by'] ?? '') == 'day' ? 'selected' : '' }}>Jour</option>
                        <option value="week" {{ ($filters['group_by'] ?? '') == 'week' ? 'selected' : '' }}>Semaine</option>
                        <option value="month" {{ ($filters['group_by'] ?? '') == 'month' ? 'selected' : '' }}>Mois</option>
                        <option value="status" {{ ($filters['group_by'] ?? '') == 'status' ? 'selected' : '' }}>Statut</option>
                        <option value="client" {{ ($filters['group_by'] ?? '') == 'client' ? 'selected' : '' }}>Client</option>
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

    {{-- Métriques principales --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 fade-in-delayed">
        <div class="metric-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ number_format($reportData['summary']['total_quotes']) }}</p>
                    <p class="text-sm opacity-90 mt-1">Total devis</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="metric-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-bold" x-text="formatPrice({{ $reportData['summary']['total_value'] }})"></p>
                    <p class="text-sm opacity-90 mt-1">Valeur totale</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="metric-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ number_format($reportData['summary']['accepted_quotes']) }}</p>
                    <p class="text-sm opacity-90 mt-1">Devis acceptés</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="metric-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ number_format($reportData['summary']['conversion_rate'], 1) }}%</p>
                    <p class="text-sm opacity-90 mt-1">Taux conversion</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Métriques secondaires --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 fade-in-delayed" style="animation-delay: 0.2s">
        <div class="metric-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-bold" x-text="formatPrice({{ $reportData['summary']['average_value'] }})"></p>
                    <p class="text-sm opacity-90 mt-1">Valeur moyenne</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 00-2 2h2a2 2 0 002-2V9a2 2 0 00-2-2V5a2 2 0 00-2-2h-2a2 2 0 00-2 2v6"></path>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="metric-card rounded-xl p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-bold" x-text="formatPrice({{ $reportData['summary']['accepted_value'] }})"></p>
                    <p class="text-sm opacity-90 mt-1">CA confirmé</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="metric-card rounded-xl p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-bold" x-text="formatPrice({{ $reportData['summary']['pending_value'] }})"></p>
                    <p class="text-sm opacity-90 mt-1">CA en attente</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Graphiques principaux --}}

    {{-- Graphiques principaux --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 fade-in-delayed" style="animation-delay: 0.4s">
        {{-- Évolution des devis --}}
        <div class="report-container p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Évolution des Devis</h3>
            <div class="chart-container p-4">
                <div style="position: relative; height: 280px; width: 100%;">
                    <canvas id="evolutionChart" class="chart-canvas"></canvas>
                </div>
            </div>
        </div>
        
        {{-- Répartition par statut --}}
        <div class="report-container p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Répartition par Statut</h3>
            <div class="chart-container p-4">
                <div style="position: relative; height: 280px; width: 100%;">
                    <canvas id="statusChart" class="chart-canvas"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Entonnoir de conversion --}}
    <div class="report-container p-8 fade-in-delayed" style="animation-delay: 0.6s">
        <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-6">Entonnoir de Conversion</h3>
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
            @foreach($reportData['conversion_funnel']['stages'] as $index => $stage)
                <div class="funnel-stage text-center p-4 bg-gradient-to-b from-blue-{{ 600 - ($index * 100) }} to-blue-{{ 700 - ($index * 100) }} text-white rounded-xl">
                    <div class="text-2xl font-bold">{{ number_format($stage['count']) }}</div>
                    <div class="text-sm opacity-90 mt-1">{{ $stage['name'] }}</div>
                    <div class="text-xs opacity-75 mt-2">{{ number_format($stage['rate'], 1) }}%</div>
                    
                    @if($index < count($reportData['conversion_funnel']['stages']) - 1)
                        <div class="mt-4 flex justify-center">
                            <svg class="w-6 h-6 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
                            </svg>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        
        {{-- Taux de conversion détaillés --}}
        <div class="mt-8 grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-gray-50 dark:bg-gray-800 p-4 rounded-lg text-center">
                <div class="text-2xl font-bold text-gray-900 dark:text-white">
                    {{ number_format($reportData['conversion_funnel']['conversion_rates']['overall'], 1) }}%
                </div>
                <div class="text-sm text-gray-600 dark:text-gray-400">Conversion globale</div>
            </div>
            
            <div class="bg-gray-50 dark:bg-gray-800 p-4 rounded-lg text-center">
                <div class="text-2xl font-bold text-gray-900 dark:text-white">
                    {{ number_format($reportData['conversion_funnel']['conversion_rates']['provisoire_to_definitif'], 1) }}%
                </div>
                <div class="text-sm text-gray-600 dark:text-gray-400">Provisoire → Définitif</div>
            </div>
            
            <div class="bg-gray-50 dark:bg-gray-800 p-4 rounded-lg text-center">
                <div class="text-2xl font-bold text-gray-900 dark:text-white">
                    {{ number_format($reportData['conversion_funnel']['conversion_rates']['definitif_to_envoye'], 1) }}%
                </div>
                <div class="text-sm text-gray-600 dark:text-gray-400">Définitif → Envoyé</div>
            </div>
            
            <div class="bg-gray-50 dark:bg-gray-800 p-4 rounded-lg text-center">
                <div class="text-2xl font-bold text-gray-900 dark:text-white">
                    {{ number_format($reportData['conversion_funnel']['conversion_rates']['envoye_to_accepte'], 1) }}%
                </div>
                <div class="text-sm text-gray-600 dark:text-gray-400">Envoyé → Accepté</div>
            </div>
        </div>
    </div>

    {{-- Tableaux de données --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 fade-in-delayed" style="animation-delay: 0.8s">
        {{-- Top clients --}}
        <div class="report-container p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Top Clients</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Client</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Devis</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Valeur</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach(array_slice($reportData['by_client'], 0, 10) as $clientData)
                            <tr class="table-row">
                                <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-white">
                                    {{ $clientData['company_name'] }}
                                </td>
                                <td class="px-4 py-3 text-center text-sm text-gray-600 dark:text-gray-400">
                                    {{ number_format($clientData['quotes_count']) }}
                                </td>
                                <td class="px-4 py-3 text-right text-sm font-semibold text-gray-900 dark:text-white">
                                    <span x-text="formatPrice({{ $clientData['total_value'] }})"></span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        
        {{-- Performance par utilisateur --}}
        <div class="report-container p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Performance Commerciaux</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Commercial</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Devis</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Acceptés</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Valeur</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach($reportData['by_user'] as $userData)
                            <tr class="table-row">
                                <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-white">
                                    {{ $userData['name'] }}
                                </td>
                                <td class="px-4 py-3 text-center text-sm text-gray-600 dark:text-gray-400">
                                    {{ number_format($userData['quotes_count']) }}
                                </td>
                                <td class="px-4 py-3 text-center text-sm text-green-600 dark:text-green-400">
                                    {{ number_format($userData['accepted_count']) }}
                                </td>
                                <td class="px-4 py-3 text-right text-sm font-semibold text-gray-900 dark:text-white">
                                    <span x-text="formatPrice({{ $userData['total_value'] }})"></span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
</div>

{{-- Script Alpine.js avec données réelles --}}
@php
    $evolutionData = json_encode($reportData['evolution']);
    $statusData = json_encode($reportData['by_status']);
@endphp

<script>
function reportsQuotes() {
    return {
        showFilters: false,
        evolutionData: @json($reportData['evolution'] ?? []),
        statusData: @json($reportData['by_status'] ?? []),
        charts: {
            evolution: null,
            status: null
        },
        
        init() {
            console.log('📊 Init - Chart.js disponible:', typeof Chart !== 'undefined');
            console.log('📊 Données évolution:', this.evolutionData);
            console.log('📊 Données statut:', this.statusData);
            
            // Attendre que le DOM soit complètement rendu
            setTimeout(() => {
                this.initCharts();
            }, 500);
        },
        
        initCharts() {
            console.log('📊 Initialisation des graphiques...');
            this.initEvolutionChart();
            this.initStatusChart();
        },
        
        initEvolutionChart() {
            const canvas = document.getElementById('evolutionChart');
            console.log('📊 Canvas évolution trouvé:', !!canvas);
            
            if (!canvas) {
                console.error('❌ Canvas evolutionChart non trouvé');
                return;
            }
            
            // Vérifier Chart.js
            if (typeof Chart === 'undefined') {
                console.error('❌ Chart.js non chargé');
                return;
            }
            
            // Détruire le graphique existant
            if (this.charts.evolution) {
                this.charts.evolution.destroy();
            }
            
            // Préparer les données avec fallbacks
            const evolutionData = this.evolutionData || [];
            
            if (evolutionData.length === 0) {
                console.warn('⚠️ Aucune donnée d\'évolution');
                // Afficher un message dans le canvas
                const ctx = canvas.getContext('2d');
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                ctx.fillStyle = '#6b7280';
                ctx.font = '16px sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText('Aucune donnée d\'évolution', canvas.width / 2, canvas.height / 2);
                return;
            }
            
            const labels = evolutionData.map(item => item.period || 'N/A');
            const data = evolutionData.map(item => parseInt(item.total_quotes) || 0);
            const acceptedData = evolutionData.map(item => parseInt(item.accepted_quotes) || 0);
            
            console.log('📈 Labels:', labels);
            console.log('📈 Data:', data);
            
            try {
                this.charts.evolution = new Chart(canvas, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Total devis',
                            data: data,
                            borderColor: '#3b82f6',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4,
                            pointRadius: 5,
                            pointHoverRadius: 8
                        }, {
                            label: 'Devis acceptés',
                            data: acceptedData,
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.1)',
                            borderWidth: 2,
                            fill: false,
                            tension: 0.4,
                            pointRadius: 4,
                            pointHoverRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top'
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    stepSize: 1
                                }
                            }
                        }
                    }
                });
                console.log('✅ Graphique évolution créé');
            } catch (error) {
                console.error('❌ Erreur création graphique évolution:', error);
            }
        },
        
        initStatusChart() {
            const canvas = document.getElementById('statusChart');
            console.log('📊 Canvas statut trouvé:', !!canvas);
            
            if (!canvas) {
                console.error('❌ Canvas statusChart non trouvé');
                return;
            }
            
            if (typeof Chart === 'undefined') {
                console.error('❌ Chart.js non chargé');
                return;
            }
            
            // Détruire le graphique existant
            if (this.charts.status) {
                this.charts.status.destroy();
            }
            
            const statusData = this.statusData || [];
            
            if (statusData.length === 0) {
                console.warn('⚠️ Aucune donnée de statut');
                const ctx = canvas.getContext('2d');
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                ctx.fillStyle = '#6b7280';
                ctx.font = '16px sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText('Aucune donnée de statut', canvas.width / 2, canvas.height / 2);
                return;
            }
            
            const labels = statusData.map(item => item.label || item.status);
            const data = statusData.map(item => parseInt(item.count) || 0);
            const colors = ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4', '#84cc16'];
            
            console.log('🥧 Labels:', labels);
            console.log('🥧 Data:', data);
            
            try {
                this.charts.status = new Chart(canvas, {
                    type: 'doughnut',
                    data: {
                        labels: labels,
                        datasets: [{
                            data: data,
                            backgroundColor: colors.slice(0, labels.length),
                            borderWidth: 3,
                            borderColor: '#ffffff',
                            hoverBorderWidth: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: true,
                                position: 'bottom'
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = total > 0 ? ((context.parsed / total) * 100).toFixed(1) : '0';
                                        return `${context.label}: ${context.parsed} (${percentage}%)`;
                                    }
                                }
                            }
                        }
                    }
                });
                console.log('✅ Graphique statut créé');
            } catch (error) {
                console.error('❌ Erreur création graphique statut:', error);
            }
        },
        
        formatPrice(price) {
            if (!price || price === 0) return '0 FCFA';
            return new Intl.NumberFormat('fr-FR', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            }).format(price) + ' FCFA';
        },
        
        resetFilters() {
            const form = document.querySelector('form');
            if (form) {
                form.reset();
            }
        },
        
        exportReport() {
            alert('Export en cours de développement...');
        }
    }
}

// Test Chart.js au chargement
document.addEventListener('DOMContentLoaded', function() {
    console.log('🔍 DOM chargé - Chart.js disponible:', typeof Chart !== 'undefined');
    
    // Test de création d'un graphique simple pour vérifier Chart.js
    setTimeout(() => {
        const testCanvas = document.createElement('canvas');
        testCanvas.width = 100;
        testCanvas.height = 100;
        
        if (typeof Chart !== 'undefined') {
            try {
                const testChart = new Chart(testCanvas, {
                    type: 'line',
                    data: { labels: ['test'], datasets: [{ data: [1] }] },
                    options: { responsive: false }
                });
                testChart.destroy();
                console.log('✅ Chart.js fonctionne correctement');
            } catch (e) {
                console.error('❌ Chart.js ne fonctionne pas:', e);
            }
        } else {
            console.error('❌ Chart.js non disponible');
        }
    }, 100);
});
</script>
@endsection