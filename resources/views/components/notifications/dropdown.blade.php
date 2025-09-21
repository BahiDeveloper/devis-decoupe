{{-- 
    Composant: Dropdown Notifications Moderne
    Fichier: resources/views/components/notifications/dropdown.blade.php
    
    Optimisations:
    - Lazy loading des notifications
    - Animations CSS performantes
    - Design moderne avec glassmorphism
    - Micro-interactions fluides
    - Chargement différé du contenu
--}}

@php
    $user = auth()->user();
    $notifCount = $user ? $user->unreadNotifications->count() : 0;
    $hasNotifications = $notifCount > 0;
@endphp

<div class="relative" 
     x-data="notificationDropdown()" 
     x-init="init()"
     @click.away="close()">
     
    {{-- Bouton de notification avec animation --}}
    <button @click="toggle()" 
            :class="{ 'scale-95': isOpen }"
            class="notification-trigger relative p-2.5 rounded-xl text-gray-500 hover:text-gray-700 dark:text-gray-300 dark:hover:text-white 
                   hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 
                   transition-all duration-200 ease-out group">
        
        {{-- Icône cloche avec animation --}}
        <svg class="h-5 w-5 transition-transform duration-200 group-hover:scale-110" 
             :class="{ 'animate-pulse': hasNewNotification }"
             fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 
                     6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 
                     6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 
                     3 0 11-6 0v-1m6 0H9" />
        </svg>

        {{-- Badge de notification modernisé --}}
        @if($hasNotifications)
            <span class="notification-badge absolute -top-1 -right-1 inline-flex items-center justify-center min-w-[1.25rem] h-5 text-xs font-medium leading-none text-white 
                         bg-gradient-to-r from-red-500 to-red-600 rounded-full shadow-lg transform transition-all duration-300 
                         animate-bounce-in group-hover:scale-110"
                  x-show="notificationCount > 0"
                  x-text="notificationCount > 99 ? '99+' : notificationCount"
                  x-transition:enter="transition ease-out duration-300"
                  x-transition:enter-start="opacity-0 scale-0"
                  x-transition:enter-end="opacity-100 scale-100">
            </span>
        @endif
        
        {{-- Indicateur de connexion (petit point) --}}
        <div class="absolute bottom-0 right-0 w-2 h-2 bg-green-400 rounded-full ring-2 ring-white dark:ring-gray-800 
                    transition-opacity duration-200"
             :class="{ 'opacity-100': isConnected, 'opacity-0': !isConnected }"></div>
    </button>

    {{-- Dropdown panel avec glassmorphism --}}
    <div x-show="isOpen"
         x-cloak
         x-transition:enter="notification-enter"
         x-transition:enter-start="notification-enter-start" 
         x-transition:enter-end="notification-enter-end"
         x-transition:leave="notification-leave"
         x-transition:leave-start="notification-leave-start"
         x-transition:leave-end="notification-leave-end"
         class="notification-panel absolute right-0 mt-3 w-96 max-w-sm bg-white/95 dark:bg-gray-800/95 backdrop-blur-xl 
                border border-white/20 dark:border-gray-700/50 rounded-2xl shadow-2xl ring-1 ring-black/5 dark:ring-white/10 z-50 
                overflow-hidden">

        {{-- Header élégant --}}
        <div class="notification-header flex items-center justify-between p-4 bg-gradient-to-r from-blue-50 to-indigo-50 
                    dark:from-gray-700/50 dark:to-gray-600/50 border-b border-gray-200/50 dark:border-gray-600/50">
            <div class="flex items-center space-x-2">
                <div class="w-2 h-2 bg-blue-500 rounded-full animate-pulse"></div>
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-200">
                    Notifications
                </h3>
                <span class="notification-count-badge inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium 
                             bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300"
                      x-show="notificationCount > 0"
                      x-text="notificationCount">
                </span>
            </div>
            
            {{-- Actions rapides --}}
            <div class="flex items-center space-x-2">
                <button @click="markAllAsRead()" 
                        x-show="notificationCount > 0"
                        class="text-xs text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-200 
                               font-medium transition-colors duration-150">
                    Tout marquer lu
                </button>
                <button @click="close()" 
                        class="p-1 rounded-full hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors duration-150">
                    <svg class="w-4 h-4 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Liste des notifications avec lazy loading --}}
        <div class="notification-list max-h-80 overflow-y-auto scrollbar-thin scrollbar-thumb-gray-300 dark:scrollbar-thumb-gray-600 
                    scrollbar-track-transparent">
            
            {{-- Loading state --}}
            <div x-show="isLoading" class="flex items-center justify-center p-8">
                <div class="animate-spin rounded-full h-6 w-6 border-2 border-blue-500 border-t-transparent"></div>
                <span class="ml-2 text-sm text-gray-500 dark:text-gray-400">Chargement...</span>
            </div>
            
            {{-- Notifications list --}}
            <div x-show="!isLoading" class="divide-y divide-gray-100 dark:divide-gray-700/50">
                <template x-for="notification in notifications" :key="notification.id">
                    <div class="notification-item group relative p-4 hover:bg-gray-50/80 dark:hover:bg-gray-700/50 
                                transition-all duration-200 cursor-pointer"
                         @click="markAsRead(notification.id)"
                         :class="{ 'bg-blue-50/50 dark:bg-blue-900/20': !notification.read_at }">
                        
                        {{-- Indicateur non lu --}}
                        <div x-show="!notification.read_at" 
                             class="absolute left-2 top-1/2 transform -translate-y-1/2 w-2 h-2 bg-blue-500 rounded-full"></div>
                        
                        <div class="flex items-start space-x-3 ml-4">
                            {{-- Avatar/Icône de type --}}
                            <div class="flex-shrink-0 w-8 h-8 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 
                                        flex items-center justify-center text-white text-xs font-medium">
                                <span x-text="notification.type_icon || '📢'"></span>
                            </div>
                            
                            {{-- Contenu --}}
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100" 
                                   x-text="notification.title || 'Notification'"></p>
                                <p class="text-xs text-gray-600 dark:text-gray-300 mt-1 line-clamp-2" 
                                   x-text="notification.message"></p>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-2 flex items-center">
                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <span x-text="formatTime(notification.created_at)"></span>
                                </p>
                            </div>
                            
                            {{-- Actions --}}
                            <div class="flex-shrink-0 opacity-0 group-hover:opacity-100 transition-opacity duration-200">
                                <button @click.stop="deleteNotification(notification.id)" 
                                        class="p-1 rounded-full hover:bg-red-100 dark:hover:bg-red-900/30 text-red-500 
                                               hover:text-red-700 dark:hover:text-red-400 transition-colors duration-150">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
                
                {{-- État vide --}}
                <div x-show="!isLoading && notifications.length === 0" 
                     class="flex flex-col items-center justify-center p-8 text-center">
                    <div class="w-12 h-12 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-3">
                        <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                        </svg>
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400 font-medium">Aucune notification</p>
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Vous êtes à jour ! 🎉</p>
                </div>
            </div>
        </div>

        {{-- Footer avec actions --}}
        <div class="notification-footer p-3 bg-gray-50/80 dark:bg-gray-700/50 border-t border-gray-200/50 dark:border-gray-600/50">
            <div class="flex items-center justify-between">
                <button @click="loadMore()" 
                        x-show="hasMore && !isLoadingMore"
                        class="text-xs text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-200 
                               font-medium transition-colors duration-150">
                    Charger plus
                </button>
                
                <div x-show="isLoadingMore" class="flex items-center text-xs text-gray-500">
                    <div class="animate-spin rounded-full h-3 w-3 border border-gray-400 border-t-transparent mr-2"></div>
                    Chargement...
                </div>
                
                <a href="{{ route('notifications.index') }}" 
                   class="text-xs text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-200 
                          font-medium transition-colors duration-150 flex items-center">
                    Voir tout
                    <svg class="w-3 h-3 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>
        </div>
    </div>
