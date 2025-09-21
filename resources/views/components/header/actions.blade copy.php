{{-- 
    Composant: Actions Header Finales DYM
    Version élégante qui fonctionne
--}}

@php
    $user = auth()->user();
    $notifCount = $user ? $user->unreadNotifications->count() : 0;
@endphp

<div class="flex items-center space-x-2" x-data="headerActions({{ $notifCount }})" x-init="init()">
    
    {{-- Recherche Élégante --}}
    <div class="relative" @click.away="closeSearch()">
        {{-- Bouton recherche --}}
        <button @click="toggleSearch()" 
                @keydown.window.ctrl.k.prevent="openSearch()"
                @keydown.window.cmd.k.prevent="openSearch()"
                class="flex items-center px-3 py-2 text-sm border rounded-lg transition-all duration-200 dym-text-muted hover:dym-text-primary dym-border hover:dym-bg-tertiary dym-focus"
                style="min-width: 160px;">
            
            {{-- Icône recherche (emoji de fallback) --}}
            <span class="mr-2" style="font-size: 16px;">🔍</span>
            
            <span class="flex-1 text-left">Rechercher...</span>
            
            <kbd class="hidden lg:inline-flex items-center px-2 py-0.5 text-xs font-medium rounded border dym-text-muted dym-bg-tertiary dym-border">
                ⌘K
            </kbd>
        </button>
        
        {{-- Panel de recherche --}}
        <div x-show="searchOpen" 
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="absolute top-full left-0 mt-2 w-96 rounded-lg shadow-xl border dym-card"
             style="z-index: 9999;">
            
            {{-- Header --}}
            <div class="p-4 border-b dym-border">
                <div class="relative">
                    <span class="absolute left-3 top-1/2 transform -translate-y-1/2" style="font-size: 16px;">🔍</span>
                    <input x-ref="searchInput"
                           x-model="searchQuery"
                           @input.debounce.300ms="performSearch()"
                           @keydown.escape="closeSearch()"
                           placeholder="Rechercher devis, clients, matériaux..."
                           class="w-full pl-10 pr-4 py-2 border rounded-lg transition-colors dym-bg-tertiary dym-text-primary dym-border dym-focus"
                           style="outline: none;">
                </div>
            </div>
            
            {{-- Résultats --}}
            <div class="max-h-60 overflow-y-auto dym-scrollbar">
                {{-- Loading --}}
                <div x-show="searchLoading" class="flex items-center justify-center p-6">
                    <div class="animate-spin rounded-full h-5 w-5 border-2 border-current border-t-transparent" style="color: var(--dym-primary);"></div>
                    <span class="ml-2 text-sm dym-text-muted">Recherche...</span>
                </div>
                
                {{-- État initial --}}
                <div x-show="!searchLoading && searchQuery.length === 0" class="p-6">
                    <div class="space-y-3">
                        <div class="text-xs font-medium uppercase tracking-wide dym-text-muted">Recherche rapide</div>
                        <div class="space-y-2">
                            <div class="flex items-center text-sm dym-text-secondary">
                                <span class="mr-3">📄</span> Devis et factures
                            </div>
                            <div class="flex items-center text-sm dym-text-secondary">
                                <span class="mr-3">👥</span> Clients et entreprises
                            </div>
                            <div class="flex items-center text-sm dym-text-secondary">
                                <span class="mr-3">🔧</span> Matériaux et tarifs
                            </div>
                        </div>
                    </div>
                </div>
                
                {{-- Résultats --}}
                <div x-show="!searchLoading && searchResults.length > 0" class="p-2">
                    <template x-for="result in searchResults" :key="result.id">
                        <div @click="goToResult(result.url)"
                             class="flex items-center p-3 rounded-lg cursor-pointer transition-colors hover:dym-bg-tertiary">
                            <span class="mr-3" style="font-size: 20px;" x-text="result.icon"></span>
                            <div class="flex-1">
                                <div class="text-sm font-medium dym-text-primary" x-text="result.title"></div>
                                <div class="text-xs dym-text-muted" x-text="result.subtitle"></div>
                            </div>
                            <div class="text-xs uppercase tracking-wide dym-text-muted" x-text="result.type"></div>
                        </div>
                    </template>
                </div>
                
                {{-- Aucun résultat --}}
                <div x-show="!searchLoading && searchQuery.length > 0 && searchResults.length === 0" class="p-6 text-center">
                    <span style="font-size: 32px;">🔍</span>
                    <p class="text-sm dym-text-muted mt-2">Aucun résultat trouvé</p>
                </div>
            </div>
        </div>
    </div>
    
    {{-- Notifications Élégantes --}}
    <div class="relative" @click.away="closeNotifications()">
        {{-- Bouton notifications --}}
        <button @click="toggleNotifications()" 
                class="relative p-2.5 rounded-lg transition-colors duration-200 dym-text-muted hover:dym-text-primary hover:dym-bg-tertiary dym-focus">
            
            {{-- Icône cloche (emoji de fallback) --}}
            <span style="font-size: 18px;">🔔</span>
            
            {{-- Badge compteur --}}
            <span x-show="notificationCount > 0" 
                x-cloak
                x-transition
                class="absolute -top-1 -right-1 inline-flex items-center justify-center min-w-[1.25rem] h-5 text-xs font-medium text-white bg-red-500 rounded-full"
                x-text="notificationCount > 99 ? '99+' : notificationCount">
            </span>
        </button>
        
        {{-- Panel notifications --}}
        <div x-show="notificationsOpen" 
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="absolute right-0 mt-2 w-80 rounded-lg shadow-xl border dym-card"
             style="z-index: 9999;">
            
            {{-- Header --}}
            <div class="flex items-center justify-between p-4 border-b dym-border">
                <div class="flex items-center space-x-2">
                    <span style="font-size: 16px;">🔔</span>
                    <h3 class="font-medium dym-text-primary">Notifications</h3>
                    <span x-show="notificationCount > 0" 
                          class="px-2 py-0.5 text-xs font-medium bg-blue-100 text-blue-800 rounded-full"
                          x-text="notificationCount">
                    </span>
                </div>
                <button @click="closeNotifications()" 
                        class="p-1 rounded transition-colors hover:dym-bg-tertiary">
                    <span style="font-size: 14px;">❌</span>
                </button>
            </div>
            
            {{-- Liste notifications --}}
            <div class="max-h-64 overflow-y-auto dym-scrollbar">
                {{-- Loading --}}
                <div x-show="notificationsLoading" class="flex items-center justify-center p-6">
                    <div class="animate-spin rounded-full h-5 w-5 border-2 border-current border-t-transparent" style="color: var(--dym-primary);"></div>
                    <span class="ml-2 text-sm dym-text-muted">Chargement...</span>
                </div>
                
                {{-- Notifications --}}
                <div x-show="!notificationsLoading && notifications.length > 0" class="divide-y dym-border">
                    <template x-for="notification in notifications" :key="notification.id">
                        <div class="p-4 cursor-pointer transition-colors hover:dym-bg-tertiary"
                             @click="markAsRead(notification.id)">
                            <div class="flex items-start space-x-3">
                                <span style="font-size: 20px;">📢</span>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium dym-text-primary" x-text="notification.title"></p>
                                    <p class="text-xs dym-text-muted mt-1" x-text="notification.message"></p>
                                    <p class="text-xs dym-text-muted mt-1" x-text="formatTime(notification.created_at)"></p>
                                </div>
                                <div x-show="!notification.read_at" 
                                     class="w-2 h-2 bg-red-500 rounded-full"></div>
                            </div>
                        </div>
                    </template>
                </div>
                
                {{-- État vide --}}
                <div x-show="!notificationsLoading && notifications.length === 0" class="p-6 text-center">
                    <span style="font-size: 32px;">🔔</span>
                    <p class="text-sm dym-text-muted mt-2">Aucune notification</p>
                    <p class="text-xs dym-text-muted mt-1">Vous êtes à jour ! 🎉</p>
                </div>
            </div>
            
            {{-- Footer --}}
            <div x-show="notifications.length > 0" class="p-3 border-t text-center dym-border">
                <a href="/notifications" class="text-sm font-medium transition-colors" style="color: var(--dym-primary);">
                    Voir toutes les notifications →
                </a>
            </div>
        </div>
    </div>
    
    {{-- Dark Mode Élégant --}}
   <button @click="darkMode = !darkMode"
        class="p-2.5 rounded-lg transition-colors duration-200 dym-text-muted hover:dym-text-primary hover:dym-bg-tertiary dym-focus">
        <span x-show="!darkMode" x-cloak style="font-size: 18px;">🌙</span>
        <span x-show="darkMode" x-cloak style="font-size: 18px;">☀️</span>
    </button>
