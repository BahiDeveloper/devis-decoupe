@extends('layouts.app')

@section('title', 'Nouveau Matériau - Wizard')

@push('styles')
    @vite(['resources/css/components/wizard.css'])
@endpush

@section('content')
<div class="min-h-screen bg-gray-50 py-8" x-data="materialWizardSPA()">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        
        {{-- Header avec progression dynamique --}}
        <div class="mb-8">
            <div class="flex items-center justify-between mb-4">
                <h1 class="text-3xl font-bold text-gray-900">
                    <span x-text="getStepTitle()"></span>
                </h1>
                <a href="{{ route('materials.wizard.cancel') }}" 
                   class="text-gray-500 hover:text-gray-700 flex items-center transition-colors">
                    <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Annuler
                </a>
            </div>
            
            {{-- ✅ Barre de progression fluide --}}
            <div class="w-full bg-gray-200 rounded-full h-2 mb-4 overflow-hidden">
                <div class="wizard-progress-bar h-full bg-gradient-to-r from-blue-500 to-blue-600 rounded-full transition-all duration-700 ease-out"
                     :style="`width: ${(currentStep / totalSteps) * 100}%`"></div>
            </div>
            
            {{-- ✅ Étapes avec états dynamiques --}}
            <div class="flex justify-between text-sm">
                <template x-for="step in steps" :key="step.number">
                    <div class="flex items-center font-medium transition-colors duration-300"
                         :class="getStepClasses(step.number)">
                        <div class="wizard-step mr-2 transition-all duration-300"
                             :class="getStepIconClasses(step.number)">
                            <span x-show="step.number > currentStep || !isStepCompleted(step.number)" 
                                  x-text="step.number"></span>
                            <svg x-show="step.number < currentStep || isStepCompleted(step.number)" 
                                 class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                        <span x-text="step.label"></span>
                    </div>
                </template>
            </div>
        </div>

        {{-- ✅ Messages globaux --}}
        <div x-show="showSuccess" 
             x-transition.opacity.duration.300ms
             class="mb-6 p-4 bg-green-50 border border-green-200 rounded-md">
            <p class="text-green-800" x-text="successMessage"></p>
        </div>
        
        <div x-show="showError" 
             x-transition.opacity.duration.300ms
             class="mb-6 p-4 bg-red-50 border border-red-200 rounded-md">
            <p class="text-red-800" x-text="errorMessage"></p>
        </div>

        {{-- ✅ Container des étapes avec transitions --}}
        <div class="relative overflow-hidden bg-white rounded-lg shadow-sm border border-gray-200">
            
            {{-- ÉTAPE 1 : Informations matériau --}}
            <div x-show="currentStep === 1" 
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 transform translate-x-4"
                 x-transition:enter-end="opacity-100 transform translate-x-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 transform translate-x-0"
                 x-transition:leave-end="opacity-0 transform -translate-x-4"
                 class="p-6 md:p-8">
                
                <h3 class="text-lg font-medium text-gray-900 mb-6">Informations du matériau</h3>
                
                <form @submit.prevent="validateAndNextStep()" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        
                        {{-- Nom du matériau --}}
                        <div class="md:col-span-2">
                            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                                Nom du matériau *
                            </label>
                            <input type="text" 
                                   id="name" 
                                   x-model="form.material.name"
                                   @input="generateSlugFromName(); validateField('name', $event.target.value)"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200"
                                   :class="{'border-red-300 bg-red-50': errors.name, 'border-green-300 bg-green-50': validations.name}"
                                   placeholder="Ex: Acier galvanisé, Inox 304, Aluminium..."
                                   required>
                            <div x-show="errors.name" x-transition class="mt-1 text-sm text-red-600" x-text="errors.name"></div>
                            <div x-show="validations.name" x-transition class="mt-1 text-sm text-green-600" x-text="validations.name"></div>
                        </div>

                        {{-- Slug (automatique et en lecture seule) --}}
                        <div class="md:col-span-2">
                            <label for="slug" class="block text-sm font-medium text-gray-700 mb-2">
                                Slug (URL)
                                <span class="text-gray-500 text-xs ml-2">Généré automatiquement</span>
                            </label>
                            <input type="text" 
                                   id="slug" 
                                   x-model="form.material.slug"
                                   readonly
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-100 text-gray-600 cursor-not-allowed font-mono text-sm"
                                   placeholder="Le slug sera généré automatiquement">
                            <p class="mt-1 text-xs text-gray-500">
                                Le slug est généré automatiquement à partir du nom du matériau
                            </p>
                        </div>

                        {{-- Description --}}
                        <div class="md:col-span-2">
                            <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                                Description (optionnelle)
                            </label>
                            <textarea id="description" 
                                      x-model="form.material.description"
                                      rows="3"
                                      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                      placeholder="Description détaillée du matériau..."></textarea>
                        </div>
                    </div>

                    {{-- ✅ Aperçu en temps réel --}}
                    <div class="mt-8 p-4 bg-gray-50 rounded-lg border border-gray-200">
                        <h4 class="font-medium text-gray-900 mb-3">Aperçu</h4>
                        <div class="flex items-center space-x-3">
                            <div class="w-4 h-4 rounded-full border border-gray-300 bg-blue-500"></div>
                            <div>
                                <p class="font-medium text-gray-900" x-text="form.material.name || 'Nom du matériau'"></p>
                                <p class="text-sm text-gray-500 font-mono" x-text="form.material.slug || 'slug-automatique'"></p>
                                <p class="text-xs text-gray-400" x-text="form.material.description || 'Description du matériau'"></p>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            {{-- ÉTAPE 2 : Prix et forfaits --}}
            <div x-show="currentStep === 2" 
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 transform translate-x-4"
                 x-transition:enter-end="opacity-100 transform translate-x-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 transform translate-x-0"
                 x-transition:leave-end="opacity-0 transform -translate-x-4"
                 class="p-6 md:p-8">
                
                <h3 class="text-lg font-medium text-gray-900 mb-6">
                    Prix et forfaits - <span x-text="form.material.name"></span>
                </h3>

                {{-- Épaisseurs standards --}}
                <div class="mb-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
                    <h4 class="font-medium text-blue-900 mb-3">Épaisseurs standards</h4>
                    <p class="text-sm text-blue-700 mb-3">Cliquez pour ajouter rapidement</p>
                    
                    <div class="flex flex-wrap gap-2">
                        <template x-for="thickness in standardThicknesses" :key="thickness">
                            <button type="button"
                                    @click="addStandardThickness(thickness)"
                                    :disabled="hasThickness(thickness)"
                                    class="thickness-badge transition-all duration-200"
                                    :class="hasThickness(thickness) ? 'used' : 'available'">
                                <span x-text="thickness + 'mm'"></span>
                                <span x-show="hasThickness(thickness)" class="ml-1">✓</span>
                            </button>
                        </template>
                    </div>
                </div>

                {{-- Tableau des prix --}}
                <div class="mb-6">
                    <div class="flex justify-between items-center mb-4">
                        <h4 class="font-medium text-gray-900">Configuration des prix</h4>
                        <button type="button" 
                                @click="addPricingRow()"
                                class="btn-wizard btn-primary">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                            </svg>
                            Ajouter
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="pricing-table w-full" x-show="form.pricing.length > 0">
                            <thead>
                                <tr class="bg-gray-50">
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Épaisseur (mm)</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Prix feuille (FCFA)</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Forfait découpe (FCFA)</th>
                                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actif</th>
                                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(row, index) in form.pricing" :key="index">
                                    <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                                        <td class="px-4 py-3">
                                            <input type="number" 
                                                   x-model.number="row.thickness"
                                                   @input="validatePricingRow(index)"
                                                   step="0.1" min="0.1" max="50"
                                                   class="w-24 px-2 py-1 border border-gray-300 rounded text-center focus:ring-blue-500"
                                                   :class="{'border-red-300': row.errors?.thickness}">
                                        </td>
                                        <td class="px-4 py-3">
                                            <input type="number" 
                                                   x-model.number="row.sheet_price"
                                                   @input="calculateTotals()"
                                                   min="0" step="100"
                                                   class="w-32 px-2 py-1 border border-gray-300 rounded text-right focus:ring-blue-500">
                                        </td>
                                        <td class="px-4 py-3">
                                            <input type="number" 
                                                   x-model.number="row.cutting_fee"
                                                   @input="calculateTotals()"
                                                   min="0" step="1000"
                                                   class="w-32 px-2 py-1 border border-gray-300 rounded text-right focus:ring-blue-500">
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <input type="checkbox" 
                                                   x-model="row.active"
                                                   class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <button type="button" 
                                                    @click="removePricingRow(index)"
                                                    class="text-red-600 hover:text-red-800 p-1 transition-colors">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>

                        {{-- Message si vide --}}
                        <div x-show="form.pricing.length === 0" 
                             class="text-center py-8 text-gray-500 border border-gray-200 rounded-lg">
                            <svg class="w-16 h-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M12 4v16m8-8H4"/>
                            </svg>
                            <p class="text-lg font-medium">Aucune épaisseur configurée</p>
                            <p class="text-sm">Utilisez les épaisseurs standards ou ajoutez manuellement</p>
                        </div>
                    </div>
                </div>

                {{-- Statistiques en temps réel --}}
                <div x-show="form.pricing.length > 0" 
                     x-transition
                     class="grid grid-cols-1 md:grid-cols-4 gap-4 p-4 bg-gray-50 rounded-lg">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-blue-600" x-text="form.pricing.length"></div>
                        <div class="text-sm text-gray-600">Épaisseurs</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-green-600" x-text="formatPriceRange('sheet_price')"></div>
                        <div class="text-sm text-gray-600">Prix feuilles</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-purple-600" x-text="formatPriceRange('cutting_fee')"></div>
                        <div class="text-sm text-gray-600">Forfaits découpe</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-orange-600" x-text="formatPrice(getTotalValue())"></div>
                        <div class="text-sm text-gray-600">Valeur totale</div>
                    </div>
                </div>
            </div>

            {{-- ÉTAPE 3 : Révision finale --}}
            <div x-show="currentStep === 3" 
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 transform translate-x-4"
                 x-transition:enter-end="opacity-100 transform translate-x-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 transform translate-x-0"
                 x-transition:leave-end="opacity-0 transform -translate-x-4"
                 class="p-6 md:p-8">
                
                <h3 class="text-lg font-medium text-gray-900 mb-6">
                    Révision finale - <span x-text="form.material.name"></span>
                </h3>

                {{-- Résumé matériau --}}
                <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                    <h4 class="font-medium text-gray-900 mb-3 flex items-center">
                        <div class="w-4 h-4 rounded-full mr-3 bg-blue-500"></div>
                        Informations du matériau
                    </h4>
                    <div class="grid grid-cols-2 gap-4 text-sm">
                        <div><strong>Nom:</strong> <span x-text="form.material.name"></span></div>
                        <div><strong>Slug:</strong> <span class="font-mono" x-text="form.material.slug"></span></div>
                        <div x-show="form.material.description" class="col-span-2">
                            <strong>Description:</strong> <span x-text="form.material.description"></span>
                        </div>
                    </div>
                </div>

                {{-- Détail des prix --}}
                <div class="mb-6">
                    <h4 class="font-medium text-gray-900 mb-3">Détail des tarifs</h4>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-gray-50 border-b">
                                    <th class="px-4 py-2 text-left">Épaisseur</th>
                                    <th class="px-4 py-2 text-right">Prix feuille</th>
                                    <th class="px-4 py-2 text-right">Forfait découpe</th>
                                    <th class="px-4 py-2 text-right">Total/feuille</th>
                                    <th class="px-4 py-2 text-center">Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="pricing in form.pricing" :key="pricing.thickness">
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="px-4 py-2 font-medium" x-text="pricing.thickness + ' mm'"></td>
                                        <td class="px-4 py-2 text-right" x-text="formatPrice(pricing.sheet_price)"></td>
                                        <td class="px-4 py-2 text-right" x-text="formatPrice(pricing.cutting_fee)"></td>
                                        <td class="px-4 py-2 text-right font-medium" x-text="formatPrice(pricing.sheet_price + pricing.cutting_fee)"></td>
                                        <td class="px-4 py-2 text-center">
                                            <span :class="pricing.active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'"
                                                  class="px-2 py-1 rounded-full text-xs font-medium"
                                                  x-text="pricing.active ? 'Actif' : 'Inactif'"></span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Confirmation finale --}}
                <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                    <div class="flex items-start">
                        <svg class="w-6 h-6 text-blue-600 mt-0.5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <div>
                            <h4 class="text-sm font-medium text-blue-800 mb-2">Prêt pour la création</h4>
                            <p class="text-sm text-blue-700">
                                Le matériau "<strong x-text="form.material.name"></strong>" sera créé avec 
                                <strong x-text="form.pricing.length"></strong> épaisseur(s) configurée(s).
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ✅ Navigation fluide --}}
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex justify-between items-center">
                <button type="button" 
                        @click="previousStep()"
                        x-show="currentStep > 1"
                        class="btn-wizard btn-secondary flex items-center">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Précédent
                </button>
                
                {{-- Spacer si pas de bouton précédent --}}
                <div x-show="currentStep === 1"></div>
                
                {{-- Bouton Suivant pour étapes 1 et 2 --}}
                <button type="button" 
                        @click="validateAndNextStep()"
                        x-show="currentStep < totalSteps"
                        :disabled="isLoading || !isCurrentStepValid()"
                        class="btn-wizard btn-primary flex items-center px-6 py-2"
                        :class="{'btn-loading opacity-50 cursor-not-allowed': isLoading || !isCurrentStepValid()}">
                    <span x-show="!isLoading">
                        <span x-text="currentStep === 2 ? 'Révision finale' : 'Étape suivante'"></span>
                        <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </span>
                    <span x-show="isLoading" class="flex items-center">
                        <svg class="animate-spin w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Validation...
                    </span>
                </button>

                {{-- Bouton de finalisation pour étape 3 --}}
                <button type="button" 
                        @click="completeMaterial()"
                        x-show="currentStep === totalSteps"
                        :disabled="isLoading"
                        class="btn-wizard btn-success flex items-center text-lg font-medium px-8 py-3"
                        :class="{'btn-loading opacity-50': isLoading}">
                    <span x-show="!isLoading">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Créer le matériau
                    </span>
                    <span x-show="isLoading" class="flex items-center">
                        <svg class="animate-spin w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Création...
                    </span>
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function materialWizardSPA() {
    return {
        // ✅ État global du wizard
        currentStep: 1,
        totalSteps: 3,
        isLoading: false,
        showSuccess: false,
        showError: false,
        successMessage: '',
        errorMessage: '',
        
        // ✅ Configuration des étapes
        steps: [
            { number: 1, label: 'Informations générales' },
            { number: 2, label: 'Prix et forfaits' },
            { number: 3, label: 'Révision finale' }
        ],
        
        // ✅ Données du formulaire
        form: {
            material: Object.assign({
                name: '',
                slug: '',
                description: '',
                color_code: '#4A5568',
                sort_order: 0,
                active: true
            }, {!! json_encode($sessionData['material'] ?? []) !!}),
            pricing: {!! json_encode($sessionData['pricing'] ?? []) !!}
        },
        
        // ✅ Données statiques
        standardThicknesses: {!! json_encode($standardThicknesses ?? [0.8, 1, 1.2, 1.5, 2, 3, 4, 5, 6, 8, 10, 12, 15]) !!},
        
        // ✅ État de validation
        errors: {},
        validations: {},
        stepValidated: {
            1: false,
            2: false
        },

        // =======================================
        // NAVIGATION
        // =======================================
        
        getStepTitle() {
            const titles = {
                1: 'Créer un nouveau matériau',
                2: 'Configuration des prix',
                3: 'Révision finale'
            };
            return titles[this.currentStep] || 'Wizard';
        },

        getStepClasses(stepNumber) {
            if (stepNumber < this.currentStep) return 'text-green-600';
            if (stepNumber === this.currentStep) return 'text-blue-600';
            return 'text-gray-400';
        },

        getStepIconClasses(stepNumber) {
            if (stepNumber < this.currentStep) return 'completed';
            if (stepNumber === this.currentStep) return 'active';
            return 'inactive';
        },

        isStepCompleted(stepNumber) {
            return stepNumber < this.currentStep || this.stepValidated[stepNumber];
        },

        async nextStep() {
            if (this.currentStep < this.totalSteps) {
                this.currentStep++;
                await this.saveProgress();
            }
        },

        previousStep() {
            if (this.currentStep > 1) {
                this.currentStep--;
            }
        },

        // =======================================
        // GÉNÉRATION AUTOMATIQUE DU SLUG
        // =======================================
        
        generateSlugFromName() {
            if (this.form.material.name) {
                // Convertir en slug : minuscules, espaces->tirets, supprimer caractères spéciaux
                this.form.material.slug = this.form.material.name
                    .toLowerCase()
                    .trim()
                    .replace(/[àáâäãå]/g, 'a')
                    .replace(/[èéêë]/g, 'e')
                    .replace(/[ìíîï]/g, 'i')
                    .replace(/[òóôöõ]/g, 'o')
                    .replace(/[ùúûü]/g, 'u')
                    .replace(/[ç]/g, 'c')
                    .replace(/[ñ]/g, 'n')
                    .replace(/[^a-z0-9\s-]/g, '') // Supprimer caractères spéciaux
                    .replace(/\s+/g, '-') // Remplacer espaces par tirets
                    .replace(/-+/g, '-') // Fusionner tirets multiples
                    .replace(/^-|-$/g, ''); // Supprimer tirets début/fin
            } else {
                this.form.material.slug = '';
            }
        },

        // =======================================
        // VALIDATION & PROGRESSION
        // =======================================

        async validateAndNextStep() {
            this.isLoading = true;
            this.showError = false;

            try {
                if (this.currentStep === 1) {
                    await this.validateStep1();
                } else if (this.currentStep === 2) {
                    await this.validateStep2();
                }
                
                await this.nextStep();
                
            } catch (error) {
                console.error('Validation error:', error);
            } finally {
                this.isLoading = false;
            }
        },

        async validateStep1() {
            // Validation côté client simple
            if (!this.form.material.name || this.form.material.name.length < 2) {
                this.showError = true;
                this.errorMessage = 'Le nom du matériau doit contenir au moins 2 caractères';
                throw new Error('Step 1 validation failed');
            }

            // Générer le slug si pas fait
            if (!this.form.material.slug) {
                this.generateSlugFromName();
            }

            // Simuler validation serveur (remplace par vraie API)
            try {
                const response = await this.apiCall('{{ route("materials.wizard.validate.step1") }}', this.form.material);
                
                if (response.success) {
                    this.stepValidated[1] = true;
                    this.form.material = { ...this.form.material, ...response.data };
                } else {
                    this.showError = true;
                    this.errorMessage = response.message;
                    this.errors = response.errors || {};
                    throw new Error('Step 1 validation failed');
                }
            } catch (apiError) {
                // Si l'API n'est pas disponible, valider côté client seulement
                this.stepValidated[1] = true;
            }
        },

        async validateStep2() {
            if (this.form.pricing.length === 0) {
                this.showError = true;
                this.errorMessage = 'Veuillez ajouter au moins une épaisseur';
                throw new Error('No pricing data');
            }

            // Vérifier duplicatas
            const thicknesses = this.form.pricing.map(row => row.thickness);
            const duplicates = thicknesses.filter((item, index) => thicknesses.indexOf(item) !== index);
            if (duplicates.length > 0) {
                this.showError = true;
                this.errorMessage = 'Épaisseurs dupliquées détectées: ' + duplicates.join(', ') + 'mm';
                throw new Error('Duplicate thicknesses');
            }

            try {
                const response = await this.apiCall('{{ route("materials.wizard.validate.step2") }}', {
                    pricing_data: this.form.pricing
                });
                
                if (response.success) {
                    this.stepValidated[2] = true;
                } else {
                    this.showError = true;
                    this.errorMessage = response.message;
                    throw new Error('Step 2 validation failed');
                }
            } catch (apiError) {
                // Si l'API n'est pas disponible, valider côté client
                this.stepValidated[2] = true;
            }
        },

        isCurrentStepValid() {
            switch (this.currentStep) {
                case 1:
                    return this.form.material.name && 
                           this.form.material.name.length >= 2 && 
                           this.form.material.slug &&
                           Object.keys(this.errors).length === 0;
                case 2:
                    return this.form.pricing.length > 0;
                case 3:
                    return this.stepValidated[1] && this.stepValidated[2];
                default:
                    return false;
            }
        },

        // =======================================
        // VALIDATION EN TEMPS RÉEL
        // =======================================

        async validateField(field, value) {
            try {
                const response = await this.apiCall('{{ route("materials.wizard.validate.field") }}', {
                    field, 
                    value
                });
                
                if (response.valid) {
                    delete this.errors[field];
                    this.validations[field] = response.message;
                } else {
                    delete this.validations[field];
                    this.errors[field] = response.message;
                }
            } catch (error) {
                // Validation côté client simple en cas d'erreur API
                if (field === 'name' && value && value.length >= 2) {
                    delete this.errors[field];
                    this.validations[field] = 'Nom valide';
                }
            }
        },

        // =======================================
        // GESTION DU PRICING
        // =======================================

        hasThickness(thickness) {
            return this.form.pricing.some(row => row.thickness === thickness);
        },

        addStandardThickness(thickness) {
            if (!this.hasThickness(thickness)) {
                this.addPricingRow(thickness);
            }
        },

        addPricingRow(thickness = 1.0) {
            this.form.pricing.push({
                thickness: thickness,
                sheet_price: 0,
                cutting_fee: 0,
                active: true,
                errors: {}
            });
            this.calculateTotals();
        },

        removePricingRow(index) {
            this.form.pricing.splice(index, 1);
            this.calculateTotals();
        },

        validatePricingRow(index) {
            const row = this.form.pricing[index];
            row.errors = {};

            if (!row.thickness || row.thickness <= 0) {
                row.errors.thickness = 'Épaisseur requise';
            } else {
                const duplicates = this.form.pricing.filter((r, i) => 
                    i !== index && r.thickness === row.thickness
                );
                if (duplicates.length > 0) {
                    row.errors.thickness = 'Épaisseur dupliquée';
                }
            }
        },

        calculateTotals() {
            // Déclenche la réactivité pour les stats en temps réel
        },

        getTotalValue() {
            return this.form.pricing.reduce((total, row) => 
                total + (row.sheet_price || 0) + (row.cutting_fee || 0), 0
            );
        },

        formatPrice(value) {
            return new Intl.NumberFormat('fr-FR').format(value || 0) + ' FCFA';
        },

        formatPriceRange(field) {
            if (this.form.pricing.length === 0) return '0';
            const values = this.form.pricing.map(row => row[field] || 0);
            const min = Math.min(...values);
            const max = Math.max(...values);
            return min === max ? this.formatPrice(min) : 
                   `${this.formatPrice(min)} - ${this.formatPrice(max)}`;
        },

        // =======================================
        // FINALISATION
        // =======================================

        async completeMaterial() {
            this.isLoading = true;
            this.showError = false;
            this.showSuccess = false;

            try {
                const response = await this.apiCall('{{ route("materials.wizard.complete") }}', {
                    material: this.form.material,
                    pricing: this.form.pricing
                });
                
                if (response.success) {
                    this.successMessage = response.message || 'Matériau créé avec succès !';
                    this.showSuccess = true;
                    
                    setTimeout(() => {
                        window.location.href = response.redirect || '{{ route("materials.index") }}';
                    }, 2000);
                } else {
                    this.showError = true;
                    this.errorMessage = response.message || 'Erreur lors de la création';
                }
            } catch (error) {
                this.showError = true;
                this.errorMessage = 'Erreur de connexion. Veuillez réessayer.';
                console.error('Completion error:', error);
            } finally {
                this.isLoading = false;
            }
        },

        // =======================================
        // UTILITAIRES
        // =======================================

        async apiCall(url, data) {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(data)
            });
            return response.json();
        },

        async saveProgress() {
            try {
                await this.apiCall('{{ route("materials.wizard.save.progress") }}', {
                    step: this.currentStep,
                    material: this.form.material,
                    pricing: this.form.pricing
                });
            } catch (error) {
                console.error('Save progress error:', error);
            }
        },

        // =======================================
        // INITIALISATION
        // =======================================
        
        init() {
            // Générer le slug initial si le nom existe déjà
            if (this.form.material.name && !this.form.material.slug) {
                this.generateSlugFromName();
            }
        }
    }
}
</script>
@endpush
@endsection