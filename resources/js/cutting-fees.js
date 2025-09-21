// === CUTTING FEES ALPINE.JS COMPONENTS ===

// Composant principal pour l'index des forfaits de découpe
function cuttingFeesIndex() {
    return {
        // Données des forfaits depuis la base de données
        fees: [],
        materials: [],
        
        // État des filtres
        filters: {
            search: '',
            material_id: '',
            active: '',
            thickness_from: '',
            thickness_to: '',
            effective_status: ''
        },
        
        // Affichage des filtres
        showFilters: false,
        
        // État de tri
        sortField: 'material_id',
        sortDirection: 'asc',
        
        // État de pagination
        currentPage: 1,
        perPage: 20,
        jumpToPage: null,
        
        // Sélection
        selectedFees: [],
        
        // Modal de création
        showCreateModal: false,
        isSubmittingCreate: false,
        modalKeydownHandler: null,
        createForm: {
            material_id: '',
            thickness_from: '',
            thickness_to: '',
            fee_amount: '',
            effective_from: '',
            effective_until: '',
            notes: ''
        },
        createFormErrors: {},
        showCreatePreview: false,
        createPreview: {
            range: '',
            formattedFee: '',
            conflicts: []
        },
        
        // Modal de modification groupée
        showBulkModal: false,
        bulkForm: {
            fee_amount: '',
            adjustment_factor: '',
            effective_from: '',
            notes: ''
        },
        bulkFormErrors: {},
        
        // Données calculées
        filteredFees: [],
        paginatedFees: [],
        totalPages: 0,
        activeFilters: [],
        
        // Initialisation
        init() {
            this.showCreateModal = false;
            this.showBulkModal = false;
            this.applyFilters();
        },

        // === GESTION DU MODAL DE CRÉATION ===
        
        openCreateModal() {
            this.showCreateModal = true;
            this.resetCreateForm();
            this.createForm.effective_from = new Date().toISOString().split('T')[0];
            this.addModalKeyListener();
        },

        closeCreateModal() {
            this.showCreateModal = false;
            this.resetCreateForm();
            this.removeModalKeyListener();
        },

        resetCreateForm() {
            this.createForm = {
                material_id: '',
                thickness_from: '',
                thickness_to: '',
                fee_amount: '',
                effective_from: '',
                effective_until: '',
                notes: ''
            };
            this.createFormErrors = {};
            this.showCreatePreview = false;
            this.isSubmittingCreate = false;
        },

        onCreateFormChange() {
            this.validateCreateForm();
            this.updateCreatePreview();
        },

        updateCreatePreview() {
            if (this.createForm.thickness_from && this.createForm.thickness_to && 
                this.createForm.fee_amount && this.createForm.material_id) {
                
                const from = parseFloat(this.createForm.thickness_from);
                const to = parseFloat(this.createForm.thickness_to);
                const amount = parseFloat(this.createForm.fee_amount);
                
                if (!isNaN(from) && !isNaN(to) && !isNaN(amount) && from <= to) {
                    this.createPreview = {
                        range: from === to ? `${from} mm` : `${from} - ${to} mm`,
                        formattedFee: this.formatPrice(amount),
                        conflicts: this.checkConflicts(this.createForm.material_id, from, to)
                    };
                    this.showCreatePreview = true;
                } else {
                    this.showCreatePreview = false;
                }
            } else {
                this.showCreatePreview = false;
            }
        },

        checkConflicts(materialId, from, to) {
            if (!materialId) return [];
            
            return this.fees.filter(fee => 
                fee.material_id == materialId &&
                fee.active &&
                fee.id !== this.editingFeeId &&
                ((fee.thickness_from <= to && fee.thickness_to >= from))
            );
        },

        validateCreateForm() {
            this.createFormErrors = {};

            if (!this.createForm.material_id) {
                this.createFormErrors.material_id = 'Le matériau est obligatoire.';
            }

            if (!this.createForm.thickness_from) {
                this.createFormErrors.thickness_from = 'L\'épaisseur minimale est obligatoire.';
            } else {
                const from = parseFloat(this.createForm.thickness_from);
                if (isNaN(from) || from < 0.1 || from > 50) {
                    this.createFormErrors.thickness_from = 'L\'épaisseur doit être entre 0.1 et 50 mm.';
                }
            }

            if (!this.createForm.thickness_to) {
                this.createFormErrors.thickness_to = 'L\'épaisseur maximale est obligatoire.';
            } else {
                const to = parseFloat(this.createForm.thickness_to);
                const from = parseFloat(this.createForm.thickness_from);
                if (isNaN(to) || to < 0.1 || to > 50) {
                    this.createFormErrors.thickness_to = 'L\'épaisseur doit être entre 0.1 et 50 mm.';
                } else if (!isNaN(from) && to < from) {
                    this.createFormErrors.thickness_to = 'L\'épaisseur maximale doit être supérieure ou égale à la minimale.';
                }
            }

            if (!this.createForm.fee_amount) {
                this.createFormErrors.fee_amount = 'Le montant du forfait est obligatoire.';
            } else {
                const amount = parseFloat(this.createForm.fee_amount);
                if (isNaN(amount) || amount < 0) {
                    this.createFormErrors.fee_amount = 'Le montant doit être supérieur ou égal à 0.';
                }
            }

            if (!this.createForm.effective_from) {
                this.createFormErrors.effective_from = 'La date d\'effet est obligatoire.';
            }

            if (this.createForm.effective_until && this.createForm.effective_from) {
                if (new Date(this.createForm.effective_until) <= new Date(this.createForm.effective_from)) {
                    this.createFormErrors.effective_until = 'La date de fin doit être postérieure à la date de début.';
                }
            }

            return Object.keys(this.createFormErrors).length === 0;
        },

        async submitCreateForm() {
            if (!this.validateCreateForm()) {
                return;
            }

            this.isSubmittingCreate = true;

            try {
                const response = await fetch('/cutting-fees', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        material_id: parseInt(this.createForm.material_id),
                        thickness_from: parseFloat(this.createForm.thickness_from),
                        thickness_to: parseFloat(this.createForm.thickness_to),
                        fee_amount: parseFloat(this.createForm.fee_amount),
                        active: true,
                        effective_from: this.createForm.effective_from,
                        effective_until: this.createForm.effective_until || null,
                        notes: this.createForm.notes || null
                    })
                });

                const data = await response.json();

                if (response.ok) {
                    // Ajouter le nouveau forfait à la liste
                    const newFee = this.transformFeeData(data.fee);
                    this.fees.unshift(newFee);
                    this.applyFilters();
                    this.closeCreateModal();
                    
                    this.showToast('success', data.message || 'Forfait créé avec succès !');
                } else {
                    if (data.errors) {
                        this.createFormErrors = data.errors;
                    } else {
                        this.showToast('error', data.message || 'Erreur lors de la création du forfait.');
                    }
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('error', 'Erreur de connexion. Veuillez réessayer.');
            } finally {
                this.isSubmittingCreate = false;
            }
        },

        // === GESTION DU MODAL BULK ===

        openBulkModal() {
            if (this.selectedFees.length === 0) {
                this.showToast('warning', 'Veuillez sélectionner au moins un forfait.');
                return;
            }
            this.showBulkModal = true;
            this.resetBulkForm();
        },

        closeBulkModal() {
            this.showBulkModal = false;
            this.resetBulkForm();
        },

        resetBulkForm() {
            this.bulkForm = {
                fee_amount: '',
                adjustment_factor: '',
                effective_from: new Date().toISOString().split('T')[0],
                notes: ''
            };
            this.bulkFormErrors = {};
        },

        async submitBulkUpdate() {
            if (!this.validateBulkForm()) {
                return;
            }

            try {
                const updates = this.selectedFees.map(feeId => {
                    const fee = this.fees.find(f => f.id === feeId);
                    let newAmount = fee.fee_amount;
                    
                    if (this.bulkForm.fee_amount) {
                        newAmount = parseFloat(this.bulkForm.fee_amount);
                    } else if (this.bulkForm.adjustment_factor) {
                        newAmount = fee.fee_amount * parseFloat(this.bulkForm.adjustment_factor);
                    }
                    
                    return {
                        id: feeId,
                        fee_amount: newAmount,
                        active: true
                    };
                });

                const response = await fetch('/cutting-fees/bulk-update', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        updates: updates,
                        effective_from: this.bulkForm.effective_from,
                        notes: this.bulkForm.notes
                    })
                });

                const data = await response.json();

                if (response.ok) {
                    // Mettre à jour les forfaits localement
                    updates.forEach(update => {
                        const feeIndex = this.fees.findIndex(f => f.id === update.id);
                        if (feeIndex !== -1) {
                            this.fees[feeIndex].fee_amount = update.fee_amount;
                            this.fees[feeIndex].formatted_fee = this.formatPrice(update.fee_amount);
                        }
                    });
                    
                    this.applyFilters();
                    this.closeBulkModal();
                    this.selectedFees = [];
                    
                    this.showToast('success', data.message || 'Forfaits mis à jour avec succès !');
                } else {
                    this.showToast('error', data.message || 'Erreur lors de la mise à jour.');
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('error', 'Erreur de connexion. Veuillez réessayer.');
            }
        },

        validateBulkForm() {
            this.bulkFormErrors = {};

            if (!this.bulkForm.fee_amount && !this.bulkForm.adjustment_factor) {
                this.bulkFormErrors.general = 'Veuillez spécifier soit un nouveau montant, soit un facteur d\'ajustement.';
            }

            if (this.bulkForm.fee_amount && this.bulkForm.adjustment_factor) {
                this.bulkFormErrors.general = 'Veuillez choisir soit un nouveau montant, soit un facteur d\'ajustement, pas les deux.';
            }

            if (this.bulkForm.fee_amount) {
                const amount = parseFloat(this.bulkForm.fee_amount);
                if (isNaN(amount) || amount < 0) {
                    this.bulkFormErrors.fee_amount = 'Le montant doit être supérieur ou égal à 0.';
                }
            }

            if (this.bulkForm.adjustment_factor) {
                const factor = parseFloat(this.bulkForm.adjustment_factor);
                if (isNaN(factor) || factor <= 0) {
                    this.bulkFormErrors.adjustment_factor = 'Le facteur doit être supérieur à 0.';
                }
            }

            if (!this.bulkForm.effective_from) {
                this.bulkFormErrors.effective_from = 'La date d\'effet est obligatoire.';
            }

            return Object.keys(this.bulkFormErrors).length === 0;
        },

        // === GESTION DES FILTRES ===
        
        applyFilters() {
            let filtered = [...this.fees];
            
            // Recherche textuelle
            if (this.filters.search) {
                const search = this.filters.search.toLowerCase();
                filtered = filtered.filter(fee => 
                    fee.material_name.toLowerCase().includes(search) ||
                    fee.thickness_range.toLowerCase().includes(search) ||
                    fee.fee_amount.toString().includes(search) ||
                    (fee.notes && fee.notes.toLowerCase().includes(search))
                );
            }
            
            // Filtre matériau
            if (this.filters.material_id !== '') {
                filtered = filtered.filter(fee => fee.material_id == this.filters.material_id);
            }
            
            // Filtre statut
            if (this.filters.active !== '') {
                const isActive = this.filters.active === 'true';
                filtered = filtered.filter(fee => fee.active === isActive);
            }

            // Filtre épaisseur
            if (this.filters.thickness_from !== '') {
                const thickness = parseFloat(this.filters.thickness_from);
                filtered = filtered.filter(fee => fee.thickness_to >= thickness);
            }

            if (this.filters.thickness_to !== '') {
                const thickness = parseFloat(this.filters.thickness_to);
                filtered = filtered.filter(fee => fee.thickness_from <= thickness);
            }

            // Filtre statut d'efficacité
            if (this.filters.effective_status !== '') {
                const now = new Date();
                if (this.filters.effective_status === 'current') {
                    filtered = filtered.filter(fee => 
                        new Date(fee.effective_from) <= now &&
                        (!fee.effective_until || new Date(fee.effective_until) >= now)
                    );
                } else if (this.filters.effective_status === 'future') {
                    filtered = filtered.filter(fee => new Date(fee.effective_from) > now);
                } else if (this.filters.effective_status === 'expired') {
                    filtered = filtered.filter(fee => 
                        fee.effective_until && new Date(fee.effective_until) < now
                    );
                }
            }
            
            // Tri
            filtered.sort((a, b) => {
                let aVal = a[this.sortField];
                let bVal = b[this.sortField];
                
                if (this.sortField.includes('date') || this.sortField === 'created_at') {
                    aVal = new Date(aVal);
                    bVal = new Date(bVal);
                }
                
                if (this.sortDirection === 'asc') {
                    return aVal > bVal ? 1 : -1;
                } else {
                    return aVal < bVal ? 1 : -1;
                }
            });
            
            this.filteredFees = filtered;
            this.updateActiveFilters();
            this.updatePagination();
        },
        
        updateActiveFilters() {
            this.activeFilters = [];
            
            if (this.filters.search) {
                this.activeFilters.push({
                    key: 'search',
                    label: `Recherche: "${this.filters.search}"`
                });
            }
            
            if (this.filters.material_id !== '') {
                const material = this.materials.find(m => m.id == this.filters.material_id);
                this.activeFilters.push({
                    key: 'material_id',
                    label: `Matériau: ${material ? material.name : 'Inconnu'}`
                });
            }
            
            if (this.filters.active !== '') {
                this.activeFilters.push({
                    key: 'active',
                    label: `Statut: ${this.filters.active === 'true' ? 'Actifs' : 'Inactifs'}`
                });
            }

            if (this.filters.thickness_from !== '') {
                this.activeFilters.push({
                    key: 'thickness_from',
                    label: `Épaisseur min: ${this.filters.thickness_from}mm`
                });
            }

            if (this.filters.thickness_to !== '') {
                this.activeFilters.push({
                    key: 'thickness_to',
                    label: `Épaisseur max: ${this.filters.thickness_to}mm`
                });
            }

            if (this.filters.effective_status !== '') {
                const statusLabels = {
                    'current': 'En cours',
                    'future': 'Futurs',
                    'expired': 'Expirés'
                };
                this.activeFilters.push({
                    key: 'effective_status',
                    label: `Période: ${statusLabels[this.filters.effective_status]}`
                });
            }
        },
        
        removeFilter(key) {
            this.filters[key] = '';
            this.applyFilters();
        },
        
        clearFilters() {
            this.filters = {
                search: '',
                material_id: '',
                active: '',
                thickness_from: '',
                thickness_to: '',
                effective_status: ''
            };
            this.applyFilters();
        },
        
        hasActiveFilters() {
            return this.activeFilters.length > 0;
        },
        
        // === TRI ===
        sortBy(field) {
            if (this.sortField === field) {
                this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
            } else {
                this.sortField = field;
                this.sortDirection = 'asc';
            }
            this.applyFilters();
        },
        
        // === PAGINATION ===
        updatePagination() {
            this.totalPages = Math.ceil(this.filteredFees.length / this.perPage);
            this.currentPage = Math.min(this.currentPage, this.totalPages || 1);
            
            const start = (this.currentPage - 1) * this.perPage;
            const end = start + this.perPage;
            this.paginatedFees = this.filteredFees.slice(start, end);
        },
        
        goToPage(page) {
            const pageNum = parseInt(page);
            if (isNaN(pageNum) || pageNum < 1 || pageNum > this.totalPages) {
                return;
            }
            
            this.currentPage = pageNum;
            this.jumpToPage = null;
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
        
        // === SÉLECTION ===
        toggleSelectAll() {
            if (this.selectedFees.length === this.filteredFees.length) {
                this.selectedFees = [];
            } else {
                this.selectedFees = this.filteredFees.map(fee => fee.id);
            }
        },
        
        clearSelection() {
            this.selectedFees = [];
        },
        
        // === UTILITAIRES ===
        formatPrice(price) {
            return new Intl.NumberFormat('fr-FR').format(price) + ' FCFA';
        },
        
        formatDate(date) {
            if (!date) return '';
            return new Date(date).toLocaleDateString('fr-FR');
        },

        transformFeeData(feeData) {
            return {
                id: feeData.id,
                material_id: feeData.material_id,
                material_name: feeData.material.name,
                material_slug: feeData.material.slug,
                material_color: feeData.material.color_code || '#6b7280',
                thickness_from: feeData.thickness_from,
                thickness_to: feeData.thickness_to,
                thickness_range: feeData.thickness_range,
                fee_amount: feeData.fee_amount,
                formatted_fee: feeData.formatted_fee,
                active: feeData.active,
                effective_from: feeData.effective_from,
                effective_until: feeData.effective_until,
                notes: feeData.notes,
                created_at: feeData.created_at
            };
        },
        
        // === ACTIONS ===
        async deleteFee(id) {
            const fee = this.fees.find(f => f.id === id);
            const message = `Êtes-vous sûr de vouloir supprimer le forfait "${fee.material_name} ${fee.thickness_range}" ?`;
            
            if (confirm(message)) {
                try {
                    const response = await fetch(`/cutting-fees/${id}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        }
                    });

                    if (response.ok) {
                        this.fees = this.fees.filter(fee => fee.id !== id);
                        this.selectedFees = this.selectedFees.filter(feeId => feeId !== id);
                        this.applyFilters();
                        this.showToast('success', 'Forfait supprimé avec succès');
                    } else {
                        const data = await response.json();
                        this.showToast('error', data.message || 'Erreur lors de la suppression');
                    }
                } catch (error) {
                    console.error('Erreur:', error);
                    this.showToast('error', 'Erreur de connexion');
                }
            }
        },

        async bulkDelete() {
            if (this.selectedFees.length === 0) {
                this.showToast('warning', 'Veuillez sélectionner au moins un forfait.');
                return;
            }

            const message = `Êtes-vous sûr de vouloir supprimer ${this.selectedFees.length} forfait(s) ?`;
            
            if (confirm(message)) {
                this.showToast('info', 'Suppression en cours...');
                // Implémentation de la suppression groupée
            }
        },

        // === GESTION DES MODALS ===
        addModalKeyListener() {
            this.modalKeydownHandler = (event) => {
                if (event.key === 'Escape') {
                    if (this.showCreateModal) this.closeCreateModal();
                    if (this.showBulkModal) this.closeBulkModal();
                }
            };
            document.addEventListener('keydown', this.modalKeydownHandler);
        },

        removeModalKeyListener() {
            if (this.modalKeydownHandler) {
                document.removeEventListener('keydown', this.modalKeydownHandler);
                this.modalKeydownHandler = null;
            }
        },

        // === NOTIFICATIONS ===
        showToast(type, message) {
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.innerHTML = `
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            ${type === 'success' ? 
                                '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>' :
                                type === 'error' ?
                                '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>' :
                                type === 'warning' ?
                                '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.502 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>' :
                                '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>'
                            }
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

            const container = document.getElementById('toast-container') || this.createToastContainer();
            container.appendChild(toast);

            setTimeout(() => toast.classList.add('show'), 100);
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }, 5000);
        },

        createToastContainer() {
            const container = document.createElement('div');
            container.id = 'toast-container';
            container.className = 'fixed top-4 right-4 z-50';
            document.body.appendChild(container);
            return container;
        }
    }
}

// Composant pour l'analyse de couverture
function coverageAnalysis() {
    return {
        material: null,
        coverage: null,
        
        init() {
            // Initialisation si nécessaire
        },

        getCoveragePercentage() {
            if (!this.coverage || !this.coverage.total_coverage) return 0;
            const maxThickness = this.coverage.max_thickness || 50;
            return Math.min((this.coverage.total_coverage / maxThickness) * 100, 100);
        },

        hasGaps() {
            return this.coverage && this.coverage.has_gaps;
        },

        hasOverlaps() {
            return this.coverage && this.coverage.has_overlaps;
        },

        formatThickness(thickness) {
            return `${thickness} mm`;
        }
    }
}

// Export des fonctions pour utilisation globale
window.cuttingFeesIndex = cuttingFeesIndex;
window.coverageAnalysis = coverageAnalysis;