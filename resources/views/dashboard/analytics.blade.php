{{-- resources/views/dashboard/analytics.blade.php --}}
@extends('layouts.app')

@section('title', 'Analytics Avancés')
@section('meta_description', 'Analyses avancées et métriques de performance - DYM Manufacture')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Analytics', 'url' => '#']
    ];
@endphp

@push('head-scripts')
<style>
    .analytics-container {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 16px;
        box-shadow: 0 4px 25px -2px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
    }
    
    .dark .analytics-container {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }
    
    .metric-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .metric-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
    }

    .metric-card:nth-child(1) {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
    
    .funnel-step {
        position: relative;
        background: linear-gradient(135deg, #e2e8f0 0%, #cbd5e1 100%);
        border-radius: 8px;
        padding: 1.5rem;
        margin: 0.5rem 0;
        transition: all 0.3s ease;
    }
    
    .funnel-step:hover {
        transform: scale(1.02);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    }
    
    .funnel-step.active {
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        color: white;
    }
    
    .dark .funnel-step {
        background: linear-gradient(135deg, #374151 0%, #1f2937 100%);
    }
    
    .dark .funnel-step.active {
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
    }
    
    .progress-ring {
        transform: rotate(-90deg);
    }
    
    .progress-circle {
        fill: none;
        stroke-width: 8;
        stroke-linecap: round;
        stroke-dasharray: 251.2;
        stroke-dashoffset: 251.2;
        transition: stroke-dashoffset 2s ease-in-out;
    }
    
    .chart-container {
        background: linear-gradient(145deg, #f8fafc 0%, #e2e8f0 100%);
        border-radius: 12px;
        min-height: 300px;
        position: relative;
    }
    
    .dark .chart-container {
        background: linear-gradient(145deg, #374151 0%, #1f2937 100%);
    }
    
    .animate-fade-in {
        animation: fadeIn 0.6s ease-out forwards;
        opacity: 0;
    }
    
    .animate-fade-in-delay-1 { animation-delay: 0.1s; }
    .animate-fade-in-delay-2 { animation-delay: 0.2s; }
    .animate-fade-in-delay-3 { animation-delay: 0.3s; }
    .animate-fade-in-delay-4 { animation-delay: 0.4s; }
    
    @keyframes fadeIn {
        to { opacity: 1; }
    }
    
    .laser-time-bar {
        background: linear-gradient(90deg, #10b981, #34d399);
        border-radius: 4px;
        height: 24px;
        transition: all 0.3s ease;
        position: relative;
    }
    
    .laser-time-bar:hover {
        transform: scaleY(1.1);
    }
    
    .pricing-trend-item {
        transition: all 0.3s ease;
        border-left: 4px solid transparent;
    }
    
    .pricing-trend-item:hover {
        border-left-color: #3b82f6;
        background-color: rgba(59, 130, 246, 0.05);
        transform: translateX(4px);
    }
</style>
@endpush

@section('content')
<div class="space-y-8" x-data="dashboardAnalytics()" x-init="init()">
    
    {{-- Header --}}
    <div class="analytics-container p-8 animate-fade-in">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Analytics Avancés</h1>
                <p class="text-gray-600 dark:text-gray-400">
                    Période : {{ $startDate->format('d/m/Y') }} - {{ $endDate->format('d/m/Y') }}
                    ({{ $startDate->diffInDays($endDate) }} jours)
                </p>
            </div>
            
            <div class="mt-4 lg:mt-0 flex items-center space-x-4">
                {{-- Sélection période --}}
                <form method="GET" action="{{ route('dashboard.analytics') }}" class="flex items-center space-x-3">
                    <select name="period" 
                            onchange="this.form.submit()"
                            class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="7">7 derniers jours</option>
                        <option value="30" selected>30 derniers jours</option>
                        <option value="90">90 derniers jours</option>
                        <option value="365">365 derniers jours</option>
                    </select>
                </form>
                
                {{-- Bouton actualiser --}}
                <button onclick="window.location.reload()" 
                        class="flex items-center space-x-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    <span>Actualiser</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Métriques de performance --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 animate-fade-in animate-fade-in-delay-1">
        
        {{-- Lignes moyennes par devis --}}
        <div class="metric-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ number_format($analytics['performance_metrics']['quote_creation_time']['average_lines'], 1) }}</p>
                    <p class="text-sm opacity-90 mt-1">Lignes moy. / devis</p>
                </div>
                <div class="p-4 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
            </div>
        </div>

        {{-- Temps de traitement moyen --}}
        <div class="metric-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ number_format($analytics['performance_metrics']['quote_creation_time']['average_processing_time'], 1) }}h</p>
                    <p class="text-sm opacity-90 mt-1">Temps traitement moy.</p>
                </div>
                <div class="p-4 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>

        {{-- Taux d'acceptation --}}
        <div class="metric-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ number_format($analytics['performance_metrics']['client_satisfaction']['acceptance_rate'], 1) }}%</p>
                    <p class="text-sm opacity-90 mt-1">Taux d'acceptation</p>
                </div>
                <div class="p-4 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Entonnoir de conversion et analyse laser --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 animate-fade-in animate-fade-in-delay-2">
        
        {{-- Entonnoir de conversion --}}
        <div class="analytics-container p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Entonnoir de Conversion</h3>
            
            <div class="space-y-4">
                @php
                    $funnelSteps = [
                        ['label' => 'Devis Créés', 'count' => $analytics['conversion_funnel']['total_created'], 'rate' => 100],
                        ['label' => 'Provisoires', 'count' => $analytics['conversion_funnel']['provisional'], 'rate' => $analytics['conversion_funnel']['conversion_rates']['provisional_to_definitive'] ?? 0],
                        ['label' => 'Définitifs', 'count' => $analytics['conversion_funnel']['definitive'], 'rate' => $analytics['conversion_funnel']['conversion_rates']['definitive_to_sent'] ?? 0],
                        ['label' => 'Envoyés', 'count' => $analytics['conversion_funnel']['sent'], 'rate' => $analytics['conversion_funnel']['conversion_rates']['sent_to_accepted'] ?? 0],
                        ['label' => 'Acceptés', 'count' => $analytics['conversion_funnel']['accepted'], 'rate' => $analytics['conversion_funnel']['conversion_rates']['overall'] ?? 0]
                    ];
                @endphp
                
                @foreach($funnelSteps as $index => $step)
                    <div class="funnel-step {{ $index === 0 ? 'active' : '' }}" 
                         style="width: {{ 100 - ($index * 10) }}%; margin-left: {{ $index * 5 }}%;">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-semibold">{{ $step['label'] }}</h4>
                                <p class="text-sm opacity-75">{{ number_format($step['count']) }} devis</p>
                            </div>
                            <div class="text-right">
                                <div class="text-2xl font-bold">{{ number_format($step['rate'], 1) }}%</div>
                                @if($index > 0)
                                    <div class="text-xs opacity-75">taux conversion</div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            
            {{-- Résumé conversion globale --}}
            <div class="mt-6 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-700">
                <div class="text-center">
                    <div class="text-3xl font-bold text-blue-900 dark:text-blue-200">
                        {{ number_format($analytics['conversion_funnel']['conversion_rates']['overall'], 1) }}%
                    </div>
                    <div class="text-sm text-blue-700 dark:text-blue-400">Conversion Globale</div>
                </div>
            </div>
        </div>

        {{-- Analyse temps laser --}}
        <div class="analytics-container p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Analyse Temps Laser</h3>
            
            <div class="space-y-6">
                {{-- Heures laser totales --}}
                <div class="bg-green-50 dark:bg-green-900/20 rounded-lg p-4 border border-green-200 dark:border-green-700">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="font-semibold text-green-900 dark:text-green-200">Heures Laser Totales</h4>
                            <p class="text-2xl font-bold text-green-900 dark:text-green-200">
                                {{ number_format($analytics['laser_time_analysis']['total_laser_hours'], 1) }}h
                            </p>
                        </div>
                        <div class="p-3 bg-green-500 rounded-lg">
                            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                {{-- Temps moyen par devis --}}
                <div class="bg-orange-50 dark:bg-orange-900/20 rounded-lg p-4 border border-orange-200 dark:border-orange-700">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="font-semibold text-orange-900 dark:text-orange-200">Temps Moyen / Devis</h4>
                            <p class="text-2xl font-bold text-orange-900 dark:text-orange-200">
                                {{ number_format($analytics['laser_time_analysis']['average_per_quote'] / 3600, 1) }}h
                            </p>
                        </div>
                        <div class="p-3 bg-orange-500 rounded-lg">
                            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 00-2 2h2a2 2 0 002-2V9a2 2 0 00-2-2V5a2 2 0 00-2-2h-2a2 2 0 00-2 2v6"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                {{-- Revenus laser --}}
                <div class="bg-purple-50 dark:bg-purple-900/20 rounded-lg p-4 border border-purple-200 dark:border-purple-700">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="font-semibold text-purple-900 dark:text-purple-200">Revenus Laser</h4>
                            <p class="text-2xl font-bold text-purple-900 dark:text-purple-200">
                                {{ number_format($analytics['laser_time_analysis']['laser_revenue'], 0, ',', ' ') }} F
                            </p>
                        </div>
                        <div class="p-3 bg-purple-500 rounded-lg">
                            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                {{-- Précision du temps laser --}}
                @if(isset($analytics['performance_metrics']['laser_time_accuracy']))
                    <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
                        <h4 class="font-semibold text-gray-900 dark:text-white mb-3">Précision Temps Laser</h4>
                        <div class="grid grid-cols-2 gap-4 text-sm">
                            <div>
                                <span class="text-gray-600 dark:text-gray-400">Fichiers analysés:</span>
                                <span class="font-semibold">{{ $analytics['performance_metrics']['laser_time_accuracy']['total_analyzed'] }}</span>
                            </div>
                            <div>
                                <span class="text-gray-600 dark:text-gray-400">Taux succès:</span>
                                <span class="font-semibold">{{ number_format($analytics['performance_metrics']['laser_time_accuracy']['success_rate'], 1) }}%</span>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Rentabilité matériaux et tendances prix --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 animate-fade-in animate-fade-in-delay-3">
        
        {{-- Rentabilité matériaux --}}
        <div class="analytics-container p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Rentabilité par Matériau</h3>
            
            @if(count($analytics['material_profitability']) > 0)
                <div class="space-y-4">
                    @foreach(array_slice($analytics['material_profitability'], 0, 5) as $index => $material)
                        <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-600 transition-colors">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-blue-500 rounded-lg flex items-center justify-center text-white font-bold">
                                    {{ $index + 1 }}
                                </div>
                                <div>
                                    <h4 class="font-semibold text-gray-900 dark:text-white">{{ $material->name }}</h4>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ $material->usage_count }} utilisations</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-lg font-bold text-gray-900 dark:text-white">
                                    {{ number_format($material->total_revenue / 1000, 0) }}K F
                                </div>
                                <div class="text-sm text-gray-600 dark:text-gray-400">
                                    {{ number_format($material->avg_line_value, 0) }} F/ligne
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-8">
                    <svg class="w-12 h-12 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                    </svg>
                    <p class="text-gray-500 dark:text-gray-400">Aucune donnée de rentabilité disponible</p>
                </div>
            @endif
        </div>

        {{-- Tendances prix --}}
        <div class="analytics-container p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Tendances de Prix</h3>
            
            <div class="space-y-6">
                {{-- Valeur moyenne des devis --}}
                @if(isset($analytics['pricing_trends']['average_quote_value_trend']) && count($analytics['pricing_trends']['average_quote_value_trend']) > 0)
                    <div>
                        <h4 class="font-medium text-gray-900 dark:text-white mb-3">Évolution Valeur Moyenne</h4>
                        <div class="space-y-2">
                            @foreach(array_slice($analytics['pricing_trends']['average_quote_value_trend'], -6) as $trend)
                                <div class="pricing-trend-item flex items-center justify-between p-3 rounded-lg">
                                    <span class="text-sm text-gray-600 dark:text-gray-400">{{ $trend['week'] }}</span>
                                    <span class="font-semibold text-gray-900 dark:text-white">
                                        {{ number_format($trend['average_value'], 0, ',', ' ') }} F
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Statistiques remises --}}
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-yellow-50 dark:bg-yellow-900/20 rounded-lg p-4 border border-yellow-200 dark:border-yellow-700">
                        <div class="text-center">
                            <div class="text-2xl font-bold text-yellow-900 dark:text-yellow-200">
                                {{ $analytics['pricing_trends']['discount_usage'] }}
                            </div>
                            <div class="text-sm text-yellow-700 dark:text-yellow-400">Devis avec remise</div>
                        </div>
                    </div>
                    
                    <div class="bg-red-50 dark:bg-red-900/20 rounded-lg p-4 border border-red-200 dark:border-red-700">
                        <div class="text-center">
                            <div class="text-2xl font-bold text-red-900 dark:text-red-200">
                                {{ number_format($analytics['pricing_trends']['average_discount'], 1) }}%
                            </div>
                            <div class="text-sm text-red-700 dark:text-red-400">Remise moyenne</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Analyse clients --}}
    <div class="analytics-container p-8 animate-fade-in animate-fade-in-delay-4">
        <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-6">Analyse Clients</h3>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            {{-- Nouveaux clients --}}
            <div class="text-center p-6 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-700">
                <div class="w-16 h-16 bg-blue-500 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                    </svg>
                </div>
                <div class="text-3xl font-bold text-blue-900 dark:text-blue-200">{{ $analytics['client_analysis']['new_clients'] }}</div>
                <div class="text-sm text-blue-700 dark:text-blue-400">Nouveaux Clients</div>
            </div>

            {{-- Clients actifs --}}
            <div class="text-center p-6 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-700">
                <div class="w-16 h-16 bg-green-500 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                </div>
                <div class="text-3xl font-bold text-green-900 dark:text-green-200">{{ $analytics['client_analysis']['active_clients'] }}</div>
                <div class="text-sm text-green-700 dark:text-green-400">Clients Actifs</div>
            </div>

            {{-- Rétention clients --}}
            <div class="text-center p-6 bg-purple-50 dark:bg-purple-900/20 rounded-lg border border-purple-200 dark:border-purple-700">
                <div class="w-16 h-16 bg-purple-500 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                    </svg>
                </div>
                <div class="text-3xl font-bold text-purple-900 dark:text-purple-200">{{ number_format($analytics['client_analysis']['client_retention'], 1) }}%</div>
                <div class="text-sm text-purple-700 dark:text-purple-400">Rétention</div>
            </div>

            {{-- Top clients (compte) --}}
            <div class="text-center p-6 bg-orange-50 dark:bg-orange-900/20 rounded-lg border border-orange-200 dark:border-orange-700">
                <div class="w-16 h-16 bg-orange-500 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path>
                    </svg>
                </div>
                <div class="text-3xl font-bold text-orange-900 dark:text-orange-200">{{ count($analytics['client_analysis']['top_clients']) }}</div>
                <div class="text-sm text-orange-700 dark:text-orange-400">Top Clients</div>
            </div>
        </div>

        {{-- Liste des top clients --}}
        @if(count($analytics['client_analysis']['top_clients']) > 0)
            <div class="mt-8">
                <h4 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Top Clients par Chiffre d'Affaires</h4>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead>
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Client</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Devis</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">CA Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach(array_slice($analytics['client_analysis']['top_clients']->toArray(), 0, 8) as $client)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                    <td class="px-6 py-4">
                                        <div class="text-sm font-medium text-gray-900 dark:text-white">{{ $client->company_name }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="text-sm text-gray-600 dark:text-gray-400">{{ $client->quote_count }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <span class="text-sm font-medium text-gray-900 dark:text-white">
                                            {{ number_format($client->total_revenue, 0, ',', ' ') }} F
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

</div>

{{-- Script Alpine.js --}}
<script>
function dashboardAnalytics() {
    return {
        init() {
            this.$nextTick(() => {
                this.initAnimations();
            });
        },
        
        initAnimations() {
            // Animer les anneaux de progression
            this.animateProgressRings();
            
            // Animer les barres laser
            this.animateLaserBars();
        },
        
        animateProgressRings() {
            const rings = document.querySelectorAll('.progress-circle');
            rings.forEach((ring, index) => {
                setTimeout(() => {
                    const percentage = ring.dataset.percentage || 0;
                    const offset = 251.2 - (percentage / 100) * 251.2;
                    ring.style.strokeDashoffset = offset;
                }, index * 200);
            });
        },
        
        animateLaserBars() {
            const bars = document.querySelectorAll('.laser-time-bar');
            bars.forEach((bar, index) => {
                setTimeout(() => {
                    bar.style.transform = 'scaleX(1)';
                }, index * 100);
            });
        },
        
        formatPrice(price) {
            return new Intl.NumberFormat('fr-FR').format(price) + ' FCFA';
        },
        
        formatDuration(seconds) {
            const hours = Math.floor(seconds / 3600);
            const minutes = Math.floor((seconds % 3600) / 60);
            
            if (hours > 0) {
                return `${hours}h ${minutes}m`;
            }
            return `${minutes}m`;
        }
    }
}
</script>
@endsection