{{-- resources/views/reports/clients.blade.php --}}
@extends('layouts.app')

@section('title', 'Rapports Clients')
@section('meta_description', 'Analyses et statistiques des clients - DYM Manufacture')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Rapports', 'url' => route('reports.index')],
        ['label' => 'Clients', 'url' => '#']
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
        min-height: 300px;
        position: relative;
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
    
    .client-card {
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }
    
    .client-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
    }
    
    .client-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: linear-gradient(90deg, #3b82f6, #8b5cf6);
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    
    .client-card:hover::before {
        opacity: 1;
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
    
    .retention-bar {
        background: linear-gradient(90deg, #ef4444, #f59e0b, #10b981);
        border-radius: 8px;
        height: 8px;
        position: relative;
        overflow: hidden;
    }
    
    .retention-indicator {
        background: white;
        border-radius: 50%;
        width: 16px;
        height: 16px;
        position: absolute;
        top: -4px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        transition: left 0.3s ease;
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
    
    .geographic-pin {
        width: 12px;
        height: 12px;
        background: #3b82f6;
        border-radius: 50%;
        position: absolute;
        transform: translate(-50%, -50%);
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.7); }
        70% { box-shadow: 0 0 0 10px rgba(59, 130, 246, 0); }
        100% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0); }
    }
    
    .value-badge {
        transition: all 0.2s ease;
    }
    
    .value-badge:hover {
        transform: scale(1.1);
    }
</style>
@endpush

