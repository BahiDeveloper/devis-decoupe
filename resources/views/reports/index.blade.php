{{-- resources/views/reports/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Dashboard Rapports')
@section('meta_description', 'Centre de rapports et analyses - DYM Manufacture')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Rapports', 'url' => '#']
    ];
@endphp

@push('head-scripts')
<style>
    .report-card {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 16px;
        box-shadow: 0 4px 25px -2px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }
    
    .report-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 60px -2px rgba(0, 0, 0, 0.15);
    }
    
    .dark .report-card {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }
    
    .report-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #3b82f6, #8b5cf6, #06b6d4, #10b981, #f59e0b);
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    
    .report-card:hover::before {
        opacity: 1;
    }
    
    .stat-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        transition: all 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 40px rgba(0, 0, 0, 0.2);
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
    
    .icon-container {
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        transition: all 0.3s ease;
    }
    
    .report-card:hover .icon-container {
        background: rgba(255, 255, 255, 0.2);
        transform: scale(1.1) rotate(5deg);
    }
    
    .quick-action {
        transition: all 0.2s ease;
        transform: scale(1);
    }
    
    .quick-action:hover {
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
        50% { opacity: 0; transform: translateY(20px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    
    .pulse-slow {
        animation: pulse-slow 3s infinite;
    }
    
    @keyframes pulse-slow {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.7; }
    }
    
    .gradient-text {
        background: linear-gradient(45deg, #3b82f6, #8b5cf6);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
</style>
@endpush

@section('content')
<div class="space-y-8" x-data="reportsIndex()" x-init="init()">
    
    {{-- Header --}}
    <div class="text-center animate-slide-in">
        <h1 class="text-4xl font-bold gradient-text mb-4">Centre de Rapports</h1>
        <p class="text-xl text-gray-600 dark:text-gray-400 max-w-3xl mx-auto">
            Analysez les performances de votre entreprise avec nos rapports détaillés et tableaux de bord interactifs
        </p>
    </div>

    {{-- Statistiques rapides --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 fade-in-delayed">
        <div class="stat-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ number_format($quickStats['total_quotes_month']) }}</p>
                    <p class="text-sm opacity-90 mt-1">Devis ce mois</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="stat-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-bold" x-text="formatPrice({{ $quickStats['revenue_month'] }})"></p>
                    <p class="text-sm opacity-90 mt-1">CA ce mois</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="stat-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ number_format($quickStats['active_clients']) }}</p>
                    <p class="text-sm opacity-90 mt-1">Clients actifs</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="stat-card rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ number_format($quickStats['conversion_rate'], 1) }}%</p>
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

    {{-- Actions rapides --}}
    <div class="report-card p-6 fade-in-delayed" style="animation-delay: 0.2s">
        <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-6">Actions Rapides</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <button @click="generateQuickReport('weekly')" 
                    class="quick-action flex items-center space-x-3 p-4 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 00-2 2h2a2 2 0 002-2V9a2 2 0 00-2-2V5a2 2 0 00-2-2h-2a2 2 0 00-2 2v6"></path>
                </svg>
                <div class="text-left">
                    <div class="font-medium text-gray-900 dark:text-white">Rapport Hebdomadaire</div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Performance de la semaine</div>
                </div>
            </button>
            
            <button @click="generateQuickReport('monthly')" 
                    class="quick-action flex items-center space-x-3 p-4 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
                <div class="text-left">
                    <div class="font-medium text-gray-900 dark:text-white">Rapport Mensuel</div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Synthèse du mois</div>
                </div>
            </button>
            
            <button @click="exportAllData()" 
                    class="quick-action flex items-center space-x-3 p-4 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                <svg class="w-6 h-6 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <div class="text-left">
                    <div class="font-medium text-gray-900 dark:text-white">Export Global</div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Télécharger toutes les données</div>
                </div>
            </button>
        </div>
    </div>

    {{-- Rapports disponibles --}}
    <div class="fade-in-delayed" style="animation-delay: 0.4s">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-8 text-center">Rapports Disponibles</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            @foreach($availableReports as $key => $report)
                <a href="{{ $report['url'] }}" 
                   class="report-card block p-8 group"
                   style="animation-delay: {{ ($loop->index * 0.1) + 0.5 }}s">
                    <div class="flex flex-col items-center text-center space-y-6">
                        {{-- Icône --}}
                        <div class="icon-container w-20 h-20 rounded-2xl flex items-center justify-center">
                            @switch($report['icon'])
                                @case('document-text')
                                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                    </svg>
                                    @break
                                @case('users')
                                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                                    </svg>
                                    @break
                                @case('chart-bar')
                                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 00-2 2h2a2 2 0 002-2V9a2 2 0 00-2-2V5a2 2 0 00-2-2h-2a2 2 0 00-2 2v6"></path>
                                    </svg>
                                    @break
                                @case('cube')
                                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                    </svg>
                                    @break
                                @case('cog')
                                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    </svg>
                                    @break
                            @endswitch
                        </div>
                        
                        {{-- Contenu --}}
                        <div>
                            <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-3 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors">
                                {{ $report['title'] }}
                            </h3>
                            <p class="text-gray-600 dark:text-gray-400 leading-relaxed">
                                {{ $report['description'] }}
                            </p>
                        </div>
                        
                        {{-- Bouton d'action --}}
                        <div class="w-full pt-4">
                            <div class="inline-flex items-center text-blue-600 dark:text-blue-400 font-medium group-hover:text-blue-700 dark:group-hover:text-blue-300">
                                <span>Voir le rapport</span>
                                <svg class="w-4 h-4 ml-2 transform group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    </div>

    {{-- Section rapports personnalisés --}}
    <div class="report-card p-8 fade-in-delayed" style="animation-delay: 0.8s">
        <div class="text-center">
            <div class="w-16 h-16 mx-auto mb-6 bg-gradient-to-r from-purple-500 to-pink-500 rounded-full flex items-center justify-center">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 100 4m0-4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 100 4m0-4v2m0-6V4"></path>
                </svg>
            </div>
            <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-4">Rapports Personnalisés</h3>
            <p class="text-gray-600 dark:text-gray-400 mb-8 max-w-2xl mx-auto">
                Créez des rapports sur mesure selon vos besoins spécifiques. 
                Choisissez vos métriques, filtres et visualisations.
            </p>
            <button @click="openCustomReportBuilder()" 
                    class="inline-flex items-center px-8 py-4 bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 text-white font-medium rounded-xl transition-all transform hover:scale-105">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                Créer un Rapport Personnalisé
            </button>
        </div>
    </div>

    {{-- Notifications de mise à jour --}}
    <div x-show="hasUpdates" 
         x-transition
         class="report-card p-6 border-l-4 border-blue-500 bg-blue-50 dark:bg-blue-900/20 fade-in-delayed" 
         style="animation-delay: 1s">
        <div class="flex items-center space-x-4">
            <div class="flex-shrink-0">
                <svg class="w-6 h-6 text-blue-600 dark:text-blue-400 pulse-slow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <div class="flex-1">
                <h4 class="text-lg font-semibold text-blue-900 dark:text-blue-200">Nouvelles données disponibles</h4>
                <p class="text-blue-700 dark:text-blue-300">Des mises à jour sont disponibles pour vos rapports. Actualisez pour voir les dernières données.</p>
            </div>
            <div class="flex-shrink-0">
                <button @click="refreshData()" 
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                    Actualiser
                </button>
            </div>
        </div>
    </div>
    
</div>

{{-- Script Alpine.js --}}
<script>
function reportsIndex() {
    return {
        hasUpdates: false,
        
        init() {
            // Vérifier les mises à jour périodiquement
            this.checkForUpdates();
            setInterval(() => this.checkForUpdates(), 300000); // 5 minutes
        },
        
        checkForUpdates() {
            // Simuler la vérification de mises à jour
            this.hasUpdates = Math.random() > 0.7;
        },
        
        formatPrice(price) {
            return new Intl.NumberFormat('fr-FR').format(price) + ' FCFA';
        },
        
        generateQuickReport(type) {
            // Générer un rapport rapide
            const params = new URLSearchParams();
            
            switch(type) {
                case 'weekly':
                    params.set('period', '7');
                    break;
                case 'monthly':
                    params.set('period', '30');
                    break;
            }
            
            window.location.href = `/reports/quotes?${params.toString()}`;
        },
        
        exportAllData() {
            if (confirm('Voulez-vous exporter toutes les données des rapports ?\n\nCela peut prendre quelques minutes.')) {
                // Créer une demande d'export
                fetch('/reports/export', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        report_type: 'all',
                        format: 'excel',
                        include_charts: true
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (window.showNotification) {
                            window.showNotification('success', data.message);
                        }
                        // Rediriger vers le téléchargement si disponible
                        if (data.download_url && data.download_url !== '#') {
                            window.open(data.download_url);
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
        },
        
        openCustomReportBuilder() {
            // Rediriger vers le constructeur de rapports personnalisés
            window.location.href = '/reports/custom';
        },
        
        refreshData() {
            // Actualiser la page pour obtenir les dernières données
            window.location.reload();
        }
    }
}
</script>
@endsection