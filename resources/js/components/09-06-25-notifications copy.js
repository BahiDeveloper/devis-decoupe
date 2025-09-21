// 📁 resources/js/components/notifications.js
/**
 * Système de notifications Toastify
 * Intégré proprement dans l'écosystème Laravel + Vite
 */

// Import de Toastify depuis npm (plus sécurisé que CDN)
import Toastify from 'toastify-js';
import 'toastify-js/src/toastify.css';

class NotificationSystem {
    constructor() {
        this.defaultConfig = {
            duration: 4000,
            gravity: "top",
            position: "right",
            close: true,
            stopOnFocus: true,
            style: {
                borderRadius: "12px",
                fontFamily: "inherit",
                fontSize: "14px",
                fontWeight: "500",
                boxShadow: "0 10px 25px rgba(0, 0, 0, 0.1)"
            }
        };

        this.themes = {
            success: {
                className: 'toast-success',
                background: 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
                icon: '✅',
                duration: 3000
            },
            error: {
                className: 'toast-error',
                background: 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)',
                icon: '❌',
                duration: 6000
            },
            warning: {
                className: 'toast-warning',
                background: 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)',
                icon: '⚠️',
                duration: 5000
            },
            info: {
                className: 'toast-info',
                background: 'linear-gradient(135deg, #3b82f6 0%, #2563eb 100%)',
                icon: 'ℹ️',
                duration: 4000
            }
        };

        this.init();
    }

    /**
     * Initialise le système
     */
    init() {
        this.injectStyles();
        this.exposeGlobalAPI();
        this.handleLaravelFlashMessages();
    }

    /**
     * Injecte les styles CSS
     */
    injectStyles() {
        if (document.getElementById('notification-styles')) return;

        const styleSheet = document.createElement('style');
        styleSheet.id = 'notification-styles';
        styleSheet.textContent = `
            .toastify {
                font-family: inherit;
                backdrop-filter: blur(10px);
                transition: all 0.3s ease;
            }

            .toast-success {
                background: ${this.themes.success.background} !important;
                box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3) !important;
            }

            .toast-error {
                background: ${this.themes.error.background} !important;
                box-shadow: 0 10px 25px rgba(239, 68, 68, 0.3) !important;
            }

            .toast-warning {
                background: ${this.themes.warning.background} !important;
                box-shadow: 0 10px 25px rgba(245, 158, 11, 0.3) !important;
            }

            .toast-info {
                background: ${this.themes.info.background} !important;
                box-shadow: 0 10px 25px rgba(59, 130, 246, 0.3) !important;
            }

            @keyframes slideInRight {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }

            .toastify {
                animation: slideInRight 0.3s ease-out;
            }

            /* Responsive */
            @media (max-width: 640px) {
                .toastify {
                    margin: 10px;
                    max-width: calc(100vw - 20px);
                }
            }
        `;
        
        document.head.appendChild(styleSheet);
    }

    /**
     * Affiche une notification
     */
    show(type, message, options = {}) {
        const theme = this.themes[type] || this.themes.info;
        
        const config = {
            ...this.defaultConfig,
            text: `${theme.icon} ${message}`,
            duration: theme.duration,
            className: theme.className,
            style: {
                ...this.defaultConfig.style,
                background: theme.background
            },
            ...options
        };

        return Toastify(config).showToast();
    }

    /**
     * Méthodes de convenance
     */
    success(message, options = {}) {
        return this.show('success', message, options);
    }

    error(message, options = {}) {
        return this.show('error', message, options);
    }

    warning(message, options = {}) {
        return this.show('warning', message, options);
    }

    info(message, options = {}) {
        return this.show('info', message, options);
    }

    /**
     * Gestion des erreurs de validation Laravel
     */
    showValidationErrors(errors) {
        Object.values(errors).flat().forEach(error => {
            this.error(error);
        });
    }

    /**
     * Expose l'API globalement pour utilisation facile
     */
    exposeGlobalAPI() {
        // API simple
        window.showNotification = (type, message, options) => this.show(type, message, options);
        
        // API détaillée
        window.notifications = {
            success: (msg, opts) => this.success(msg, opts),
            error: (msg, opts) => this.error(msg, opts),
            warning: (msg, opts) => this.warning(msg, opts),
            info: (msg, opts) => this.info(msg, opts),
            showValidationErrors: (errors) => this.showValidationErrors(errors)
        };
    }

    /**
     * Gère automatiquement les messages flash de Laravel
     */
    handleLaravelFlashMessages() {
        // Récupère les messages depuis les métadonnées de la page
        const laravelMessages = window.laravelMessages || {};
        
        Object.entries(laravelMessages).forEach(([type, message]) => {
            if (message) {
                // Délai pour s'assurer que la page est complètement chargée
                setTimeout(() => this.show(type, message), 100);
            }
        });

        // Gère aussi les erreurs de validation
        const validationErrors = window.laravelValidationErrors || {};
        if (Object.keys(validationErrors).length > 0) {
            setTimeout(() => this.showValidationErrors(validationErrors), 100);
        }
    }
}

// Export pour utilisation dans d'autres modules
export default NotificationSystem;

// Auto-initialisation
document.addEventListener('DOMContentLoaded', () => {
    new NotificationSystem();
});