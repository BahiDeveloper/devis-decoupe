/**
 * DYM Manufacture - Gestion des Matériaux
 * JavaScript pour les interactions AJAX et fonctionnalités dynamiques
 */

class MaterialsManager {
    constructor() {
        this.baseUrl = '/materials';
        this.apiUrl = '/api/materials';
        this.csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        
        this.init();
    }

    init() {
        this.bindEvents();
        this.initializeTooltips();
        this.initializeModals();
    }

    bindEvents() {
        // Événements pour la liste des matériaux
        this.bindToggleStatus();
        this.bindBulkActions();
        this.bindSearch();
        this.bindFilters();
        
        // Événements pour le formulaire
        this.bindFormValidation();
        this.bindColorPicker();
        this.bindSlugGeneration();
        
        // Événements pour les détails
        this.bindPricingActions();
        this.bindUsageChart();
    }

    /**
     * Gestion du toggle de statut (actif/inactif)
     */
    bindToggleStatus() {
        document.querySelectorAll('.toggle-status').forEach(button => {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                this.toggleMaterialStatus(button);
            });
        });
    }

    async toggleMaterialStatus(button) {
        const materialId = button.dataset.id;
        const currentStatus = button.dataset.status === 'true';
        
        try {
            const response = await this.makeRequest('POST', `${this.baseUrl}/${materialId}/toggle-status`);
            
            if (response.success) {
                this.showNotification('success', response.message);
                
                // Mise à jour de l'interface
                this.updateStatusInUI(materialId, response.active);
                
                // Mise à jour du bouton
                button.dataset.status = response.active;
                button.innerHTML = `<i class="fas fa-power-off me-2"></i>${response.active ? 'Désactiver' : 'Activer'}`;
                
            } else {
                this.showNotification('error', response.message);
            }
        } catch (error) {
            console.error('Erreur toggle status:', error);
            this.showNotification('error', 'Erreur lors du changement de statut');
        }
    }

    updateStatusInUI(materialId, isActive) {
        // Mise à jour des cartes de matériaux
        const materialCard = document.querySelector(`[data-material-id="${materialId}"]`);
        if (materialCard) {
            materialCard.classList.toggle('active', isActive);
            materialCard.classList.toggle('inactive', !isActive);
            
            const statusBadge = materialCard.querySelector('.status-badge');
            if (statusBadge) {
                statusBadge.className = `badge ${isActive ? 'bg-success' : 'bg-danger'} status-badge`;
                statusBadge.textContent = isActive ? 'Actif' : 'Inactif';
            }
        }
    }

    /**
     * Gestion des actions groupées
     */
    bindBulkActions() {
        const form = document.getElementById('bulkForm');
        if (form) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleBulkAction(form);
            });
        }

        // Sélection/désélection de toutes les checkboxes
        const selectAllCheckbox = document.getElementById('selectAll');
        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', (e) => {
                this.toggleAllCheckboxes(e.target.checked);
            });
        }
    }

    async handleBulkAction(form) {
        const formData = new FormData(form);
        const action = formData.get('action');
        const selectedMaterials = formData.getAll('materials[]');

        if (!action || selectedMaterials.length === 0) {
            this.showNotification('warning', 'Veuillez sélectionner une action et au moins un matériau');
            return;
        }

        // Confirmation pour la suppression
        if (action === 'delete') {
            const confirmed = await this.showConfirmDialog(
                'Confirmer la suppression',
                `Êtes-vous sûr de vouloir supprimer ${selectedMaterials.length} matériau(x) ?`,
                'Cette action est irréversible.'
            );
            if (!confirmed) return;
        }

        try {
            const response = await this.makeRequest('POST', `${this.baseUrl}/bulk-action`, {
                action: action,
                materials: selectedMaterials
            });

            if (response.success) {
                this.showNotification('success', response.message);
                this.reloadPage();
            } else {
                this.showNotification('error', response.message);
            }
        } catch (error) {
            console.error('Erreur bulk action:', error);
            this.showNotification('error', 'Erreur lors de l\'opération groupée');
        }
    }

    toggleAllCheckboxes(checked) {
        document.querySelectorAll('.material-checkbox').forEach(checkbox => {
            checkbox.checked = checked;
        });
        this.updateBulkActionsVisibility();
    }

    updateBulkActionsVisibility() {
        const checkedBoxes = document.querySelectorAll('.material-checkbox:checked');
        const bulkActions = document.getElementById('bulkActions');
        const selectedCount = document.getElementById('selectedCount');

        if (bulkActions && selectedCount) {
            selectedCount.textContent = checkedBoxes.length;
            bulkActions.style.display = checkedBoxes.length > 0 ? 'block' : 'none';
        }
    }

    /**
     * Recherche et filtres
     */
    bindSearch() {
        const searchInput = document.querySelector('input[name="search"]');
        if (searchInput) {
            let searchTimeout;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.performSearch(e.target.value);
                }, 500);
            });
        }
    }

    bindFilters() {
        const filterSelects = document.querySelectorAll('select[name="active"], select[name="sort"]');
        filterSelects.forEach(select => {
            select.addEventListener('change', () => {
                this.applyFilters();
            });
        });
    }

    performSearch(query) {
        const currentUrl = new URL(window.location);
        if (query.trim()) {
            currentUrl.searchParams.set('search', query);
        } else {
            currentUrl.searchParams.delete('search');
        }
        window.location.href = currentUrl.toString();
    }

    applyFilters() {
        const form = document.getElementById('filterForm');
        if (form) {
            form.submit();
        }
    }

    /**
     * Validation du formulaire
     */
    bindFormValidation() {
        const form = document.getElementById('materialForm');
        if (form) {
            // Validation en temps réel
            form.addEventListener('input', (e) => {
                this.validateField(e.target);
            });

            // Validation à la soumission
            form.addEventListener('submit', (e) => {
                if (!this.validateForm(form)) {
                    e.preventDefault();
                    e.stopPropagation();
                }
                form.classList.add('was-validated');
            });
        }
    }

    validateField(field) {
        const fieldName = field.name;
        const value = field.value.trim();
        let isValid = true;
        let message = '';

        switch (fieldName) {
            case 'name':
                isValid = value.length >= 2 && value.length <= 100;
                message = isValid ? '' : 'Le nom doit contenir entre 2 et 100 caractères';
                break;

            case 'slug':
                if (value) {
                    const slugPattern = /^[a-z0-9-]+$/;
                    isValid = slugPattern.test(value) && value.length <= 100;
                    message = isValid ? '' : 'Le slug ne peut contenir que des lettres minuscules, chiffres et tirets';
                }
                break;

            case 'color_code':
                if (value) {
                    const colorPattern = /^#[0-9A-Fa-f]{6}$/;
                    isValid = colorPattern.test(value);
                    message = isValid ? '' : 'Format de couleur invalide';
                }
                break;

            case 'description':
                isValid = value.length <= 500;
                message = isValid ? '' : 'La description ne peut pas dépasser 500 caractères';
                break;
        }

        this.updateFieldValidation(field, isValid, message);
        return isValid;
    }

    validateForm(form) {
        let isValid = true;
        const requiredFields = form.querySelectorAll('[required]');
        
        requiredFields.forEach(field => {
            if (!this.validateField(field)) {
                isValid = false;
            }
        });

        return isValid;
    }

    updateFieldValidation(field, isValid, message) {
        const feedback = field.parentNode.querySelector('.invalid-feedback');
        
        field.classList.toggle('is-invalid', !isValid);
        field.classList.toggle('is-valid', isValid && field.value.trim());
        
        if (feedback) {
            feedback.textContent = message;
        }
    }

    /**
     * Gestion du sélecteur de couleur
     */
    bindColorPicker() {
        const colorInput = document.getElementById('color_code');
        const colorPreview = document.getElementById('colorPreview');
        
        if (colorInput && colorPreview) {
            colorInput.addEventListener('input', (e) => {
                colorPreview.style.backgroundColor = e.target.value;
                this.updateColorSuggestions(e.target.value);
            });

            // Suggestions de couleurs
            document.querySelectorAll('.color-suggestion').forEach(suggestion => {
                suggestion.addEventListener('click', (e) => {
                    const color = e.target.dataset.color;
                    colorInput.value = color;
                    colorPreview.style.backgroundColor = color;
                    this.updateColorSuggestions(color);
                });
            });
        }
    }

    updateColorSuggestions(selectedColor) {
        document.querySelectorAll('.color-suggestion').forEach(suggestion => {
            suggestion.classList.toggle('selected', suggestion.dataset.color === selectedColor);
        });
    }

    /**
     * Génération automatique du slug
     */
    bindSlugGeneration() {
        const nameInput = document.getElementById('name');
        const slugInput = document.getElementById('slug');
        const slugText = document.getElementById('slugText');

        if (nameInput && slugInput) {
            nameInput.addEventListener('input', (e) => {
                if (!slugInput.dataset.manual) {
                    const slug = this.generateSlug(e.target.value);
                    slugInput.value = slug;
                    if (slugText) {
                        slugText.textContent = slug || 'nouveau-materiau';
                    }
                }
                this.updateCharacterCount('name');
            });

            slugInput.addEventListener('input', (e) => {
                slugInput.dataset.manual = e.target.value.trim() !== '';
                if (slugText) {
                    slugText.textContent = e.target.value || 'nouveau-materiau';
                }
            });
        }

        // Compteurs de caractères
        const descriptionInput = document.getElementById('description');
        if (descriptionInput) {
            descriptionInput.addEventListener('input', () => {
                this.updateCharacterCount('description');
            });
        }
    }

    generateSlug(text) {
        return text
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '') // Supprimer les accents
            .replace(/[^a-z0-9\s-]/g, '') // Garder seulement lettres, chiffres, espaces et tirets
            .trim()
            .replace(/\s+/g, '-') // Remplacer espaces par tirets
            .replace(/-+/g, '-') // Supprimer tirets multiples
            .substring(0, 100); // Limiter la longueur
    }

    updateCharacterCount(fieldName) {
        const field = document.getElementById(fieldName);
        const counter = document.getElementById(fieldName + 'Count');
        
        if (field && counter) {
            counter.textContent = field.value.length;
            
            // Changement de couleur selon la limite
            const maxLength = field.getAttribute('maxlength');
            if (maxLength) {
                const percentage = (field.value.length / maxLength) * 100;
                counter.className = percentage > 90 ? 'character-count text-danger' : 
                                   percentage > 75 ? 'character-count text-warning' : 
                                   'character-count';
            }
        }
    }

    /**
     * Actions de tarification (pour la vue détails)
     */
    bindPricingActions() {
        // Chargement dynamique des prix
        const materialId = document.querySelector('[data-material-id]')?.dataset.materialId;
        if (materialId) {
            this.loadPricingData(materialId);
        }

        // Calculateur de coût
        this.bindCostCalculator();
    }

    async loadPricingData(materialId) {
        try {
            const response = await this.makeRequest('GET', `${this.apiUrl}/${materialId}/pricing`);
            this.updatePricingDisplay(response);
        } catch (error) {
            console.error('Erreur chargement prix:', error);
        }
    }

    bindCostCalculator() {
        const calculatorForm = document.getElementById('costCalculator');
        if (calculatorForm) {
            calculatorForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.calculateCost(calculatorForm);
            });
        }
    }

    async calculateCost(form) {
        const formData = new FormData(form);
        const materialId = form.dataset.materialId;
        
        try {
            const response = await this.makeRequest('POST', `${this.apiUrl}/${materialId}/calculate-cost`, {
                thickness: formData.get('thickness'),
                quantity: formData.get('quantity'),
                include_sheets: formData.has('include_sheets')
            });
            
            this.updateCostDisplay(response);
        } catch (error) {
            console.error('Erreur calcul coût:', error);
            this.showNotification('error', 'Erreur lors du calcul du coût');
        }
    }

    updatePricingDisplay(pricing) {
        // Mise à jour de l'affichage des prix
        if (pricing.sheet_prices) {
            this.updatePriceTable('.sheet-prices-table', pricing.sheet_prices);
        }
        if (pricing.cutting_fees) {
            this.updatePriceTable('.cutting-fees-table', pricing.cutting_fees);
        }
    }

    updateCostDisplay(cost) {
        const resultDiv = document.getElementById('costResult');
        if (resultDiv) {
            resultDiv.innerHTML = `
                <div class="alert alert-info">
                    <h6>Résultat du calcul</h6>
                    <div class="row">
                        <div class="col-6">
                            <strong>Coût feuilles:</strong> ${this.formatPrice(cost.sheet_subtotal)} FCFA
                        </div>
                        <div class="col-6">
                            <strong>Coût découpe:</strong> ${this.formatPrice(cost.cutting_subtotal)} FCFA
                        </div>
                        <div class="col-12 mt-2">
                            <h5>Total: ${this.formatPrice(cost.subtotal)} FCFA HT</h5>
                        </div>
                    </div>
                </div>
            `;
        }
    }

    /**
     * Graphiques d'utilisation
     */
    bindUsageChart() {
        const chartCanvas = document.getElementById('usageChart');
        if (chartCanvas && typeof Chart !== 'undefined') {
            this.createUsageChart(chartCanvas);
        }
    }

    async createUsageChart(canvas) {
        try {
            const materialId = canvas.dataset.materialId;
            const usageData = await this.makeRequest('GET', `${this.apiUrl}/${materialId}/usage-stats`);
            
            new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels: usageData.labels,
                    datasets: [{
                        data: usageData.values,
                        backgroundColor: [
                            '#FF6384',
                            '#36A2EB',
                            '#FFCE56',
                            '#4BC0C0',
                            '#9966FF'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        } catch (error) {
            console.error('Erreur création graphique:', error);
        }
    }

    /**
     * Utilitaires
     */
    async makeRequest(method, url, data = null) {
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': this.csrfToken,
                'Accept': 'application/json'
            }
        };

        if (data) {
            options.body = JSON.stringify(data);
        }

        const response = await fetch(url, options);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }

        return await response.json();
    }

    showNotification(type, message, duration = 5000) {
        // Créer ou utiliser un conteneur de notifications
        let container = document.getElementById('notifications-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'notifications-container';
            container.className = 'position-fixed top-0 end-0 p-3';
            container.style.zIndex = '9999';
            document.body.appendChild(container);
        }

        const alertClass = {
            'success': 'alert-success',
            'error': 'alert-danger',
            'warning': 'alert-warning',
            'info': 'alert-info'
        }[type] || 'alert-info';

        const notification = document.createElement('div');
        notification.className = `alert ${alertClass} alert-dismissible fade show`;
        notification.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;

        container.appendChild(notification);

        // Auto-suppression après la durée spécifiée
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, duration);
    }

    async showConfirmDialog(title, message, warning = '') {
        return new Promise((resolve) => {
            // Créer une modal de confirmation simple
            const modal = document.createElement('div');
            modal.className = 'modal fade';
            modal.innerHTML = `
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">${title}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p>${message}</p>
                            ${warning ? `<p class="text-danger"><i class="fas fa-exclamation-triangle me-2"></i>${warning}</p>` : ''}
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                            <button type="button" class="btn btn-danger confirm-btn">Confirmer</button>
                        </div>
                    </div>
                </div>
            `;

            document.body.appendChild(modal);
            
            const bsModal = new bootstrap.Modal(modal);
            
            modal.querySelector('.confirm-btn').addEventListener('click', () => {
                resolve(true);
                bsModal.hide();
            });
            
            modal.addEventListener('hidden.bs.modal', () => {
                modal.remove();
                resolve(false);
            });
            
            bsModal.show();
        });
    }

    formatPrice(price) {
        return new Intl.NumberFormat('fr-FR', {
            style: 'decimal',
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        }).format(price);
    }

    initializeTooltips() {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }

    initializeModals() {
        // Initialisation des modals si nécessaire
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('hidden.bs.modal', () => {
                // Nettoyage après fermeture de modal
                modal.querySelector('form')?.reset();
            });
        });
    }

    reloadPage() {
        setTimeout(() => {
            window.location.reload();
        }, 1000);
    }
}

// Initialisation automatique quand le DOM est prêt
document.addEventListener('DOMContentLoaded', function() {
    window.materialsManager = new MaterialsManager();
});

// Export pour utilisation en module si nécessaire
if (typeof module !== 'undefined' && module.exports) {
    module.exports = MaterialsManager;
}