</div>

{{-- Script Alpine.js --}}
<script>
// function headerActions(initialNotifCount = 0) {
//     return {
//         // Recherche
//         searchOpen: false,
//         searchQuery: '',
//         searchResults: [],
//         searchLoading: false,
        
//         // Notifications  
//         notificationsOpen: false,
//         notifications: [],
//         notificationsLoading: false,
//         notificationCount: initialNotifCount,
        
//         // Dark mode
//         darkMode: localStorage.getItem('dym-theme') === 'dark',
        
//         init() {
//             console.log('🎯 Header actions DYM initialisé');
            
//             // Raccourcis clavier
//             document.addEventListener('keydown', (e) => {
//                 if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
//                     e.preventDefault();
//                     this.openSearch();
//                 }
//             });
            
//             // Watcher dark mode
//             this.$watch('darkMode', val => {
//                 localStorage.setItem('dym-theme', val ? 'dark' : 'light');
//                 document.documentElement.classList.toggle('dark', val);
//             });
//         },
        
//         // === RECHERCHE ===
//         toggleSearch() {
//             this.searchOpen = !this.searchOpen;
//             if (this.searchOpen) {
//                 this.$nextTick(() => this.$refs.searchInput?.focus());
//             }
//         },
        
//         openSearch() {
//             this.searchOpen = true;
//             this.$nextTick(() => this.$refs.searchInput?.focus());
//         },
        
