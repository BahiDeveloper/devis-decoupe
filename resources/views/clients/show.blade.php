{{-- 
    Vue: Détail du Client DYM Manufacture
    Fichier: resources/views/clients/show.blade.php
    
    Fonctionnalités:
    - Fiche client complète avec statistiques
    - Historique des devis avec filtres
    - Analyse financière et préférences
    - Actions rapides et gestion
    - Dashboard client personnalisé
--}}

@extends('layouts.app')

@section('title', "Client: " . ($client->company_name ?? $client->name))
@section('meta_description', "Fiche complète du client " . ($client->company_name ?? $client->name) . " avec historique des devis et statistiques")

@push('head-scripts')
<style>
    .glass-morphism {
        backdrop-filter: blur(16px) saturate(180%);
        background-color: rgba(255, 255, 255, 0.75);
        border: 1px solid rgba(209, 213, 219, 0.3);
    }
    
    .dark .glass-morphism {
        background-color: rgba(17, 24, 39, 0.75);
        border: 1px solid rgba(75, 85, 99, 0.3);
    }
    
    .gradient-bg {
        background: linear-gradient(135deg, rgb(59, 130, 246) 0%, rgb(34, 197, 94) 100%);
    }
    
    .client-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
    
    .stat-card {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        transform: translateY(0);
    }
    
    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    }
    
    .quote-item {
        transition: all 0.3s ease;
        border-left: 4px solid transparent;
    }
    
    .quote-item:hover {
        border-left-color: #3b82f6;
        background-color: rgba(59, 130, 246, 0.05);
        transform: translateX(4px);
    }
    
    .chart-container {
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
    }
    
    .dark .chart-container {
        background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
    }
    
    .status-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.375rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    
    .progress-ring {
        transform: rotate(-90deg);
        transform-origin: 50% 50%;
    }
</style>
@endpush

