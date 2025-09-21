/**
 * GESTIONNAIRE DE NOTIFICATIONS TEMPS RÉEL
 * 
 * Ce fichier gère les Server-Sent Events (SSE) pour recevoir
 * les notifications en temps réel côté frontend.
 * 
 * À inclure dans votre layout principal (ex: app.blade.php)
 */

class NotificationManager {
    constructor() {
        this.eventSource = null;
        this.isConnected = false;
        this.reconnectAttempts = 0;
        this.maxReconnectAttempts = 5;
        this.reconnectDelay = 3000; // 3 secondes
        this.heartbeatMissed = 0;
        this.maxHeartbeatMissed = 3;
        
        // Éléments DOM
        this.notificationCounter = null;
        this.notificationDropdown = null;
        this.toastContainer = null;
        
        this.init();
    }

    /**
     * Initialiser le gestionnaire de notifications
     */
    init() {
        console.log('🔔 Initialisation du gestionnaire de notifications SSE');
        
        // Créer les éléments UI nécessaires
        this.createUIElements();
        
        // Créer le bouton de contrôle du son (optionnel)
        this.createSoundToggleButton();
        
        // Commencer la connexion SSE
        this.connect();
        
        // Gestionnaires d'événements de la page
        this.setupPageEvents();
        
        // Charger les notifications existantes
        this.loadExistingNotifications();
    }

    /**
     * Créer les éléments UI pour les notifications
     */
    createUIElements() {
        // Créer le conteneur de toasts s'il n'existe pas
        if (!document.getElementById('toast-container')) {
            const toastContainer = document.createElement('div');
            toastContainer.id = 'toast-container';
            toastContainer.className = 'fixed top-4 right-4 z-50 space-y-2';
            document.body.appendChild(toastContainer);
        }
        
        this.toastContainer = document.getElementById('toast-container');
        
        // Récupérer les éléments de notification existants
        this.notificationCounter = document.querySelector('.notification-counter');
        this.notificationDropdown = document.querySelector('.notification-dropdown');
        
        console.log('✅ Éléments UI créés');
    }

    /**
     * Établir la connexion SSE
     */
    connect() {
        if (this.eventSource) {
            this.eventSource.close();
        }

        console.log('🔌 Connexion SSE en cours...');
        
        try {
            // Créer la connexion EventSource
            this.eventSource = new EventSource('/notifications/stream');
            
            // === GESTIONNAIRES D'ÉVÉNEMENTS SSE ===
            
            // Connexion ouverte
            this.eventSource.onopen = (event) => {
                this.onConnectionOpen(event);
            };
            
            // Message reçu
            this.eventSource.onmessage = (event) => {
                this.onMessage(event);
            };
            
            // Événement spécifique "notification"
            this.eventSource.addEventListener('notification', (event) => {
                this.onNotificationEvent(event);
            });
            
            // Erreur de connexion
            this.eventSource.onerror = (event) => {
                this.onError(event);
            };
            
        } catch (error) {
            console.error('❌ Erreur lors de la création de la connexion SSE:', error);
            this.scheduleReconnect();
        }
    }

    /**
     * Gestionnaire d'ouverture de connexion
     */
    onConnectionOpen(event) {
        console.log('✅ Connexion SSE établie');
        this.isConnected = true;
        this.reconnectAttempts = 0;
        this.heartbeatMissed = 0;
        
        // Afficher un indicateur de connexion
        this.showConnectionStatus('connected');
    }

    /**
     * Gestionnaire de message générique
     */
    onMessage(event) {
        try {
            const data = JSON.parse(event.data);
            console.log('📨 Message SSE reçu:', data);
            
            // Traiter selon le type de message
            this.handleMessage(data);
            
        } catch (error) {
            console.error('❌ Erreur parsing message SSE:', error, event.data);
        }
    }

    /**
     * Gestionnaire d'événement notification spécifique
     */
    onNotificationEvent(event) {
        try {
            const data = JSON.parse(event.data);
            console.log('🔔 Événement notification reçu:', data);
            
            this.handleMessage(data);
            
        } catch (error) {
            console.error('❌ Erreur parsing événement notification:', error);
        }
    }

    /**
     * Traiter un message reçu selon son type
     */
    handleMessage(data) {
        switch (data.type) {
            case 'connection_established':
                this.handleConnectionEstablished(data);
                break;
                
            case 'new_notification':
                this.handleNewNotification(data);
                break;
                
            case 'heartbeat':
                this.handleHeartbeat(data);
                break;
                
            case 'connection_timeout':
            case 'forced_disconnect':
                this.handleDisconnection(data);
                break;
                
            default:
                console.log('📋 Message SSE non géré:', data.type, data);
        }
    }

