{{-- resources/views/cutting-fees/show.blade.php --}}
@extends('layouts.app')

@section('title', 'Forfait Découpe - ' . $cuttingFee->material->name . ' ' . $cuttingFee->thickness_range)
@section('meta_description', 'Détails du forfait de découpe laser pour ' . $cuttingFee->material->name)

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Forfaits Découpe', 'url' => route('cutting-fees.index')],
        ['label' => $cuttingFee->material->name . ' ' . $cuttingFee->thickness_range, 'url' => '#']
    ];
@endphp

@push('head-scripts')
<style>
    .info-card {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 12px;
        box-shadow: 0 4px 25px -2px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
    }
    
    .dark .info-card {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }
    
    .info-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 35px -2px rgba(0, 0, 0, 0.15);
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
    
    .material-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.5rem 1rem;
        border-radius: 50px;
        font-weight: 600;
        font-size: 0.875rem;
        border: 2px solid;
    }
    
    .status-active {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
        border-color: #10b981;
    }
    
    .status-inactive {
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        color: white;
        border-color: #ef4444;
    }
    
    .conflict-card {
        border-left: 4px solid #f59e0b;
        background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
    }
    
    .dark .conflict-card {
        background: linear-gradient(135deg, #451a03 0%, #78350f 100%);
        border-left-color: #f59e0b;
    }
    
    .fade-in {
        animation: fadeIn 0.5s ease-in;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>
@endpush

@section('content')
<div class="space-y-6">
    
    {{-- Header --}}
    <div class="info-card p-6 fade-in">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center space-x-4">
                <div class="w-16 h-16 rounded-full border-4 border-white shadow-lg flex items-center justify-center text-white font-bold text-xl"
                     style="background-color: {{ $cuttingFee->material->color_code ?? '#6b7280' }}">
                    {{ substr($cuttingFee->material->name, 0, 2) }}
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">
                        {{ $cuttingFee->material->name }}
                    </h1>
                    <p class="text-lg text-gray-600 dark:text-gray-400">
                        Plage {{ $cuttingFee->thickness_range }}
                    </p>
                    <div class="mt-2">
                        <span class="material-badge {{ $cuttingFee->active ? 'status-active' : 'status-inactive' }}">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                @if($cuttingFee->active)
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                @else
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                @endif
                            </svg>
                            {{ $cuttingFee->active ? 'Actif' : 'Inactif' }}
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="mt-6 lg:mt-0 flex items-center space-x-3">
                <a href="{{ route('cutting-fees.edit', $cuttingFee) }}" 
                   class="flex items-center space-x-2 px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-white rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                    <span>Modifier</span>
                </a>
                <a href="{{ route('cutting-fees.index') }}" 
                   class="flex items-center space-x-2 px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    <span>Retour à la liste</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Statistiques d'usage --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="stat-card rounded-lg p-6 text-white fade-in" style="animation-delay: 0.1s">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-bold">{{ number_format($usageStats['total_usage']) }}</p>
                    <p class="text-sm opacity-90">Utilisations totales</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div class="stat-card rounded-lg p-6 text-white fade-in" style="animation-delay: 0.2s">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-bold">{{ number_format($usageStats['recent_usage']) }}</p>
                    <p class="text-sm opacity-90">Utilisations (30 derniers jours)</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div class="stat-card rounded-lg p-6 text-white fade-in" style="animation-delay: 0.3s">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xl font-bold">{{ number_format($usageStats['total_revenue'], 0, ',', ' ') }} FCFA</p>
                    <p class="text-sm opacity-90">Chiffre d'affaires généré</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Détails du forfait --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Informations principales --}}
        <div class="info-card p-6 fade-in" style="animation-delay: 0.4s">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-4 flex items-center">
                <svg class="w-5 h-5 mr-2 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                Informations du Forfait
            </h2>
            
            <div class="space-y-4">
                <div class="flex justify-between items-center py-2 border-b border-gray-200 dark:border-gray-700">
                    <span class="text-gray-600 dark:text-gray-400">Matériau</span>
                    <div class="flex items-center">
                        <div class="w-4 h-4 rounded-full mr-2 border"
                             style="background-color: {{ $cuttingFee->material->color_code ?? '#6b7280' }}"></div>
                        <span class="font-medium text-gray-900 dark:text-white">
                            {{ $cuttingFee->material->name }} ({{ $cuttingFee->material->slug }})
                        </span>
                    </div>
                </div>

                <div class="flex justify-between items-center py-2 border-b border-gray-200 dark:border-gray-700">
                    <span class="text-gray-600 dark:text-gray-400">Épaisseur minimale</span>
                    <span class="font-medium text-gray-900 dark:text-white">{{ $cuttingFee->thickness_from }} mm</span>
                </div>

                <div class="flex justify-between items-center py-2 border-b border-gray-200 dark:border-gray-700">
                    <span class="text-gray-600 dark:text-gray-400">Épaisseur maximale</span>
                    <span class="font-medium text-gray-900 dark:text-white">{{ $cuttingFee->thickness_to }} mm</span>
                </div>

                <div class="flex justify-between items-center py-2 border-b border-gray-200 dark:border-gray-700">
                    <span class="text-gray-600 dark:text-gray-400">Montant du forfait</span>
                    <span class="font-bold text-lg text-green-600 dark:text-green-400">
                        {{ number_format($cuttingFee->fee_amount, 0, ',', ' ') }} FCFA HT
                    </span>
                </div>

                <div class="flex justify-between items-center py-2 border-b border-gray-200 dark:border-gray-700">
                    <span class="text-gray-600 dark:text-gray-400">Statut</span>
                    <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full {{ $cuttingFee->active ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300' : 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300' }}">
                        {{ $cuttingFee->active ? 'Actif' : 'Inactif' }}
                    </span>
                </div>

                @if($cuttingFee->notes)
                    <div class="pt-4">
                        <h3 class="text-sm font-medium text-gray-600 dark:text-gray-400 mb-2">Notes</h3>
                        <p class="text-gray-900 dark:text-white bg-gray-50 dark:bg-gray-800 p-3 rounded-lg">
                            {{ $cuttingFee->notes }}
                        </p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Période de validité --}}
        <div class="info-card p-6 fade-in" style="animation-delay: 0.5s">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-4 flex items-center">
                <svg class="w-5 h-5 mr-2 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
                Période de Validité
            </h2>
            
            <div class="space-y-4">
                <div class="flex justify-between items-center py-2 border-b border-gray-200 dark:border-gray-700">
                    <span class="text-gray-600 dark:text-gray-400">Date de début</span>
                    <span class="font-medium text-gray-900 dark:text-white">
                        {{ $cuttingFee->effective_from->format('d/m/Y') }}
                    </span>
                </div>

                <div class="flex justify-between items-center py-2 border-b border-gray-200 dark:border-gray-700">
                    <span class="text-gray-600 dark:text-gray-400">Date de fin</span>
                    <span class="font-medium text-gray-900 dark:text-white">
                        @if($cuttingFee->effective_until)
                            {{ $cuttingFee->effective_until->format('d/m/Y') }}
                        @else
                            <span class="text-green-600 dark:text-green-400">Pas de limite</span>
                        @endif
                    </span>
                </div>

                <div class="flex justify-between items-center py-2 border-b border-gray-200 dark:border-gray-700">
                    <span class="text-gray-600 dark:text-gray-400">Durée de validité</span>
                    <span class="font-medium text-gray-900 dark:text-white">
                        @if($cuttingFee->effective_until)
                            {{ $cuttingFee->effective_from->diffInDays($cuttingFee->effective_until) }} jours
                        @else
                            <span class="text-green-600 dark:text-green-400">Illimitée</span>
                        @endif
                    </span>
                </div>

                <div class="flex justify-between items-center py-2">
                    <span class="text-gray-600 dark:text-gray-400">Créé le</span>
                    <span class="font-medium text-gray-900 dark:text-white">
                        {{ $cuttingFee->created_at->format('d/m/Y à H:i') }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Conflits potentiels --}}
    @if($conflicts && $conflicts->count() > 0)
        <div class="conflict-card p-6 rounded-lg fade-in" style="animation-delay: 0.6s">
            <h2 class="text-xl font-bold text-yellow-800 dark:text-yellow-200 mb-4 flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.314 15.5c-.77.833.192 2.5 1.732 2.5z"></path>
                </svg>
                Conflits Potentiels Détectés
            </h2>

            <div class="space-y-3">
                @foreach($conflicts as $conflict)
                    <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-yellow-200 dark:border-yellow-800">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="font-medium text-gray-900 dark:text-white">
                                    {{ $conflict->material->name }} - {{ $conflict->thickness_range }}
                                </h3>
                                <p class="text-sm text-gray-600 dark:text-gray-400">
                                    Forfait: {{ number_format($conflict->fee_amount, 0, ',', ' ') }} FCFA HT
                                </p>
                            </div>
                            <div class="text-right">
                                <a href="{{ route('cutting-fees.show', $conflict) }}" 
                                   class="text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-200">
                                    Voir détails
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 p-3 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg">
                <p class="text-sm text-yellow-800 dark:text-yellow-200">
                    <strong>Attention:</strong> Des forfaits avec des plages d'épaisseur qui se chevauchent ont été détectés. 
                    Cela peut créer des ambiguïtés lors de la tarification. Vérifiez les plages d'épaisseur.
                </p>
            </div>
        </div>
    @endif

    {{-- Actions supplémentaires --}}
    <div class="flex flex-col sm:flex-row gap-4 fade-in" style="animation-delay: 0.7s">
        <div class="info-card p-4 flex-1">
            <h3 class="font-medium text-gray-900 dark:text-white mb-2">Actions rapides</h3>
            <div class="flex flex-wrap gap-2">
                @if($cuttingFee->active)
                    <button class="px-3 py-1 text-sm bg-red-100 text-red-800 hover:bg-red-200 dark:bg-red-900/20 dark:text-red-300 dark:hover:bg-red-900/40 rounded-lg transition-colors">
                        Désactiver
                    </button>
                @else
                    <button class="px-3 py-1 text-sm bg-green-100 text-green-800 hover:bg-green-200 dark:bg-green-900/20 dark:text-green-300 dark:hover:bg-green-900/40 rounded-lg transition-colors">
                        Activer
                    </button>
                @endif
                <button class="px-3 py-1 text-sm bg-blue-100 text-blue-800 hover:bg-blue-200 dark:bg-blue-900/20 dark:text-blue-300 dark:hover:bg-blue-900/40 rounded-lg transition-colors">
                    Dupliquer
                </button>
                <button class="px-3 py-1 text-sm bg-gray-100 text-gray-800 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 rounded-lg transition-colors">
                    Historique
                </button>
            </div>
        </div>
        
        <div class="info-card p-4 flex-1">
            <h3 class="font-medium text-gray-900 dark:text-white mb-2">Informations système</h3>
            <div class="text-sm text-gray-600 dark:text-gray-400 space-y-1">
                <p>ID: {{ $cuttingFee->id }}</p>
                <p>Dernière modification: {{ $cuttingFee->updated_at->diffForHumans() }}</p>
                @if($usageStats['total_usage'] > 0)
                    <p class="text-green-600 dark:text-green-400">✓ Utilisé dans {{ $usageStats['total_usage'] }} devis</p>
                @else
                    <p class="text-yellow-600 dark:text-yellow-400">⚠ Pas encore utilisé</p>
                @endif
            </div>
        </div>
    </div>

</div>
@endsection