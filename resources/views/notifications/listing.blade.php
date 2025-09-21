@extends('layouts.app')

@section('title', 'Notifications')

@push('head-scripts')
<style>
    .table-container {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 12px;
        box-shadow: 0 4px 25px -2px rgba(0, 0, 0, 0.1);
    }
    
    .dark .table-container {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }
    
    .filter-chip {
        transition: all 0.2s ease;
        transform: scale(1);
    }
    
    .filter-chip:hover {
        transform: scale(1.05);
    }
    
    .notification-row {
        transition: all 0.2s ease;
    }
    
    .notification-row:hover {
        background-color: rgba(59, 130, 246, 0.05);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }
    
    .dark .notification-row:hover {
        background-color: rgba(59, 130, 246, 0.1);
    }

    .notification-unread {
        background-color: rgba(59, 130, 246, 0.05);
        border-left: 4px solid #3b82f6;
    }
    
    .dark .notification-unread {
        background-color: rgba(59, 130, 246, 0.1);
    }

    [x-cloak] { 
        display: none !important; 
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

@section('content')
<div class="space-y-6" x-data="notificationsIndex()" x-init="init()">
    
    {{-- Header avec statistiques --}}
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        {{-- Titre principal --}}
        <div class="lg:col-span-2">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Mes Notifications</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-400">
                <span x-text="filteredNotifications.length"></span> notifications affichées sur <span x-text="notifications.length"></span> au total
            </p>
        </div>
        
        {{-- Statistiques rapides --}}
        <div class="lg:col-span-2 grid grid-cols-2 gap-4">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center">
                    <div class="p-2 bg-blue-100 dark:bg-blue-900/30 rounded-lg">
                        <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-2xl font-bold text-gray-900 dark:text-white" x-text="notifications.length"></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Total</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center">
                    <div class="p-2 bg-orange-100 dark:bg-orange-900/30 rounded-lg">
                        <svg class="w-5 h-5 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-2xl font-bold text-gray-900 dark:text-white" x-text="unreadCount"></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Non lues</p>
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
            {{-- Bouton marquer toutes comme lues --}}
            <button x-show="unreadCount > 0" 
                    @click="markAllAsRead()"
                    class="flex items-center space-x-2 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                <span>Marquer toutes comme lues (<span x-text="unreadCount"></span>)</span>
            </button>
            
            {{-- Bouton actualiser --}}
            <button @click="loadNotifications()" 
                    :disabled="isLoading"
                    class="flex items-center space-x-2 px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors disabled:opacity-50">
                <svg class="w-4 h-4" :class="{ 'animate-spin': isLoading }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
                <span x-text="isLoading ? 'Actualisation...' : 'Actualiser'"></span>
            </button>
        </div>
    </div>

    {{-- Filtres et recherche --}}
    <div x-show="showFilters" 
         x-transition
         class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
            {{-- Recherche globale --}}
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
                           placeholder="Message, numéro devis, client..."
                           class="block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            {{-- Filtre statut lecture --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Statut
                </label>
                <select x-model="filters.readStatus" 
                        @change="applyFilters()"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Tous les statuts</option>
                    <option value="unread">📌 Non lues</option>
                    <option value="read">✅ Lues</option>
                </select>
            </div>

            {{-- Filtre urgence --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Urgence
                </label>
                <select x-model="filters.urgency" 
                        @change="applyFilters()"
                        class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Toutes les urgences</option>
                    <option value="critical">🚨 Critique</option>
                    <option value="urgent">⚠️ Urgent</option>
                    <option value="normal">📋 Normal</option>
                </select>
            </div>
        </div>

        {{-- Filtres de date --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Date de début
                </label>
                <input type="date" 
                       x-model="filters.dateFrom"
                       @change="applyFilters()"
                       class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Date de fin
                </label>
                <input type="date" 
                       x-model="filters.dateTo"
                       @change="applyFilters()"
                       class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="flex items-end">
                <button @click="clearFilters()" 
                        class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Réinitialiser
                </button>
            </div>
        </div>

        {{-- Filtres actifs --}}
        <div x-show="activeFilters.length > 0" 
             x-transition
             class="flex flex-wrap gap-2">
            <template x-for="filter in activeFilters" :key="filter.key">
                <span class="filter-chip inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300">
                    <span x-text="filter.label"></span>
                    <button @click="removeFilter(filter.key)" class="ml-2 text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-200">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                        </svg>
                    </button>
                </span>
            </template>
        </div>
    </div>

    {{-- Actions en lot --}}
    <div x-show="selectedNotifications.length > 0" 
         x-transition
         class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-xl p-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <span class="text-sm font-medium text-blue-900 dark:text-blue-300">
                    <span x-text="selectedNotifications.length"></span> notification(s) sélectionnée(s)
                </span>
            </div>
            <div class="flex space-x-2">
                <button @click="bulkMarkAsRead()" 
                        class="px-3 py-1 text-sm text-green-700 bg-green-100 hover:bg-green-200 dark:bg-green-900/20 dark:text-green-400 dark:hover:bg-green-900/40 rounded-lg transition-colors">
                    ✅ Marquer comme lues
                </button>
                <button @click="bulkMarkAsUnread()" 
                        class="px-3 py-1 text-sm text-yellow-700 bg-yellow-100 hover:bg-yellow-200 dark:bg-yellow-900/20 dark:text-yellow-400 dark:hover:bg-yellow-900/40 rounded-lg transition-colors">
                    📌 Marquer comme non lues
                </button>
                <button @click="bulkDelete()" 
                        class="px-3 py-1 text-sm text-red-700 bg-red-100 hover:bg-red-200 dark:bg-red-900/20 dark:text-red-400 dark:hover:bg-red-900/40 rounded-lg transition-colors">
                    🗑️ Supprimer
                </button>
                <button @click="clearSelection()" 
                        class="px-3 py-1 text-sm text-gray-700 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 rounded-lg transition-colors">
                    Annuler
                </button>
            </div>
        </div>
    </div>

    {{-- Liste des notifications --}}
    <div class="table-container overflow-hidden">
        
        {{-- Message de chargement --}}
        <div x-show="isLoading" class="text-center py-12">
            <svg class="animate-spin mx-auto h-8 w-8 text-blue-600" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <p class="mt-2 text-gray-600 dark:text-gray-400">Chargement des notifications...</p>
        </div>

        {{-- Table --}}
        <div x-show="!isLoading" class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-6 py-3 text-left">
                            <label class="flex items-center">
                                <input type="checkbox" 
                                       :checked="selectedNotifications.length === filteredNotifications.length && filteredNotifications.length > 0"
                                       @change="toggleSelectAll()"
                                       class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            </label>
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Type
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Message
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Urgence
                        </th>
                        <th @click="sortBy('created_at')" 
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:text-gray-700 dark:hover:text-gray-200">
                            <div class="flex items-center space-x-1">
                                <span>Date</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"></path>
                                </svg>
                            </div>
                        </th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    <template x-for="notification in paginatedNotifications" :key="notification.id">
                        <tr class="notification-row" 
                            :class="{ 'notification-unread': !notification.read_at }">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <label class="flex items-center">
                                    <input type="checkbox" 
                                           :value="notification.id"
                                           x-model="selectedNotifications"
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                </label>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <span class="text-2xl mr-3" x-text="getTypeIcon(notification.type)"></span>
                                    <div>
                                        <div class="text-sm font-medium text-gray-900 dark:text-white" x-text="getTypeLabel(notification.type)"></div>
                                        <div class="text-sm text-gray-500 dark:text-gray-400" x-text="notification.data?.quote_number || ''"></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900 dark:text-white font-medium" x-text="notification.data?.message || 'Aucun message'"></div>
                                <div class="text-sm text-gray-500 dark:text-gray-400" x-text="notification.data?.client_name || ''"></div>
                                <div x-show="notification.data?.formatted_amount" class="text-sm font-medium text-green-600 dark:text-green-400" x-text="notification.data?.formatted_amount || ''"></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" 
                                      :class="getUrgencyBadgeClass(notification.urgency)"
                                      x-text="getUrgencyLabel(notification.urgency)"></span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                <div x-text="formatDate(notification.created_at)"></div>
                                <div class="text-xs" x-text="formatRelativeTime(notification.created_at)"></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex items-center justify-end space-x-2">
                                    <a x-show="notification.action_url" 
                                       :href="notification.action_url" 
                                       @click="markAsRead(notification.id)"
                                       class="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-200">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>
                                    <button x-show="!notification.read_at" 
                                            @click="markAsRead(notification.id)"
                                            class="text-green-600 hover:text-green-900 dark:text-green-400 dark:hover:text-green-200">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                    </button>
                                    <button @click="deleteNotification(notification.id)"
                                        class="text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-200">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        
        {{-- Message liste vide --}}
        <div x-show="filteredNotifications.length === 0 && !isLoading" 
             class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5z"></path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Aucune notification trouvée</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                <span x-show="!hasActiveFilters()">Vous n'avez pas encore de notifications.</span>
                <span x-show="hasActiveFilters()">Essayez de modifier vos filtres de recherche.</span>
            </p>
        </div>
    </div>

    {{-- Pagination --}}
    <div x-show="filteredNotifications.length > perPage && !isLoading" 
         x-transition
         class="flex items-center justify-between px-4 py-3 bg-white dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 sm:px-6 rounded-xl border border-gray-200 dark:border-gray-700">
        <div class="flex-1 flex justify-between sm:hidden">
            <button @click="previousPage()" 
                    :disabled="currentPage === 1"
                    class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                Précédent
            </button>
            <button @click="nextPage()" 
                    :disabled="currentPage === totalPages"
                    class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                Suivant
            </button>
        </div>
        <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
            <div>
                <p class="text-sm text-gray-700 dark:text-gray-300">
                    Affichage de 
                    <span class="font-medium" x-text="((currentPage - 1) * perPage) + 1"></span>
                    à 
                    <span class="font-medium" x-text="Math.min(currentPage * perPage, filteredNotifications.length)"></span>
                    sur 
                    <span class="font-medium" x-text="filteredNotifications.length"></span>
                    résultats
                </p>
            </div>
            <div>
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

{{-- Script Alpine.js --}}
<script>
    function notificationsIndex() {
        return {
            // Données des notifications
            notifications: [],
            
            // État de chargement
            isLoading: true,
            
            // État des filtres
            filters: {
                search: '',
                readStatus: '',
                urgency: '',
                dateFrom: '',
                dateTo: ''
            },
            
            // Affichage des filtres
            showFilters: false,
            
            // État de tri
            sortField: 'created_at',
            sortDirection: 'desc',
            
            // État de pagination
            currentPage: 1,
            perPage: 15,
            
            // Sélection
            selectedNotifications: [],
            
            // Données calculées
            filteredNotifications: [],
            paginatedNotifications: [],
            totalPages: 0,
            activeFilters: [],
            
            // Statistiques
            get unreadCount() {
                return this.notifications.filter(n => !n.read_at).length;
            },
            
            // Initialisation
            async init() {
                await this.loadNotifications();
            },
            
            // Chargement des notifications
            async loadNotifications() {
                this.isLoading = true;
                
                try {
                    const response = await fetch('/notifications', {
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        }
                    });
                    
                    if (response.ok) {
                        const data = await response.json();
                        this.notifications = data.notifications || [];
                        this.applyFilters();
                    } else {
                        console.error('Erreur lors du chargement des notifications');
                    }
                } catch (error) {
                    console.error('Erreur de connexion:', error);
                } finally {
                    this.isLoading = false;
                }
            },
            
            // Application des filtres
            applyFilters() {
                let filtered = [...this.notifications];
                
                // Recherche textuelle
                if (this.filters.search) {
                    const search = this.filters.search.toLowerCase();
                    filtered = filtered.filter(notification => 
                        (notification.data?.message || '').toLowerCase().includes(search) ||
                        (notification.data?.quote_number || '').toLowerCase().includes(search) ||
                        (notification.data?.client_name || '').toLowerCase().includes(search) ||
                        notification.type.toLowerCase().includes(search)
                    );
                }
                
                // Filtre statut lecture
                if (this.filters.readStatus) {
                    if (this.filters.readStatus === 'unread') {
                        filtered = filtered.filter(notification => !notification.read_at);
                    } else if (this.filters.readStatus === 'read') {
                        filtered = filtered.filter(notification => notification.read_at);
                    }
                }
                
                // Filtre urgence
                if (this.filters.urgency) {
                    filtered = filtered.filter(notification => notification.urgency === this.filters.urgency);
                }
                
                // Filtres de date
                if (this.filters.dateFrom) {
                    filtered = filtered.filter(notification => new Date(notification.created_at) >= new Date(this.filters.dateFrom));
                }
                
                if (this.filters.dateTo) {
                    filtered = filtered.filter(notification => new Date(notification.created_at) <= new Date(this.filters.dateTo));
                }
                
                // Tri
                filtered.sort((a, b) => {
                    let aVal = a[this.sortField];
                    let bVal = b[this.sortField];
                    
                    if (this.sortField === 'created_at') {
                        aVal = new Date(aVal);
                        bVal = new Date(bVal);
                    }
                    
                    if (this.sortDirection === 'asc') {
                        return aVal > bVal ? 1 : -1;
                    } else {
                        return aVal < bVal ? 1 : -1;
                    }
                });
                
                this.filteredNotifications = filtered;
                this.updateActiveFilters();
                this.updatePagination();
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
                
                if (this.filters.readStatus) {
                    const statusLabels = {
                        'unread': 'Non lues',
                        'read': 'Lues'
                    };
                    this.activeFilters.push({
                        key: 'readStatus',
                        label: `Statut: ${statusLabels[this.filters.readStatus]}`
                    });
                }
                
                if (this.filters.urgency) {
                    this.activeFilters.push({
                        key: 'urgency',
                        label: `Urgence: ${this.getUrgencyLabel(this.filters.urgency)}`
                    });
                }
                
                if (this.filters.dateFrom) {
                    this.activeFilters.push({
                        key: 'dateFrom',
                        label: `Depuis: ${this.formatDate(this.filters.dateFrom)}`
                    });
                }
                
                if (this.filters.dateTo) {
                    this.activeFilters.push({
                        key: 'dateTo',
                        label: `Jusqu'à: ${this.formatDate(this.filters.dateTo)}`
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
                    readStatus: '',
                    urgency: '',
                    dateFrom: '',
                    dateTo: ''
                };
                this.applyFilters();
            },
            
            // Vérification si des filtres sont actifs
            hasActiveFilters() {
                return this.activeFilters.length > 0;
            },
            
            // Tri
            sortBy(field) {
                if (this.sortField === field) {
                    this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
                } else {
                    this.sortField = field;
                    this.sortDirection = 'desc';
                }
                this.applyFilters();
            },
            
            // Pagination
            updatePagination() {
                this.totalPages = Math.ceil(this.filteredNotifications.length / this.perPage);
                this.currentPage = Math.min(this.currentPage, this.totalPages || 1);
                
                const start = (this.currentPage - 1) * this.perPage;
                const end = start + this.perPage;
                this.paginatedNotifications = this.filteredNotifications.slice(start, end);
            },
            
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
            
            // Sélection
            toggleSelectAll() {
                if (this.selectedNotifications.length === this.filteredNotifications.length) {
                    this.selectedNotifications = [];
                } else {
                    this.selectedNotifications = this.filteredNotifications.map(notification => notification.id);
                }
            },
            
            clearSelection() {
                this.selectedNotifications = [];
            },
            
            // Actions
            async markAsRead(notificationId) {
                try {
                    const response = await fetch(`/notifications/${notificationId}/read`, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        }
                    });
                    
                    if (response.ok) {
                        // Mettre à jour localement
                        const notification = this.notifications.find(n => n.id === notificationId);
                        if (notification) {
                            notification.read_at = new Date().toISOString();
                        }
                        this.applyFilters();
                    }
                } catch (error) {
                    console.error('Erreur lors du marquage comme lue:', error);
                }
            },
            
            async markAllAsRead() {
                try {
                    const response = await fetch('/notifications/mark-all-read', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        }
                    });
                    
                    if (response.ok) {
                        // Mettre à jour toutes les notifications localement
                        this.notifications.forEach(notification => {
                            if (!notification.read_at) {
                                notification.read_at = new Date().toISOString();
                            }
                        });
                        this.applyFilters();
                        
                        if (window.showSuccessToast) {
                            window.showSuccessToast('Succès', 'Toutes les notifications ont été marquées comme lues');
                        }
                    }
                } catch (error) {
                    console.error('Erreur lors du marquage groupé:', error);
                }
            },
            
            async deleteNotification(notificationId) {
                if (!confirm('Êtes-vous sûr de vouloir supprimer cette notification ?')) {
                    return;
                }
                
                try {
                    const response = await fetch(`/notifications/${notificationId}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        }
                    });
                    
                    if (response.ok) {
                        // Retirer de la liste locale
                        this.notifications = this.notifications.filter(n => n.id !== notificationId);
                        this.applyFilters();
                        
                        if (window.showSuccessToast) {
                            window.showSuccessToast('Succès', 'Notification supprimée');
                        }
                    }
                } catch (error) {
                    console.error('Erreur lors de la suppression:', error);
                }
            },
            
            // Actions en lot
            async bulkMarkAsRead() {
                if (this.selectedNotifications.length === 0) return;
                
                try {
                    const response = await fetch('/notifications/bulk-action', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({
                            action: 'mark_read',
                            selected_ids: this.selectedNotifications
                        })
                    });
                    
                    if (response.ok) {
                        // Mettre à jour localement
                        this.notifications.forEach(notification => {
                            if (this.selectedNotifications.includes(notification.id)) {
                                notification.read_at = new Date().toISOString();
                            }
                        });
                        this.selectedNotifications = [];
                        this.applyFilters();
                    }
                } catch (error) {
                    console.error('Erreur lors du marquage groupé:', error);
                }
            },
            
            async bulkMarkAsUnread() {
                if (this.selectedNotifications.length === 0) return;
                
                try {
                    const response = await fetch('/notifications/bulk-action', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({
                            action: 'mark_unread',
                            selected_ids: this.selectedNotifications
                        })
                    });
                    
                    if (response.ok) {
                        // Mettre à jour localement
                        this.notifications.forEach(notification => {
                            if (this.selectedNotifications.includes(notification.id)) {
                                notification.read_at = null;
                            }
                        });
                        this.selectedNotifications = [];
                        this.applyFilters();
                    }
                } catch (error) {
                    console.error('Erreur lors du marquage groupé:', error);
                }
            },
            
            async bulkDelete() {
                if (this.selectedNotifications.length === 0) return;
                
                if (!confirm(`Êtes-vous sûr de vouloir supprimer ${this.selectedNotifications.length} notification(s) ?`)) {
                    return;
                }
                
                try {
                    const response = await fetch('/notifications/bulk-action', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({
                            action: 'delete',
                            selected_ids: this.selectedNotifications
                        })
                    });
                    
                    if (response.ok) {
                        // Retirer de la liste locale
                        this.notifications = this.notifications.filter(n => !this.selectedNotifications.includes(n.id));
                        this.selectedNotifications = [];
                        this.applyFilters();
                        
                        if (window.showSuccessToast) {
                            window.showSuccessToast('Succès', 'Notifications supprimées');
                        }
                    }
                } catch (error) {
                    console.error('Erreur lors de la suppression groupée:', error);
                }
            },
            
            // Utilitaires
            formatDate(dateString) {
                return new Date(dateString).toLocaleDateString('fr-FR');
            },
            
            formatRelativeTime(dateString) {
                const date = new Date(dateString);
                const now = new Date();
                const diffTime = Math.abs(now - date);
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                
                if (diffDays === 1) return 'Il y a 1 jour';
                if (diffDays < 7) return `Il y a ${diffDays} jours`;
                if (diffDays < 30) return `Il y a ${Math.ceil(diffDays / 7)} semaines`;
                return `Il y a ${Math.ceil(diffDays / 30)} mois`;
            },
            
            getTypeIcon(type) {
                const icons = {
                    'new_quote': '💼',
                    'quote_updated': '✏️',
                    'quote_status_changed': '🔄',
                    'demande_conge_soumise': '📅',
                    'courrier_recu': '📨',
                    'paiement_effectue': '💰'
                };
                return icons[type] || '🔔';
            },
            
            getTypeLabel(type) {
                const labels = {
                    'new_quote': 'Nouveau devis',
                    'quote_updated': 'Devis modifié',
                    'quote_status_changed': 'Statut changé',
                    'demande_conge_soumise': 'Demande congé',
                    'courrier_recu': 'Courrier reçu',
                    'paiement_effectue': 'Paiement effectué'
                };
                return labels[type] || 'Notification';
            },
            
            getUrgencyLabel(urgency) {
                const labels = {
                    'critical': '🚨 Critique',
                    'urgent': '⚠️ Urgent',
                    'normal': '📋 Normal'
                };
                return labels[urgency] || '📋 Normal';
            },
            
            getUrgencyBadgeClass(urgency) {
                const classes = {
                    'critical': 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
                    'urgent': 'bg-orange-100 text-orange-800 dark:bg-orange-900/20 dark:text-orange-300',
                    'normal': 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300'
                };
                return classes[urgency] || 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300';
            }
        }
    }
</script>
@endsection