    /**
     * Gérer l'établissement de connexion
     */
    handleConnectionEstablished(data) {
        console.log('🎉 Connexion SSE confirmée:', data.data);
        
        this.showToast({
            type: 'success',
            title: 'Notifications en temps réel',
            message: 'Connexion établie avec succès',
            duration: 3000
        });
    }

    /**
     * Gérer une nouvelle notification
     */
    handleNewNotification(data) {
        const notification = data.data;
        
        console.log('🆕 Nouvelle notification:', notification);
        
        // Mettre à jour le compteur
        this.updateNotificationCounter();
        
        // Ajouter à la liste des notifications
        this.addToNotificationList(notification);
        
        // Afficher un toast
        this.showNotificationToast(notification);
        
        // Jouer un son (optionnel)
        this.playNotificationSound(notification.urgency);
        
        // Déclencher un événement personnalisé pour d'autres scripts
        this.dispatchCustomEvent('newNotification', notification);
    }

    /**
     * Gérer les messages de heartbeat
     */
    handleHeartbeat(data) {
        console.log('💓 Heartbeat reçu:', data.data);
        
        this.heartbeatMissed = 0;
        
        // Mettre à jour les statistiques si disponibles
        if (data.data.stats) {
            this.updateNotificationStats(data.data.stats);
        }
        
        // Mettre à jour l'heure du serveur
        if (data.data.server_time) {
            this.updateServerTime(data.data.server_time);
        }
    }

    /**
     * Gérer la déconnexion
     */
    handleDisconnection(data) {
        console.log('🔌 Déconnexion SSE:', data.data.message);
        
        this.isConnected = false;
        this.showConnectionStatus('disconnected');
        
        // Programmer une reconnexion si ce n'est pas un timeout normal
        if (data.type !== 'connection_timeout') {
            this.scheduleReconnect();
        }
        
        this.showToast({
            type: 'warning',
            title: 'Connexion interrompue',
            message: data.data.message || 'La connexion a été fermée',
            duration: 5000
        });
    }

    /**
     * Gestionnaire d'erreur SSE
     */
    onError(event) {
        console.error('❌ Erreur SSE:', event);
        
        this.isConnected = false;
        this.heartbeatMissed++;
        
        // Reconnecter si trop de heartbeats manqués
        if (this.heartbeatMissed >= this.maxHeartbeatMissed) {
            console.log('💔 Trop de heartbeats manqués, reconnexion...');
            this.scheduleReconnect();
        }
        
        this.showConnectionStatus('error');
    }

    /**
     * Programmer une reconnexion automatique
     */
    scheduleReconnect() {
        if (this.reconnectAttempts >= this.maxReconnectAttempts) {
            console.error('❌ Nombre maximum de tentatives de reconnexion atteint');
            this.showConnectionStatus('failed');
            
            this.showToast({
                type: 'error',
                title: 'Connexion échouée',
                message: 'Impossible de rétablir la connexion. Rechargez la page.',
                duration: 0 // Toast permanent
            });
            return;
        }

        this.reconnectAttempts++;
        const delay = this.reconnectDelay * this.reconnectAttempts;
        
        console.log(`🔄 Reconnexion dans ${delay}ms (tentative ${this.reconnectAttempts})`);
        
        this.showConnectionStatus('reconnecting');
        
        setTimeout(() => {
            this.connect();
        }, delay);
    }

    /**
     * Afficher le statut de connexion
     */
    showConnectionStatus(status) {
        const statusElement = document.querySelector('.sse-connection-status');
        
        if (statusElement) {
            statusElement.className = `sse-connection-status status-${status}`;
            statusElement.textContent = this.getStatusText(status);
        }
        
        // Ou créer un indicateur temporaire
        const indicator = document.querySelector('.sse-indicator') || this.createConnectionIndicator();
        indicator.className = `sse-indicator status-${status}`;
    }

    /**
     * Créer un indicateur de connexion
     */
    createConnectionIndicator() {
        const indicator = document.createElement('div');
        indicator.className = 'sse-indicator';
        indicator.style.cssText = `
            position: fixed;
            top: 10px;
            left: 10px;
            padding: 8px 12px;
            border-radius: 4px;
            font-size: 12px;
            z-index: 9999;
            transition: all 0.3s ease;
        `;
        document.body.appendChild(indicator);
        return indicator;
    }

