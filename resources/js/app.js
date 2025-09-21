// resources/js/app.js
import './bootstrap';
import './components/notifications-sse.js';
import './components/notification.js';
import Alpine from 'alpinejs';

// Fonctions globales pour Alpine
window.notificationDropdown = () => ({
    isOpen: false,
    toggleDropdown() { this.isOpen = !this.isOpen; },
    closeDropdown() { this.isOpen = false; }
});

document.addEventListener('DOMContentLoaded', function() {
    // Intercepter toutes les réponses fetch
    const originalFetch = window.fetch;
    window.fetch = async function(...args) {
        const response = await originalFetch(...args);
        
        if (response.status === 403) {
            const data = await response.clone().json();
            if (data.type === 'permission_error') {
                showErrorToast('Accès refusé', data.error);
            }
        }
        
        return response;
    };
});

window.Alpine = Alpine;
Alpine.start();
    