@section('content')
<div class="space-y-8" x-data="reportsClients()" x-init="init()">
    
    {{-- Header avec contrôles --}}
    <div class="report-container p-8 animate-slide-in">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Rapports Clients</h1>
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
                
                {{-- Type de client --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Type de client</label>
                    <select name="client_type" class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Tous les types</option>
                        <option value="particulier" {{ ($filters['client_type'] ?? '') == 'particulier' ? 'selected' : '' }}>Particulier</option>
                        <option value="entreprise" {{ ($filters['client_type'] ?? '') == 'entreprise' ? 'selected' : '' }}>Entreprise</option>
                        <option value="administration" {{ ($filters['client_type'] ?? '') == 'administration' ? 'selected' : '' }}>Administration</option>
                    </select>
                </div>
                
                {{-- Ville --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Ville</label>
                    <input type="text" 
                           name="city" 
                           value="{{ $filters['city'] ?? '' }}"
                           placeholder="Filtrer par ville"
                           class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                {{-- Minimum de devis --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Minimum devis</label>
                    <input type="number" 
                           name="min_quotes" 
                           value="{{ $filters['min_quotes'] ?? '' }}"
                           placeholder="Nombre minimum"
                           min="1"
                           class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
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
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6 fade-in-delayed">
        <div class="metric-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ number_format($reportData['summary']['total_clients']) }}</p>
                    <p class="text-sm opacity-90 mt-1">Total clients</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="metric-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ number_format($reportData['summary']['active_clients']) }}</p>
                    <p class="text-sm opacity-90 mt-1">Clients actifs</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="metric-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ number_format($reportData['summary']['new_clients']) }}</p>
                    <p class="text-sm opacity-90 mt-1">Nouveaux clients</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="metric-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ number_format($reportData['summary']['retention_rate'], 1) }}%</p>
                    <p class="text-sm opacity-90 mt-1">Taux rétention</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="metric-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ number_format($reportData['summary']['average_quotes_per_client'], 1) }}</p>
                    <p class="text-sm opacity-90 mt-1">Devis/client</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 00-2 2h2a2 2 0 002-2V9a2 2 0 00-2-2V5a2 2 0 00-2-2h-2a2 2 0 00-2 2v6"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Graphiques et analyses --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 fade-in-delayed" style="animation-delay: 0.2s">
        {{-- Top clients --}}
        <div class="report-container p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Top 10 Clients</h3>
            <div class="space-y-4">
                @foreach(array_slice($reportData['top_clients'], 0, 10) as $index => $client)
                    <div class="client-card bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg p-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-4">
                                {{-- Position --}}
                                <div class="flex-shrink-0 w-8 h-8 bg-gradient-to-r from-blue-500 to-purple-600 text-white rounded-full flex items-center justify-center text-sm font-bold">
                                    {{ $index + 1 }}
                                </div>
                                
                                {{-- Info client --}}
                                <div>
                                    <h4 class="font-semibold text-gray-900 dark:text-white">{{ $client['company_name'] }}</h4>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ $client['client_code'] }}</p>
                                </div>
                            </div>
                            
                            {{-- Métriques --}}
                            <div class="text-right">
                                <div class="text-lg font-bold text-gray-900 dark:text-white" x-text="formatPrice({{ $client['total_value'] }})"></div>
                                <div class="text-sm text-gray-600 dark:text-gray-400">{{ number_format($client['quotes_count']) }} devis</div>
                            </div>
                        </div>
                        
                        {{-- Barre de progression --}}
                        <div class="mt-3">
                            <div class="flex justify-between text-xs text-gray-500 dark:text-gray-400 mb-1">
                                <span>CA accepté</span>
                                <span x-text="formatPrice({{ $client['accepted_value'] }})"></span>
                            </div>
                            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                <div class="bg-gradient-to-r from-green-400 to-blue-500 h-2 rounded-full" 
                                     style="width: {{ $client['total_value'] > 0 ? min(($client['accepted_value'] / $client['total_value']) * 100, 100) : 0 }}%"></div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        
        {{-- Répartition géographique --}}
        <div class="report-container p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Répartition Géographique</h3>
            <div class="chart-container p-4 relative">
                {{-- Carte simplifiée Côte d'Ivoire --}}
                <div class="relative w-full h-64 bg-gradient-to-br from-blue-100 to-green-100 dark:from-blue-900/20 dark:to-green-900/20 rounded-lg overflow-hidden">
                    {{-- Silhouette simplifiée de la Côte d'Ivoire --}}
                    <svg class="absolute inset-0 w-full h-full opacity-20" viewBox="0 0 100 120" fill="currentColor">
                        <path d="M20,20 L80,25 L85,40 L80,60 L85,80 L75,100 L60,110 L40,105 L25,90 L15,70 L20,50 Z" 
                              class="text-blue-600 dark:text-blue-400"/>
                    </svg>
                    
                    {{-- Points pour les principales villes --}}
                    <div class="geographic-pin" style="left: 45%; top: 35%;"></div> <!-- Abidjan -->
                    <div class="geographic-pin" style="left: 35%; top: 45%;"></div> <!-- Yamoussoukro -->
                    <div class="geographic-pin" style="left: 55%; top: 25%;"></div> <!-- Bouaké -->
                </div>
                
                {{-- Légende --}}
                <div class="mt-4 grid grid-cols-2 gap-4">
                    @if(isset($reportData['geographic_distribution']) && count($reportData['geographic_distribution']) > 0)
                        @foreach(array_slice($reportData['geographic_distribution'], 0, 6) as $location)
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-600 dark:text-gray-400">{{ $location['city'] ?? 'N/A' }}</span>
                                <span class="font-semibold text-gray-900 dark:text-white">{{ $location['count'] ?? 0 }}</span>
                            </div>
                        @endforeach
                    @else
                        <div class="col-span-2 text-center text-gray-500 dark:text-gray-400 py-8">
                            <svg class="w-12 h-12 mx-auto mb-4 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            <p>Données géographiques non disponibles</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Analyse de la valeur client --}}
    <div class="report-container p-8 fade-in-delayed" style="animation-delay: 0.4s">
        <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-6">Analyse de la Valeur Client</h3>
        
        {{-- Matrice valeur/fréquence --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            {{-- Clients VIP --}}
            <div class="bg-gradient-to-br from-yellow-50 to-yellow-100 dark:from-yellow-900/20 dark:to-yellow-800/20 border border-yellow-200 dark:border-yellow-700 rounded-xl p-6">
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-10 h-10 bg-yellow-500 rounded-full flex items-center justify-center">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path>
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-lg font-bold text-yellow-900 dark:text-yellow-200">Clients VIP</h4>
                        <p class="text-sm text-yellow-700 dark:text-yellow-400">Haute valeur, haute fréquence</p>
                    </div>
                </div>
                
                <div class="space-y-3">
                    @if(isset($reportData['client_value_analysis']['vip']) && count($reportData['client_value_analysis']['vip']) > 0)
                        @foreach(array_slice($reportData['client_value_analysis']['vip'], 0, 5) as $client)
                            <div class="flex items-center justify-between bg-white dark:bg-gray-800 p-3 rounded-lg">
                                <span class="font-medium text-gray-900 dark:text-white">{{ $client['name'] ?? 'Client' }}</span>
                                <span class="value-badge px-3 py-1 bg-yellow-500 text-white text-sm rounded-full font-medium">
                                    <span x-text="formatPrice({{ $client['value'] ?? 0 }})"></span>
                                </span>
                            </div>
                        @endforeach
                    @else
                        <p class="text-yellow-700 dark:text-yellow-400 text-center py-4">Aucun client VIP identifié</p>
                    @endif
                </div>
            </div>
            
            {{-- Clients fidèles --}}
            <div class="bg-gradient-to-br from-blue-50 to-blue-100 dark:from-blue-900/20 dark:to-blue-800/20 border border-blue-200 dark:border-blue-700 rounded-xl p-6">
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-lg font-bold text-blue-900 dark:text-blue-200">Clients Fidèles</h4>
                        <p class="text-sm text-blue-700 dark:text-blue-400">Valeur moyenne, haute fréquence</p>
                    </div>
                </div>
                
                <div class="space-y-3">
                    @if(isset($reportData['client_value_analysis']['loyal']) && count($reportData['client_value_analysis']['loyal']) > 0)
                        @foreach(array_slice($reportData['client_value_analysis']['loyal'], 0, 5) as $client)
                            <div class="flex items-center justify-between bg-white dark:bg-gray-800 p-3 rounded-lg">
                                <span class="font-medium text-gray-900 dark:text-white">{{ $client['name'] ?? 'Client' }}</span>
                                <div class="text-right">
                                    <div class="text-sm font-semibold text-blue-700 dark:text-blue-300">{{ $client['frequency'] ?? 0 }} devis</div>
                                    <div class="text-xs text-blue-600 dark:text-blue-400" x-text="formatPrice({{ $client['value'] ?? 0 }})"></div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <p class="text-blue-700 dark:text-blue-400 text-center py-4">Aucun client fidèle identifié</p>
                    @endif
                </div>
            </div>
            
            {{-- Clients à potentiel --}}
            <div class="bg-gradient-to-br from-green-50 to-green-100 dark:from-green-900/20 dark:to-green-800/20 border border-green-200 dark:border-green-700 rounded-xl p-6">
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-10 h-10 bg-green-500 rounded-full flex items-center justify-center">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-lg font-bold text-green-900 dark:text-green-200">Clients à Potentiel</h4>
                        <p class="text-sm text-green-700 dark:text-green-400">Haute valeur, faible fréquence</p>
                    </div>
                </div>
                
                <div class="space-y-3">
                    @if(isset($reportData['client_value_analysis']['potential']) && count($reportData['client_value_analysis']['potential']) > 0)
                        @foreach(array_slice($reportData['client_value_analysis']['potential'], 0, 5) as $client)
                            <div class="flex items-center justify-between bg-white dark:bg-gray-800 p-3 rounded-lg">
                                <span class="font-medium text-gray-900 dark:text-white">{{ $client['name'] ?? 'Client' }}</span>
                                <div class="text-right">
                                    <div class="text-sm font-semibold text-green-700 dark:text-green-300" x-text="formatPrice({{ $client['value'] ?? 0 }})"></div>
                                    <div class="text-xs text-green-600 dark:text-green-400">{{ $client['last_contact'] ?? 'N/A' }}</div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <p class="text-green-700 dark:text-green-400 text-center py-4">Aucun client à potentiel identifié</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Rétention et nouveaux clients --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 fade-in-delayed" style="animation-delay: 0.6s">
        {{-- Indicateur de rétention --}}
        <div class="report-container p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Indicateur de Rétention</h3>
            <div class="text-center mb-6">
                <div class="text-4xl font-bold text-gray-900 dark:text-white mb-2">
                    {{ number_format($reportData['summary']['retention_rate'], 1) }}%
                </div>
                <p class="text-gray-600 dark:text-gray-400">Taux de rétention global</p>
            </div>
            
            {{-- Barre de rétention --}}
            <div class="relative mb-6">
                <div class="retention-bar"></div>
                <div class="retention-indicator" style="left: {{ $reportData['summary']['retention_rate'] }}%;"></div>
            </div>
            
            {{-- Échelle --}}
            <div class="flex justify-between text-xs text-gray-500 dark:text-gray-400">
                <span>0%</span>
                <span>25%</span>
                <span>50%</span>
                <span>75%</span>
                <span>100%</span>
            </div>
            
            {{-- Détails de rétention --}}
            <div class="mt-6 space-y-3">
                @if(isset($reportData['client_retention']) && count($reportData['client_retention']) > 0)
                    @foreach($reportData['client_retention'] as $retention)
                        <div class="flex items-center justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                            <span class="text-gray-600 dark:text-gray-400">{{ $retention['period'] ?? 'Période' }}</span>
                            <span class="font-semibold text-gray-900 dark:text-white">{{ number_format($retention['rate'] ?? 0, 1) }}%</span>
                        </div>
                    @endforeach
                @else
                    <p class="text-gray-500 dark:text-gray-400 text-center py-4">Données de rétention non disponibles</p>
                @endif
            </div>
        </div>
        
        {{-- Nouveaux clients --}}
        <div class="report-container p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Nouveaux Clients</h3>
            <div class="space-y-4">
                @if(isset($reportData['new_clients']) && count($reportData['new_clients']) > 0)
                    @foreach($reportData['new_clients'] as $newClient)
                        <div class="client-card bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg p-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="font-semibold text-gray-900 dark:text-white">{{ $newClient['company_name'] ?? 'Nouveau Client' }}</h4>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ $newClient['client_code'] ?? 'N/A' }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        Rejoint le {{ isset($newClient['created_at']) ? \Carbon\Carbon::parse($newClient['created_at'])->format('d/m/Y') : 'N/A' }}
                                    </p>
                                </div>
                                <div class="text-right">
                                    <div class="text-lg font-bold text-gray-900 dark:text-white">{{ $newClient['quotes_count'] ?? 0 }}</div>
                                    <div class="text-sm text-gray-600 dark:text-gray-400">devis</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="text-center py-8">
                        <svg class="w-12 h-12 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                        </svg>
                        <p class="text-gray-500 dark:text-gray-400">Aucun nouveau client dans cette période</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
    
</div>

{{-- Script Alpine.js --}}
<script>
function reportsClients() {
    return {
        showFilters: false,
        
        init() {
            // Initialisation si nécessaire
        },
        
        formatPrice(price) {
            return new Intl.NumberFormat('fr-FR').format(price) + ' FCFA';
        },
        
        resetFilters() {
            // Réinitialise tous les champs de filtre
            const form = document.querySelector('form');
            if (form) {
                form.reset();
            }
        },
        
        exportReport() {
            if (confirm('Voulez-vous exporter ce rapport clients ?')) {
                fetch('/reports/export', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        report_type: 'clients',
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