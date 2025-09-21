{{-- resources/views/activity-logs/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Journal d\'Activité')

{{-- Remplacer le contenu de @push('styles') par : --}}

@push('styles')
<style>
    .filter-chip {
        transition: all 0.2s ease;
        transform: scale(1);
    }
    
    .filter-chip:hover {
        transform: scale(1.05);
    }
    
    [x-cloak] { 
        display: none !important; 
    }
    
    .animate-slide-in {
        animation: slideIn 0.3s ease-out;
    }
    
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>
@endpush

{{-- REMPLACER tout le contenu après @section('content') par : --}}

@section('content')
    <div class="space-y-6" x-data="activityLogsIndex()" x-init="init()">
        
        {{-- Header avec statistiques --}}
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            {{-- Titre principal --}}
            <div class="lg:col-span-2">
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Journal d'Activité</h1>
                <p class="mt-2 text-gray-600 dark:text-gray-400">
                    Traçabilité complète des actions sur la plateforme
                </p>
            </div>
            
            {{-- Statistiques rapides --}}
            <div class="lg:col-span-2 grid grid-cols-2 gap-4">
                <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <div class="p-2 bg-blue-100 dark:bg-blue-900/30 rounded-lg">
                            <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total']) }}</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Total activités</p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <div class="p-2 bg-green-100 dark:bg-green-900/30 rounded-lg">
                            <svg class="w-5 h-5 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['today']) }}</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Aujourd'hui</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Actions principales --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center space-x-3">
                {{-- Bouton toggle filtres --}}
                <button @click="showFilters = !showFilters" 
                        class="flex items-center space-x-2 px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                    </svg>
                    <span>Filtres</span>
                    <span x-show="activeFilters.length > 0" 
                        class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300"
                        x-text="activeFilters.length"></span>
                </button>
            </div>
            
            <div class="mt-4 lg:mt-0 flex items-center space-x-3">
                {{-- Bouton export --}}
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" 
                            class="flex items-center space-x-2 px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <span>Exporter</span>
                    </button>
                </div>
                
                {{-- Bouton actualiser --}}
                <button @click="refreshData()" 
                        class="flex items-center space-x-2 px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    <span>Actualiser</span>
                </button>
            </div>
        </div>

        {{-- Panneau de filtres (copier la structure des filtres de quotes) --}}
        <div x-show="showFilters" 
            x-transition
            class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
                {{-- Filtres adaptés aux activités --}}
                <div class="lg:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Recherche
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                        </div>
                        <input type="text" 
                            x-model="filters.search"
                            @input.debounce.300ms="applyFilters()"
                            placeholder="Description, utilisateur..."
                            class="block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Utilisateur
                    </label>
                    <select x-model="filters.user_id" 
                            @change="applyFilters()"
                            class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Tous les utilisateurs</option>
                        @foreach($filterData['users'] as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Type d'action
                    </label>
                    <select x-model="filters.event" 
                            @change="applyFilters()"
                            class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Toutes les actions</option>
                        @foreach($filterData['events'] as $event)
                            <option value="{{ $event['value'] }}">{{ $event['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        {{-- Liste des activités en cartes élégantes --}}
        {{-- REMPLACER la section "Liste des activités en cartes élégantes" par : --}}

        {{-- Liste des activités en cartes élégantes --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
            {{-- Header de la liste --}}
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        Activités récentes
                    </h3>
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        <span x-text="filteredActivities.length"></span> résultat(s) sur {{ $activities->total() }} au total
                    </div>
                </div>
            </div>

            {{-- Loading state --}}
            <div x-show="isLoading" class="p-6 text-center">
                <div class="flex items-center justify-center space-x-2">
                    <svg class="w-5 h-5 animate-spin text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    <span class="text-gray-600 dark:text-gray-400">Chargement...</span>
                </div>
            </div>

            {{-- Liste des activités --}}
            <div x-show="!isLoading && paginatedActivities.length > 0" class="divide-y divide-gray-200 dark:divide-gray-700">
                <template x-for="activity in paginatedActivities" :key="activity.id">
                    <div class="p-6 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                        <div class="flex items-start space-x-4">
                            {{-- Avatar/Icône dynamique --}}
                            <div class="flex-shrink-0">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center"
                                    :class="{
                                        'bg-green-100 dark:bg-green-900/30': activity.event === 'created',
                                        'bg-yellow-100 dark:bg-yellow-900/30': activity.event === 'updated', 
                                        'bg-red-100 dark:bg-red-900/30': activity.event === 'deleted',
                                        'bg-blue-100 dark:bg-blue-900/30': !['created', 'updated', 'deleted'].includes(activity.event)
                                    }">
                                    {{-- Icône Création --}}
                                    <svg x-show="activity.event === 'created'" class="w-5 h-5 text-green-600 dark:text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd"></path>
                                    </svg>
                                    {{-- Icône Modification --}}
                                    <svg x-show="activity.event === 'updated'" class="w-5 h-5 text-yellow-600 dark:text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z"></path>
                                    </svg>
                                    {{-- Icône Suppression --}}
                                    <svg x-show="activity.event === 'deleted'" class="w-5 h-5 text-red-600 dark:text-red-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z" clip-rule="evenodd"></path>
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                                    </svg>
                                    {{-- Icône par défaut --}}
                                    <svg x-show="!['created', 'updated', 'deleted'].includes(activity.event)" class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                                    </svg>
                                </div>
                            </div>

                            {{-- Contenu principal --}}
                            <div class="flex-1 min-w-0">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        {{-- Description principale --}}
                                        <p class="text-sm font-semibold text-gray-900 dark:text-white" x-text="activity.description"></p>
                                        
                                        {{-- Métadonnées --}}
                                        <div class="mt-2 flex items-center space-x-3 text-sm text-gray-500 dark:text-gray-400">
                                            {{-- Badge action --}}
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                                                :class="getBadgeColorClass(activity.event)"
                                                x-text="getEventLabel(activity.event)"></span>
                                            
                                            {{-- Séparateur --}}
                                            <span>•</span>
                                            
                                            {{-- Utilisateur avec email --}}
                                            <div class="flex items-center space-x-1">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                                </svg>
                                                <span x-text="activity.causer_name"></span>
                                                <span x-show="activity.causer_email" class="text-gray-400">
                                                    (<span x-text="activity.causer_email"></span>)
                                                </span>
                                            </div>
                                            
                                            {{-- Type d'élément --}}
                                            <template x-if="activity.subject_type">
                                                <div class="flex items-center space-x-1">
                                                    <span>•</span>
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4-8-4m16 0v10l-8 4-8-4V7"></path>
                                                    </svg>
                                                    <span x-text="activity.subject_type?.split('\\\\').pop() || 'Système'"></span>
                                                </div>
                                            </template>
                                        </div>
                                        
                                        {{-- Propriétés importantes --}}
                                        <div class="mt-2 flex flex-wrap gap-2">
                                            <template x-if="activity.properties?.quote_number">
                                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-medium bg-blue-50 text-blue-700 dark:bg-blue-900/20 dark:text-blue-300">
                                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                                    </svg>
                                                    <span x-text="activity.properties.quote_number"></span>
                                                </span>
                                            </template>
                                            
                                            <template x-if="activity.properties?.client_name">
                                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-medium bg-green-50 text-green-700 dark:bg-green-900/20 dark:text-green-300">
                                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                                    </svg>
                                                    <span x-text="activity.properties.client_name"></span>
                                                </span>
                                            </template>
                                            
                                            <template x-if="activity.properties?.total_ttc">
                                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-medium bg-yellow-50 text-yellow-700 dark:bg-yellow-900/20 dark:text-yellow-300">
                                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                                    </svg>
                                                    <span x-text="new Intl.NumberFormat('fr-FR').format(activity.properties.total_ttc) + ' FCFA'"></span>
                                                </span>
                                            </template>
                                        </div>
                                    </div>
                                    
                                    {{-- Actions et temps --}}
                                    <div class="flex items-center space-x-3 ml-4">
                                        {{-- Temps en français --}}
                                        <div class="text-right">
                                            <time class="text-sm font-medium text-gray-900 dark:text-white" 
                                                x-text="formatTimeFrench(activity.created_at)"></time>
                                            <div class="text-xs text-gray-500 dark:text-gray-400" 
                                                x-text="new Date(activity.created_at).toLocaleDateString('fr-FR', { 
                                                    day: '2-digit', 
                                                    month: '2-digit', 
                                                    year: 'numeric',
                                                    hour: '2-digit',
                                                    minute: '2-digit'
                                                })"></div>
                                        </div>
                                        
                                        {{-- Bouton détails --}}
                                        <a :href="activity.url" 
                                        class="inline-flex items-center p-2 text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-200 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                            </svg>
                                            <span class="sr-only">Voir détails</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
            
            {{-- État vide --}}
            <div x-show="!isLoading && paginatedActivities.length === 0" class="p-12 text-center">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                </svg>
                <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Aucune activité trouvée</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    <span x-show="activeFilters.length === 0">Aucune activité n'a encore été enregistrée.</span>
                    <span x-show="activeFilters.length > 0">Essayez de modifier vos critères de recherche.</span>
                </p>
            </div>
            
            {{-- Pagination --}}
            <div x-show="!isLoading && totalPages > 1" class="px-6 py-4 border-t border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                <div class="flex items-center justify-between">
                    <div class="text-sm text-gray-700 dark:text-gray-300">
                        Affichage de 
                        <span class="font-medium" x-text="((currentPage - 1) * perPage) + 1"></span>
                        à 
                        <span class="font-medium" x-text="Math.min(currentPage * perPage, filteredActivities.length)"></span>
                        sur 
                        <span class="font-medium" x-text="filteredActivities.length"></span>
                        résultats
                    </div>
                    
                    <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
                        <button @click="previousPage()" 
                                :disabled="currentPage === 1"
                                class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm font-medium text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                            </svg>
                        </button>
                        
                        <template x-for="page in visiblePages" :key="page">
                            <button @click="goToPage(page)" 
                                    :class="page === currentPage ? 'bg-blue-50 border-blue-500 text-blue-600 dark:bg-blue-900/20 dark:border-blue-400 dark:text-blue-300' : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-600 dark:text-gray-400 dark:hover:bg-gray-700'"
                                    class="relative inline-flex items-center px-4 py-2 border text-sm font-medium"
                                    x-text="page"></button>
                        </template>
                        
                        <button @click="nextPage()" 
                                :disabled="currentPage === totalPages"
                                class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm font-medium text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"></path>
                            </svg>
                        </button>
                    </nav>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
{{-- Ajouter ce script avant @endsection --}}





{{-- REMPLACER tout le script Alpine.js par : --}}

@php
    $activitiesData = $activities->map(function($activity) {
        return [
            'id' => $activity->id,
            'description' => $activity->description,
            'event' => $activity->event,
            'subject_type' => $activity->subject_type,
            'causer_name' => $activity->causer?->name ?? 'Système',
            'causer_email' => $activity->causer?->email ?? null,
            'created_at' => $activity->created_at->toISOString(),
            'created_at_french' => $activity->created_at->diffForHumans(),
            'properties' => $activity->properties,
            'url' => route('activity-logs.show', $activity),
        ];
    })->values();
@endphp

<script>
    function activityLogsIndex() {
        return {
            // Données des activités depuis la base
            allActivities: @json($activitiesData),
            
            // Données filtrées et paginées
            filteredActivities: [],
            paginatedActivities: [],
            
            // État des filtres
            filters: {
                search: '{{ request("search") }}',
                user_id: '{{ request("user_id") }}',
                event: '{{ request("event") }}',
                model_type: '{{ request("model_type") }}',
                period: '{{ request("period") }}',
            },
            
            // Affichage des filtres
            showFilters: {{ request()->hasAny(['search', 'user_id', 'event', 'model_type', 'period']) ? 'true' : 'false' }},
            
            // Pagination
            currentPage: 1,
            perPage: 10,
            totalPages: 0,
            
            // Filtres actifs calculés
            activeFilters: [],
            
            // Loading state
            isLoading: false,
            
            // Initialisation
            init() {
                this.applyFilters();
            },
            
            // Application des filtres (SANS actualisation)
            applyFilters() {
                this.isLoading = true;
                
                let filtered = [...this.allActivities];
                
                // Recherche textuelle
                if (this.filters.search) {
                    const search = this.filters.search.toLowerCase();
                    filtered = filtered.filter(activity => 
                        activity.description.toLowerCase().includes(search) ||
                        activity.causer_name.toLowerCase().includes(search) ||
                        (activity.causer_email && activity.causer_email.toLowerCase().includes(search))
                    );
                }
                
                // Filtre utilisateur
                if (this.filters.user_id) {
                    // Charger via AJAX si nécessaire, pour l'instant on filtre par nom
                    const userSelect = document.querySelector('select[x-model="filters.user_id"]');
                    const selectedOption = userSelect?.querySelector(`option[value="${this.filters.user_id}"]`);
                    const userName = selectedOption?.textContent;
                    
                    if (userName) {
                        filtered = filtered.filter(activity => activity.causer_name === userName);
                    }
                }
                
                // Filtre événement
                if (this.filters.event) {
                    filtered = filtered.filter(activity => activity.event === this.filters.event);
                }
                
                // Filtre type de modèle
                if (this.filters.model_type) {
                    const modelMapping = {
                        'devis': 'App\\Models\\Quote',
                        'client': 'App\\Models\\Client',
                        'utilisateur': 'App\\Models\\User',
                    };
                    
                    if (modelMapping[this.filters.model_type]) {
                        filtered = filtered.filter(activity => 
                            activity.subject_type === modelMapping[this.filters.model_type]
                        );
                    }
                }
                
                this.filteredActivities = filtered;
                this.updateActiveFilters();
                this.updatePagination();
                this.isLoading = false;
            },
            
            // Mise à jour de la pagination
            updatePagination() {
                this.totalPages = Math.ceil(this.filteredActivities.length / this.perPage);
                this.currentPage = Math.min(this.currentPage, this.totalPages || 1);
                
                const start = (this.currentPage - 1) * this.perPage;
                const end = start + this.perPage;
                this.paginatedActivities = this.filteredActivities.slice(start, end);
            },
            
            // Navigation pagination
            goToPage(page) {
                this.currentPage = page;
                this.updatePagination();
            },
            
            previousPage() {
                if (this.currentPage > 1) {
                    this.currentPage--;
                    this.updatePagination();
                }
            },
            
            nextPage() {
                if (this.currentPage < this.totalPages) {
                    this.currentPage++;
                    this.updatePagination();
                }
            },
            
            get visiblePages() {
                const pages = [];
                const start = Math.max(1, this.currentPage - 2);
                const end = Math.min(this.totalPages, this.currentPage + 2);
                
                for (let i = start; i <= end; i++) {
                    pages.push(i);
                }
                
                return pages;
            },
            
            // Mise à jour des filtres actifs
            updateActiveFilters() {
                this.activeFilters = [];
                
                if (this.filters.search) {
                    this.activeFilters.push({
                        key: 'search',
                        label: `Recherche: "${this.filters.search}"`
                    });
                }
                
                if (this.filters.user_id) {
                    const userSelect = document.querySelector('select[x-model="filters.user_id"]');
                    const selectedOption = userSelect?.querySelector(`option[value="${this.filters.user_id}"]`);
                    if (selectedOption) {
                        this.activeFilters.push({
                            key: 'user_id',
                            label: `Utilisateur: ${selectedOption.textContent}`
                        });
                    }
                }
                
                if (this.filters.event) {
                    const eventLabels = {
                        'created': 'Création',
                        'updated': 'Modification',
                        'deleted': 'Suppression'
                    };
                    
                    this.activeFilters.push({
                        key: 'event',
                        label: `Action: ${eventLabels[this.filters.event] || this.filters.event}`
                    });
                }
                
                if (this.filters.model_type) {
                    const typeLabels = {
                        'devis': 'Devis',
                        'client': 'Clients',
                        'utilisateur': 'Utilisateurs'
                    };
                    
                    this.activeFilters.push({
                        key: 'model_type',
                        label: `Type: ${typeLabels[this.filters.model_type] || this.filters.model_type}`
                    });
                }
            },
            
            // Suppression d'un filtre
            removeFilter(key) {
                this.filters[key] = '';
                this.applyFilters();
            },
            
            // Réinitialisation des filtres
            clearFilters() {
                this.filters = {
                    search: '',
                    user_id: '',
                    event: '',
                    model_type: '',
                    period: '',
                };
                this.applyFilters();
            },
            
            // Actualisation des données via AJAX
            async refreshData() {
                this.isLoading = true;
                
                try {
                    const response = await fetch('{{ route("activity-logs.api") }}', {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    
                    if (response.ok) {
                        const data = await response.json();
                        this.allActivities = data.data;
                        this.applyFilters();
                        
                        if (window.showSuccessToast) {
                            window.showSuccessToast('Actualisation', 'Données mises à jour');
                        }
                    }
                } catch (error) {
                    console.error('Erreur actualisation:', error);
                    if (window.showErrorToast) {
                        window.showErrorToast('Erreur', 'Impossible de actualiser les données');
                    }
                }
                
                this.isLoading = false;
            },
            
            // Utilitaires
            getEventLabel(event) {
                const labels = {
                    'created': 'Création',
                    'updated': 'Modification',
                    'deleted': 'Suppression',
                    'restored': 'Restauration'
                };
                return labels[event] || ucfirst(event || 'Action');
            },
            
            getEventIcon(event) {
                const icons = {
                    'created': 'plus',
                    'updated': 'edit',
                    'deleted': 'trash',
                    'restored': 'refresh'
                };
                return icons[event] || 'info';
            },
            
            getEventColorClass(event) {
                const colors = {
                    'created': 'text-green-600',
                    'updated': 'text-yellow-600',
                    'deleted': 'text-red-600',
                    'restored': 'text-blue-600'
                };
                return colors[event] || 'text-gray-600';
            },
            
            getBadgeColorClass(event) {
                const colors = {
                    'created': 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
                    'updated': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
                    'deleted': 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
                    'restored': 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300'
                };
                return colors[event] || 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300';
            },
            
            // Format temps en français
            formatTimeFrench(isoString) {
                const date = new Date(isoString);
                const now = new Date();
                const diffMs = now - date;
                const diffMins = Math.floor(diffMs / 60000);
                const diffHours = Math.floor(diffMs / 3600000);
                const diffDays = Math.floor(diffMs / 86400000);
                
                if (diffMins < 1) return 'à l\'instant';
                if (diffMins < 60) return `il y a ${diffMins} minute${diffMins > 1 ? 's' : ''}`;
                if (diffHours < 24) return `il y a ${diffHours} heure${diffHours > 1 ? 's' : ''}`;
                if (diffDays < 7) return `il y a ${diffDays} jour${diffDays > 1 ? 's' : ''}`;
                if (diffDays < 30) return `il y a ${Math.floor(diffDays / 7)} semaine${Math.floor(diffDays / 7) > 1 ? 's' : ''}`;
                return `il y a ${Math.floor(diffDays / 30)} mois`;
            }
        }
    }
</script>


@endpush