    /**
     * Obtenir le texte du statut
     */
    getStatusText(status) {
        const texts = {
            'connected': '🟢 En ligne',
            'disconnected': '🔴 Hors ligne',
            'reconnecting': '🟡 Reconnexion...',
            'error': '🔴 Erreur',
            'failed': '❌ Échec'
        };
        return texts[status] || status;
    }

    /**
     * Afficher un toast de notification
     */
    showNotificationToast(notification) {
        const urgencyColors = {
            'critical': 'bg-red-500',
            'urgent': 'bg-orange-500',
            'normal': 'bg-blue-500'
        };
        
        const urgencyIcons = {
            'critical': '🚨',
            'urgent': '⚠️',
            'normal': '📋'
        };
        
        const toast = document.createElement('div');
        toast.className = `
            ${urgencyColors[notification.urgency] || 'bg-blue-500'} 
            text-white p-4 rounded-lg shadow-lg max-w-sm cursor-pointer
            transform transition-all duration-300 ease-in-out
            hover:scale-105 opacity-0 translate-x-full
        `;
        
        toast.innerHTML = `
            <div class="flex items-start space-x-3">
                <div class="text-xl">${urgencyIcons[notification.urgency] || '📋'}</div>
                <div class="flex-1 min-w-0">
                    <div class="font-semibold text-sm truncate">
                        ${notification.title || 'Nouvelle notification'}
                    </div>
                    <div class="text-xs opacity-90 mt-1 line-clamp-2">
                        ${notification.message || ''}
                    </div>
                    <div class="text-xs opacity-75 mt-2">
                        ${notification.created_at_human || 'À l\'instant'}
                    </div>
                </div>
                <button class="text-white hover:text-gray-200 ml-2" onclick="this.parentElement.parentElement.remove()">
                    ✕
                </button>
            </div>
        `;
        
        // Ajouter le clic pour aller à l'action
        if (notification.action_url) {
            toast.addEventListener('click', (e) => {
                if (!e.target.matches('button')) {
                    window.location.href = notification.action_url;
                }
            });
        }
        
        // Ajouter au conteneur
        this.toastContainer.appendChild(toast);
        
        // Animation d'entrée
        setTimeout(() => {
            toast.classList.remove('opacity-0', 'translate-x-full');
        }, 100);
        
        // Auto-suppression après 8 secondes (sauf critical)
        if (notification.urgency !== 'critical') {
            setTimeout(() => {
                toast.classList.add('opacity-0', 'translate-x-full');
                setTimeout(() => {
                    if (toast.parentNode) {
                        toast.parentNode.removeChild(toast);
                    }
                }, 300);
            }, 8000);
        }
    }

    /**
     * Afficher un toast générique
     */
    showToast(options) {
        const { type, title, message, duration = 5000 } = options;
        
        const typeColors = {
            'success': 'bg-green-500',
            'warning': 'bg-yellow-500',
            'error': 'bg-red-500',
            'info': 'bg-blue-500'
        };
        
        const toast = document.createElement('div');
        toast.className = `
            ${typeColors[type] || 'bg-blue-500'} 
            text-white p-4 rounded-lg shadow-lg max-w-sm
            transform transition-all duration-300 ease-in-out
            opacity-0 translate-x-full
        `;
        
        toast.innerHTML = `
            <div class="flex justify-between items-start">
                <div>
                    <div class="font-semibold">${title}</div>
                    <div class="text-sm opacity-90 mt-1">${message}</div>
                </div>
                <button class="text-white hover:text-gray-200 ml-4" onclick="this.parentElement.parentElement.remove()">
                    ✕
                </button>
            </div>
        `;
        
        this.toastContainer.appendChild(toast);
        
        // Animation d'entrée
        setTimeout(() => {
            toast.classList.remove('opacity-0', 'translate-x-full');
        }, 100);
        
        // Auto-suppression
        if (duration > 0) {
            setTimeout(() => {
                toast.classList.add('opacity-0', 'translate-x-full');
                setTimeout(() => {
                    if (toast.parentNode) {
                        toast.parentNode.removeChild(toast);
                    }
                }, 300);
            }, duration);
        }
    }

