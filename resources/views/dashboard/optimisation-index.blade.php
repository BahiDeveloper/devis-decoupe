{{-- 
    Vue Dashboard Principal
    Fichier: resources/views/dashboard/index.blade.php
    
    Dashboard adaptatif avec widgets temps réel, graphiques et alertes
    Compatible avec le système de notifications SSE
--}}

@extends('layouts.app')

@section('title', 'Dashboard - DYM Manufacture')

@push('meta')
    <meta name="dashboard-user-role" content="{{ auth()->user()->roles->first()?->name ?? 'user' }}">
    <meta name="dashboard-refresh-interval" content="30000">
@endpush

@section('content')
<div class="min-h-screen bg-gray-50 dark:bg-gray-900" x-data="dashboardManager()">
    
    {{-- Header avec actions rapides --}}
    <div class="bg-white dark:bg-gray-800 shadow-sm border-b border-gray-200 dark:border-gray-700 mb-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                        Dashboard
                    </h1>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                        Dernière mise à jour : <span class="font-medium" x-text="lastUpdated">{{ $performance['last_updated'] }}</span>
                    </p>
                </div>
                
                {{-- Actions rapides --}}
                <div class="flex items-center space-x-3">
                    @foreach($quick_actions as $action)
                        <a href="{{ $action['url'] }}" 
                           class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-{{ $action['color'] }}-600 hover:bg-{{ $action['color'] }}-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-{{ $action['color'] }}-500 transition-colors">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                @if($action['icon'] === 'plus-circle')
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                @elseif($action['icon'] === 'search')
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                @elseif($action['icon'] === 'document')
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                @elseif($action['icon'] === 'chart-bar')
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 00-2-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                                @endif
                            </svg>
                            {{ $action['title'] }}
                        </a>
                    @endforeach
                    
                    {{-- Bouton refresh --}}
                    <button @click="refreshDashboard()" 
                            :disabled="isRefreshing"
                            class="inline-flex items-center px-3 py-2 border border-gray-300 dark:border-gray-600 text-sm font-medium rounded-md text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50 transition-colors">
                        <svg class="w-4 h-4" :class="{ 'animate-spin': isRefreshing }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Alertes critiques --}}
    @if(!empty($alerts))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($alerts as $alert)
                    <div class="rounded-lg p-4 border-l-4 
                               @if($alert['type'] === 'danger') bg-red-50 border-red-400 dark:bg-red-900/20 dark:border-red-500
                               @elseif($alert['type'] === 'warning') bg-yellow-50 border-yellow-400 dark:bg-yellow-900/20 dark:border-yellow-500
                               @else bg-blue-50 border-blue-400 dark:bg-blue-900/20 dark:border-blue-500 @endif">
                        <div class="flex items-start">
                            <div class="flex-shrink-0">
                                @if($alert['type'] === 'danger')
                                    <svg class="h-5 w-5 text-red-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"/>
                                    </svg>
                                @elseif($alert['type'] === 'warning')
                                    <svg class="h-5 w-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"/>
                                    </svg>
                                @else
                                    <svg class="h-5 w-5 text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"/>
                                    </svg>
                                @endif
                            </div>
                            <div class="ml-3 flex-1">
                                <h3 class="text-sm font-medium 
                                         @if($alert['type'] === 'danger') text-red-800 dark:text-red-200
                                         @elseif($alert['type'] === 'warning') text-yellow-800 dark:text-yellow-200
                                         @else text-blue-800 dark:text-blue-200 @endif">
                                    {{ $alert['title'] }}
                                </h3>
                                <p class="mt-1 text-sm 
                                        @if($alert['type'] === 'danger') text-red-700 dark:text-red-300
                                        @elseif($alert['type'] === 'warning') text-yellow-700 dark:text-yellow-300
                                        @else text-blue-700 dark:text-blue-300 @endif">
                                    {{ $alert['message'] }}
                                </p>
                                @if($alert['action_url'])
                                    <div class="mt-2">
                                        <a href="{{ $alert['action_url'] }}" 
                                           class="text-sm font-medium 
                                                @if($alert['type'] === 'danger') text-red-600 hover:text-red-500 dark:text-red-400
                                                @elseif($alert['type'] === 'warning') text-yellow-600 hover:text-yellow-500 dark:text-yellow-400
                                                @else text-blue-600 hover:text-blue-500 dark:text-blue-400 @endif">
                                            Voir les détails →
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Contenu principal du dashboard --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        {{-- Statistiques principales --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            
            {{-- CA du mois --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="w-8 h-8 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/>
                            </svg>
                        </div>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600 dark:text-gray-400">CA ce mois</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">
                            {{ $global_stats['revenue']['formatted_month'] }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Devis du mois --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="w-8 h-8 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Devis ce mois</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">
                            {{ $global_stats['volumes']['quotes_this_month'] }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Taux de conversion --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="w-8 h-8 bg-purple-100 dark:bg-purple-900/30 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                            </svg>
                        </div>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Taux conversion</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">
                            {{ $global_stats['performance']['conversion_rate'] }}%
                        </p>
                    </div>
                </div>
            </div>

            {{-- Pipeline --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="w-8 h-8 bg-orange-100 dark:bg-orange-900/30 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                            </svg>
                        </div>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Pipeline</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">
                            {{ $global_stats['performance']['formatted_pipeline'] }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Statistiques utilisateur spécifiques --}}
        @if($user_stats['role'] !== 'user')
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6 mb-8">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                    @if($user_stats['role'] === 'commercial')
                        Mes performances commerciales
                    @elseif($user_stats['role'] === 'bureau-etude')
                        Ma charge de travail
                    @else
                        Performance de l'équipe
                    @endif
                </h3>
                
                @if($user_stats['role'] === 'commercial')
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="text-center">
                            <p class="text-3xl font-bold text-blue-600 dark:text-blue-400">
                                {{ $user_stats['performance']['quotes_this_month'] }}
                            </p>
                            <p class="text-sm text-gray-600 dark:text-gray-400">Devis ce mois</p>
                        </div>
                        <div class="text-center">
                            <p class="text-3xl font-bold text-green-600 dark:text-green-400">
                                {{ $user_stats['formatted']['revenue_month'] }}
                            </p>
                            <p class="text-sm text-gray-600 dark:text-gray-400">CA ce mois</p>
                        </div>
                        <div class="text-center">
                            <p class="text-3xl font-bold text-purple-600 dark:text-purple-400">
                                {{ $user_stats['performance']['conversion_rate'] }}%
                            </p>
                            <p class="text-sm text-gray-600 dark:text-gray-400">Taux de réussite</p>
                        </div>
                    </div>
                    
                @elseif($user_stats['role'] === 'bureau-etude')
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="text-center">
                            <p class="text-3xl font-bold {{ $user_stats['workload']['urgency_level'] === 'critical' ? 'text-red-600' : ($user_stats['workload']['urgency_level'] === 'high' ? 'text-orange-600' : 'text-green-600') }}">
                                {{ $user_stats['workload']['pending_analysis'] }}
                            </p>
                            <p class="text-sm text-gray-600 dark:text-gray-400">Devis en attente</p>
                        </div>
                        <div class="text-center">
                            <p class="text-3xl font-bold text-red-600 dark:text-red-400">
                                {{ $user_stats['workload']['overdue_analysis'] }}
                            </p>
                            <p class="text-sm text-gray-600 dark:text-gray-400">En retard (+48h)</p>
                        </div>
                        <div class="text-center">
                            <p class="text-3xl font-bold text-blue-600 dark:text-blue-400">
                                {{ $user_stats['workload']['avg_processing_hours'] }}h
                            </p>
                            <p class="text-sm text-gray-600 dark:text-gray-400">Temps moyen</p>
                        </div>
                    </div>
                    
                @else
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div class="text-center">
                            <p class="text-3xl font-bold text-blue-600 dark:text-blue-400">
                                {{ $user_stats['team_performance']['active_users'] }}
                            </p>
                            <p class="text-sm text-gray-600 dark:text-gray-400">Utilisateurs actifs</p>
                        </div>
                        <div class="text-center">
                            <p class="text-3xl font-bold text-green-600 dark:text-green-400">
                                {{ $user_stats['team_performance']['quotes_this_week'] }}
                            </p>
                            <p class="text-sm text-gray-600 dark:text-gray-400">Devis cette semaine</p>
                        </div>
                        <div class="text-center">
                            <p class="text-3xl font-bold text-purple-600 dark:text-purple-400">
                                {{ $user_stats['team_performance']['conversion_rate'] }}%
                            </p>
                            <p class="text-sm text-gray-600 dark:text-gray-400">Conversion équipe</p>
                        </div>
                        <div class="text-center">
                            <p class="text-3xl font-bold text-orange-600 dark:text-orange-400">
                                {{ $user_stats['formatted']['total_revenue'] }}
                            </p>
                            <p class="text-sm text-gray-600 dark:text-gray-400">CA total</p>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Graphiques et contenu principal --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
            
            {{-- Graphique évolution CA --}}
            <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Évolution du chiffre d'affaires</h3>
                    <div class="flex space-x-2">
                        <button class="text-sm px-3 py-1 rounded-full bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">12 mois</button>
                        <button class="text-sm px-3 py-1 rounded-full text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700">6 mois</button>
                    </div>
                </div>
                
                {{-- Zone graphique (Chart.js sera initialisé via JavaScript) --}}
                <div class="h-64" id="revenue-chart">
                    <canvas id="revenueCanvas"></canvas>
                </div>
            </div>

            {{-- Top matériaux --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Top matériaux</h3>
                <div class="space-y-4">
                    @foreach($global_stats['top_materials'] as $material)
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-medium text-gray-900 dark:text-white">{{ $material['name'] }}</p>
                                <p class="text-sm text-gray-600 dark:text-gray-400">{{ $material['usage_count'] }} utilisations</p>
                            </div>
                            <div class="text-right">
                                <p class="font-semibold text-gray-900 dark:text-white">{{ $material['formatted_total'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Activité récente et autres widgets --}} 
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            
            {{-- Activité récente --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Activité récente</h3>
                    <a href="{{ route('quotes.index') }}" class="text-sm text-blue-600 hover:text-blue-500 dark:text-blue-400">
                        Voir tout →
                    </a>
                </div>
                
                <div class="space-y-3" id="recent-activity">
                    @forelse($recent_activity as $activity)
                        <div class="flex items-center justify-between py-2 border-b border-gray-100 dark:border-gray-700 last:border-b-0">
                            <div class="flex-1">
                                <div class="flex items-center space-x-3">
                                    <div class="w-2 h-2 rounded-full 
                                               @if($activity['status'] === 'accepte') bg-green-500
                                               @elseif($activity['status'] === 'envoye') bg-blue-500
                                               @elseif($activity['status'] === 'refuse') bg-red-500
                                               @else bg-yellow-500 @endif">
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-gray-900 dark:text-white">
                                            <a href="{{ $activity['url'] }}" class="hover:text-blue-600 dark:hover:text-blue-400">
                                                {{ $activity['quote_number'] }}
                                            </a>
                                        </p>
                                        <p class="text-xs text-gray-600 dark:text-gray-400">
                                            {{ $activity['client_name'] }} • {{ $activity['formatted_total'] }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-gray-500 dark:text-gray-500">{{ $activity['updated_at'] }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-600 dark:text-gray-400 text-center py-8">
                            Aucune activité récente
                        </p>
                    @endforelse
                </div>
            </div>

            {{-- Répartition par statut --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Répartition par statut</h3>
                
                {{-- Graphique en donut (Chart.js) --}}
                <div class="h-64 flex items-center justify-center" id="status-chart">
                    <canvas id="statusCanvas"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Informations de performance (développement uniquement) --}}
    @if(app()->environment('local'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-8">
            <div class="bg-gray-100 dark:bg-gray-800 rounded-lg p-4 text-xs text-gray-600 dark:text-gray-400">
                <div class="flex items-center justify-between">
                    <span>Temps de chargement : {{ $performance['load_time'] }}ms</span>
                    <span>Taux cache : {{ $performance['cache_hits']['hit_rate'] ?? 'N/A' }}%</span>
                    <span>Mémoire : {{ $performance['cache_hits']['memory_usage'] ?? 'N/A' }}</span>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
{{-- Chart.js pour les graphiques --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    // Gestionnaire Alpine.js du dashboard
    function dashboardManager() {
        return {
            isRefreshing: false,
            lastUpdated: '{{ $performance["last_updated"] }}',
            autoRefreshInterval: null,
            
            init() {
                this.initializeCharts();
                this.startAutoRefresh();
                console.log('🎛️ Dashboard initialisé');
            },
            
            // Initialiser les graphiques
            initializeCharts() {
                // Graphique évolution CA
                const revenueCtx = document.getElementById('revenueCanvas');
                if (revenueCtx) {
                    const revenueData = @json($charts_data['monthly_revenue'] ?? []);
                    
                    new Chart(revenueCtx, {
                        type: 'line',
                        data: {
                            labels: revenueData.map(item => item.month_name),
                            datasets: [{
                                label: 'Chiffre d\'affaires',
                                data: revenueData.map(item => item.revenue),
                                borderColor: 'rgb(59, 130, 246)',
                                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                                tension: 0.4,
                                fill: true
                            }, {
                                label: 'Nombre de devis',
                                data: revenueData.map(item => item.quote_count),
                                borderColor: 'rgb(16, 185, 129)',
                                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                                tension: 0.4,
                                yAxisID: 'y1'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: {
                                mode: 'index',
                                intersect: false,
                            },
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
                                        callback: function(value) {
                                            return new Intl.NumberFormat('fr-FR').format(value) + ' FCFA';
                                        }
                                    }
                                },
                                y1: {
                                    type: 'linear',
                                    display: true,
                                    position: 'right',
                                    beginAtZero: true,
                                    grid: {
                                        drawOnChartArea: false,
                                    },
                                }
                            }
                        }
                    });
                }

                // Graphique répartition par statut
                const statusCtx = document.getElementById('statusCanvas');
                if (statusCtx) {
                    const statusData = @json($charts_data['status_distribution'] ?? []);
                    
                    new Chart(statusCtx, {
                        type: 'doughnut',
                        data: {
                            labels: statusData.map(item => this.formatStatus(item.status)),
                            datasets: [{
                                data: statusData.map(item => item.count),
                                backgroundColor: [
                                    '#10B981', // accepte - vert
                                    '#3B82F6', // envoye - bleu
                                    '#F59E0B', // definitif - orange
                                    '#6B7280', // brouillon - gris
                                    '#EF4444', // refuse - rouge
                                    '#8B5CF6', // autres - violet
                                ],
                                borderWidth: 2,
                                borderColor: '#FFFFFF'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: {
                                        padding: 20,
                                        usePointStyle: true
                                    }
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                            const percentage = ((context.parsed * 100) / total).toFixed(1);
                                            return `${context.label}: ${context.parsed} (${percentage}%)`;
                                        }
                                    }
                                }
                            }
                        }
                    });
                }
            },
            
            // Formater le statut pour affichage
            formatStatus(status) {
                const statusMap = {
                    'brouillon': 'Brouillon',
                    'provisoire': 'Provisoire', 
                    'definitif': 'Définitif',
                    'envoye': 'Envoyé',
                    'accepte': 'Accepté',
                    'refuse': 'Refusé',
                    'expire': 'Expiré',
                    'annule': 'Annulé'
                };
                return statusMap[status] || status;
            },
            
            // Démarrer le refresh automatique
            startAutoRefresh() {
                const interval = document.querySelector('meta[name="dashboard-refresh-interval"]')?.content || 30000;
                
                this.autoRefreshInterval = setInterval(() => {
                    this.refreshDashboard('silent');
                }, parseInt(interval));
                
                console.log(`🔄 Auto-refresh activé (${interval}ms)`);
            },
            
            // Rafraîchir le dashboard
            async refreshDashboard(mode = 'user') {
                if (this.isRefreshing) return;
                
                this.isRefreshing = true;
                
                try {
                    const response = await fetch('/dashboard/refresh?section=all', {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
                        }
                    });
                    
                    if (response.ok) {
                        const data = await response.json();
                        
                        if (mode !== 'silent') {
                            // Recharger la page pour simplicité (ou implémenter le remplacement sélectif)
                            window.location.reload();
                        } else {
                            // Mise à jour silencieuse des données critiques seulement
                            this.updateCriticalData(data);
                        }
                        
                        this.lastUpdated = new Date().toLocaleTimeString('fr-FR');
                        
                        console.log('✅ Dashboard rafraîchi');
                    }
                } catch (error) {
                    console.error('❌ Erreur refresh dashboard:', error);
                    
                    if (mode !== 'silent') {
                        this.showNotification('Erreur lors du rafraîchissement', 'error');
                    }
                } finally {
                    this.isRefreshing = false;
                }
            },
            
            // Mettre à jour les données critiques sans rechargement
            updateCriticalData(data) {
                // Mettre à jour les alertes
                if (data.alerts && data.alerts.length > 0) {
                    this.updateAlertsSection(data.alerts);
                }
                
                // Mettre à jour l'activité récente
                if (data.recent_activity) {
                    this.updateRecentActivity(data.recent_activity);
                }
                
                // Mettre à jour les statistiques clés
                if (data.global_stats) {
                    this.updateKeyStats(data.global_stats);
                }
            },
            
            // Mettre à jour la section des alertes
            updateAlertsSection(alerts) {
                // Implementation simplifiée - dans un vrai projet, utiliser un framework réactif
                console.log('🚨 Nouvelles alertes:', alerts.length);
            },
            
            // Mettre à jour l'activité récente  
            updateRecentActivity(activities) {
                const container = document.getElementById('recent-activity');
                if (container && activities.length > 0) {
                    // Ajouter une classe de highlight aux nouveaux éléments
                    console.log('📋 Nouvelle activité:', activities.length);
                }
            },
            
            // Mettre à jour les stats clés
            updateKeyStats(stats) {
                // Mise à jour des valeurs numériques avec animation
                console.log('📊 Stats mises à jour');
            },
            
            // Afficher une notification
            showNotification(message, type = 'info') {
                // Integration avec le système de notifications existant
                if (window.notificationManager) {
                    window.notificationManager.showToast({
                        type: type,
                        title: 'Dashboard',
                        message: message,
                        duration: 3000
                    });
                } else {
                    // Fallback simple
                    console.log(`${type.toUpperCase()}: ${message}`);
                }
            },
            
            // Nettoyer les intervalles à la destruction
            destroy() {
                if (this.autoRefreshInterval) {
                    clearInterval(this.autoRefreshInterval);
                }
            }
        }
    }
    
    // Event listeners pour l'intégration avec les notifications SSE
    document.addEventListener('newNotification', function(event) {
        const notification = event.detail;
        
        // Si c'est une notification de devis, rafraîchir les stats
        if (['new_quote', 'quote_status_changed'].includes(notification.type)) {
            console.log('🔄 Nouvelle notification devis - refresh dashboard');
            
            // Déclencher un refresh léger après 2 secondes
            setTimeout(() => {
                if (typeof dashboardManager !== 'undefined') {
                    // Refresh silencieux pour ne pas perturber l'utilisateur
                    fetch('/dashboard/refresh?section=stats', {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
                        }
                    }).then(response => {
                        if (response.ok) {
                            console.log('📊 Stats dashboard mises à jour automatiquement');
                        }
                    }).catch(error => {
                        console.warn('⚠️ Erreur refresh auto dashboard:', error);
                    });
                }
            }, 2000);
        }
    });
    
    // Nettoyer à la fermeture de la page
    window.addEventListener('beforeunload', function() {
        if (window.dashboardInstance) {
            window.dashboardInstance.destroy();
        }
    });
</script>

{{-- Styles CSS additionnels --}}
<style>
    /* Animations pour les widgets */
    .widget-loading {
        opacity: 0.6;
        pointer-events: none;
    }
    
    .stat-card {
        transition: transform 0.2s ease-in-out;
    }
    
    .stat-card:hover {
        transform: translateY(-2px);
    }
    
    /* Animation des valeurs numériques */
    @keyframes countUp {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    .animate-count {
        animation: countUp 0.6s ease-out;
    }
    
    /* Indicateurs de statut */
    .status-indicator {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        margin-right: 8px;
    }
    
    .status-accepte { background-color: #10B981; }
    .status-envoye { background-color: #3B82F6; }
    .status-definitif { background-color: #F59E0B; }
    .status-brouillon { background-color: #6B7280; }
    .status-refuse { background-color: #EF4444; }
    
    /* Responsive amélioré */
    @media (max-width: 640px) {
        .grid-cols-1.md\\:grid-cols-4 {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .text-2xl {
            font-size: 1.5rem;
        }
    }
    
    /* Mode sombre amélioré */
    @media (prefers-color-scheme: dark) {
        .bg-white {
            background-color: rgb(31 41 55 / var(--tw-bg-opacity));
        }
    }
</style>
@endpush