//         closeSearch() {
//             this.searchOpen = false;
//             this.searchQuery = '';
//             this.searchResults = [];
//         },
        
//         async performSearch() {
//             if (this.searchQuery.length < 2) {
//                 this.searchResults = [];
//                 return;
//             }
            
//             this.searchLoading = true;
            
//             setTimeout(() => {
//                 this.searchResults = [
//                     { 
//                         id: 1, 
//                         title: 'Devis DV-2025-001', 
//                         subtitle: 'Client SODECI - 150,000 FCFA',
//                         type: 'devis', 
//                         icon: '📄',
//                         url: '/quotes/1' 
//                     },
//                     { 
//                         id: 2, 
//                         title: 'SODECI', 
//                         subtitle: 'Entreprise - Abidjan Plateau',
//                         type: 'client', 
//                         icon: '👥',
//                         url: '/clients/1' 
//                     },
//                     { 
//                         id: 3, 
//                         title: 'Acier noir 2mm', 
//                         subtitle: 'Matériau - 12,500 FCFA/feuille',
//                         type: 'matériau', 
//                         icon: '🔧',
//                         url: '/materials/1' 
//                     }
//                 ];
//                 this.searchLoading = false;
//             }, 400);
//         },
        
//         goToResult(url) {
//             if (url) {
//                 window.location.href = url;
//             }
//         },
        
//         // === NOTIFICATIONS ===
//         toggleNotifications() {
//             this.notificationsOpen = !this.notificationsOpen;
//             if (this.notificationsOpen && this.notifications.length === 0) {
//                 this.loadNotifications();
//             }
//         },
        
//         closeNotifications() {
//             this.notificationsOpen = false;
//         },
        
//         async loadNotifications() {
//             this.notificationsLoading = true;
            
//             setTimeout(() => {
//                 this.notifications = [
//                     {
//                         id: 1,
//                         title: 'Nouveau devis créé',
//                         message: 'Le devis DV-2025-001 pour SODECI a été créé avec succès',
//                         created_at: new Date().toISOString(),
//                         read_at: null
//                     },
//                     {
//                         id: 2,
//                         title: 'Client ajouté',
//                         message: 'Nouveau client "ORANGE CI" ajouté au système',
//                         created_at: new Date(Date.now() - 3600000).toISOString(),
//                         read_at: null
//                     },
//                     {
//                         id: 3,
//                         title: 'Devis accepté',
//                         message: 'Le devis DV-2025-000 a été accepté par le client',
//                         created_at: new Date(Date.now() - 7200000).toISOString(),
//                         read_at: new Date().toISOString()
//                     }
//                 ];
//                 this.notificationsLoading = false;
//             }, 500);
//         },
        
