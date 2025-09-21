/**
 * Gestionnaire Alpine.js pour la page d'index des prix de feuilles
 * @file resources/js/sheet-prices-index.js
 */

/**
 * Composant Alpine.js principal pour la gestion des prix de feuilles
 * @returns {Object} Instance du composant Alpine.js
 */
function sheetPricesIndex() {
    return {
        // === DONNÉES PRINCIPALES ===
        
        /** @type {Array} Données des prix depuis la base de données */
        prices: [],
        
        /** @type {Array} Liste des matériaux disponibles */
        materials: [],
        
        // === ÉTAT DES FILTRES ===
        
        /** @type {Object} Configuration des filtres actifs */
        filters: {
            search: '',
            material_id: '',
            active: '',
            thickness_range: ''
        },
        
        /** @type {boolean} Affichage du panneau de filtres */
        showFilters: false,
        
        // === ÉTAT DE TRI ===
        
        /** @type {string} Champ de tri actuel */
        sortField: 'material_name',
        
        /** @type {string} Direction du tri (asc|desc) */
        sortDirection: 'asc',
        
        // === ÉTAT DE PAGINATION ===
        
        /** @type {number} Page courante */
        currentPage: 1,
        
        /** @type {number} Nombre d'éléments par page */
        perPage: 15,
        
        /** @type {number|null} Page de destination pour le saut rapide */
        jumpToPage: null,
        
        // === SÉLECTION ===
        
        /** @type {Array} IDs des prix sélectionnés */
        selectedPrices: [],
        
        // === MODAL DE CRÉATION ===
        
        /** @type {boolean} État d'affichage du modal */
        showCreateModal: false,
        
        /** @type {boolean} État de soumission du formulaire */
        isSubmittingCreate: false,
        
        /** @type {Function|null} Handler pour la touche Escape */
        modalKeydownHandler: null,
        
        /** @type {Object} Données du formulaire de création */
        createForm: {
            material_id: '',
            thickness_mm: '',
            unit_price: ''
        },
        
        /** @type {Object} Erreurs de validation du formulaire */
        createFormErrors: {},
        
        /** @type {Object|null} Matériau sélectionné dans le modal */
        selectedModalMaterial: null,
        
        /** @type {boolean} Affichage de l'aperçu des prix */
        showModalPreview: false,
        
        /** @type {Object} Données de l'aperçu des prix */
        modalPreview: {
            pricePerM2: 0,
            priceFor10: 0
        },
        
        // === DONNÉES CALCULÉES ===
        
        /** @type {Array} Prix filtrés selon les critères */
        filteredPrices: [],
        
        /** @type {Array} Prix de la page courante */
        paginatedPrices: [],
        
        /** @type {number} Nombre total de pages */
        totalPages: 0,
        
        /** @type {Array} Liste des filtres actifs pour l'affichage */
        activeFilters: [],
        
        // === MÉTHODES D'INITIALISATION ===
        
        /**
         * Initialisation du composant
         * Appelée automatiquement par Alpine.js
         */
        init() {
            // S'assurer que le modal est fermé au démarrage
            this.showCreateModal = false;
            this.applyFilters();
        },

        /**
         * Initialise les données depuis le serveur
         * @param {Array} pricesData - Données des prix
         * @param {Array} materialsData - Données des matériaux
         */
        initializeData(pricesData, materialsData) {
            this.prices = pricesData;
            this.materials = materialsData;
            this.applyFilters();
        },

        // === GESTION DU MODAL DE CRÉATION ===
        
        /**
         * Ouvre le modal de création
         */
        openCreateModal() {
            this.showCreateModal = true;
            this.resetCreateForm();
            
            // Ajouter listener pour la touche Escape
            this.modalKeydownHandler = (event) => {
                if (event.key === 'Escape' && this.showCreateModal) {
                    this.closeCreateModal();
                }
            };
            document.addEventListener('keydown', this.modalKeydownHandler);
        },

        /**
         * Ferme le modal de création
         */
        closeCreateModal() {
            this.showCreateModal = false;
            this.resetCreateForm();
            
            // Retirer listener pour la touche Escape
            if (this.modalKeydownHandler) {
                document.removeEventListener('keydown', this.modalKeydownHandler);
                this.modalKeydownHandler = null;
            }
        },

        /**
         * Remet à zéro le formulaire de création
         */
        resetCreateForm() {
            this.createForm = {
                material_id: '',
                thickness_mm: '',
                unit_price: ''
            };
            this.createFormErrors = {};
            this.selectedModalMaterial = null;
            this.showModalPreview = false;
            this.isSubmittingCreate = false;
        },

        /**
         * Gère le changement de matériau dans le modal
         */
        onModalMaterialChange() {
            const materialId = this.createForm.material_id;
            if (materialId) {
                this.selectedModalMaterial = this.materials.find(m => m.id == materialId);
            } else {
                this.selectedModalMaterial = null;
            }
            this.validateCreateForm();
        },

        /**
         * Calcule l'aperçu des prix dans le modal
         */
        calculateModalPreview() {
            if (this.createForm.unit_price && parseFloat(this.createForm.unit_price) > 0) {
                const unitPrice = parseFloat(this.createForm.unit_price);
                this.modalPreview = {
                    pricePerM2: unitPrice / 2,
                    priceFor10: unitPrice * 10
                };
                this.showModalPreview = true;
            } else {
                this.showModalPreview = false;
            }
        },

        /**
         * Valide le formulaire de création
         * @returns {boolean} True si le formulaire est valide
         */
        validateCreateForm() {
            this.createFormErrors = {};

            // Validation du matériau
            if (!this.createForm.material_id) {
                this.createFormErrors.material_id = 'Le matériau est obligatoire.';
            }

            // Validation de l'épaisseur
            if (!this.createForm.thickness_mm) {
                this.createFormErrors.thickness_mm = 'L\'épaisseur est obligatoire.';
            } else {
                const thickness = parseFloat(this.createForm.thickness_mm);
                if (isNaN(thickness) || thickness < 0.1 || thickness > 50) {
                    this.createFormErrors.thickness_mm = 'L\'épaisseur doit être entre 0.1 et 50 mm.';
                }
            }

            // Validation du prix
            if (!this.createForm.unit_price) {
                this.createFormErrors.unit_price = 'Le prix unitaire est obligatoire.';
            } else {
                const price = parseFloat(this.createForm.unit_price);
                if (isNaN(price) || price <= 0) {
                    this.createFormErrors.unit_price = 'Le prix unitaire doit être supérieur à 0.';
                }
            }

            return Object.keys(this.createFormErrors).length === 0;
        },

        /**
         * Soumet le formulaire de création
         * @async
         */
        async submitCreateForm() {
            if (!this.validateCreateForm()) {
                return;
            }

            this.isSubmittingCreate = true;

            try {
                // Récupérer l'URL et le token depuis les métadonnées de la page
                const createUrl = document.querySelector('meta[name="create-url"]')?.getAttribute('content') || '/sheet-prices';
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

                const response = await fetch(createUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        material_id: this.createForm.material_id,
                        thickness_mm: parseFloat(this.createForm.thickness_mm),
                        unit_price: parseFloat(this.createForm.unit_price),
                        active: true,
                        effective_from: new Date().toISOString().split('T')[0]
                    })
                });

                const data = await response.json();

                if (response.ok) {
                    // Ajouter le nouveau prix à la liste
                    const newPrice = {
                        id: data.price.id,
                        material_id: data.price.material_id,
                        material_name: data.price.material.name,
                        material_slug: data.price.material.slug,
                        material_color: data.price.material.color_code || '#gray',
                        thickness_mm: data.price.thickness_mm,
                        unit_price: data.price.unit_price,
                        is_active: data.price.is_currently_valid,
                        active: data.price.active,
                        effective_from: data.price.effective_from,
                        effective_until: data.price.effective_until,
                        notes: data.price.notes,
                        variation: null,
                        created_at: data.price.created_at
                    };

                    this.prices.unshift(newPrice);
                    this.applyFilters();
                    this.closeCreateModal();
                    
                    this.showToast('success', data.message || 'Prix créé avec succès !');
                } else {
                    if (data.errors) {
                        this.createFormErrors = data.errors;
                    } else {
                        this.showToast('error', data.message || 'Erreur lors de la création du prix.');
                    }
                }
            } catch (error) {
                console.error('Erreur lors de la création:', error);
                this.showToast('error', 'Erreur de connexion. Veuillez réessayer.');
            } finally {
                this.isSubmittingCreate = false;
            }
        },

        // === SYSTÈME DE NOTIFICATIONS TOAST ===
        
        /**
         * Affiche une notification toast
         * @param {string} type - Type de notification (success, error, warning)
         * @param {string} message - Message à afficher
         */
        showToast(type, message) {
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            
            const iconPaths = {
                success: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>',
                error: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>',
                warning: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>'
            };

            toast.innerHTML = `
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            ${iconPaths[type] || iconPaths.success}
                        </svg>
                        <span>${message}</span>
                    </div>
                    <button onclick="this.parentElement.parentElement.remove()" class="ml-4 text-white hover:text-gray-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            `;

            const container = document.getElementById('toast-container');
            if (container) {
                container.appendChild(toast);

                // Animation d'entrée
                setTimeout(() => toast.classList.add('show'), 100);

                // Auto-removal après 5 secondes
                setTimeout(() => {
                    toast.classList.remove('show');
                    setTimeout(() => toast.remove(), 300);
                }, 5000);
            }
        },

        // === GESTION DES FILTRES ===
        
        /**
         * Applique tous les filtres et met à jour l'affichage
         */
        applyFilters() {
            let filtered = [...this.prices];
            
            // Recherche textuelle globale
            if (this.filters.search) {
                const search = this.filters.search.toLowerCase();
                filtered = filtered.filter(price => 
                    price.material_name.toLowerCase().includes(search) ||
                    price.material_slug.toLowerCase().includes(search) ||
                    price.thickness_mm.toString().includes(search) ||
                    price.unit_price.toString().includes(search) ||
                    (price.notes && price.notes.toLowerCase().includes(search))
                );
            }
            
            // Filtre par matériau
            if (this.filters.material_id !== '') {
                filtered = filtered.filter(price => price.material_id == this.filters.material_id);
            }
            
            // Filtre par statut (actif/inactif)
            if (this.filters.active !== '') {
                const isActive = this.filters.active === 'true';
                filtered = filtered.filter(price => price.is_active === isActive);
            }
            
            // Filtre par plage d'épaisseur
            if (this.filters.thickness_range) {
                switch (this.filters.thickness_range) {
                    case 'thin':
                        filtered = filtered.filter(price => price.thickness_mm <= 2);
                        break;
                    case 'medium':
                        filtered = filtered.filter(price => price.thickness_mm > 2 && price.thickness_mm <= 10);
                        break;
                    case 'thick':
                        filtered = filtered.filter(price => price.thickness_mm > 10);
                        break;
                }
            }
            
            // Application du tri
            this.applySorting(filtered);
            
            this.filteredPrices = filtered;
            this.updateActiveFilters();
            this.updatePagination();
        },

        /**
         * Applique le tri sur les données filtrées
         * @param {Array} data - Données à trier
         */
        applySorting(data) {
            data.sort((a, b) => {
                let aVal = a[this.sortField];
                let bVal = b[this.sortField];
                
                // Traitement spécial pour les dates
                if (this.sortField === 'created_at' || this.sortField === 'effective_from') {
                    aVal = new Date(aVal);
                    bVal = new Date(bVal);
                }
                
                // Tri croissant ou décroissant
                if (this.sortDirection === 'asc') {
                    return aVal > bVal ? 1 : -1;
                } else {
                    return aVal < bVal ? 1 : -1;
                }
            });
        },
        
        /**
         * Met à jour la liste des filtres actifs pour l'affichage
         */
        updateActiveFilters() {
            this.activeFilters = [];
            
            if (this.filters.search) {
                this.activeFilters.push({
                    key: 'search',
                    label: `Recherche: "${this.filters.search}"`
                });
            }
            
            if (this.filters.material_id !== '') {
                const material = this.prices.find(p => p.material_id == this.filters.material_id);
                this.activeFilters.push({
                    key: 'material_id',
                    label: `Matériau: ${material ? material.material_name : 'Inconnu'}`
                });
            }
            
            if (this.filters.active !== '') {
                this.activeFilters.push({
                    key: 'active',
                    label: `Statut: ${this.filters.active === 'true' ? 'Actifs' : 'Inactifs'}`
                });
            }
            
            if (this.filters.thickness_range) {
                const ranges = {
                    'thin': 'Fines (≤ 2mm)',
                    'medium': 'Moyennes (2-10mm)',
                    'thick': 'Épaisses (> 10mm)'
                };
                this.activeFilters.push({
                    key: 'thickness_range',
                    label: `Épaisseur: ${ranges[this.filters.thickness_range]}`
                });
            }
        },
        
        /**
         * Supprime un filtre spécifique
         * @param {string} key - Clé du filtre à supprimer
         */
        removeFilter(key) {
            this.filters[key] = '';
            this.applyFilters();
        },
        
        /**
         * Réinitialise tous les filtres
         */
        clearFilters() {
            this.filters = {
                search: '',
                material_id: '',
                active: '',
                thickness_range: ''
            };
            this.applyFilters();
        },
        
        /**
         * Vérifie si des filtres sont actifs
         * @returns {boolean} True si au moins un filtre est actif
         */
        hasActiveFilters() {
            return this.activeFilters.length > 0;
        },
        
        // === GESTION DU TRI ===
        
        /**
         * Change le tri par un champ donné
         * @param {string} field - Champ à trier
         */
        sortBy(field) {
            if (this.sortField === field) {
                // Inverser la direction si on clique sur le même champ
                this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
            } else {
                // Nouveau champ, commencer par tri croissant
                this.sortField = field;
                this.sortDirection = 'asc';
            }
            this.applyFilters();
        },
        
        // === GESTION DE LA PAGINATION ===
        
        /**
         * Met à jour les données de pagination
         */
        updatePagination() {
            this.totalPages = Math.ceil(this.filteredPrices.length / this.perPage);
            this.currentPage = Math.min(this.currentPage, this.totalPages || 1);
            
            const start = (this.currentPage - 1) * this.perPage;
            const end = start + this.perPage;
            this.paginatedPrices = this.filteredPrices.slice(start, end);
        },
        
        /**
         * Va à une page spécifique
         * @param {number} page - Numéro de page
         */
        goToPage(page) {
            const pageNum = parseInt(page);
            if (isNaN(pageNum) || pageNum < 1 || pageNum > this.totalPages) {
                return;
            }
            
            this.currentPage = pageNum;
            this.jumpToPage = null; // Reset le champ de saut
            this.updatePagination();
        },
        
        /**
         * Va à la page précédente
         */
        previousPage() {
            if (this.currentPage > 1) {
                this.currentPage--;
                this.updatePagination();
            }
        },
        
        /**
         * Va à la page suivante
         */
        nextPage() {
            if (this.currentPage < this.totalPages) {
                this.currentPage++;
                this.updatePagination();
            }
        },
        
        /**
         * Calcule les pages visibles dans la pagination
         * @returns {Array} Tableau des numéros de pages à afficher
         */
        get visiblePages() {
            const pages = [];
            const start = Math.max(1, this.currentPage - 2);
            const end = Math.min(this.totalPages, this.currentPage + 2);
            
            for (let i = start; i <= end; i++) {
                pages.push(i);
            }
            
            return pages;
        },
        
        // === GESTION DE LA SÉLECTION ===
        
        /**
         * Sélectionne/désélectionne tous les prix visibles
         */
        toggleSelectAll() {
            if (this.selectedPrices.length === this.filteredPrices.length) {
                this.selectedPrices = [];
            } else {
                this.selectedPrices = this.filteredPrices.map(price => price.id);
            }
        },
        
        /**
         * Efface toutes les sélections
         */
        clearSelection() {
            this.selectedPrices = [];
        },
        
        // === UTILITAIRES DE FORMATAGE ===
        
        /**
         * Formate un prix en devise locale
         * @param {number} price - Prix à formater
         * @returns {string} Prix formaté avec devise
         */
        formatPrice(price) {
            return new Intl.NumberFormat('fr-FR').format(price) + ' FCFA';
        },
        
        /**
         * Formate une date au format local
         * @param {string} date - Date ISO à formater
         * @returns {string} Date formatée
         */
        formatDate(date) {
            if (!date) return '';
            return new Date(date).toLocaleDateString('fr-FR');
        },
        
        // === ACTIONS INDIVIDUELLES ===
        
        /**
         * Supprime un prix spécifique
         * @param {number} id - ID du prix à supprimer
         */
        deletePrice(id) {
            const price = this.prices.find(p => p.id === id);
            const message = `Êtes-vous sûr de vouloir supprimer le prix "${price.material_name} ${price.thickness_mm}mm" ?`;
            
            if (confirm(message)) {
                const deleteUrl = `/sheet-prices/${id}`;
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                
                fetch(deleteUrl, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    }
                })
                .then(response => {
                    if (response.ok) {
                        this.prices = this.prices.filter(price => price.id !== id);
                        this.applyFilters();
                        this.showToast('success', 'Prix supprimé avec succès');
                    } else {
                        throw new Error('Erreur serveur');
                    }
                })
                .catch(error => {
                    console.error('Erreur lors de la suppression:', error);
                    this.showToast('error', 'Erreur lors de la suppression');
                });
            }
        },
        
        // === ACTIONS GROUPÉES ===
        
        /**
         * Modification en lot des prix sélectionnés
         */
        bulkUpdate() {
            if (this.selectedPrices.length === 0) {
                this.showToast('warning', 'Veuillez sélectionner au moins un prix.');
                return;
            }
            this.showToast('warning', 'Fonctionnalité en développement.');
        },
        
        /**
         * Export des prix sélectionnés
         */
        bulkExport() {
            if (this.selectedPrices.length === 0) {
                this.showToast('warning', 'Veuillez sélectionner au moins un prix.');
                return;
            }
            this.showToast('warning', 'Fonctionnalité en développement.');
        },
        
        /**
         * Suppression en lot des prix sélectionnés
         */
        bulkDelete() {
            if (this.selectedPrices.length === 0) {
                this.showToast('warning', 'Veuillez sélectionner au moins un prix.');
                return;
            }
            this.showToast('warning', 'Fonctionnalité en développement.');
        }
    }
}

// Export pour utilisation en module ES6 si nécessaire
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { sheetPricesIndex };
}

// Rendre disponible globalement
if (typeof window !== 'undefined') {
    window.sheetPricesIndex = sheetPricesIndex;
}