</div>

{{-- Styles CSS optimisés --}}
<style>
    /* Animations personnalisées */
    .notification-enter { transition: all 200ms ease-out; }
    .notification-enter-start { opacity: 0; transform: translateY(-8px) scale(0.95); }
    .notification-enter-end { opacity: 1; transform: translateY(0) scale(1); }
    
    .notification-leave { transition: all 150ms ease-in; }
    .notification-leave-start { opacity: 1; transform: translateY(0) scale(1); }
    .notification-leave-end { opacity: 0; transform: translateY(-8px) scale(0.95); }
    
    /* Animation badge */
    @keyframes bounce-in {
        0% { transform: scale(0) rotate(180deg); opacity: 0; }
        50% { transform: scale(1.2) rotate(90deg); opacity: 0.8; }
        100% { transform: scale(1) rotate(0deg); opacity: 1; }
    }
    
    .animate-bounce-in { animation: bounce-in 0.5s ease-out; }
    
    /* Scrollbar personnalisée */
    .scrollbar-thin::-webkit-scrollbar { width: 4px; }
    .scrollbar-thin::-webkit-scrollbar-track { background: transparent; }
    .scrollbar-thin::-webkit-scrollbar-thumb { 
        background-color: rgba(156, 163, 175, 0.5); 
        border-radius: 20px; 
    }
    .dark .scrollbar-thin::-webkit-scrollbar-thumb { 
        background-color: rgba(75, 85, 99, 0.7); 
    }
    
    /* Limitation de lignes */
    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    /* Optimisation des performances */
    .notification-panel { will-change: transform, opacity; }
    .notification-item { will-change: background-color; }
    .notification-trigger { will-change: transform; }