    /**
     * Mettre à jour le compteur de notifications
     */
    updateNotificationCounter() {
        if (this.notificationCounter) {
            const current = parseInt(this.notificationCounter.textContent) || 0;
            this.notificationCounter.textContent = current + 1;
            this.notificationCounter.classList.remove('hidden');
            
            // Animation pulse
            this.notificationCounter.classList.add('animate-pulse');
            setTimeout(() => {
                this.notificationCounter.classList.remove('animate-pulse');
            }, 1000);
        }
    }

    /**
     * Ajouter une notification à la liste dropdown
     */
    addToNotificationList(notification) {
        if (!this.notificationDropdown) return;
        
        const notificationElement = document.createElement('div');
        notificationElement.className = `
            p-3 border-b border-gray-200 hover:bg-gray-50 cursor-pointer
            notification-item unread urgency-${notification.urgency}
        `;
        notificationElement.dataset.notificationId = notification.id;
        
        notificationElement.innerHTML = `
            <div class="flex items-start space-x-3">
                <div class="w-2 h-2 rounded-full bg-${notification.urgency_color || 'blue'}-500 mt-2 flex-shrink-0"></div>
                <div class="flex-1 min-w-0">
                    <div class="font-medium text-sm text-gray-900 truncate">
                        ${notification.title || 'Notification'}
                    </div>
                    <div class="text-sm text-gray-600 mt-1 line-clamp-2">
                        ${notification.message}
                    </div>
                    <div class="text-xs text-gray-400 mt-1">
                        ${notification.created_at_human}
                    </div>
                </div>
            </div>
        `;
        
        // Ajouter le clic
        if (notification.action_url) {
            notificationElement.addEventListener('click', () => {
                this.markAsRead(notification.id);
                window.location.href = notification.action_url;
            });
        }
        
        // Insérer en première position
        const firstChild = this.notificationDropdown.firstChild;
        if (firstChild) {
            this.notificationDropdown.insertBefore(notificationElement, firstChild);
        } else {
            this.notificationDropdown.appendChild(notificationElement);
        }
    }

    /**
     * Jouer un son de notification
     */
    playNotificationSound(urgency) {
        // Vérifier les préférences utilisateur et permissions
        if (!this.shouldPlaySound()) return;
        
        try {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            
            // Fréquences selon l'urgence
            const frequencies = {
                'critical': [800, 1000, 800], // Son d'alarme
                'urgent': [600, 800],         // Son d'attention
                'normal': [500]               // Son simple
            };
            
            const freqs = frequencies[urgency] || frequencies.normal;
            
            freqs.forEach((freq, index) => {
                setTimeout(() => {
                    const oscillator = audioContext.createOscillator();
                    const gainNode = audioContext.createGain();
                    
                    oscillator.connect(gainNode);
                    gainNode.connect(audioContext.destination);
                    
                    oscillator.frequency.setValueAtTime(freq, audioContext.currentTime);
                    oscillator.type = 'sine';
                    
                    gainNode.gain.setValueAtTime(0, audioContext.currentTime);
                    gainNode.gain.linearRampToValueAtTime(0.3, audioContext.currentTime + 0.1);
                    gainNode.gain.linearRampToValueAtTime(0, audioContext.currentTime + 0.3);
                    
                    oscillator.start(audioContext.currentTime);
                    oscillator.stop(audioContext.currentTime + 0.3);
                }, index * 200);
            });
            
        } catch (error) {
            console.warn('⚠️ Impossible de jouer le son de notification:', error);
        }
    }

    /**
     * Vérifier si on doit jouer un son
     */
    shouldPlaySound() {
        // Vérifier les préférences stockées
        const soundEnabled = localStorage.getItem('notifications_sound') !== 'false';
        
        // Vérifier si l'onglet est visible
        const isVisible = !document.hidden;
        
        return soundEnabled && isVisible;
    }

    /**
     * Activer les sons de notification
     */
    enableSound() {
        localStorage.setItem('notifications_sound', 'true');
        console.log('🔊 Sons de notification activés');
        
        // Jouer un son de test
        this.playNotificationSound('normal');
        
        // Mettre à jour l'UI si elle existe
        this.updateSoundToggleUI(true);
        
        return true;
    }

    /**
     * Désactiver les sons de notification
     */
    disableSound() {
        localStorage.setItem('notifications_sound', 'false');
        console.log('🔇 Sons de notification désactivés');
        
        // Mettre à jour l'UI si elle existe
        this.updateSoundToggleUI(false);
        
        return false;
    }

