@extends('layouts.app')

@section('title', 'Configuration Prix de Feuilles')

@section('content')
<div class="min-h-screen bg-gray-50 py-8" x-data="priceConfigurationApp()">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Header -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <h1 class="text-3xl font-bold text-gray-900">Configuration des prix de feuilles</h1>
                <a href="{{ route('sheet-prices.index') }}" 
                   class="text-gray-500 hover:text-gray-700 flex items-center transition-colors">
                    <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Annuler
                </a>
            </div>
            <p class="text-gray-600 mt-2">Configurez les prix pour un matériau et une taille spécifiques</p>
        </div>

        <!-- Messages -->
        @if(session('success'))
            <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg">
                <p class="text-green-800">{{ session('success') }}</p>
            </div>
        @endif
        
        <!-- Contenu principal -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="p-6">
                
                <!-- Section 1: Sélection Matériau et Taille -->
                <div class="mb-8">
                    <h2 class="text-xl font-semibold text-gray-900 mb-6">1. Sélection du matériau et de la taille</h2>
                    
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- Matériau -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-3">
                                Matériau <span class="text-red-500">*</span>
                            </label>
                            <select x-model="form.material_id" 
                                    @change="onMaterialChange()"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Sélectionner un matériau...</option>
                                @foreach($materials as $material)
                                    <option value="{{ $material->id }}">{{ $material->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Taille -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-3">
                                Taille de feuille <span class="text-red-500">*</span>
                            </label>
                            <select x-model="form.size_id" 
                                    @change="onSizeChange()"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Sélectionner une taille...</option>
                                @foreach($sheetSizes as $size)
                                    <option value="{{ $size->id }}">{{ $size->designation }} ({{ $size->width_mm }} × {{ $size->height_mm }} mm)</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Aperçu sélection -->
                    <div x-show="selectedMaterial && selectedSize" x-transition class="mt-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
                        <h4 class="font-medium text-blue-900 mb-2">Configuration sélectionnée</h4>
                        <div class="flex items-center space-x-4 text-sm">
                            <span class="flex items-center">
                                <div class="w-4 h-4 rounded-full mr-2 border" :style="`background-color: ${selectedMaterial?.color_code || '#6B7280'}`"></div>
                                <span x-text="selectedMaterial?.name"></span>
                            </span>
                            <span class="text-gray-500">•</span>
                            <span x-text="selectedSize ? `${selectedSize.designation} (${selectedSize.width_mm} × ${selectedSize.height_mm} mm)` : ''"></span>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Configuration des prix -->
                <div x-show="canConfigurePrices" x-transition class="mb-8">
                    <h2 class="text-xl font-semibold text-gray-900 mb-6">2. Configuration des prix par épaisseur</h2>
                    
                    <!-- Épaisseurs standards -->
                    <div class="mb-6">
                        <h3 class="text-sm font-medium text-gray-700 mb-3">Épaisseurs standards (cliquez pour ajouter)</h3>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="thickness in standardThicknesses" :key="thickness">
                                <button type="button"
                                        @click="addStandardThickness(thickness)"
                                        class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-medium border-2 cursor-pointer transition-all duration-200"
                                        :class="hasThickness(thickness) ? 
                                               'border-green-500 bg-green-100 text-green-800 ring-2 ring-green-200' : 
                                               'border-blue-200 bg-blue-50 text-blue-700 hover:border-blue-300 hover:bg-blue-100'">
                                    <span x-text="thickness + ' mm'"></span>
                                    <svg x-show="hasThickness(thickness)" class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Tableau des prix -->
                    <div class="mb-6">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-sm font-medium text-gray-700">Prix configurés</h3>
                            <button type="button" 
                                    @click="addCustomRow()"
                                    class="inline-flex items-center px-3 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                </svg>
                                Ajouter épaisseur personnalisée
                            </button>
                        </div>

                        <div x-show="form.pricing.length > 0" class="overflow-x-auto">
                            <table class="w-full border border-gray-200 rounded-lg">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Épaisseur (mm)</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Prix feuille (FCFA)</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Forfait découpe (FCFA)</th>
                                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actif</th>
                                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <template x-for="(row, index) in form.pricing" :key="index">
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3">
                                                <input type="number" 
                                                       x-model.number="row.thickness"
                                                       @input="validateRow(index)"
                                                       step="0.1" min="0.1" max="50"
                                                       class="w-20 px-2 py-1 text-center border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500"
                                                       :class="{'border-red-300': row.errors?.thickness}">
                                                <div x-show="row.errors?.thickness" class="text-xs text-red-500 mt-1" x-text="row.errors.thickness"></div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <input type="number" 
                                                       x-model.number="row.sheet_price"
                                                       min="0" step="100"
                                                       class="w-32 px-2 py-1 text-right border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500">
                                            </td>
                                            <td class="px-4 py-3">
                                                <input type="number" 
                                                       x-model.number="row.cutting_fee"
                                                       min="0" step="1000"
                                                       class="w-32 px-2 py-1 text-right border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500">
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                <input type="checkbox" 
                                                       x-model="row.active"
                                                       class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                <button type="button" 
                                                        @click="removeRow(index)"
                                                        class="text-red-600 hover:text-red-800 p-1">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                </button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <div x-show="form.pricing.length === 0" class="text-center py-12 text-gray-500 border border-gray-200 rounded-lg">
                            <svg class="w-12 h-12 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M12 4v16m8-8H4"/>
                            </svg>
                            <p class="font-medium">Aucune épaisseur configurée</p>
                            <p class="text-sm">Sélectionnez des épaisseurs standards ou ajoutez-en manuellement</p>
                        </div>
                    </div>

                    <!-- Statistiques -->
                    <div x-show="form.pricing.length > 0" x-transition class="grid grid-cols-2 md:grid-cols-4 gap-4 p-4 bg-gray-50 rounded-lg">
                        <div class="text-center">
                            <div class="text-2xl font-bold text-blue-600" x-text="form.pricing.length"></div>
                            <div class="text-sm text-gray-600">Épaisseurs</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-green-600" x-text="getStatsRange('sheet_price')"></div>
                            <div class="text-sm text-gray-600">Prix feuilles</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-purple-600" x-text="getStatsRange('cutting_fee')"></div>
                            <div class="text-sm text-gray-600">Forfaits découpe</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-orange-600" x-text="formatPrice(getTotalValue())"></div>
                            <div class="text-sm text-gray-600">Valeur totale</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bouton de validation -->
            <div x-show="canConfigurePrices && form.pricing.length > 0" class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex justify-end">
                <button type="button" 
                        @click="createConfiguration()"
                        :disabled="isLoading || !isFormValid()"
                        class="inline-flex items-center px-6 py-3 border border-transparent text-base font-medium rounded-lg text-white bg-green-600 hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed">
                    <span x-show="!isLoading" class="flex items-center">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Créer la configuration
                    </span>
                    <span x-show="isLoading" class="flex items-center">
                        <svg class="animate-spin w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Création en cours...
                    </span>
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function priceConfigurationApp() {
    return {
        // État
        isLoading: false,

        showToast(type, message) {
            switch(type) {
                case 'success':
                    showSuccessToast('Succès', message);
                    break;
                case 'error':
                    showErrorToast('Erreur', message);
                    break;
                case 'warning':
                    showWarningToast('Attention', message);
                    break;
                default:
                    showInfoToast('Information', message);
            }
        },
        
        // Données du formulaire
        form: {
            material_id: '',
            size_id: '',
            pricing: []
        },
        
        // Données de référence
        materials: {!! json_encode($materials) !!},
        sheetSizes: {!! json_encode($sheetSizes) !!},
        standardThicknesses: {!! json_encode($standardThicknesses) !!},
        
        // Objets sélectionnés
        selectedMaterial: null,
        selectedSize: null,

        // Computed properties
        get canConfigurePrices() {
            return this.form.material_id && this.form.size_id;
        },

        // Méthodes de sélection
        onMaterialChange() {
            this.selectedMaterial = this.materials.find(m => m.id == this.form.material_id);
            this.form.pricing = []; // Reset pricing when material changes
        },

        onSizeChange() {
            this.selectedSize = this.sheetSizes.find(s => s.id == this.form.size_id);
            this.form.pricing = []; // Reset pricing when size changes
        },

        // Gestion des épaisseurs
        hasThickness(thickness) {
            return this.form.pricing.some(row => row.thickness === thickness);
        },

        addStandardThickness(thickness) {
            if (!this.hasThickness(thickness)) {
                this.form.pricing.push({
                    thickness: thickness,
                    sheet_price: 0,
                    cutting_fee: 0,
                    active: true,
                    errors: {}
                });
                this.sortPricingByThickness();
            }
        },

        addCustomRow() {
            this.form.pricing.push({
                thickness: 1.0,
                sheet_price: 0,
                cutting_fee: 0,
                active: true,
                errors: {}
            });
        },

        removeRow(index) {
            this.form.pricing.splice(index, 1);
        },

        sortPricingByThickness() {
            this.form.pricing.sort((a, b) => a.thickness - b.thickness);
        },

        validateRow(index) {
            const row = this.form.pricing[index];
            if (!row.errors) row.errors = {};

            if (!row.thickness || row.thickness <= 0) {
                row.errors.thickness = 'Épaisseur requise';
            } else {
                const duplicates = this.form.pricing.filter((r, i) => 
                    i !== index && r.thickness === row.thickness
                );
                if (duplicates.length > 0) {
                    row.errors.thickness = 'Épaisseur dupliquée';
                } else {
                    delete row.errors.thickness;
                }
            }
        },

        // Statistiques
        getStatsRange(field) {
            if (this.form.pricing.length === 0) return '0';
            const values = this.form.pricing.map(row => row[field] || 0);
            const min = Math.min(...values);
            const max = Math.max(...values);
            return min === max ? this.formatPrice(min) : 
                   `${this.formatPrice(min)} - ${this.formatPrice(max)}`;
        },

        getTotalValue() {
            return this.form.pricing.reduce((total, row) => 
                total + (row.sheet_price || 0) + (row.cutting_fee || 0), 0
            );
        },

        formatPrice(value) {
            return new Intl.NumberFormat('fr-FR').format(value || 0) + ' FCFA';
        },

        // Validation
        isFormValid() {
            return this.form.material_id && 
                   this.form.size_id && 
                   this.form.pricing.length > 0 &&
                   this.form.pricing.every(row => 
                       row.thickness && 
                       row.sheet_price >= 0 && 
                       row.cutting_fee >= 0 &&
                       !row.errors?.thickness
                   );
        },

        // Création
        async createConfiguration() {
            if (!this.isFormValid()) {
                this.showToast('error', 'Veuillez corriger les erreurs avant de continuer');
                return;
            }

            this.isLoading = true;

            try {
                const response = await fetch('{{ route("materials.wizard.create") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        material_id: this.form.material_id,
                        size_id: this.form.size_id,
                        pricing_data: this.form.pricing
                    })
                });

                const result = await response.json();
                
                if (result.success) {
                    // Redirection vers la liste avec message de succès
                    this.showToast('success', result.message || 'Création effectuée avec succès!');
                    window.location.href = '{{ route("sheet-prices.index") }}?success=' + 
                        encodeURIComponent(result.message);
                } else {
                    this.showToast('error', result.message || 'Erreur lors de la création');

                }
            } catch (error) {
                this.showToast('error', 'Erreur de connexion. Veuillez réessayer.');

            } finally {
                this.isLoading = false;
            }
        }
    }
}
</script>
@endpush
@endsection