</style>

{{-- Script Alpine.js optimisé --}}
<script>
function notificationDropdown() {
    return {
        isOpen: false,
        isLoading: false,
        isLoadingMore: false,
        isConnected: navigator.onLine,
        hasNewNotification: false,
        notificationCount: {{ $notifCount }},
        notifications: [],
        hasMore: true,
        page: 1,
        
        init() {
            // Charger les notifications initiales
            this.loadNotifications();
            
            // Écouter les changements de connexion
            window.addEventListener('online', () => this.isConnected = true);
            window.addEventListener('offline', () => this.isConnected = false);
            
            // Écouter les nouvelles notifications via SSE ou WebSocket
            this.setupRealtimeNotifications();
        },
        
        toggle() {
            if (this.isOpen) {
                this.close();
            } else {
                this.open();
            }
        },
        
        open() {
            this.isOpen = true;
            if (this.notifications.length === 0) {
                this.loadNotifications();
            }
        },
        
        close() {
            this.isOpen = false;
        },
        
        async loadNotifications() {
            if (this.isLoading) return;
            
            this.isLoading = true;
            try {
                const response = await fetch(`/api/notifications?page=${this.page}&limit=10`);
                const data = await response.json();
                
                if (this.page === 1) {
                    this.notifications = data.notifications || [];
                } else {
                    this.notifications.push(...(data.notifications || []));
                }
                
                this.hasMore = data.hasMore || false;
                this.notificationCount = data.unreadCount || 0;
                
            } catch (error) {
                console.error('Erreur chargement notifications:', error);
            } finally {
                this.isLoading = false;
            }
        },
        
        async loadMore() {
            if (this.isLoadingMore || !this.hasMore) return;
            
            this.isLoadingMore = true;
            this.page++;
            
            try {
                await this.loadNotifications();
            } finally {
                this.isLoadingMore = false;
            }
        },
        
        async markAsRead(notificationId) {
            try {
                await fetch(`/api/notifications/${notificationId}/mark-read`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Content-Type': 'application/json'
                    }
                });
                
                // Mettre à jour localement
                const notification = this.notifications.find(n => n.id === notificationId);
                if (notification && !notification.read_at) {
                    notification.read_at = new Date().toISOString();
                    this.notificationCount = Math.max(0, this.notificationCount - 1);
                }
                
            } catch (error) {
                console.error('Erreur marquage lu:', error);
            }
        },
        
        async markAllAsRead() {
            try {
                await fetch('/api/notifications/mark-all-read', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                
                // Mettre à jour localement
                this.notifications.forEach(n => n.read_at = new Date().toISOString());
                this.notificationCount = 0;
                
            } catch (error) {
                console.error('Erreur marquage tout lu:', error);
            }
        },
        
        async deleteNotification(notificationId) {
            try {
                await fetch(`/api/notifications/${notificationId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                
                // Retirer de la liste
                const index = this.notifications.findIndex(n => n.id === notificationId);
                if (index > -1) {
                    const notification = this.notifications[index];
                    this.notifications.splice(index, 1);
                    
                    if (!notification.read_at) {
                        this.notificationCount = Math.max(0, this.notificationCount - 1);
                    }
                }
                
            } catch (error) {
                console.error('Erreur suppression notification:', error);
            }
        },
        
        formatTime(timestamp) {
            const now = new Date();
            const time = new Date(timestamp);
            const diff = now - time;
            
            const minutes = Math.floor(diff / 60000);
            const hours = Math.floor(diff / 3600000);
            const days = Math.floor(diff / 86400000);
            
            if (minutes < 1) return 'À l\'instant';
            if (minutes < 60) return `${minutes}m`;
            if (hours < 24) return `${hours}h`;
            if (days < 7) return `${days}j`;
            
            return time.toLocaleDateString('fr-FR', { 
                day: 'numeric', 
                month: 'short' 
            });
        },
        
        setupRealtimeNotifications() {
            // Exemple avec Server-Sent Events
            if (typeof EventSource !== 'undefined') {
                const eventSource = new EventSource('/stream/notifications');
                
                eventSource.onmessage = (event) => {
                    const notification = JSON.parse(event.data);
                    this.notifications.unshift(notification);
                    this.notificationCount++;
                    this.hasNewNotification = true;
                    
                    // Réinitialiser l'animation après 3s
                    setTimeout(() => this.hasNewNotification = false, 3000);
                };
                
                eventSource.onerror = () => {
                    console.log('Connexion SSE fermée');
                };
            }
        }
    }
}
</script>