    /**
     * Basculer l'état du son (activer/désactiver)
     */
    toggleSound() {
        const currentState = localStorage.getItem('notifications_sound') !== 'false';
        
        if (currentState) {
            return this.disableSound();
        } else {
            return this.enableSound();
        }
    }

    /**
     * Obtenir l'état actuel du son
     */
    isSoundEnabled() {
        return localStorage.getItem('notifications_sound') !== 'false';
    }

    /**
     * Mettre à jour l'interface utilisateur du toggle son
     */
    updateSoundToggleUI(enabled) {
        // Mettre à jour le bouton toggle s'il existe
        const soundToggle = document.querySelector('.sound-toggle-btn');
        if (soundToggle) {
            soundToggle.textContent = enabled ? '🔊' : '🔇';
            soundToggle.title = enabled ? 'Désactiver les sons' : 'Activer les sons';
            soundToggle.classList.toggle('active', enabled);
        }

        // Mettre à jour le texte de statut s'il existe
        const soundStatus = document.querySelector('.sound-status');
        if (soundStatus) {
            soundStatus.textContent = enabled ? 'Sons activés' : 'Sons désactivés';
            soundStatus.className = `sound-status ${enabled ? 'enabled' : 'disabled'}`;
        }

        // Mettre à jour une checkbox si elle existe
        const soundCheckbox = document.querySelector('#notification-sound-toggle');
        if (soundCheckbox) {
            soundCheckbox.checked = enabled;
        }
    }