//         async markAsRead(notificationId) {
//             const notification = this.notifications.find(n => n.id === notificationId);
//             if (notification && !notification.read_at) {
//                 notification.read_at = new Date().toISOString();
//                 this.notificationCount = Math.max(0, this.notificationCount - 1);
//             }
//         },
        
//         formatTime(timestamp) {
//             const time = new Date(timestamp);
//             const now = new Date();
//             const diff = now - time;
//             const minutes = Math.floor(diff / 60000);
            
//             if (minutes < 1) return 'À l\'instant';
//             if (minutes < 60) return `${minutes}m`;
            
//             const hours = Math.floor(minutes / 60);
//             if (hours < 24) return `${hours}h`;
            
//             const days = Math.floor(hours / 24);
//             return `${days}j`;
//         }
//     }
// }

function headerActions(initialNotifCount = 0) {
    return {
        // Recherche
        searchOpen: false,
        searchQuery: '',
        searchResults: [],
        searchLoading: false,
        
        // Notifications  
        notificationsOpen: false,
        notifications: [],
        notificationsLoading: false,
        notificationCount: initialNotifCount,
        
        // Dark mode
        darkMode: localStorage.getItem('dym-theme') === 'dark',
        
        // États d'erreur
        notificationError: null,
        searchError: null,
        
        init() {
            console.log('🎯 Header actions DYM initialisé');
            
            // Raccourcis clavier
            document.addEventListener('keydown', (e) => {
                if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                    e.preventDefault();
                    this.openSearch();
                }
            });
            
            // Watcher dark mode
            this.$watch('darkMode', val => {
                localStorage.setItem('dym-theme', val ? 'dark' : 'light');
                document.documentElement.classList.toggle('dark', val);
            });
            
            // Mettre à jour le compteur périodiquement
            this.startNotificationCounterUpdate();
        },
        
        // === GESTION D'ERREUR ===
        handleApiError(error, context) {
            console.error(`Erreur API ${context}:`, error);
            
            if (context === 'notifications') {
                this.notificationError = 'Erreur de chargement des notifications';
                setTimeout(() => this.notificationError = null, 3000);
            } else if (context === 'search') {
                this.searchError = 'Erreur de recherche';
                setTimeout(() => this.searchError = null, 3000);
            }
        },
        
        // === RECHERCHE (reste factice pour l'instant) ===
        toggleSearch() {
            this.searchOpen = !this.searchOpen;
            if (this.searchOpen) {
                this.$nextTick(() => this.$refs.searchInput?.focus());
            }
        },
        
        openSearch() {
            this.searchOpen = true;
            this.$nextTick(() => this.$refs.searchInput?.focus());
        },
        
        closeSearch() {
            this.searchOpen = false;
            this.searchQuery = '';
            this.searchResults = [];
            this.searchError = null;
        },
        
        async performSearch() {
            if (this.searchQuery.length < 2) {
                this.searchResults = [];
                return;
            }
            
            this.searchLoading = true;
            this.searchError = null;
            
            try {
                // TODO: Implémenter vraie recherche quand ready
                setTimeout(() => {
                    this.searchResults = [
                        { 
                            id: 1, 
                            title: 'Devis DV-2025-001', 
                            subtitle: 'Client SODECI - 150,000 FCFA',
                            type: 'devis', 
                            icon: '📄',
                            url: '/quotes/1' 
                        },
                        { 
                            id: 2, 
                            title: 'SODECI', 
                            subtitle: 'Entreprise - Abidjan Plateau',
                            type: 'client', 
                            icon: '👥',
                            url: '/clients/1' 
                        },
                        { 
                            id: 3, 
                            title: 'Acier noir 2mm', 
                            subtitle: 'Matériau - 12,500 FCFA/feuille',
                            type: 'matériau', 
                            icon: '🔧',
                            url: '/materials/1' 
                        }
                    ];
                    this.searchLoading = false;
                }, 400);
                
            } catch (error) {
                this.handleApiError(error, 'search');
                this.searchLoading = false;
            }
        },
        
        goToResult(url) {
            if (url) {
                window.location.href = url;
            }
        },
        
        // === NOTIFICATIONS AVEC VRAIES APIs ===
        toggleNotifications() {
            this.notificationsOpen = !this.notificationsOpen;
            if (this.notificationsOpen && this.notifications.length === 0) {
                this.loadNotifications();
            }
        },
        
        closeNotifications() {
            this.notificationsOpen = false;
            this.notificationError = null;
        },
        
        async loadNotifications() {
            this.notificationsLoading = true;
            this.notificationError = null;
            
            try {
                const response = await fetch('/notifications?per_page=10', {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                
                const data = await response.json();
                
                // Adapter les données au format attendu par le template
                this.notifications = data.notifications.map(notification => ({
                    id: notification.id,
                    title: notification.title || this.getNotificationTitle(notification.type),
                    message: notification.data?.message || 'Nouvelle notification',
                    created_at: notification.created_at,
                    read_at: notification.read_at,
                    urgency: notification.urgency || 'normal',
                    action_url: notification.action_url,
                    type: notification.type
                }));
                
                // Mettre à jour le compteur avec les données fraîches
                this.notificationCount = data.unread_count || 0;
                
                console.log('✅ Notifications chargées:', this.notifications.length);
                
            } catch (error) {
                this.handleApiError(error, 'notifications');
                console.error('Erreur chargement notifications:', error);
            } finally {
                this.notificationsLoading = false;
            }
        },
        
        async markAsRead(notificationId) {
            try {
                const response = await fetch(`/notifications/${notificationId}/read`, {
                    method: 'PATCH',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                
                const result = await response.json();
                
                if (result.success) {
                    // Mettre à jour la notification dans la liste
                    const notification = this.notifications.find(n => n.id === notificationId);
                    if (notification && !notification.read_at) {
                        notification.read_at = new Date().toISOString();
                        this.notificationCount = Math.max(0, this.notificationCount - 1);
                    }
                    
                    console.log('✅ Notification marquée comme lue:', notificationId);
                }
                
            } catch (error) {
                this.handleApiError(error, 'notifications');
                console.error('Erreur marquage lecture:', error);
            }
        },
        
        async updateNotificationCount() {
            try {
                const response = await fetch('/notifications/unread-count', {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });
                
                if (response.ok) {
                    const data = await response.json();
                    this.notificationCount = data.unread_count || 0;
                }
                
            } catch (error) {
                console.error('Erreur mise à jour compteur:', error);
            }
        },
        
        startNotificationCounterUpdate() {
            // Mettre à jour le compteur toutes les 30 secondes
            setInterval(() => {
                if (!this.notificationsOpen) { // Éviter conflit si panel ouvert
                    this.updateNotificationCount();
                }
            }, 30000);
        },
        
        // === UTILITAIRES ===
        formatTime(timestamp) {
            if (!timestamp) return '';
            
            try {
                const time = new Date(timestamp);
                const now = new Date();
                const diff = now - time;
                const minutes = Math.floor(diff / 60000);
                
                if (minutes < 1) return 'À l\'instant';
                if (minutes < 60) return `${minutes}m`;
                
                const hours = Math.floor(minutes / 60);
                if (hours < 24) return `${hours}h`;
                
                const days = Math.floor(hours / 24);
                return `${days}j`;
            } catch (error) {
                console.error('Erreur formatage temps:', error);
                return 'Récent';
            }
        },
        
        getNotificationTitle(type) {
            const titles = {
                'new_quote': 'Nouveau devis créé',
                'quote_status_changed': 'Statut de devis modifié',
                'quote_needs_approval': 'Devis en attente d\'approbation',
                'dxf_uploaded': 'Fichier DXF uploadé',
                'laser_time_ready': 'Temps laser calculé',
                'quote_expired_soon': 'Devis expire bientôt'
            };
            
            return titles[type] || 'Notification';
        },
        
        getNotificationIcon(type) {
            const icons = {
                'new_quote': '📄',
                'quote_status_changed': '🔄',
                'quote_needs_approval': '⏳',
                'dxf_uploaded': '📁',
                'laser_time_ready': '⚡',
                'quote_expired_soon': '⚠️'
            };
            
            return icons[type] || '📢';
        }
    }
}
</script>