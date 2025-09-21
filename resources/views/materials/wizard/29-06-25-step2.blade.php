@extends('layouts.app')

@section('title', 'Nouveau Matériau - Étape 2/3')

@section('content')
<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Header avec progression -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-4">
                <h1 class="text-3xl font-bold text-gray-900">Prix et forfaits - {{ $materialData['name'] }}</h1>
                <a href="{{ route('materials.wizard.cancel') }}" 
                   class="text-gray-500 hover:text-gray-700 flex items-center">
                    <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Annuler
                </a>
            </div>
            
            <!-- Barre de progression -->
            <div class="w-full bg-gray-200 rounded-full h-2 mb-4">
                <div class="bg-blue-600 h-2 rounded-full" style="width: 66%"></div>
            </div>
            
            <!-- Étapes -->
            <div class="flex justify-between text-sm">
                <div class="flex items-center text-green-600 font-medium">
                    <div class="w-8 h-8 bg-green-600 text-white rounded-full flex items-center justify-center mr-2">✓</div>
                    Informations générales
                </div>
                <div class="flex items-center text-blue-600 font-medium">
                    <div class="w-8 h-8 bg-blue-600 text-white rounded-full flex items-center justify-center mr-2">2</div>
                    Prix et forfaits
                </div>
                <div class="flex items-center text-gray-400">
                    <div class="w-8 h-8 bg-gray-300 text-gray-600 rounded-full flex items-center justify-center mr-2">3</div>
                    Révision finale
                </div>
            </div>
        </div>

        <!-- Container principal -->
        <div x-data="materialWizardStep2()" class="space-y-6">
            
            <!-- Messages d'état -->
            <div x-show="showSuccess" 
                 x-transition 
                 class="p-4 bg-green-50 border border-green-200 rounded-md">
                <p class="text-green-800" x-text="successMessage"></p>
            </div>
            
            <div x-show="showError" 
                 x-transition 
                 class="p-4 bg-red-50 border border-red-200 rounded-md">
                <p class="text-red-800" x-text="errorMessage"></p>
            </div>

            <!-- Panel Épaisseurs standards -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Épaisseurs standards</h3>
                <p class="text-sm text-gray-600 mb-4">Cliquez sur les épaisseurs à ajouter rapidement</p>
                
                <div class="flex flex-wrap gap-2">
                    <template x-for="thickness in standardThicknesses" :key="thickness">
                        <button type="button"
                                @click="addStandardThickness(thickness)"
                                :disabled="hasThickness(thickness)"
                                :class="hasThickness(thickness) ? 
                                    'bg-gray-100 text-gray-400 cursor-not-allowed' : 
                                    'bg-blue-50 text-blue-700 hover:bg-blue-100'"
                                class="px-3 py-1 rounded-full text-sm font-medium border transition-colors">
                            <span x-text="thickness + 'mm'"></span>
                            <span x-show="hasThickness(thickness)" class="ml-1">✓</span>
                        </button>
                    </template>
                </div>
            </div>

            <!-- Formulaire principal -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-lg font-medium text-gray-900">Configuration des prix</h3>
                    <button type="button" 
                            @click="addPricingRow()"
                            class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 flex items-center">
                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                        </svg>
                        Ajouter une épaisseur
                    </button>
                </div>

                <!-- Tableau des prix -->
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left py-3 px-2 font-medium text-gray-900">Épaisseur (mm)</th>
                                <th class="text-left py-3 px-2 font-medium text-gray-900">Prix feuille (FCFA)</th>
                                <th class="text-left py-3 px-2 font-medium text-gray-900">Forfait découpe (FCFA)</th>
                                <th class="text-left py-3 px-2 font-medium text-gray-900">Actif</th>
                                <th class="text-center py-3 px-2 font-medium text-gray-900">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(row, index) in pricingData" :key="index">
                                <tr class="border-b border-gray-100 hover:bg-gray-50">
                                    <!-- Épaisseur -->
                                    <td class="py-3 px-2">
                                        <input type="number" 
                                               x-model.number="row.thickness"
                                               @input="validateRow(index)"
                                               step="0.1"
                                               min="0.1"
                                               max="50"
                                               class="w-24 px-2 py-1 border border-gray-300 rounded text-center focus:outline-none focus:ring-2 focus:ring-blue-500"
                                               :class="{'border-red-300 bg-red-50': row.errors?.thickness}">
                                        <div x-show="row.errors?.thickness" 
                                             class="text-xs text-red-600 mt-1" 
                                             x-text="row.errors.thickness"></div>
                                    </td>

                                    <!-- Prix feuille -->
                                    <td class="py-3 px-2">
                                        <input type="number" 
                                               x-model.number="row.sheet_price"
                                               @input="calculateTotals()"
                                               min="0"
                                               step="100"
                                               class="w-32 px-2 py-1 border border-gray-300 rounded text-right focus:outline-none focus:ring-2 focus:ring-blue-500"
                                               :class="{'border-red-300 bg-red-50': row.errors?.sheet_price}">
                                        <div x-show="row.errors?.sheet_price" 
                                             class="text-xs text-red-600 mt-1" 
                                             x-text="row.errors.sheet_price"></div>
                                    </td>

                                    <!-- Forfait découpe -->
                                    <td class="py-3 px-2">
                                        <input type="number" 
                                               x-model.number="row.cutting_fee"
                                               @input="calculateTotals()"
                                               min="0"
                                               step="1000"
                                               class="w-32 px-2 py-1 border border-gray-300 rounded text-right focus:outline-none focus:ring-2 focus:ring-blue-500"
                                               :class="{'border-red-300 bg-red-50': row.errors?.cutting_fee}">
                                        <div x-show="row.errors?.cutting_fee" 
                                             class="text-xs text-red-600 mt-1" 
                                             x-text="row.errors.cutting_fee"></div>
                                    </td>

                                    <!-- Statut actif -->
                                    <td class="py-3 px-2">
                                        <input type="checkbox" 
                                               x-model="row.active"
                                               class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                                    </td>

                                    <!-- Actions -->
                                    <td class="py-3 px-2 text-center">
                                        <button type="button" 
                                                @click="removePricingRow(index)"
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

                    <!-- Message si aucune donnée -->
                    <div x-show="pricingData.length === 0" 
                         class="text-center py-8 text-gray-500">
                        <svg class="w-12 h-12 mx-auto mb-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                        <p>Aucune épaisseur configurée</p>
                        <p class="text-sm">Utilisez les épaisseurs standards ou ajoutez une ligne manuellement</p>
                    </div>
                </div>

                <!-- Résumé statistiques -->
                <div x-show="pricingData.length > 0" 
                     class="mt-6 grid grid-cols-1 md:grid-cols-4 gap-4 p-4 bg-gray-50 rounded-lg">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-blue-600" x-text="pricingData.length"></div>
                        <div class="text-sm text-gray-600">Épaisseurs</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-green-600" x-text="formatPrice(totals.min_sheet_price) + ' - ' + formatPrice(totals.max_sheet_price)"></div>
                        <div class="text-sm text-gray-600">Prix feuilles</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-purple-600" x-text="formatPrice(totals.min_cutting_fee) + ' - ' + formatPrice(totals.max_cutting_fee)"></div>
                        <div class="text-sm text-gray-600">Forfaits découpe</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-orange-600" x-text="formatPrice(totals.total_value)"></div>
                        <div class="text-sm text-gray-600">Valeur totale</div>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex justify-between">
                <button type="button" 
                        @click="goBack()"
                        class="px-4 py-2 text-gray-600 hover:text-gray-800 flex items-center">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Étape précédente
                </button>
                
                <button type="button" 
                        @click="submitStep2()"
                        :disabled="isLoading || !isValid"
                        class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed flex items-center">
                    <span x-show="!isLoading">
                        Révision finale
                        <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </span>
                    <span x-show="isLoading" class="flex items-center">
                        <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Validation...
                    </span>
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function materialWizardStep2() {
    return {
        pricingData: [],
        standardThicknesses: @json($standardThicknesses),
        totals: {
            min_sheet_price: 0,
            max_sheet_price: 0,
            min_cutting_fee: 0,
            max_cutting_fee: 0,
            total_value: 0
        },
        isLoading: false,
        showSuccess: false,
        showError: false,
        successMessage: '',
        errorMessage: '',

        get isValid() {
            return this.pricingData.length > 0 && 
                   this.pricingData.every(row => this.isRowValid(row));
        },

        isRowValid(row) {
            return row.thickness > 0 && 
                   row.sheet_price >= 0 && 
                   row.cutting_fee >= 0 &&
                   !row.errors;
        },

        hasThickness(thickness) {
            return this.pricingData.some(row => row.thickness === thickness);
        },

        addStandardThickness(thickness) {
            if (!this.hasThickness(thickness)) {
                this.addPricingRow(thickness);
            }
        },

        addPricingRow(thickness = null) {
            this.pricingData.push({
                thickness: thickness || 1.0,
                sheet_price: 0,
                cutting_fee: 0,
                active: true,
                errors: {}
            });
            this.calculateTotals();
        },

        removePricingRow(index) {
            this.pricingData.splice(index, 1);
            this.calculateTotals();
        },

        validateRow(index) {
            const row = this.pricingData[index];
            row.errors = {};

            // Validation épaisseur
            if (!row.thickness || row.thickness <= 0) {
                row.errors.thickness = 'Épaisseur requise';
            } else if (row.thickness > 50) {
                row.errors.thickness = 'Maximum 50mm';
            } else {
                // Vérifier doublons
                const duplicates = this.pricingData.filter((r, i) => 
                    i !== index && r.thickness === row.thickness
                );
                if (duplicates.length > 0) {
                    row.errors.thickness = 'Épaisseur dupliquée';
                }
            }

            // Validation prix feuille
            if (row.sheet_price < 0) {
                row.errors.sheet_price = 'Prix positif requis';
            }

            // Validation forfait découpe
            if (row.cutting_fee < 0) {
                row.errors.cutting_fee = 'Forfait positif requis';
            }

            this.calculateTotals();
        },

        calculateTotals() {
            if (this.pricingData.length === 0) {
                this.totals = {
                    min_sheet_price: 0,
                    max_sheet_price: 0,
                    min_cutting_fee: 0,
                    max_cutting_fee: 0,
                    total_value: 0
                };
                return;
            }

            const sheetPrices = this.pricingData.map(row => row.sheet_price || 0);
            const cuttingFees = this.pricingData.map(row => row.cutting_fee || 0);

            this.totals = {
                min_sheet_price: Math.min(...sheetPrices),
                max_sheet_price: Math.max(...sheetPrices),
                min_cutting_fee: Math.min(...cuttingFees),
                max_cutting_fee: Math.max(...cuttingFees),
                total_value: sheetPrices.reduce((a, b) => a + b, 0) + 
                           cuttingFees.reduce((a, b) => a + b, 0)
            };
        },

        formatPrice(value) {
            return new Intl.NumberFormat('fr-FR').format(value || 0);
        },

        async submitStep2() {
            this.isLoading = true;
            this.showError = false;
            this.showSuccess = false;

            // Validation finale
            this.pricingData.forEach((row, index) => {
                this.validateRow(index);
            });

            if (!this.isValid) {
                this.errorMessage = 'Veuillez corriger les erreurs dans le tableau';
                this.showError = true;
                this.isLoading = false;
                return;
            }

            try {
                const response = await fetch('{{ route("materials.wizard.process.step2") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        pricing_data: this.pricingData
                    })
                });

                const data = await response.json();

                if (data.success) {
                    this.successMessage = data.message;
                    this.showSuccess = true;
                    
                    setTimeout(() => {
                        window.location.href = '{{ route("materials.wizard.step3") }}';
                    }, 1000);
                } else {
                    this.errorMessage = data.message;
                    this.showError = true;
                }
            } catch (error) {
                this.errorMessage = 'Erreur de connexion. Veuillez réessayer.';
                this.showError = true;
                console.error('Erreur soumission:', error);
            } finally {
                this.isLoading = false;
            }
        },

        goBack() {
            window.location.href = '{{ route("materials.wizard.step1") }}';
        }
    }
}
</script>
@endpush
@endsection