    /**
     * Créer un bouton de contrôle du son dans l'UI
     */
    createSoundToggleButton() {
        // Vérifier si le bouton existe déjà
        if (document.querySelector('.sound-toggle-btn')) return;

        const button = document.createElement('button');
        button.className = 'sound-toggle-btn';
        button.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #3b82f6;
            color: white;
            border: none;
            font-size: 20px;
            cursor: pointer;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            z-index: 9998;
            transition: all 0.3s ease;
        `;

        // État initial
        const isEnabled = this.isSoundEnabled();
        button.textContent = isEnabled ? '🔊' : '🔇';
        button.title = isEnabled ? 'Désactiver les sons' : 'Activer les sons';

        // Gérer le clic
        button.addEventListener('click', () => {
            const newState = this.toggleSound();
            
            // Animation du bouton
            button.style.transform = 'scale(0.9)';
            setTimeout(() => {
                button.style.transform = 'scale(1)';
            }, 150);
            
            // Toast de confirmation
            this.showToast({
                type: 'info',
                title: 'Sons de notification',
                message: newState ? 'Sons activés' : 'Sons désactivés',
                duration: 2000
            });
        });

        // Effet hover
        button.addEventListener('mouseenter', () => {
            button.style.transform = 'scale(1.1)';
            button.style.background = '#2563eb';
        });

        button.addEventListener('mouseleave', () => {
            button.style.transform = 'scale(1)';
            button.style.background = '#3b82f6';
        });

        document.body.appendChild(button);
        
        console.log('🎛️ Bouton de contrôle du son créé');
    }

    /**
     * Mettre à jour les statistiques de notifications
     */
    updateNotificationStats(stats) {
        // Mettre à jour différents éléments de l'UI avec les stats
        const elements = {
            '.stats-total': stats.total,
            '.stats-unread': stats.unread,
            '.stats-urgent': stats.urgent,
            '.stats-critical': stats.critical
        };
        
        Object.entries(elements).forEach(([selector, value]) => {
            const element = document.querySelector(selector);
            if (element) {
                element.textContent = value;
            }
        });
    }

    /**
     * Mettre à jour l'heure du serveur
     */
    updateServerTime(serverTime) {
        const element = document.querySelector('.server-time');
        if (element) {
            element.textContent = serverTime;
        }
    }

    /**
     * Marquer une notification comme lue
     */
    async markAsRead(notificationId) {
        try {
            const response = await fetch(`/notifications/${notificationId}/read`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
                }
            });
            
            if (response.ok) {
                // Mettre à jour l'UI
                const element = document.querySelector(`[data-notification-id="${notificationId}"]`);
                if (element) {
                    element.classList.remove('unread');
                    element.classList.add('read');
                }
                
                // Décrémenter le compteur
                if (this.notificationCounter) {
                    const current = parseInt(this.notificationCounter.textContent) || 0;
                    const newCount = Math.max(0, current - 1);
                    this.notificationCounter.textContent = newCount;
                    
                    if (newCount === 0) {
                        this.notificationCounter.classList.add('hidden');
                    }
                }
            }
            
        } catch (error) {
            console.error('❌ Erreur lors du marquage comme lu:', error);
        }
    }

    /**
     * Charger les notifications existantes
     */
    async loadExistingNotifications() {
        try {
            const response = await fetch('/notifications/recent');
            const data = await response.json();
            
            if (data.success && data.notifications) {
                console.log('📋 Notifications existantes chargées:', data.notifications.length);
                
                // Mettre à jour le compteur avec les non lues
                const unreadCount = data.notifications.filter(n => !n.is_read).length;
                if (this.notificationCounter && unreadCount > 0) {
                    this.notificationCounter.textContent = unreadCount;
                    this.notificationCounter.classList.remove('hidden');
                }
                
                // Ajouter à la liste
                data.notifications.forEach(notification => {
                    this.addToNotificationList(notification);
                });
            }
            
        } catch (error) {
            console.error('❌ Erreur chargement notifications:', error);
        }
    }

    /**
     * Configurer les événements de la page
     */
    setupPageEvents() {
        // Fermer la connexion quand on quitte la page
        window.addEventListener('beforeunload', () => {
            if (this.eventSource) {
                this.eventSource.close();
            }
        });
        
        // Reconnecter quand l'onglet redevient visible
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && !this.isConnected) {
                console.log('👁️ Onglet redevenu visible, reconnexion...');
                this.connect();
            }
        });
        
        // Gérer les changements de connexion réseau
        window.addEventListener('online', () => {
            console.log('🌐 Connexion réseau rétablie');
            if (!this.isConnected) {
                this.connect();
            }
        });
        
        window.addEventListener('offline', () => {
            console.log('📡 Connexion réseau perdue');
            this.showConnectionStatus('offline');
        });
    }

    /**
     * Déclencher un événement personnalisé
     */
    dispatchCustomEvent(eventName, data) {
        const customEvent = new CustomEvent(eventName, {
            detail: data,
            bubbles: true
        });
        
        document.dispatchEvent(customEvent);
    }

    /**
     * Fermer la connexion proprement
     */
    disconnect() {
        if (this.eventSource) {
            this.eventSource.close();
            this.eventSource = null;
        }
        
        this.isConnected = false;
        console.log('🔌 Connexion SSE fermée');
    }

    /**
     * Obtenir l'état de la connexion
     */
    getConnectionState() {
        return {
            isConnected: this.isConnected,
            reconnectAttempts: this.reconnectAttempts,
            heartbeatMissed: this.heartbeatMissed,
            readyState: this.eventSource?.readyState
        };
    }
}

// === INITIALISATION AUTOMATIQUE ===
let notificationManager;

document.addEventListener('DOMContentLoaded', function() {
    // Vérifier qu'un utilisateur est connecté
    const isAuthenticated = document.querySelector('meta[name="user-authenticated"]')?.content === 'true';
    
    if (isAuthenticated) {
        console.log('🚀 Démarrage du gestionnaire de notifications');
        notificationManager = new NotificationManager();
        
        // Exposer globalement pour debugging
        window.notificationManager = notificationManager;
    } else {
        console.log('👤 Utilisateur non authentifié, pas de notifications SSE');
    }
});

// === ÉVÉNEMENTS PERSONNALISÉS POUR D'AUTRES SCRIPTS ===

/**
 * Exemple d'utilisation dans d'autres scripts :
 * 
 * document.addEventListener('newNotification', function(event) {
 *     const notification = event.detail;
 *     console.log('Nouvelle notification reçue:', notification);
 *     
 *     // Actions personnalisées selon le type
 *     if (notification.type === 'new_quote') {
 *         // Mettre à jour une liste de devis
 *         updateQuotesList();
 *     }
 * });
 */

// === CSS STYLES À AJOUTER ===
/*
<style>
.sse-indicator.status-connected {
    background-color: #10b981;
    color: white;
}

.sse-indicator.status-disconnected {
    background-color: #ef4444;
    color: white;
}

.sse-indicator.status-reconnecting {
    background-color: #f59e0b;
    color: white;
}

.sse-indicator.status-error {
    background-color: #ef4444;
    color: white;
    animation: pulse 1s infinite;
}

.notification-item.unread {
    background-color: #f0f9ff;
}

.notification-item.urgency-critical {
    border-left: 4px solid #ef4444;
}

.notification-item.urgency-urgent {
    border-left: 4px solid #f59e0b;
}

.notification-item.urgency-normal {
    border-left: 4px solid #3b82f6;
}

.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}
</style>
*/