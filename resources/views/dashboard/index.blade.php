{{-- 
    Vue: Dashboard Analytics Dynamique
    Fichier: resources/views/dashboard/index.blade.php
    
    Description: Vue d'ensemble avec KPIs et analytics DYM Manufacture (données dynamiques)
    Fonctionnalités:
    - KPIs en temps réel depuis la BD
    - Graphiques interactifs avec vraies données
    - Derniers devis et activités réelles
    - Métriques performance actualisées
    - Responsive design
--}}

@extends('layouts.app')

@section('title', 'Dashboard')
@section('meta_description', 'Vue d\'ensemble des activités DYM Manufacture')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => '#']
    ];
@endphp

@push('head-scripts')
<style>
    .metric-card {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        transform: translateY(0);
    }
    
    .metric-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    }
    
    .gradient-bg-1 { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .gradient-bg-2 { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
    .gradient-bg-3 { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
    .gradient-bg-4 { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
    
    .chart-container {
        position: relative;
        height: 300px;
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 12px;
        padding: 20px;
    }
    
    .dark .chart-container {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }
    
    .activity-item {
        transition: all 0.2s ease;
    }
    
    .activity-item:hover {
        background-color: rgba(59, 130, 246, 0.05);
        border-radius: 8px;
    }
    
    .progress-ring {
        transform: rotate(-90deg);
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
    
    /* Animations pour les graphiques clients */
    .donut-segment {
        animation: drawDonut 1.5s ease-out forwards;
        stroke-dasharray: 0 1000;
    }
    
    @keyframes drawDonut {
        to {
            stroke-dasharray: 1000 0;
        }
    }
    
    .bar-progress {
        animation: fillBar 1.2s ease-out forwards;
        transform-origin: left center;
        transform: scaleX(0);
    }
    
    @keyframes fillBar {
        to {
            transform: scaleX(1);
        }
    }
    
    .client-type-item {
        transition: all 0.3s ease;
    }
    
    .client-type-item:hover {
        transform: translateX(4px);
        background-color: rgba(59, 130, 246, 0.05);
    }
    
    .top-client-badge {
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0%, 100% {
            box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.7);
        }
        50% {
            box-shadow: 0 0 0 10px rgba(59, 130, 246, 0);
        }
    }
    
    .revenue-indicator {
        animation: slideInRight 0.8s ease-out forwards;
        transform: translateX(20px);
        opacity: 0;
    }
    
    @keyframes slideInRight {
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    /* Responsiveness pour les graphiques clients */
    @media (max-width: 768px) {
        .donut-chart-container {
            flex-direction: column;
            align-items: center;
        }
        
        .donut-legend {
            margin-top: 1rem;
            width: 100%;
        }
        
        .client-type-item {
            padding: 0.75rem;
        }
    }
    
    /* Effet de survol pour les segments du donut */
    .donut-segment:hover {
        filter: brightness(1.1);
        transform: scale(1.05);
        transform-origin: center;
    }
    
    /* Tooltip personnalisé */
    .custom-tooltip {
        position: absolute;
        background: rgba(0, 0, 0, 0.9);
        color: white;
        padding: 0.5rem;
        border-radius: 0.375rem;
        font-size: 0.75rem;
        pointer-events: none;
        z-index: 1000;
        opacity: 0;
        transition: opacity 0.2s ease;
    }
    
    .custom-tooltip.show {
        opacity: 1;
    }
</style>
@endpush

@section('content')
<div class="space-y-6" x-data="dashboardAnalytics()" x-init="init()">
    
    {{-- Header avec salutation --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
        <div class="animate-fade-in">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                Bonjour, {{ auth()->user()->name }} 👋
            </h1>
            <p class="mt-1 text-gray-600 dark:text-gray-400">
                Voici un aperçu de l'activité DYM aujourd'hui
            </p>
        </div>
        
        <div class="mt-4 lg:mt-0 flex items-center space-x-3 animate-fade-in animate-fade-in-delay-1">
            {{-- Sélecteur de période --}}
            <form method="GET" action="{{ route('dashboard') }}" class="flex items-center space-x-3">
                <select name="period" 
                        onchange="this.form.submit()"
                        class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="7" {{ $period == '7' ? 'selected' : '' }}>7 derniers jours</option>
                    <option value="30" {{ $period == '30' ? 'selected' : '' }}>30 derniers jours</option>
                    <option value="90" {{ $period == '90' ? 'selected' : '' }}>90 derniers jours</option>
                    <option value="365" {{ $period == '365' ? 'selected' : '' }}>365 derniers jours</option>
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

    {{-- Métriques principales --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            
        {{-- Total Devis --}}
        <div class="metric-card bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700 animate-fade-in animate-fade-in-delay-1">
            <div class="flex items-center justify-between">
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Devis</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $kpis['quotes']['total'] }}</p>
                    <p class="text-sm font-medium text-blue-600 mt-1">{{ $kpis['quotes']['total_amount_formatted'] }}</p>
                    <div class="flex items-center mt-2">
                        <span class="text-sm font-medium flex items-center {{ $kpis['quotes']['change'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                            @if($kpis['quotes']['change'] >= 0)
                                <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 9.707a1 1 0 010-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 01-1.414 1.414L11 7.414V15a1 1 0 11-2 0V7.414L6.707 9.707a1 1 0 01-1.414 0z" clip-rule="evenodd"></path>
                                </svg>
                            @else
                                <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M14.707 10.293a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 111.414-1.414L9 12.586V5a1 1 0 012 0v7.586l2.293-2.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                </svg>
                            @endif
                            {{ abs(round($kpis['quotes']['change'], 1)) }}%
                        </span>
                        <span class="text-sm text-gray-500 dark:text-gray-400 ml-2">vs période précédente</span>
                    </div>
                </div>
                <div class="w-12 h-12 gradient-bg-1 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
            </div>
        </div>

        {{-- Chiffre d'affaires --}}
        <div class="metric-card bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700 animate-fade-in animate-fade-in-delay-2">
            <div class="flex items-center justify-between">
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">CA Réalisé</p>
                    {{-- <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $kpis['revenue']['formatted'] }}</p> --}}
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $kpis['revenue']['formatted'] }}</p>
                    <div class="flex items-center mt-2">
                        {{-- <span class="text-sm font-medium flex items-center {{ $kpis['revenue']['change'] >= 0 ? 'text-green-600' : 'text-red-600' }}"> --}}
                        <span class="text-sm font-medium flex items-center {{ $kpis['revenue']['change'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                            @if($kpis['revenue']['change'] >= 0)
                                <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 9.707a1 1 0 010-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 01-1.414 1.414L11 7.414V15a1 1 0 11-2 0V7.414L6.707 9.707a1 1 0 01-1.414 0z" clip-rule="evenodd"></path>
                                </svg>
                            @else
                                <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M14.707 10.293a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 111.414-1.414L9 12.586V5a1 1 0 012 0v7.586l2.293-2.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                </svg>
                            @endif
                            {{ abs(round($kpis['revenue']['change'], 1)) }}%
                        </span>
                    </div>
                </div>
                <div class="w-12 h-12 gradient-bg-2 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                    </svg>
                </div>
            </div>
        </div>

        {{-- Clients actifs --}}
        <div class="metric-card bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700 animate-fade-in animate-fade-in-delay-3">
            <div class="flex items-center justify-between">
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Clients Actifs</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $kpis['active_clients']['count'] }}</p>
                    <div class="flex items-center mt-2">
                        <span class="text-sm font-medium text-blue-600">
                            Taux de conversion: {{ round($kpis['conversion_rate']['rate'], 1) }}%
                        </span>
                    </div>
                </div>
                <div class="w-12 h-12 gradient-bg-3 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                </div>
            </div>
        </div>


        {{-- Devis Provisoires --}}
        <div class="metric-card bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700 animate-fade-in animate-fade-in-delay-4">
            <div class="flex items-center justify-between">
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Devis Provisoires</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $kpis['provisoire_quotes']['count'] }}</p>
                    <p class="text-sm font-medium text-yellow-600 mt-1">{{ $kpis['provisoire_quotes']['formatted'] }}</p>
                </div>
                <div class="w-12 h-12 bg-yellow-500 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>

         {{-- Devis en cours --}}
        <div class="metric-card bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700 animate-fade-in animate-fade-in-delay-4">
            <div class="flex items-center justify-between">
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Devis en Cours</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $kpis['en_cours_quotes']['count'] }}</p>
                    <p class="text-sm font-medium text-blue-600 mt-1">{{ $kpis['en_cours_quotes']['formatted'] }}</p>
                    <div class="flex items-center mt-2">
                        {{-- <span class="text-sm font-medium text-orange-600">
                            {{ $kpis['pending_quotes'] }} En cours
                        </span> --}}
                    </div>
                </div>
                <div class="w-12 h-12 gradient-bg-4 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>

        {{-- Devis Définitifs --}}
        <div class="metric-card bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700 animate-fade-in animate-fade-in-delay-4">
            <div class="flex items-center justify-between">
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Devis Définitifs</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $kpis['definitif_quotes']['count'] }}</p>
                    <p class="text-sm font-medium text-green-600 mt-1">{{ $kpis['definitif_quotes']['formatted'] }}</p>
                </div>
                <div class="w-12 h-12 bg-green-500 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Statistiques types de clients --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        {{-- Répartition par type de client (Donut Chart) --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Types de Clients</h3>
                <div class="text-sm text-gray-500 dark:text-gray-400">
                    {{ collect($charts['client_types_stats'])->sum('clients_count') }} clients
                </div>
            </div>
            
            @php
                $clientTypes = collect($charts['client_types_stats']);
                $colors = ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4', '#84cc16', '#f97316'];
            @endphp
            
            <div class="flex flex-col lg:flex-row items-center space-y-4 lg:space-y-0 lg:space-x-6">
                {{-- Donut Chart --}}
                <div class="relative flex-shrink-0">
                    <svg width="160" height="160" viewBox="0 0 160 160" class="transform -rotate-90">
                        @php
                            $total = $clientTypes->sum('quotes_count');
                            $currentAngle = 0;
                            $radius = 65;
                            $strokeWidth = 20;
                        @endphp
                        
                        @foreach($clientTypes->take(6) as $index => $type)
                            @php
                                $percentage = $total > 0 ? ($type['quotes_count'] / $total) : 0;
                                $angle = $percentage * 360;
                                $largeArcFlag = $angle > 180 ? 1 : 0;
                                
                                $startX = 80 + $radius * cos(deg2rad($currentAngle));
                                $startY = 80 + $radius * sin(deg2rad($currentAngle));
                                $endX = 80 + $radius * cos(deg2rad($currentAngle + $angle));
                                $endY = 80 + $radius * sin(deg2rad($currentAngle + $angle));
                                
                                $currentAngle += $angle;
                                $color = $colors[$index % count($colors)];
                            @endphp
                            
                            @if($percentage > 0)
                                <path d="M 80 80 L {{ $startX }} {{ $startY }} A {{ $radius }} {{ $radius }} 0 {{ $largeArcFlag }} 1 {{ $endX }} {{ $endY }} Z"
                                    fill="{{ $color }}" 
                                    class="hover:opacity-80 transition-opacity cursor-pointer"
                                    data-type="{{ $type['type'] }}"
                                    data-count="{{ $type['quotes_count'] }}"
                                    data-percentage="{{ $type['percentage'] }}">
                                    <title>{{ $type['type'] }}: {{ $type['quotes_count'] }} devis ({{ $type['percentage'] }}%)</title>
                                </path>
                            @endif
                        @endforeach
                        
                        {{-- Centre du donut --}}
                        <circle cx="80" cy="80" r="35" fill="white" class="dark:fill-gray-800"/>
                    </svg>
                    
                    {{-- Texte central --}}
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ $total }}</div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Total devis</div>
                    </div>
                </div>
                
                {{-- Légende --}}
                <div class="flex-1 space-y-2">
                    @foreach($clientTypes->take(6) as $index => $type)
                        <div class="flex items-center justify-between p-2 rounded-lg client-type-item transition-colors">
                            <div class="flex items-center space-x-3">
                                <div class="w-3 h-3 rounded-full" style="background-color: {{ $colors[$index % count($colors)] }}"></div>
                                <div>
                                    <div class="text-sm font-medium text-gray-900 dark:text-white">{{ $type['type'] }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $type['clients_count'] }} client{{ $type['clients_count'] > 1 ? 's' : '' }}
                                    </div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-sm font-semibold text-gray-900 dark:text-white">{{ $type['quotes_count'] }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">{{ $type['percentage'] }}%</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Top types de clients (Barres horizontales) --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Top Types de Clients</h3>
                <div class="text-sm text-gray-500 dark:text-gray-400">Par nombre de devis</div>
            </div>
            
            <div class="space-y-4">
                @foreach($charts['top_client_types'] as $index => $type)
                    @php
                        $barColor = $colors[$index % count($colors)];
                        $isTop = $index < 3;
                    @endphp
                    <div class="relative client-type-item">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center space-x-3">
                                @if($isTop)
                                    <div class="flex items-center justify-center w-6 h-6 rounded-full text-xs font-bold text-white top-client-badge" 
                                        style="background-color: {{ $barColor }}">
                                        {{ $index + 1 }}
                                    </div>
                                @else
                                    <div class="w-6 h-6 flex items-center justify-center">
                                        <div class="w-2 h-2 rounded-full" style="background-color: {{ $barColor }}"></div>
                                    </div>
                                @endif
                                <div>
                                    <div class="text-sm font-medium text-gray-900 dark:text-white">{{ $type['type'] }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $type['conversion_rate'] }}% de conversion
                                    </div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-sm font-bold text-gray-900 dark:text-white">{{ $type['quotes_count'] }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ number_format($type['revenue'], 0, ',', ' ') }} F
                                </div>
                            </div>
                        </div>
                        
                        {{-- Barre de progression --}}
                        <div class="relative">
                            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-3 overflow-hidden">
                                <div class="h-full rounded-full bar-progress transition-all duration-700 ease-out relative"
                                    style="width: {{ $type['percentage'] }}%; background: linear-gradient(90deg, {{ $barColor }}dd, {{ $barColor }});">
                                    @if($type['percentage'] > 15)
                                        <div class="absolute inset-0 flex items-center justify-center">
                                            <span class="text-xs font-medium text-white">{{ $type['quotes_count'] }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            
                            {{-- Indicateur de revenus --}}
                            @if($type['revenue'] > 0)
                                <div class="absolute top-0 right-0 transform translate-y-4 revenue-indicator">
                                    <div class="bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-200 px-2 py-1 rounded text-xs">
                                        💰 {{ number_format($type['revenue'] / 1000000, 1) }}M F
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
                
                @if(count($charts['top_client_types']) === 0)
                    <div class="text-center py-8">
                        <svg class="w-12 h-12 text-gray-400 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Aucune donnée disponible</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Graphiques et charts --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        {{-- Évolution des devis --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Évolution des Devis</h3>
                <div class="text-xs text-gray-500 dark:text-gray-400">
                    {{ collect($charts['quotes_evolution'])->sum('total') }} devis au total
                </div>
            </div>
            
            <div class="chart-container overflow-x-auto">
                @php
                    // Limiter l'affichage selon la période pour la lisibilité
                    $evolutionData = collect($charts['quotes_evolution']);
                    $dataCount = $evolutionData->count();
                    
                    // Adapter l'échantillonnage selon le nombre de jours
                    if ($dataCount > 30) {
                        // Plus de 30 jours : prendre 1 point tous les 3-4 jours
                        $step = ceil($dataCount / 12);
                        $evolutionData = $evolutionData->filter(function($item, $key) use ($step) {
                            return $key % $step === 0;
                        });
                    } elseif ($dataCount > 14) {
                        // 15-30 jours : prendre 1 point tous les 2 jours
                        $evolutionData = $evolutionData->filter(function($item, $key) {
                            return $key % 2 === 0;
                        });
                    }
                    // Sinon afficher tous les points (≤ 14 jours)
                    
                    $maxValue = $evolutionData->max('total');
                @endphp
                
                <div class="flex items-end justify-between h-full space-x-2 min-w-full" 
                    style="min-width: {{ $evolutionData->count() * 50 }}px;">
                    @foreach($evolutionData as $day)
                        @php
                            $percentage = $maxValue > 0 ? ($day['total'] / $maxValue) * 70 : 0;
                        @endphp
                        <div class="flex flex-col items-center" style="min-width: 45px;">
                            <div class="w-full bg-gradient-to-t from-blue-500 to-blue-400 rounded-t-sm transition-all duration-500 flex flex-col justify-end relative group"
                                style="height: {{ $percentage + 25 }}%; min-height: 20px;">
                                @if($day['total'] > 0)
                                    <div class="text-xs text-white text-center pb-1 font-medium">{{ $day['total'] }}</div>
                                @endif
                                
                                {{-- Tooltip au hover --}}
                                <div class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 px-2 py-1 bg-gray-900 text-white text-xs rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap z-10">
                                    <div class="font-medium">{{ $day['date'] }}</div>
                                    <div>Total: {{ $day['total'] }}</div>
                                    @if($day['accepte'] > 0)
                                        <div class="text-green-300">Acceptés: {{ $day['accepte'] }}</div>
                                    @endif
                                    @if($day['definitif'] > 0)
                                        <div class="text-blue-300">Définitifs: {{ $day['definitif'] }}</div>
                                    @endif
                                    @if($day['provisoire'] > 0)
                                        <div class="text-yellow-300">Provisoires: {{ $day['provisoire'] }}</div>
                                    @endif
                                </div>
                            </div>
                            <span class="text-xs text-gray-600 dark:text-gray-400 mt-2 transform -rotate-45 origin-top-left whitespace-nowrap">
                                {{ $day['date'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
                
                {{-- Légende --}}
                <div class="flex items-center justify-center space-x-4 mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                    <div class="flex items-center space-x-1">
                        <div class="w-3 h-3 bg-green-500 rounded"></div>
                        <span class="text-xs text-gray-600 dark:text-gray-400">Acceptés</span>
                    </div>
                    <div class="flex items-center space-x-1">
                        <div class="w-3 h-3 bg-blue-500 rounded"></div>
                        <span class="text-xs text-gray-600 dark:text-gray-400">Définitifs</span>
                    </div>
                    <div class="flex items-center space-x-1">
                        <div class="w-3 h-3 bg-yellow-500 rounded"></div>
                        <span class="text-xs text-gray-600 dark:text-gray-400">Provisoires</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Répartition par statut --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Répartition par Statut</h3>
            
            <div class="space-y-4">
                @php
                    $statusColors = [
                        'provisoire' => '#f59e0b',
                        'en_attente_dxf' => '#ef4444',
                        'en_attente_temps' => '#f97316',
                        'definitif' => '#10b981',
                        'envoye' => '#3b82f6',
                        'accepte' => '#8b5cf6',
                        'refuse' => '#ef4444',
                        'expire' => '#6b7280'
                    ];
                    $totalQuotes = collect($charts['status_distribution'])->sum('count');
                @endphp
                
                @foreach($charts['status_distribution'] as $status)
                    @php
                        $percentage = $totalQuotes > 0 ? ($status['count'] / $totalQuotes) * 100 : 0;
                        $color = $statusColors[$status['status']] ?? '#6b7280';
                    @endphp
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <div class="w-3 h-3 rounded-full" style="background-color: {{ $color }}"></div>
                            <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $status['label'] }}</span>
                        </div>
                        <div class="flex items-center space-x-3">
                            <span class="text-sm text-gray-600 dark:text-gray-400">{{ $status['count'] }}</span>
                            <div class="w-20 bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                <div class="h-2 rounded-full transition-all duration-500" 
                                    style="width: {{ $percentage }}%; background-color: {{ $color }}"></div>
                            </div>
                            <span class="text-sm font-medium text-gray-900 dark:text-white w-8">{{ round($percentage) }}%</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Derniers devis et activités --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        {{-- Devis nécessitant attention --}}
        {{-- <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Devis Nécessitant Attention</h3>
                <a href="{{ route('quotes.index') }}" class="text-sm text-blue-600 hover:text-blue-500 dark:text-blue-400 dark:hover:text-blue-300">
                    Voir tous →
                </a>
            </div>
            
            <div class="space-y-3">
                @if($alertQuotes['expired']->count() > 0)
                    <div class="p-3 bg-red-50 dark:bg-red-900/20 rounded-lg border border-red-200 dark:border-red-800">
                        <h4 class="text-sm font-medium text-red-800 dark:text-red-200 mb-2">Devis expirés ({{ $alertQuotes['expired']->count() }})</h4>
                        @foreach($alertQuotes['expired']->take(3) as $quote)
                            <div class="flex items-center justify-between py-1">
                                <div>
                                    <span class="text-sm font-medium text-red-900 dark:text-red-100">{{ $quote->quote_number }}</span>
                                    <span class="text-xs text-red-700 dark:text-red-300 ml-2">{{ $quote->client->company_name }}</span>
                                </div>
                                <span class="text-xs text-red-600 dark:text-red-400">{{ $quote->valid_until->diffForHumans() }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($alertQuotes['pending_dxf']->count() > 0)
                    <div class="p-3 bg-orange-50 dark:bg-orange-900/20 rounded-lg border border-orange-200 dark:border-orange-800">
                        <h4 class="text-sm font-medium text-orange-800 dark:text-orange-200 mb-2">En attente DXF ({{ $alertQuotes['pending_dxf']->count() }})</h4>
                        @foreach($alertQuotes['pending_dxf']->take(3) as $quote)
                            <div class="flex items-center justify-between py-1">
                                <div>
                                    <span class="text-sm font-medium text-orange-900 dark:text-orange-100">{{ $quote->quote_number }}</span>
                                    <span class="text-xs text-orange-700 dark:text-orange-300 ml-2">{{ $quote->client->company_name }}</span>
                                </div>
                                <span class="text-xs text-orange-600 dark:text-orange-400">{{ $quote->created_at->diffForHumans() }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($alertQuotes['long_processing']->count() > 0)
                    <div class="p-3 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg border border-yellow-200 dark:border-yellow-800">
                        <h4 class="text-sm font-medium text-yellow-800 dark:text-yellow-200 mb-2">Traitement long ({{ $alertQuotes['long_processing']->count() }})</h4>
                        @foreach($alertQuotes['long_processing']->take(3) as $quote)
                            <div class="flex items-center justify-between py-1">
                                <div>
                                    <span class="text-sm font-medium text-yellow-900 dark:text-yellow-100">{{ $quote->quote_number }}</span>
                                    <span class="text-xs text-yellow-700 dark:text-yellow-300 ml-2">{{ $quote->client->company_name }}</span>
                                </div>
                                <span class="text-xs text-yellow-600 dark:text-yellow-400">{{ $quote->updated_at->diffForHumans() }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($alertQuotes['expired']->count() === 0 && $alertQuotes['pending_dxf']->count() === 0 && $alertQuotes['long_processing']->count() === 0)
                    <div class="text-center py-8">
                        <svg class="w-12 h-12 text-green-500 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Aucun devis nécessitant attention</p>
                    </div>
                @endif
            </div>
        </div> --}}
        {{-- Devis nécessitant attention - Design moderne --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between mb-6">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-gradient-to-r from-red-500 to-orange-500 rounded-lg flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Devis Prioritaires</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Devis à forte valeur nécessitant un suivi</p>
                    </div>
                </div>
                <a href="{{ route('quotes.index') }}" class="text-sm text-blue-600 hover:text-blue-500 dark:text-blue-400 dark:hover:text-blue-300 flex items-center space-x-1">
                    <span>Voir tous</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>
            
            @if($alertQuotes['high_value_quotes']->count() > 0)
                <div class="space-y-4">
                    @foreach($alertQuotes['high_value_quotes'] as $index => $quote)
                        @php
                            $priorityColors = [
                                0 => ['bg' => 'bg-red-50 dark:bg-red-900/20', 'border' => 'border-red-200 dark:border-red-800', 'text' => 'text-red-800 dark:text-red-200', 'badge' => 'bg-red-500'],
                                1 => ['bg' => 'bg-orange-50 dark:bg-orange-900/20', 'border' => 'border-orange-200 dark:border-orange-800', 'text' => 'text-orange-800 dark:text-orange-200', 'badge' => 'bg-orange-500'],
                                2 => ['bg' => 'bg-yellow-50 dark:bg-yellow-900/20', 'border' => 'border-yellow-200 dark:border-yellow-800', 'text' => 'text-yellow-800 dark:text-yellow-200', 'badge' => 'bg-yellow-500']
                            ];
                            $colorIndex = min($index, 2);
                            $colors = $priorityColors[$colorIndex];
                        @endphp
                        
                        <div class="group {{ $colors['bg'] }} {{ $colors['border'] }} border rounded-lg p-4 hover:shadow-md transition-all duration-200 hover:scale-[1.02]">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-4">
                                    {{-- Badge de priorité --}}
                                    <div class="flex items-center space-x-2">
                                        @if($index < 3)
                                            <div class="w-8 h-8 {{ $colors['badge'] }} rounded-full flex items-center justify-center text-white font-bold text-sm animate-pulse">
                                                {{ $index + 1 }}
                                            </div>
                                        @else
                                            <div class="w-8 h-8 bg-gray-400 rounded-full flex items-center justify-center text-white font-bold text-sm">
                                                {{ $index + 1 }}
                                            </div>
                                        @endif
                                        
                                        {{-- Indicateur de statut --}}
                                        <div class="flex flex-col">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                                {{ $quote->status === 'provisoire' ? 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-400' : 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-400' }}">
                                                {{ $quote->status === 'provisoire' ? '⏳ Provisoire' : '🔄 En cours' }}
                                            </span>
                                        </div>
                                    </div>
                                    
                                    {{-- Informations du devis --}}
                                    <div class="flex-1">
                                        <div class="flex items-center space-x-3 mb-1">
                                            <h4 class="font-semibold {{ $colors['text'] }}">{{ $quote->quote_number }}</h4>
                                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">
                                                {{ $quote->client->company_name ?? $quote->client->name }}
                                            </span>
                                        </div>
                                        <div class="flex items-center space-x-4 text-xs text-gray-500 dark:text-gray-400">
                                            <span>📅 {{ $quote->created_at->format('d/m/Y') }}</span>
                                            <span>⏱️ {{ $quote->created_at->diffForHumans() }}</span>
                                            @if($quote->valid_until)
                                                <span class="{{ $quote->valid_until < now() ? 'text-red-500' : 'text-green-500' }}">
                                                    🗓️ Expire {{ $quote->valid_until->diffForHumans() }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                
                                {{-- Montant et actions --}}
                                <div class="text-right">
                                    <div class="text-lg font-bold {{ $colors['text'] }} mb-1">
                                        {{ number_format($quote->total_ttc / 1000000, 1) }}M F
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400 mb-2">
                                        {{ number_format($quote->total_ttc, 0, ',', ' ') }} FCFA
                                    </div>
                                    <a href="{{ route('quotes.show', $quote) }}" 
                                    class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-md transition-colors">
                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                        Voir
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                
                {{-- Résumé en bas --}}
                <div class="mt-6 pt-4 border-t border-gray-200 dark:border-gray-700">
                    <div class="grid grid-cols-3 gap-4 text-center">
                        <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-3">
                            <div class="text-lg font-bold text-blue-600 dark:text-blue-400">
                                {{ $alertQuotes['high_value_quotes']->count() }}
                            </div>
                            <div class="text-xs text-gray-600 dark:text-gray-400">Devis prioritaires</div>
                        </div>
                        <div class="bg-green-50 dark:bg-green-900/20 rounded-lg p-3">
                            <div class="text-lg font-bold text-green-600 dark:text-green-400">
                                {{ number_format($alertQuotes['high_value_quotes']->sum('total_ttc') / 1000000, 1) }}M F
                            </div>
                            <div class="text-xs text-gray-600 dark:text-gray-400">Valeur totale</div>
                        </div>
                        <div class="bg-purple-50 dark:bg-purple-900/20 rounded-lg p-3">
                            <div class="text-lg font-bold text-purple-600 dark:text-purple-400">
                                {{ number_format($alertQuotes['high_value_quotes']->avg('total_ttc') / 1000000, 1) }}M F
                            </div>
                            <div class="text-xs text-gray-600 dark:text-gray-400">Valeur moyenne</div>
                        </div>
                    </div>
                </div>
                
            @else
                <div class="text-center py-12">
                    <div class="w-16 h-16 bg-green-100 dark:bg-green-900/20 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h4 class="text-lg font-medium text-gray-900 dark:text-white mb-2">Tout va bien ! 🎉</h4>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Aucun devis prioritaire nécessitant une attention immédiate
                    </p>
                </div>
            @endif
        </div>


        {{-- Activité récente --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Activité Récente</h3>
            
            <div class="space-y-4">
                @forelse($recentActivity as $activity)
                    <div class="flex items-start space-x-3">
                        <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm text-gray-900 dark:text-white">
                                @if($activity->quote)
                                    Action sur le devis <strong>{{ $activity->quote->quote_number }}</strong>
                                    @if($activity->quote->client)
                                        pour <strong>{{ $activity->quote->client->company_name }}</strong>
                                    @endif
                                @else
                                    Activité système
                                @endif
                            </p>
                            <div class="flex items-center mt-1 space-x-2">
                                @if($activity->user)
                                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ $activity->user->name }}</span>
                                    <span class="text-xs text-gray-400 dark:text-gray-500">•</span>
                                @endif
                                <span class="text-xs text-gray-500 dark:text-gray-400">{{ $activity->created_at->diffForHumans() }}</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-8">
                        <svg class="w-12 h-12 text-gray-400 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Aucune activité récente</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>


    

        {{-- Matériaux les plus utilisés --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Matériaux les Plus Utilisés</h3>
                <div class="text-sm text-gray-500 dark:text-gray-400">
                    Top {{ count($charts['materials_usage']) }} matériaux
                </div>
            </div>
            
            @if(count($charts['materials_usage']) > 0)
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    
                    {{-- Graphique en barres --}}
                    {{-- <div class="space-y-4">
                        <h4 class="text-md font-medium text-gray-700 dark:text-gray-300">Nombre d'utilisations</h4>
                        
                        @php
                            $maxUsage = collect($charts['materials_usage'])->max('usage_count');
                            $materialColors = ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4', '#84cc16', '#f97316', '#ec4899', '#6366f1'];
                        @endphp
                        
                        @foreach($charts['materials_usage'] as $index => $material)
                            @php
                                $percentage = $maxUsage > 0 ? ($material->usage_count / $maxUsage) * 100 : 0;
                                $color = $materialColors[$index % count($materialColors)];
                            @endphp
                            
                            <div class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-2">
                                        <div class="w-3 h-3 rounded-full" style="background-color: {{ $color }}"></div>
                                        <div class="flex items-center space-x-2">
                                            <span class="text-sm font-medium text-gray-900 dark:text-white truncate">
                                                {{ $material->material_name }}
                                            </span>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200">
                                                {{ $material->thickness_mm }}mm
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-400">
                                        {{ $material->usage_count }}
                                    </div>
                                </div>
                                
                                <div class="relative">
                                    <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-3 overflow-hidden">
                                        <div class="h-full rounded-full transition-all duration-1000 ease-out bar-progress"
                                            style="width: {{ $percentage }}%; background: linear-gradient(90deg, {{ $color }}dd, {{ $color }}); animation-delay: {{ $index * 0.1 }}s;">
                                            @if($percentage > 25)
                                                <div class="absolute inset-0 flex items-center justify-center">
                                                    <span class="text-xs font-medium text-white">{{ $material->usage_count }}</span>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div> --}}
                    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Matériaux les Plus Utilisés</h3>
                <div class="text-sm text-gray-500 dark:text-gray-400">
                    Top {{ count($charts['materials_usage']) }} matériaux
                </div>
            </div>
            
            @if(count($charts['materials_usage']) > 0)
                {{-- Container scrollable --}}
                <div class="max-h-96 overflow-y-auto space-y-4 pr-2" style="scrollbar-width: thin;">
                    @php
                        $maxUsage = collect($charts['materials_usage'])->max('usage_count');
                        $materialColors = ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4', '#84cc16', '#f97316', '#ec4899', '#6366f1'];
                    @endphp
                    
                    @foreach($charts['materials_usage'] as $index => $material)
                        @php
                            $percentage = $maxUsage > 0 ? ($material->usage_count / $maxUsage) * 100 : 0;
                            $color = $materialColors[$index % count($materialColors)];
                        @endphp
                        
                        <div class="space-y-2 p-3 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-2">
                                    <div class="w-3 h-3 rounded-full" style="background-color: {{ $color }}"></div>
                                    <div class="flex items-center space-x-2">
                                        <span class="text-sm font-medium text-gray-900 dark:text-white truncate">
                                            {{ $material->material_name }}
                                        </span>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200">
                                            {{ $material->thickness_mm }}mm
                                        </span>
                                        {{-- NOUVEAU : Affichage de la taille --}}
                                        @if($material->size_designation)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-400">
                                                {{ $material->size_designation }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                <div class="text-sm font-semibold text-gray-600 dark:text-gray-400">
                                    {{ $material->usage_count }}
                                </div>
                            </div>
                            
                            <div class="relative">
                                <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-3 overflow-hidden">
                                    <div class="h-full rounded-full transition-all duration-1000 ease-out bar-progress"
                                        style="width: {{ $percentage }}%; background: linear-gradient(90deg, {{ $color }}dd, {{ $color }}); animation-delay: {{ $index * 0.1 }}s;">
                                        @if($percentage > 25)
                                            <div class="absolute inset-0 flex items-center justify-center">
                                                <span class="text-xs font-medium text-white">{{ $material->usage_count }}</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            
                            {{-- Détails supplémentaires --}}
                            <div class="flex justify-between text-xs text-gray-500 dark:text-gray-400">
                                <span>Quantité: {{ number_format($material->total_quantity, 0) }}</span>
                                <span>CA: {{ number_format($material->total_revenue / 1000, 0) }}K F</span>
                            </div>
                        </div>
                    @endforeach
                </div>
                
            @else
                <div class="text-center py-12">
                    <svg class="w-16 h-16 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                    </svg>
                    <h4 class="text-lg font-medium text-gray-900 dark:text-white mb-2">Aucun matériau utilisé</h4>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Aucune donnée disponible pour la période sélectionnée
                    </p>
                </div>
            @endif
        </div>
                        
            {{-- Liste détaillée --}}
            <div class="space-y-3">
                <h4 class="text-md font-medium text-gray-700 dark:text-gray-300">Détails par matériau</h4>
                
                <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-4 max-h-80 overflow-y-auto">
                    @foreach($charts['materials_usage'] as $index => $material)
                        @php
                            $color = $materialColors[$index % count($materialColors)];
                            $isTop3 = $index < 3;
                        @endphp
                        
                        <div class="flex items-center justify-between py-3 px-2 hover:bg-white dark:hover:bg-gray-600 rounded-lg transition-colors {{ $index > 0 ? 'border-t border-gray-200 dark:border-gray-600' : '' }}">
                            <div class="flex items-center space-x-3">
                                @if($isTop3)
                                    <div class="flex items-center justify-center w-6 h-6 rounded-full text-xs font-bold text-white" 
                                        style="background-color: {{ $color }}">
                                        {{ $index + 1 }}
                                    </div>
                                @else
                                    <div class="w-6 h-6 flex items-center justify-center">
                                        <div class="w-2 h-2 rounded-full" style="background-color: {{ $color }}"></div>
                                    </div>
                                @endif
                                
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center space-x-2 mb-1">
                                        <div class="text-sm font-medium text-gray-900 dark:text-white truncate">
                                            {{ $material->material_name }}
                                        </div>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-400">
                                            {{ $material->thickness_mm }}mm
                                        </span>
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        Quantité: {{ number_format($material->total_quantity, 0) }} • 
                                        CA: {{ number_format($material->total_revenue / 1000, 0) }}K F
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-right">
                                <div class="text-sm font-bold text-gray-900 dark:text-white">
                                    {{ $material->usage_count }}
                                </div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    utilisations
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                
                {{-- Statistiques rapides --}}
                <div class="grid grid-cols-2 gap-3 mt-4">
                    <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-3 text-center">
                        <div class="text-lg font-bold text-blue-600 dark:text-blue-400">
                            {{ collect($charts['materials_usage'])->sum('usage_count') }}
                        </div>
                        <div class="text-xs text-blue-500 dark:text-blue-300">
                            Total utilisations
                        </div>
                    </div>
                    <div class="bg-green-50 dark:bg-green-900/20 rounded-lg p-3 text-center">
                        <div class="text-lg font-bold text-green-600 dark:text-green-400">
                            {{ number_format(collect($charts['materials_usage'])->sum('total_revenue') / 1000000, 1) }}M F
                        </div>
                        <div class="text-xs text-green-500 dark:text-green-300">
                            CA total matériaux
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="text-center py-12">
            <svg class="w-16 h-16 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
            </svg>
            <h4 class="text-lg font-medium text-gray-900 dark:text-white mb-2">Aucun matériau utilisé</h4>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Aucune donnée disponible pour la période sélectionnée
            </p>
        </div>
    @endif
</div>









 {{-- Tableau des matériaux performants --}}
{{-- Tableau des matériaux performants --}}
<div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Performance des Matériaux</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Détail par épaisseur, taille et chiffre d'affaires</p>
        </div>
        <div class="text-right">
            <div class="text-lg font-bold text-gray-900 dark:text-white">
                {{ number_format(collect($charts['materials_usage'])->sum('total_revenue'), 0, ',', ' ') }} F
            </div>
            <div class="text-xs text-gray-500 dark:text-gray-400">CA total période</div>
        </div>
    </div>
    
    @if(count($charts['materials_usage']) > 0)
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead>
                    <tr class="border-b-2 border-gray-200 dark:border-gray-700">
                        <th class="text-left py-3 px-2 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Rang</th>
                        <th class="text-left py-3 px-2 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Matériau</th>
                        <th class="text-center py-3 px-2 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Épaisseur</th>
                        <th class="text-center py-3 px-2 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Taille</th>
                        <th class="text-center py-3 px-2 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Utilisations</th>
                        <th class="text-center py-3 px-2 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Quantité</th>
                        <th class="text-right py-3 px-2 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">CA Total</th>
                        <th class="text-right py-3 px-2 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">CA Confirmé</th>
                        <th class="text-center py-3 px-2 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Conversion</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($charts['materials_usage'] as $index => $material)
                        @php
                            $conversionRate = $material->total_revenue > 0 ? ($material->confirmed_revenue / $material->total_revenue) * 100 : 0;
                            $isTop3 = $index < 3;
                            $colors = ['text-yellow-600', 'text-gray-500', 'text-orange-500'];
                        @endphp
                        
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                            <td class="py-4 px-2">
                                @if($isTop3)
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-sm {{ $index === 0 ? 'bg-yellow-100 text-yellow-700' : ($index === 1 ? 'bg-gray-100 text-gray-700' : 'bg-orange-100 text-orange-700') }}">
                                            {{ $index + 1 }}
                                        </div>
                                        @if($index === 0)
                                            <span class="ml-2 text-yellow-500">🏆</span>
                                        @endif
                                    </div>
                                @else
                                    <div class="w-8 h-8 rounded-full bg-gray-100 dark:bg-gray-600 flex items-center justify-center font-semibold text-sm text-gray-600 dark:text-gray-300">
                                        {{ $index + 1 }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-4 px-2">
                                <div class="text-sm font-medium text-gray-900 dark:text-white">
                                    {{ $material->material_name }}
                                </div>
                            </td>
                            <td class="py-4 px-2 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-400">
                                    {{ $material->thickness_mm }}mm
                                </span>
                            </td>
                            {{-- NOUVELLE COLONNE : Taille --}}
                            <td class="py-4 px-2 text-center">
                                @if($material->size_designation)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-400">
                                        {{ $material->size_designation }}
                                    </span>
                                @else
                                    <span class="text-xs text-gray-400 dark:text-gray-500">-</span>
                                @endif
                            </td>
                            <td class="py-4 px-2 text-center">
                                <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $material->usage_count }}</span>
                            </td>
                            <td class="py-4 px-2 text-center">
                                <span class="text-sm text-gray-600 dark:text-gray-400">{{ number_format($material->total_quantity, 0) }}</span>
                            </td>
                            <td class="py-4 px-2 text-right">
                                <div class="text-sm font-medium text-gray-900 dark:text-white">
                                    {{ number_format($material->total_revenue, 0, ',', ' ') }} F
                                </div>
                            </td>
                            <td class="py-4 px-2 text-right">
                                <div class="text-sm font-medium text-green-600 dark:text-green-400">
                                    {{ number_format($material->confirmed_revenue, 0, ',', ' ') }} F
                                </div>
                            </td>
                            <td class="py-4 px-2 text-center">
                                <div class="flex items-center justify-center">
                                    <div class="w-16 bg-gray-200 dark:bg-gray-700 rounded-full h-2 mr-2">
                                        <div class="bg-green-500 h-2 rounded-full transition-all duration-700" 
                                             style="width: {{ $conversionRate }}%"></div>
                                    </div>
                                    <span class="text-xs font-medium text-gray-600 dark:text-gray-400">
                                        {{ round($conversionRate) }}%
                                    </span>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        
        {{-- Résumé en bas --}}
        <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-4 text-center">
                    <div class="text-xl font-bold text-blue-600 dark:text-blue-400">
                        {{ collect($charts['materials_usage'])->sum('usage_count') }}
                    </div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Total utilisations</div>
                </div>
                <div class="bg-green-50 dark:bg-green-900/20 rounded-lg p-4 text-center">
                    <div class="text-xl font-bold text-green-600 dark:text-green-400">
                        {{ number_format(collect($charts['materials_usage'])->sum('total_quantity'), 0) }}
                    </div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Quantité totale</div>
                </div>
                <div class="bg-purple-50 dark:bg-purple-900/20 rounded-lg p-4 text-center">
                    <div class="text-xl font-bold text-purple-600 dark:text-purple-400">
                        {{ number_format(collect($charts['materials_usage'])->sum('total_revenue') / 1000000, 1) }}M F
                    </div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">CA total</div>
                </div>
                <div class="bg-orange-50 dark:bg-orange-900/20 rounded-lg p-4 text-center">
                    @php
                        $globalConversion = collect($charts['materials_usage'])->sum('total_revenue') > 0 
                            ? (collect($charts['materials_usage'])->sum('confirmed_revenue') / collect($charts['materials_usage'])->sum('total_revenue')) * 100 
                            : 0;
                    @endphp
                    <div class="text-xl font-bold text-orange-600 dark:text-orange-400">
                        {{ round($globalConversion) }}%
                    </div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Conversion globale</div>
                </div>
            </div>
        </div>
        
    @else
        <div class="text-center py-12">
            <svg class="w-16 h-16 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
            </svg>
            <h4 class="text-lg font-medium text-gray-900 dark:text-white mb-2">Aucune donnée matériaux</h4>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Aucun matériau utilisé pour la période sélectionnée
            </p>
        </div>
    @endif
</div>








    {{-- Statistiques utilisateurs --}}
    @if(count($userStats) > 0)
    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Performance par Utilisateur</h3>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead>
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Utilisateur</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Devis créés</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">CA généré</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($userStats as $stat)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">{{ $stat->name }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">{{ $stat->quote_count }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                            {{ number_format($stat->revenue, 0, ',', ' ') }} FCFA
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

   
    {{-- Top 10 Clients --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Top 10 Clients</h3>
            <div class="text-sm text-gray-500 dark:text-gray-400">Par montant total de devis</div>
        </div>
        
        @if(count($charts['top_clients']) > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="text-left py-3 px-2 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Rang</th>
                            <th class="text-left py-3 px-2 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Client</th>
                            <th class="text-left py-3 px-2 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Type</th>
                            <th class="text-center py-3 px-2 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Devis</th>
                            <th class="text-center py-3 px-2 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Prov.</th>
                            <th class="text-center py-3 px-2 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Déf.</th>
                            <th class="text-center py-3 px-2 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Acc.</th>
                            <th class="text-right py-3 px-2 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Montant Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach($charts['top_clients'] as $index => $client)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                <td class="py-4 px-2">
                                    @if($index < 3)
                                        <div class="flex items-center justify-center w-8 h-8 rounded-full text-white font-bold text-sm
                                                    {{ $index === 0 ? 'bg-yellow-500' : ($index === 1 ? 'bg-gray-400' : 'bg-orange-400') }}">
                                            {{ $index + 1 }}
                                        </div>
                                    @else
                                        <div class="flex items-center justify-center w-8 h-8 rounded-full bg-gray-100 dark:bg-gray-600 text-gray-600 dark:text-gray-300 font-semibold text-sm">
                                            {{ $index + 1 }}
                                        </div>
                                    @endif
                                </td>
                                <td class="py-4 px-2">
                                    <a href="/clients/{{ $client['client_id'] }}" 
                                    class="text-sm font-medium text-gray-900 dark:text-white hover:text-blue-600 dark:hover:text-blue-400 transition-colors">
                                        {{ strtoupper($client['display_name']) }}
                                    </a>
                                </td>
                                <td class="py-4 px-2">
                                    @if($client['client_type'] === 'particulier')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800 dark:bg-purple-900/20 dark:text-purple-400">
                                            Particulier
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-400">
                                            Entreprise
                                        </span>
                                    @endif
                                </td>
                                <td class="py-4 px-2 text-center">
                                    <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $client['total_quotes'] }}</span>
                                </td>
                                <td class="py-4 px-2 text-center">
                                    <span class="text-sm text-yellow-600 dark:text-yellow-400">{{ $client['provisoire_count'] }}</span>
                                </td>
                                <td class="py-4 px-2 text-center">
                                    <span class="text-sm text-blue-600 dark:text-blue-400">{{ $client['definitif_count'] }}</span>
                                </td>
                                <td class="py-4 px-2 text-center">
                                    <span class="text-sm text-green-600 dark:text-green-400">{{ $client['accepte_count'] }}</span>
                                </td>
                                <td class="py-4 px-2 text-right">
                                    <div class="text-sm font-medium text-gray-900 dark:text-white">{{ $client['total_amount_formatted'] }}</div>
                                    @if($client['revenue_amount'] > 0)
                                        <div class="text-xs text-green-600 dark:text-green-400">{{ $client['revenue_amount_formatted'] }} réalisé</div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-8">
                <svg class="w-12 h-12 text-gray-400 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
                <p class="text-sm text-gray-500 dark:text-gray-400">Aucune donnée disponible</p>
            </div>
        @endif
    </div>


</div>





@push('scripts')
<script>
function dashboardAnalytics() {
    return {
        // Initialisation
        init() {
            console.log('Dashboard initialisé avec les données réelles');
            this.initClientTypeAnimations();
            this.initInteractiveElements();
        },
        
        // Initialiser les animations des graphiques clients
        initClientTypeAnimations() {
            // Animer les barres de progression
            setTimeout(() => {
                const progressBars = document.querySelectorAll('.bar-progress');
                progressBars.forEach((bar, index) => {
                    setTimeout(() => {
                        bar.style.animation = 'fillBar 1.2s ease-out forwards';
                    }, index * 200);
                });
            }, 500);
            
            // Animer les indicateurs de revenus
            setTimeout(() => {
                const revenueIndicators = document.querySelectorAll('.revenue-indicator');
                revenueIndicators.forEach((indicator, index) => {
                    setTimeout(() => {
                        indicator.style.animationDelay = `${index * 0.1}s`;
                        indicator.classList.add('animate');
                    }, 800 + index * 100);
                });
            }, 1000);
        },
        
        // Initialiser les éléments interactifs
        initInteractiveElements() {
            // Tooltip pour le graphique donut
            this.initDonutTooltips();
            
            // Effet de survol pour les barres
            this.initBarHoverEffects();
        },
        
        // Tooltips pour le graphique donut
        initDonutTooltips() {
            const donutSegments = document.querySelectorAll('[data-type]');
            const tooltip = this.createTooltip();
            
            donutSegments.forEach(segment => {
                segment.addEventListener('mouseenter', (e) => {
                    const type = e.target.dataset.type;
                    const count = e.target.dataset.count;
                    const percentage = e.target.dataset.percentage;
                    
                    tooltip.innerHTML = `
                        <div class="font-semibold">${type}</div>
                        <div>${count} devis (${percentage}%)</div>
                    `;
                    tooltip.classList.add('show');
                });
                
                segment.addEventListener('mousemove', (e) => {
                    tooltip.style.left = e.pageX + 10 + 'px';
                    tooltip.style.top = e.pageY - 10 + 'px';
                });
                
                segment.addEventListener('mouseleave', () => {
                    tooltip.classList.remove('show');
                });
            });
        },
        
        // Créer un tooltip personnalisé
        createTooltip() {
            const tooltip = document.createElement('div');
            tooltip.className = 'custom-tooltip';
            document.body.appendChild(tooltip);
            return tooltip;
        },
        
        // Effets de survol pour les barres
        initBarHoverEffects() {
            const clientTypeItems = document.querySelectorAll('.client-type-item');
            
            clientTypeItems.forEach(item => {
                item.addEventListener('mouseenter', () => {
                    item.style.transform = 'translateX(4px)';
                    item.style.backgroundColor = 'rgba(59, 130, 246, 0.05)';
                });
                
                item.addEventListener('mouseleave', () => {
                    item.style.transform = 'translateX(0)';
                    item.style.backgroundColor = 'transparent';
                });
            });
        },
        
        // Méthodes utilitaires (gardées pour compatibilité future)
        formatCurrency(amount) {
            return new Intl.NumberFormat('fr-FR', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            }).format(amount || 0) + ' FCFA';
        },
        
        formatDuration(seconds) {
            const hours = Math.floor(seconds / 3600);
            const minutes = Math.floor((seconds % 3600) / 60);
            
            if (hours > 0) {
                return `${hours}h ${minutes}m`;
            }
            return `${minutes}m`;
        },
        
        // Nouvelle méthode : Formatter les grands nombres
        formatLargeNumber(number) {
            if (number >= 1000000) {
                return (number / 1000000).toFixed(1) + 'M';
            } else if (number >= 1000) {
                return (number / 1000).toFixed(1) + 'K';
            }
            return number.toString();
        },
        
        // Méthode pour animer un compteur
        animateCounter(element, target, duration = 2000) {
            const start = 0;
            const startTime = performance.now();
            
            const updateCounter = (currentTime) => {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                
                const easeOutQuart = 1 - Math.pow(1 - progress, 4);
                const current = Math.floor(start + (target - start) * easeOutQuart);
                
                element.textContent = this.formatLargeNumber(current);
                
                if (progress < 1) {
                    requestAnimationFrame(updateCounter);
                }
            };
            
            requestAnimationFrame(updateCounter);
        }
    }
}

// Initialisation des animations au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    // Animer les compteurs des métriques principales
    setTimeout(() => {
        const counters = document.querySelectorAll('[data-counter]');
        counters.forEach(counter => {
            const target = parseInt(counter.dataset.counter);
            if (!isNaN(target)) {
                dashboardAnalytics().animateCounter(counter, target);
            }
        });
    }, 300);
    
    // Effet de fade-in en cascade pour les éléments
    const fadeElements = document.querySelectorAll('.animate-fade-in');
    fadeElements.forEach((element, index) => {
        setTimeout(() => {
            element.style.opacity = '1';
        }, index * 100);
    });
});
</script>
@endpush
@endsection