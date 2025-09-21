/**
 * Système de notifications Toast
 * Fichier: resources/js/components/notification.js
 * Usage: import dans app.js ou import direct
 */

/**
 * Classe principale pour gérer les notifications toast
 */
class ToastManager {
    constructor() {
        this.container = null;
        this.toasts = new Map();
        this.defaultOptions = {
            duration: 5000,
            showProgress: true,
            closable: true,
            autoClose: true,
            position: 'top-right'
        };
        this.init();
    }

    /**
     * Initialise le gestionnaire de toasts
     */
    init() {
        // Attendre que le DOM soit prêt
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.createContainer());
        } else {
            this.createContainer();
        }
    }

    /**
     * Crée le container des toasts s'il n'existe pas
     */
    createContainer() {
        this.container = document.getElementById('toast-container');
        if (!this.container) {
            this.container = document.createElement('div');
            this.container.id = 'toast-container';
            this.container.className = 'toast-container';
            document.body.appendChild(this.container);
        }
    }

    /**
     * Affiche un toast
     * @param {string} type - Type du toast (success, error, warning, info)
     * @param {string} title - Titre du toast
     * @param {string} message - Message du toast
     * @param {object} options - Options personnalisées
     * @returns {string} ID du toast créé
     */
    show(type, title, message, options = {}) {
        // S'assurer que le container existe
        if (!this.container) {
            this.createContainer();
        }

        const toastId = this.generateId();
        const config = { ...this.defaultOptions, ...options };
        
        // Ajuster la durée selon le type
        if (type === 'error' && !options.duration) {
            config.duration = 8000; // Erreurs plus longues
        }
        
        // Créer l'élément toast
        const toast = this.createToastElement(toastId, type, title, message, config);
        
        // Ajouter au container
        this.container.appendChild(toast);
        this.toasts.set(toastId, { element: toast, config });
        
        // Animation d'apparition (légère attente pour déclencher la transition)
        requestAnimationFrame(() => {
            setTimeout(() => {
                toast.classList.add('show');
            }, 10);
        });
        
        // Programmer la fermeture automatique
        if (config.autoClose) {
            this.scheduleAutoClose(toastId, config.duration);
        }
        
        // Émettre un événement personnalisé
        this.dispatchEvent('toast:show', { id: toastId, type, title, message });
        
        return toastId;
    }

    /**
     * Crée l'élément DOM du toast
     */
    createToastElement(id, type, title, message, config) {
        const toast = document.createElement('div');
        toast.id = id;
        toast.className = `toast ${type}`;
        toast.setAttribute('role', 'alert');
        toast.setAttribute('aria-live', 'polite');
        
        // Icônes SVG pour chaque type
        const icons = {
            success: `<svg class="toast-icon" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                      </svg>`,
            error: `<svg class="toast-icon" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                     <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                   </svg>`,
            warning: `<svg class="toast-icon" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                       <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                     </svg>`,
            info: `<svg class="toast-icon" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                  </svg>`
        };
        
        // Construction du HTML
        const closeButton = config.closable ? `
            <button type="button" class="toast-close" onclick="window.toastManager?.hide('${id}')" aria-label="Fermer la notification">
                <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                </svg>
            </button>
        ` : '';
        
        const progressBar = config.showProgress ? `
            <div class="toast-progress" style="width: 100%;"></div>
        ` : '';
        
        toast.innerHTML = `
            ${icons[type] || icons.info}
            <div class="toast-content">
                <div class="toast-title">${this.escapeHtml(title)}</div>
                <div class="toast-message">${this.escapeHtml(message)}</div>
            </div>
            ${closeButton}
            ${progressBar}
        `;
        
        return toast;
    }

    /**
     * Programme la fermeture automatique d'un toast
     */
    scheduleAutoClose(toastId, duration) {
        const toast = this.toasts.get(toastId);
        if (!toast) return;
        
        // Animation de la barre de progression
        if (toast.config.showProgress) {
            const progressBar = toast.element.querySelector('.toast-progress');
            if (progressBar) {
                // Petit délai pour s'assurer que l'animation de show est terminée
                setTimeout(() => {
                    progressBar.style.transitionDuration = duration + 'ms';
                    progressBar.style.width = '0%';
                }, 100);
            }
        }
        
        // Fermeture automatique
        setTimeout(() => {
            this.hide(toastId);
        }, duration);
    }

    /**
     * Cache et supprime un toast
     */
    hide(toastId) {
        const toast = this.toasts.get(toastId);
        if (!toast) return;
        
        // Animation de disparition
        toast.element.classList.add('hide');
        toast.element.classList.remove('show');
        
        // Suppression après l'animation
        setTimeout(() => {
            if (toast.element && toast.element.parentNode) {
                toast.element.parentNode.removeChild(toast.element);
            }
            this.toasts.delete(toastId);
            
            // Émettre un événement
            this.dispatchEvent('toast:hide', { id: toastId });
        }, 400);
    }

    /**
     * Méthodes de convenance pour chaque type
     */
    success(title, message, options = {}) {
        return this.show('success', title, message, options);
    }

    error(title, message, options = {}) {
        return this.show('error', title, message, { duration: 8000, ...options });
    }

    warning(title, message, options = {}) {
        return this.show('warning', title, message, options);
    }

    info(title, message, options = {}) {
        return this.show('info', title, message, options);
    }

    /**
     * Ferme tous les toasts actifs
     */
    hideAll() {
        this.toasts.forEach((toast, id) => {
            this.hide(id);
        });
    }

    /**
     * Utilitaires
     */
    generateId() {
        return 'toast-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    dispatchEvent(eventName, detail) {
        if (typeof window !== 'undefined') {
            window.dispatchEvent(new CustomEvent(eventName, { detail }));
        }
    }
}

/**
 * Fonctions utilitaires globales
 */
function showSuccessToast(title, message, options = {}) {
    return window.toastManager?.success(title, message, options);
}

function showErrorToast(title, message, options = {}) {
    return window.toastManager?.error(title, message, options);
}

function showWarningToast(title, message, options = {}) {
    return window.toastManager?.warning(title, message, options);
}

function showInfoToast(title, message, options = {}) {
    return window.toastManager?.info(title, message, options);
}

/**
 * Initialisation automatique
 */
let toastManager;

function initToastManager() {
    if (!toastManager) {
        toastManager = new ToastManager();
        
        // Exposer globalement
        window.toastManager = toastManager;
        window.toast = toastManager;
        
        // Exposer les fonctions utilitaires
        window.showSuccessToast = showSuccessToast;
        window.showErrorToast = showErrorToast;
        window.showWarningToast = showWarningToast;
        window.showInfoToast = showInfoToast;
    }
}

// Auto-initialisation
if (typeof window !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initToastManager);
    } else {
        initToastManager();
    }
}

// Export pour les modules ES6
export { ToastManager, showSuccessToast, showErrorToast, showWarningToast, showInfoToast };

// Export par défaut
export default ToastManager;