@section('content')
<div class="max-w-7xl mx-auto" x-data="clientDetailManager()" x-init="init()">
    
    {{-- Header Client avec Avatar et Infos Principales --}}
    <div class="glass-morphism rounded-xl mb-6 overflow-hidden">
        <div class="client-header p-8">
            <div class="flex items-start justify-between text-white">
                <div class="flex items-start space-x-6">
                    {{-- Avatar Client --}}
                    <div class="flex-shrink-0">
                        <div class="w-24 h-24 rounded-full bg-white/20 backdrop-blur-sm flex items-center justify-center border-4 border-white/30">
                            <span class="text-3xl font-bold text-white">
                                {{ substr($client->company_name ?? $client->name, 0, 2) }}
                            </span>
                        </div>
                    </div>
                    
                    {{-- Informations principales --}}
                    <div class="flex-1">
                        <div class="flex items-center space-x-4 mb-2">
                            <h1 class="text-3xl font-bold">{{ $client->company_name ?? $client->name }}</h1>
                            
                            {{-- Badge statut --}}
                            <span class="status-badge {{ $client->active ? 'bg-green-500/20 text-green-100 border border-green-400/30' : 'bg-red-500/20 text-red-100 border border-red-400/30' }}">
                                <svg class="w-3 h-3 mr-1.5" fill="currentColor" viewBox="0 0 20 20">
                                    @if($client->active)
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                    @else
                                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                                    @endif
                                </svg>
                                {{ $client->active ? 'Actif' : 'Inactif' }}
                            </span>
                            
                            {{-- Badge type --}}
                            <span class="status-badge bg-blue-500/20 text-blue-100 border border-blue-400/30">
                                {{ $client->client_type_label }}
                            </span>
                        </div>
                        
                        <p class="text-xl text-blue-100 mb-4">{{ $client->contact_name ?? '' }}</p>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
                            @if($client->email)
                                <div class="flex items-center text-blue-100">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 4.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                    </svg>
                                    {{ $client->email }}
                                </div>
                            @endif
                            
                            @if($client->phone)
                                <div class="flex items-center text-blue-100">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                                    </svg>
                                    {{ $client->phone }}
                                </div>
                            @endif
                            
                            @if($client->city)
                                <div class="flex items-center text-blue-100">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    </svg>
                                    {{ $client->city }}
                                </div>
                            @endif
                            
                            <div class="flex items-center text-blue-100">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3a1 1 0 011-1h6a1 1 0 011 1v4h3a2 2 0 012 2v1a2 2 0 01-2 2H6a2 2 0 01-2-2V9a2 2 0 012-2h2z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8l4 4 4-4"></path>
                                </svg>
                                {{ $client->client_code }}
                            </div>
                        </div>
                    </div>
                </div>
                
                {{-- Actions principales --}}
                <div class="flex-shrink-0 flex items-start space-x-3">
                    <a href="{{ route('quotes.create', ['client_id' => $client->id]) }}" 
                       class="inline-flex items-center px-6 py-3 bg-white/20 hover:bg-white/30 text-white font-medium rounded-lg backdrop-blur-sm border border-white/30 transition-all duration-200 hover:scale-105">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                        </svg>
                        Nouveau Devis
                    </a>
                    
                    <div x-data="{ open: false }" class="relative">
                        <button @click="open = !open" 
                                class="p-3 bg-white/20 hover:bg-white/30 text-white rounded-lg backdrop-blur-sm border border-white/30 transition-all duration-200">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"></path>
                            </svg>
                        </button>

                        <div x-show="open" 
                             x-transition
                             @click.away="open = false"
                             class="absolute right-0 mt-2 w-56 bg-white dark:bg-gray-800 rounded-lg shadow-xl border border-gray-200 dark:border-gray-700 z-20">
                            <div class="py-1">
                                <a href="{{ route('clients.edit', $client) }}" 
                                   class="block px-4 py-3 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                                    <svg class="w-4 h-4 inline mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                    </svg>
                                    Modifier les informations
                                </a>
                                
                                <button @click="toggleClientStatus()" 
                                        class="block w-full text-left px-4 py-3 text-sm {{ $client->active ? 'text-orange-600 hover:bg-orange-50' : 'text-green-600 hover:bg-green-50' }} dark:hover:bg-gray-700 transition-colors">
                                    <svg class="w-4 h-4 inline mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $client->active ? 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728L5.636 5.636m12.728 12.728L18 19' : 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z' }}"></path>
                                    </svg>
                                    {{ $client->active ? 'Désactiver' : 'Activer' }} le client
                                </button>
                                
                                {{-- <a href="{{ route('clients.quotes', $client) }}" 
                                   class="block px-4 py-3 text-sm text-blue-600 dark:text-blue-400 hover:bg-blue-50 dark:hover:bg-gray-700 transition-colors">
                                    <svg class="w-4 h-4 inline mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                    Voir tous les devis
                                </a> --}}
                                
                                <hr class="my-1 border-gray-200 dark:border-gray-700">
                                
                                <button @click="generateReport()" 
                                        class="block w-full text-left px-4 py-3 text-sm text-purple-600 dark:text-purple-400 hover:bg-purple-50 dark:hover:bg-gray-700 transition-colors">
                                    <svg class="w-4 h-4 inline mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                    Générer rapport PDF
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Statistiques et Métriques --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
        {{-- Total Devis --}}
        <div class="stat-card glass-morphism rounded-xl p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Devis</p>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white font-mono">{{ $stats['total_quotes'] }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                        {{ $stats['accepted_quotes'] }} acceptés
                    </p>
                </div>
                <div class="p-3 bg-blue-100 dark:bg-blue-900/30 rounded-full">
                    <svg class="w-8 h-8 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
            </div>
            
            {{-- Barre de progression des devis acceptés --}}
            <div class="mt-4">
                <div class="flex justify-between text-xs text-gray-500 dark:text-gray-400 mb-1">
                    <span>Taux d'acceptation</span>
                    <span>{{ $stats['total_quotes'] > 0 ? round(($stats['accepted_quotes'] / $stats['total_quotes']) * 100) : 0 }}%</span>
                </div>
                <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                    <div class="bg-blue-600 h-2 rounded-full transition-all duration-500" 
                         style="width: {{ $stats['total_quotes'] > 0 ? round(($stats['accepted_quotes'] / $stats['total_quotes']) * 100) : 0 }}%"></div>
                </div>
            </div>
        </div>

        {{-- Chiffre d'Affaires --}}
        <div class="stat-card glass-morphism rounded-xl p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">CA Total</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white font-mono">
                        {{ number_format($stats['total_amount'], 0, ',', ' ') }}
                    </p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">FCFA</p>
                </div>
                <div class="p-3 bg-green-100 dark:bg-green-900/30 rounded-full">
                    <svg class="w-8 h-8 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                    </svg>
                </div>
            </div>
            
            <div class="mt-4">
                <div class="flex justify-between text-xs text-gray-500 dark:text-gray-400 mb-1">
                    <span>Accepté</span>
                    <span>{{ number_format($stats['accepted_amount'], 0, ',', ' ') }} FCFA</span>
                </div>
                <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                    <div class="bg-green-600 h-2 rounded-full transition-all duration-500" 
                         style="width: {{ $stats['total_amount'] > 0 ? round(($stats['accepted_amount'] / $stats['total_amount']) * 100) : 0 }}%"></div>
                </div>
            </div>
        </div>

        {{-- Panier Moyen --}}
        <div class="stat-card glass-morphism rounded-xl p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Panier Moyen</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white font-mono">
                        {{ number_format($stats['average_quote_value'], 0, ',', ' ') }}
                    </p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">FCFA</p>
                </div>
                <div class="p-3 bg-purple-100 dark:bg-purple-900/30 rounded-full">
                    <svg class="w-8 h-8 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                </div>
            </div>
            
            @if($stats['last_quote_date'])
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-4">
                    Dernier devis: {{ $stats['last_quote_date']->format('d/m/Y') }}
                </p>
            @endif
        </div>

        {{-- Statut Crédit --}}
        <div class="stat-card glass-morphism rounded-xl p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Limite Crédit</p>
                    @if($client->credit_limit > 0)
                        <p class="text-2xl font-bold text-gray-900 dark:text-white font-mono">
                            {{ number_format($client->credit_limit, 0, ',', ' ') }}
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">FCFA</p>
                    @else
                        <p class="text-lg font-medium text-gray-500 dark:text-gray-400">Illimitée</p>
                    @endif
                </div>
                <div class="p-3 bg-orange-100 dark:bg-orange-900/30 rounded-full">
                    <svg class="w-8 h-8 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                    </svg>
                </div>
            </div>
            
            @if($client->credit_limit > 0)
                <div class="mt-4">
                    @php
                        $pendingAmount = $financialAnalysis['pending_amount'] ?? 0;
                        $creditUsage = $financialAnalysis['credit_usage'] ?? 0;
                    @endphp
                    <div class="flex justify-between text-xs text-gray-500 dark:text-gray-400 mb-1">
                        <span>Utilisé</span>
                        <span>{{ round($creditUsage) }}%</span>
                    </div>
                    <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                        <div class="h-2 rounded-full transition-all duration-500 {{ $creditUsage > 80 ? 'bg-red-600' : ($creditUsage > 60 ? 'bg-yellow-600' : 'bg-green-600') }}" 
                             style="width: {{ min($creditUsage, 100) }}%"></div>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        En cours: {{ number_format($pendingAmount, 0, ',', ' ') }} FCFA
                    </p>
                </div>
            @endif
        </div>
    </div>

    {{-- Contenu Principal avec Onglets --}}
    {{-- ✅ CORRIGER --}}
    <div class="glass-morphism rounded-xl overflow-hidden">
        <div class="border-b border-gray-200 dark:border-gray-700">
            <nav class="flex space-x-8 px-6">
                    <button @click="activeTab = 'quotes'" 
                        :class="activeTab === 'quotes' ? 'border-blue-500 text-blue-600 dark:text-blue-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300'"
                        class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                    <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Devis Récents
                    <span class="ml-2 bg-blue-100 dark:bg-blue-900/30 text-blue-800 dark:text-blue-300 text-xs font-medium px-2.5 py-0.5 rounded-full">
                        {{ $stats['total_quotes'] }}
                    </span>
                </button>
                
                <button @click="activeTab = 'evolution'" 
                        :class="activeTab === 'evolution' ? 'border-green-500 text-green-600 dark:text-green-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300'"
                        class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                    <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    Évolution
                </button>
                
                <button @click="activeTab = 'preferences'" 
                        :class="activeTab === 'preferences' ? 'border-purple-500 text-purple-600 dark:text-purple-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300'"
                        class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                    <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                    Préférences
                </button>
                
                <button @click="activeTab = 'info'" 
                        :class="activeTab === 'info' ? 'border-orange-500 text-orange-600 dark:text-orange-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300'"
                        class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                    <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Informations
                </button>
            </nav>
        </div>

        {{-- Contenu des onglets --}}
        <div class="p-6">
            {{-- Onglet Devis Récents --}}
            <div x-show="activeTab === 'quotes'" x-transition>
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Devis Récents</h3>
                    <a href="{{ route('clients.quotes', $client) }}" 
                       class="text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-200 text-sm font-medium transition-colors">
                        Voir tous les devis →
                    </a>
                </div>
                
                @if($client->quotes->count() > 0)
                    <div class="space-y-4">
                        @foreach($client->quotes->take(10) as $quote)
                            <div class="quote-item bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700 transition-all">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-4">
                                        {{-- Badge statut --}}
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium {{ 
                                            match($quote->status) {
                                                'provisoire' => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                                                'definitif' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
                                                'envoye' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
                                                'accepte' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
                                                'refuse' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
                                                'annule' => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-400',
                                                default => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300'
                                            }
                                        }}">
                                            {{ ucfirst($quote->status) }}
                                        </span>
                                        
                                        <div>
                                            <h4 class="font-medium text-gray-900 dark:text-white">
                                                <a href="{{ route('quotes.show', $quote) }}" class="hover:text-blue-600 dark:hover:text-blue-400 transition-colors">
                                                    {{ $quote->quote_number }}
                                                </a>
                                            </h4>
                                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                                {{ $quote->created_at->format('d/m/Y à H:i') }}
                                                @if($quote->user)
                                                    • Par {{ $quote->user->name }}
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                    
                                    <div class="text-right">
                                        <p class="font-semibold text-gray-900 dark:text-white font-mono">
                                            {{ number_format($quote->total_ttc, 0, ',', ' ') }} FCFA
                                        </p>
                                        @if($quote->client_provides_sheets)
                                            <p class="text-xs text-orange-600 dark:text-orange-400">Client fournit</p>
                                        @else
                                            <p class="text-xs text-blue-600 dark:text-blue-400">DYM fournit</p>
                                        @endif
                                    </div>
                                </div>
                                
                                {{-- Détails rapides --}}
                                @if($quote->lines && $quote->lines->count() > 0)
                                    <div class="mt-3 pt-3 border-t border-gray-100 dark:border-gray-700">
                                        <div class="flex items-center text-sm text-gray-600 dark:text-gray-400">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 9a2 2 0 00-2 2v2a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2"></path>
                                            </svg>
                                            {{ $quote->lines->count() }} ligne(s) • 
                                            {{ $quote->lines->sum('quantity') }} pièce(s)
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-12">
                        <svg class="mx-auto h-16 w-16 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">Aucun devis</h3>
                        <p class="text-gray-600 dark:text-gray-400 mb-4">Ce client n'a encore aucun devis.</p>
                        <a href="{{ route('quotes.create', ['client_id' => $client->id]) }}" 
                           class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                            Créer le premier devis
                        </a>
                    </div>
                @endif
            </div>

            {{-- Onglet Évolution --}}
            <div x-show="activeTab === 'evolution'" x-transition>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Évolution sur 12 mois</h3>
                
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    {{-- Graphique des devis --}}
                    <div class="chart-container rounded-lg p-6">
                        <h4 class="font-medium text-gray-900 dark:text-white mb-4">Nombre de devis par mois</h4>
                        <div class="h-64 flex items-end justify-between space-x-2">
                            @foreach($quotesEvolution as $month)
                                <div class="flex-1 flex flex-col items-center">
                                    <div class="w-full bg-blue-200 dark:bg-blue-800 rounded-t relative" 
                                         style="height: {{ $month['total_quotes'] > 0 ? max(($month['total_quotes'] / max(array_column($quotesEvolution, 'total_quotes'))) * 200, 8) : 4 }}px">
                                        @if($month['total_quotes'] > 0)
                                            <span class="absolute -top-6 left-1/2 transform -translate-x-1/2 text-xs font-medium text-gray-700 dark:text-gray-300">
                                                {{ $month['total_quotes'] }}
                                            </span>
                                        @endif
                                    </div>
                                    <span class="text-xs text-gray-500 dark:text-gray-400 mt-2 transform -rotate-45 origin-top-left">
                                        {{ $month['month'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Graphique CA --}}
                    <div class="chart-container rounded-lg p-6">
                        <h4 class="font-medium text-gray-900 dark:text-white mb-4">Chiffre d'affaires par mois</h4>
                        <div class="h-64 flex items-end justify-between space-x-2">
                            @foreach($quotesEvolution as $month)
                                <div class="flex-1 flex flex-col items-center">
                                    <div class="w-full bg-green-200 dark:bg-green-800 rounded-t relative" 
                                         style="height: {{ $month['accepted_value'] > 0 ? max(($month['accepted_value'] / max(array_column($quotesEvolution, 'accepted_value'))) * 200, 8) : 4 }}px">
                                        @if($month['accepted_value'] > 0)
                                            <span class="absolute -top-8 left-1/2 transform -translate-x-1/2 text-xs font-medium text-gray-700 dark:text-gray-300">
                                                {{ number_format($month['accepted_value'] / 1000, 0) }}k
                                            </span>
                                        @endif
                                    </div>
                                    <span class="text-xs text-gray-500 dark:text-gray-400 mt-2 transform -rotate-45 origin-top-left">
                                        {{ $month['month'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                
                {{-- Résumé des tendances --}}
                <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-4">
                        <div class="flex items-center">
                            <svg class="w-5 h-5 text-blue-600 dark:text-blue-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                            </svg>
                            <span class="text-sm font-medium text-blue-800 dark:text-blue-300">
                                Devis ce mois: {{ end($quotesEvolution)['total_quotes'] }}
                            </span>
                        </div>
                    </div>
                    
                    <div class="bg-green-50 dark:bg-green-900/20 rounded-lg p-4">
                        <div class="flex items-center">
                            <svg class="w-5 h-5 text-green-600 dark:text-green-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                            </svg>
                            <span class="text-sm font-medium text-green-800 dark:text-green-300">
                                CA ce mois: {{ number_format(end($quotesEvolution)['accepted_value'], 0, ',', ' ') }} FCFA
                            </span>
                        </div>
                    </div>
                    
                    <div class="bg-purple-50 dark:bg-purple-900/20 rounded-lg p-4">
                        <div class="flex items-center">
                            <svg class="w-5 h-5 text-purple-600 dark:text-purple-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                            </svg>
                            <span class="text-sm font-medium text-purple-800 dark:text-purple-300">
                                Acceptés: {{ end($quotesEvolution)['accepted_quotes'] }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Onglet Préférences --}}
            <div x-show="activeTab === 'preferences'" x-transition>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Préférences et Habitudes</h3>
                
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    {{-- Mode de fourniture préféré --}}
                    <div class="bg-white dark:bg-gray-800 rounded-lg p-6 border border-gray-200 dark:border-gray-700">
                        <h4 class="font-medium text-gray-900 dark:text-white mb-4 flex items-center">
                            <svg class="w-5 h-5 mr-2 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-4m-5 0H3m2 0h3M9 7h6m-6 4h6m-2 4h2m-6 0h2"></path>
                            </svg>
                            Mode de Fourniture
                        </h4>
                        
                        <div class="space-y-3">
                            <div class="flex items-center justify-between p-3 {{ $preferences['preferred_sheet_mode'] ? 'bg-orange-50 dark:bg-orange-900/20 border border-orange-200 dark:border-orange-800' : 'bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800' }} rounded-lg">
                                <span class="font-medium {{ $preferences['preferred_sheet_mode'] ? 'text-orange-800 dark:text-orange-300' : 'text-blue-800 dark:text-blue-300' }}">
                                    {{ $preferences['preferred_sheet_mode'] ? 'Client fournit les feuilles' : 'DYM fournit les feuilles' }}
                                </span>
                                <span class="text-sm {{ $preferences['preferred_sheet_mode'] ? 'text-orange-600 dark:text-orange-400' : 'text-blue-600 dark:text-blue-400' }}">
                                    Préféré
                                </span>
                            </div>
                            
                            <p class="text-sm text-gray-600 dark:text-gray-400">
                                Basé sur l'analyse des 5 derniers devis du client.
                            </p>
                        </div>
                    </div>

                    {{-- Matériaux favoris --}}
                    <div class="bg-white dark:bg-gray-800 rounded-lg p-6 border border-gray-200 dark:border-gray-700">
                        <h4 class="font-medium text-gray-900 dark:text-white mb-4 flex items-center">
                            <svg class="w-5 h-5 mr-2 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"></path>
                            </svg>
                            Matériaux Préférés
                        </h4>
                        
                        @if(count($preferences['common_materials']) > 0)
                            <div class="space-y-2">
                                @foreach($preferences['common_materials'] as $material)
                                    <div class="flex items-center justify-between p-2 bg-gray-50 dark:bg-gray-700 rounded">
                                        <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $material }}</span>
                                        <span class="text-xs text-purple-600 dark:text-purple-400">Fréquent</span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm text-gray-500 dark:text-gray-400">Aucune préférence détectée pour le moment.</p>
                        @endif
                    </div>

                    {{-- Épaisseurs courantes --}}
                    <div class="bg-white dark:bg-gray-800 rounded-lg p-6 border border-gray-200 dark:border-gray-700">
                        <h4 class="font-medium text-gray-900 dark:text-white mb-4 flex items-center">
                            <svg class="w-5 h-5 mr-2 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zM21 5a2 2 0 00-2-2h-4a2 2 0 00-2 2v12a4 4 0 004 4 4 4 0 004-4V5z"></path>
                            </svg>
                            Épaisseurs Habituelles
                        </h4>
                        
                        @if(count($preferences['common_thicknesses']) > 0)
                            <div class="flex flex-wrap gap-2">
                                @foreach($preferences['common_thicknesses'] as $thickness)
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">
                                        {{ $thickness }} mm
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm text-gray-500 dark:text-gray-400">Aucune tendance d'épaisseur identifiée.</p>
                        @endif
                    </div>

                    {{-- Remise moyenne --}}
                    <div class="bg-white dark:bg-gray-800 rounded-lg p-6 border border-gray-200 dark:border-gray-700">
                        <h4 class="font-medium text-gray-900 dark:text-white mb-4 flex items-center">
                            <svg class="w-5 h-5 mr-2 text-yellow-600 dark:text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                            </svg>
                            Remise Habituelle
                        </h4>
                        
                        <div class="text-center">
                            <div class="text-3xl font-bold text-yellow-600 dark:text-yellow-400 font-mono">
                                {{ number_format($preferences['average_discount'], 1) }}%
                            </div>
                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Remise moyenne accordée</p>
                        </div>
                    </div>
                </div>

                {{-- Tableau détaillé des préférences --}}
<div class="lg:col-span-2 mt-6">
    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
            <h4 class="font-medium text-gray-900 dark:text-white flex items-center">
                <svg class="w-5 h-5 mr-2 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                </svg>
                Détail des Préférences ({{ count($preferences['detailed_preferences']) }} configurations)
            </h4>
        </div>
        
        @if(count($preferences['detailed_preferences']) > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Matériau
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Épaisseur
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Prix Unitaire
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Taille Plaque
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Fréquence
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Total Pièces
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach($preferences['detailed_preferences'] as $index => $pref)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="w-3 h-3 rounded-full mr-3" style="background-color: {{ $pref['material_color'] }}"></div>
                                        <span class="text-sm font-medium text-gray-900 dark:text-white">
                                            {{ $pref['material_name'] }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">
                                        {{ $pref['thickness_mm'] }} mm
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="text-sm font-mono text-gray-900 dark:text-white">
                                        {{ number_format($pref['unit_price'], 0, ',', ' ') }} FCFA
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="text-sm text-gray-600 dark:text-gray-400">
                                        {{ $pref['sheet_size'] }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium {{ $index < 3 ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' }}">
                                            {{ $pref['usage_count'] }} fois
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="text-sm font-medium text-gray-900 dark:text-white">
                                        {{ number_format($pref['total_quantity']) }} pièces
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="px-6 py-12 text-center">
                <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                </svg>
                <p class="text-gray-500 dark:text-gray-400">Aucune donnée de préférence disponible</p>
            </div>
        @endif
    </div>
</div>
            </div>

            {{-- Onglet Informations --}}
            <div x-show="activeTab === 'info'" x-transition>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Informations Détaillées</h3>
                
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    {{-- Informations commerciales --}}
                    <div class="bg-white dark:bg-gray-800 rounded-lg p-6 border border-gray-200 dark:border-gray-700">
                        <h4 class="font-medium text-gray-900 dark:text-white mb-4 flex items-center">
                            <svg class="w-5 h-5 mr-2 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2-2v2m8 0H8m8 0v1.5a2.5 2.5 0 005 0V6.5a3 3 0 10-3 3"></path>
                            </svg>
                            Informations Commerciales
                        </h4>
                        
                        <div class="space-y-4">
                            <div class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                <span class="text-sm text-gray-600 dark:text-gray-400">Code Client</span>
                                <span class="font-medium text-gray-900 dark:text-white font-mono">{{ $client->client_code }}</span>
                            </div>
                            
                            <div class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                <span class="text-sm text-gray-600 dark:text-gray-400">Type de Client</span>
                                <span class="font-medium text-gray-900 dark:text-white">{{ $client->client_type_label }}</span>
                            </div>
                            
                            @if($client->tax_number)
                                <div class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                    <span class="text-sm text-gray-600 dark:text-gray-400">N° Fiscal</span>
                                    <span class="font-medium text-gray-900 dark:text-white font-mono">{{ $client->tax_number }}</span>
                                </div>
                            @endif
                            
                            <div class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                <span class="text-sm text-gray-600 dark:text-gray-400">Délai de Paiement</span>
                                <span class="font-medium text-gray-900 dark:text-white">{{ $client->payment_days ?? 30 }} jours</span>
                            </div>
                            
                            <div class="flex justify-between items-center py-2 border-b border-gray-100 dark:border-gray-700">
                                <span class="text-sm text-gray-600 dark:text-gray-400">Remise par Défaut</span>
                                <span class="font-medium text-gray-900 dark:text-white">{{ $client->discount_rate ?? 0 }}%</span>
                            </div>
                            
                            <div class="flex justify-between items-center py-2">
                                <span class="text-sm text-gray-600 dark:text-gray-400">Client depuis</span>
                                <span class="font-medium text-gray-900 dark:text-white">{{ $client->created_at->format('d/m/Y') }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Informations de contact --}}
                    <div class="bg-white dark:bg-gray-800 rounded-lg p-6 border border-gray-200 dark:border-gray-700">
                        <h4 class="font-medium text-gray-900 dark:text-white mb-4 flex items-center">
                            <svg class="w-5 h-5 mr-2 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"></path>
                            </svg>
                            Informations de Contact
                        </h4>
                        
                        <div class="space-y-4">
                            @if($client->email)
                                <div class="flex items-start space-x-3">
                                    <svg class="w-5 h-5 text-gray-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 4.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                    </svg>
                                    <div>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">Email</p>
                                        <a href="mailto:{{ $client->email }}" class="font-medium text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-200 transition-colors">
                                            {{ $client->email }}
                                        </a>
                                    </div>
                                </div>
                            @endif
                            
                            @if($client->phone)
                                <div class="flex items-start space-x-3">
                                    <svg class="w-5 h-5 text-gray-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                                    </svg>
                                    <div>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">Téléphone</p>
                                        <a href="tel:{{ $client->phone }}" class="font-medium text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-200 transition-colors">
                                            {{ $client->phone }}
                                        </a>
                                    </div>
                                </div>
                            @endif
                            
                            @if($client->mobile)
                                <div class="flex items-start space-x-3">
                                    <svg class="w-5 h-5 text-gray-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a1 1 0 001-1V4a1 1 0 00-1-1H8a1 1 0 00-1 1v16a1 1 0 001 1z"></path>
                                    </svg>
                                    <div>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">Mobile</p>
                                        <a href="tel:{{ $client->mobile }}" class="font-medium text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-200 transition-colors">
                                            {{ $client->mobile }}
                                        </a>
                                    </div>
                                </div>
                            @endif
                            
                            @if($client->full_address)
                                <div class="flex items-start space-x-3">
                                    <svg class="w-5 h-5 text-gray-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    </svg>
                                    <div>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">Adresse</p>
                                        <p class="font-medium text-gray-900 dark:text-white">{{ $client->full_address }}</p>
                                    </div>
                                </div>
                            @endif
                            
                            <div class="flex items-center space-x-3 pt-3 border-t border-gray-100 dark:border-gray-700">
                                <svg class="w-5 h-5 {{ $client->email_notifications ? 'text-green-500' : 'text-gray-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM4 19h4a2 2 0 002-2v-1a2 2 0 00-2-2H4a2 2 0 00-2 2v1a2 2 0 002 2z"></path>
                                </svg>
                                <div>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white">
                                        Notifications Email {{ $client->email_notifications ? 'Activées' : 'Désactivées' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Notes et commentaires --}}
                    @if($client->notes)
                        <div class="lg:col-span-2 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg p-6 border border-yellow-200 dark:border-yellow-800">
                            <h4 class="font-medium text-yellow-800 dark:text-yellow-300 mb-3 flex items-center">
                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                                Notes et Commentaires
                            </h4>
                            <p class="text-yellow-700 dark:text-yellow-300 whitespace-pre-wrap">{{ $client->notes }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Script Alpine.js pour la gestion du détail client --}}
<script>
    function clientDetailManager() {
        return {
            client: @json($client),
            activeTab: 'quotes',
            
            init() {
                console.log('🔍 Initialisation du détail client:', this.client.company_name);
            },

            async toggleClientStatus() {
                try {
                    const response = await fetch(`/clients/${this.client.id}/toggle-status`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        }
                    });

                    const result = await response.json();

                    if (response.ok && result.success) {
                        // Mettre à jour le statut dans l'interface
                        this.client.active = result.active;
                        
                        // Afficher notification de succès
                        this.showSuccessToast('Statut modifié', result.message);
                        
                        // Optionnel: recharger la page après un délai
                        setTimeout(() => {
                            window.location.reload();
                        }, 1500);
                        
                    } else {
                        this.showErrorToast('Erreur', result.message || 'Erreur lors du changement de statut');
                    }
                    
                } catch (error) {
                    console.error('Erreur changement statut:', error);
                    this.showErrorToast('Erreur réseau', 'Impossible de modifier le statut');
                }
            },

            generateReport() {
                // Rediriger vers la génération de rapport
                window.open(`/clients/${this.client.id}/report?format=pdf`, '_blank');
                this.showInfoToast('Rapport PDF', 'Génération du rapport en cours...');
            },

            // === NOTIFICATIONS TOAST ===
            
            showSuccessToast(title, message) {
                if (window.dymNotify) {
                    window.dymNotify.success(message, title);
                } else {
                    console.log(`✅ ${title}: ${message}`);
                    this.showSystemNotification(title, message, 'success');
                }
            },

            showErrorToast(title, message) {
                if (window.dymNotify) {
                    window.dymNotify.error(message, title);
                } else {
                    console.error(`❌ ${title}: ${message}`);
                    this.showSystemNotification(title, message, 'error');
                }
            },

            showInfoToast(title, message) {
                if (window.dymNotify) {
                    window.dymNotify.info(message, title);
                } else {
                    console.info(`ℹ️ ${title}: ${message}`);
                    this.showSystemNotification(title, message, 'info');
                }
            },

            // Fallback notification système
            showSystemNotification(title, message, type) {
                const notification = document.createElement('div');
                notification.className = `fixed top-4 right-4 z-50 max-w-sm w-full p-4 rounded-lg shadow-lg transform transition-all duration-300 translate-x-full`;
                
                const bgColors = {
                    success: 'bg-green-50 border border-green-200',
                    error: 'bg-red-50 border border-red-200',
                    info: 'bg-blue-50 border border-blue-200'
                };
                
                const textColors = {
                    success: 'text-green-800',
                    error: 'text-red-800',
                    info: 'text-blue-800'
                };
                
                notification.className += ` ${bgColors[type]} ${textColors[type]}`;
                
                notification.innerHTML = `
                    <div class="flex items-start">
                        <div class="flex-1">
                            <div class="font-medium">${title}</div>
                            <div class="text-sm mt-1">${message}</div>
                        </div>
                        <button onclick="this.parentElement.parentElement.remove()" class="ml-4 text-gray-400 hover:text-gray-600">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                `;
                
                document.body.appendChild(notification);
                
                // Animation d'entrée
                setTimeout(() => {
                    notification.classList.remove('translate-x-full');
                }, 100);
                
                // Auto-suppression après 5 secondes
                setTimeout(() => {
                    notification.classList.add('translate-x-full');
                    setTimeout(() => {
                        if (notification.parentNode) {
                            notification.parentNode.removeChild(notification);
                        }
                    }, 300);
                }, 5000);
            }
        }
    }
</script>

{{-- Variables JavaScript pour cette page --}}
<script>
    // Configuration pour cette page
    window.dymClientDetail = {
        clientId: {{ $client->id }},
        routes: {
            toggleStatus: `/clients/{{ $client->id }}/toggle-status`,
            edit: '{{ route("clients.edit", $client) }}',
            quotes: '{{ route("clients.quotes", $client) }}',
            newQuote: '{{ route("quotes.create", ["client_id" => $client->id]) }}',
            report: `/clients/{{ $client->id }}/report`
        }
    };
    
    @if(app()->environment('local'))
        console.log('🔍 Détail client chargé:', @json($client));
        console.log('📊 Statistiques:', @json($stats));
        console.log('📈 Évolution:', @json($quotesEvolution));
        console.log('⚙️ Préférences:', @json($preferences));
    @endif
</script>

@endsection

{{-- Breadcrumbs pour cette page --}}
@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Tableau de bord', 'url' => route('dashboard')],
            ['label' => 'Clients', 'url' => route('clients.index')],
            ['label' => $client->company_name, 'url' => null]
        ];
    @endphp
@endsection

{{-- Styles CSS additionnels --}}
@push('head-scripts')
<style>
    /* Animations pour les transitions d'onglets */
    [x-transition] {
        transition-property: opacity, transform;
        transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
        transition-duration: 300ms;
    }
    
    /* Amélioration des graphiques simples */
    .chart-container .bar {
        transition: all 0.3s ease;
    }
    
    .chart-container .bar:hover {
        opacity: 0.8;
        transform: scaleY(1.05);
    }
    
    /* Progress rings pour les métriques */
    .progress-ring-circle {
        transition: stroke-dasharray 0.35s;
        transform: rotate(-90deg);
        transform-origin: 50% 50%;
    }
    
    /* Responsive amélioré */
    @media (max-width: 768px) {
        .client-header {
            padding: 1.5rem !important;
        }
        
        .stat-card {
            padding: 1rem !important;
        }
        
        .chart-container {
            padding: 1rem !important;
        }
        
        .quote-item {
            padding: 0.75rem !important;
        }
    }
    
    /* Print styles spécifiques */
    @media print {
        .client-header {
            background: #f8fafc !important;
            color: #1f2937 !important;
            -webkit-print-color-adjust: exact;
        }
        
        .glass-morphism {
            background: white !important;
            border: 1px solid #e5e7eb !important;
            box-shadow: none !important;
        }
        
        button, .hover\:* {
            display: none !important;
        }
        
        nav button {
            display: inline-block !important;
            background: #f3f4f6 !important;
            border: 1px solid #d1d5db !important;
        }
    }
</style>
@endpush