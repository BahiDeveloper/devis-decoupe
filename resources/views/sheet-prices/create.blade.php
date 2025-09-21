{{-- resources/views/sheet-prices/create.blade.php - VERSION CORRIGÉE --}}
@extends('layouts.app')

@section('title', isset($sheetPrice) ? 'Modifier le prix' : 'Créer un nouveau prix')
@section('meta_description', isset($sheetPrice) ? 'Modifier le prix de feuille' : 'Créer un nouveau prix de feuille pour découpe laser')

@php
    $isEdit = isset($sheetPrice);
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Prix Feuilles', 'url' => route('sheet-prices.index')],
        ['label' => $isEdit ? 'Modifier' : 'Créer', 'url' => '#']
    ];
@endphp

@push('head-scripts')
<style>
    .form-container {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 16px;
        box-shadow: 0 8px 32px -8px rgba(0, 0, 0, 0.1);
    }
    
    .dark .form-container {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }
    
    .input-group {
        position: relative;
        margin-bottom: 1.5rem;
    }
    
    .input-label {
        display: block;
        font-size: 0.875rem;
        font-weight: 500;
        color: #374151;
        margin-bottom: 0.5rem;
        transition: color 0.2s;
    }
    
    .dark .input-label {
        color: #d1d5db;
    }
    
    .input-field {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        background-color: #ffffff;
        font-size: 0.875rem;
        transition: all 0.2s;
        outline: none;
    }
    
    .dark .input-field {
        background-color: #374151;
        border-color: #4b5563;
        color: #ffffff;
    }
    
    .input-field:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }
    
    .input-field.error {
        border-color: #ef4444;
        box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
    }
    
    .error-message {
        color: #ef4444;
        font-size: 0.75rem;
        margin-top: 0.25rem;
    }
    
    .help-text {
        color: #6b7280;
        font-size: 0.75rem;
        margin-top: 0.25rem;
    }
    
    .dark .help-text {
        color: #9ca3af;
    }
    
    .preview-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 12px;
        padding: 1.5rem;
        color: white;
        margin-top: 1rem;
    }
    
    .conflict-warning {
        background: linear-gradient(135deg, #f59e0b 0%, #f97316 100%);
        border-radius: 12px;
        padding: 1rem;
        color: white;
        margin-top: 1rem;
    }
    
    .material-preview {
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        padding: 1rem;
        background-color: #f9fafb;
        margin-top: 0.5rem;
    }
    
    .dark .material-preview {
        background-color: #374151;
        border-color: #4b5563;
    }
    
    .btn-primary {
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        color: white;
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.2s;
        cursor: pointer;
    }
    
    .btn-primary:hover:not(:disabled) {
        transform: translateY(-1px);
        box-shadow: 0 8px 16px rgba(59, 130, 246, 0.3);
    }
    
    .btn-primary:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
    
    .btn-secondary {
        background: #6b7280;
        color: white;
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.2s;
        cursor: pointer;
    }
    
    .btn-secondary:hover {
        background: #4b5563;
    }
    
    .loading {
        opacity: 0.7;
        pointer-events: none;
    }
</style>
@endpush

@section('content')
<div class="max-w-4xl mx-auto space-y-6" x-data="sheetPriceForm()" x-init="init()">
    
    {{-- Header --}}
    <div class="text-center">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">
            {{ $isEdit ? 'Modifier le prix' : 'Créer un nouveau prix' }}
        </h1>
        <p class="mt-2 text-gray-600 dark:text-gray-400">
            {{ $isEdit ? 'Modifiez les informations du prix de feuille' : 'Ajoutez un nouveau prix de feuille au catalogue' }}
        </p>
    </div>

    {{-- Messages d'erreur --}}
    @if (session('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Debug Info (à retirer en production) --}}
    <div x-show="showDebug" class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded-lg">
        <div class="text-sm">
            <strong>Debug Info:</strong>
            <div>isFormValid: <span x-text="isFormValid"></span></div>
            <div>Errors: <span x-text="JSON.stringify(errors)"></span></div>
            <div>Form data: <span x-text="JSON.stringify(form)"></span></div>
        </div>
    </div>

    {{-- Formulaire --}}
    <div class="form-container p-8" :class="{ 'loading': isSubmitting }">
        <form action="{{ $isEdit ? route('sheet-prices.update', $sheetPrice) : route('sheet-prices.store') }}" 
              method="POST" 
              @submit="handleSubmit($event)"
              id="sheetPriceForm">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                
                {{-- Colonne gauche --}}
                <div class="space-y-6">
                    
                    {{-- Matériau --}}
                    <div class="input-group">
                        <label for="material_id" class="input-label">
                            Matériau <span class="text-red-500">*</span>
                        </label>
                        <select name="material_id" 
                                id="material_id" 
                                x-model="form.material_id"
                                @change="onMaterialChange()"
                                class="input-field"
                                :class="{ 'error': errors.material_id }"
                                {{ $isEdit ? 'disabled' : 'required' }}>
                            <option value="">Sélectionnez un matériau</option>
                            @foreach($materials as $material)
                                <option value="{{ $material->id }}" 
                                        {{ (old('material_id', $isEdit ? $sheetPrice->material_id : ($selectedMaterial->id ?? '')) == $material->id) ? 'selected' : '' }}
                                        data-color="{{ $material->color_code ?? '#gray' }}"
                                        data-name="{{ $material->name }}"
                                        data-slug="{{ $material->slug }}">
                                    {{ $material->name }} ({{ $material->slug }})
                                </option>
                            @endforeach
                        </select>
                        <div x-show="errors.material_id" class="error-message" x-text="errors.material_id"></div>
                        
                        {{-- Aperçu matériau --}}
                        <div x-show="selectedMaterial" x-transition class="material-preview">
                            <div class="flex items-center">
                                <div class="w-6 h-6 rounded-full mr-3 border-2 border-gray-300"
                                     :style="`background-color: ${selectedMaterial.color}`"></div>
                                <div>
                                    <div class="font-medium text-gray-900 dark:text-white" x-text="selectedMaterial.name"></div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400" x-text="selectedMaterial.slug"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Épaisseur --}}
                    <div class="input-group">
                        <label for="thickness_mm" class="input-label">
                            Épaisseur (mm) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" 
                               name="thickness_mm" 
                               id="thickness_mm"
                               x-model="form.thickness_mm"
                               @input="onThicknessChange()"
                               step="0.1" 
                               min="0.1" 
                               max="50"
                               value="{{ old('thickness_mm', $isEdit ? $sheetPrice->thickness_mm : '') }}"
                               class="input-field"
                               :class="{ 'error': errors.thickness_mm }"
                               placeholder="Ex: 2.0"
                               {{ $isEdit ? 'readonly' : 'required' }}>
                        <div x-show="errors.thickness_mm" class="error-message" x-text="errors.thickness_mm"></div>
                        <div class="help-text">Épaisseur entre 0.1 et 50 mm</div>
                    </div>

                    {{-- Prix unitaire --}}
                    <div class="input-group">
                        <label for="unit_price" class="input-label">
                            Prix unitaire (FCFA HT) <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="number" 
                                   name="unit_price" 
                                   id="unit_price"
                                   x-model="form.unit_price"
                                   @input="onPriceChange()"
                                   min="0"
                                   step="1"
                                   value="{{ old('unit_price', $isEdit ? $sheetPrice->unit_price : '') }}"
                                   class="input-field pr-16"
                                   :class="{ 'error': errors.unit_price }"
                                   placeholder="Ex: 20000"
                                   required>
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                <span class="text-gray-500 sm:text-sm">FCFA</span>
                            </div>
                        </div>
                        <div x-show="errors.unit_price" class="error-message" x-text="errors.unit_price"></div>
                        <div class="help-text">Prix pour une feuille de 1m × 2m (2m²)</div>
                    </div>

                    {{-- Notes --}}
                    <div class="input-group">
                        <label for="notes" class="input-label">Notes</label>
                        <textarea name="notes" 
                                  id="notes"
                                  x-model="form.notes"
                                  @input="updateNotesCount()"
                                  rows="3"
                                  maxlength="1000"
                                  class="input-field"
                                  placeholder="Notes sur ce prix (révision, conditions particulières, etc.)">{{ old('notes', $isEdit ? $sheetPrice->notes : '') }}</textarea>
                        <div class="help-text">
                            <span x-text="notesCount"></span>/1000 caractères
                        </div>
                    </div>

                </div>

                {{-- Colonne droite --}}
                <div class="space-y-6">
                    
                    {{-- Période de validité --}}
                    <div class="grid grid-cols-1 gap-4">
                        <div class="input-group">
                            <label for="effective_from" class="input-label">
                                Date d'effet <span class="text-red-500">*</span>
                            </label>
                            <input type="date" 
                                   name="effective_from" 
                                   id="effective_from"
                                   x-model="form.effective_from"
                                   @change="validateForm()"
                                   value="{{ old('effective_from', $isEdit ? $sheetPrice->effective_from->format('Y-m-d') : date('Y-m-d')) }}"
                                   class="input-field"
                                   :class="{ 'error': errors.effective_from }"
                                   required>
                            <div x-show="errors.effective_from" class="error-message" x-text="errors.effective_from"></div>
                        </div>

                        <div class="input-group">
                            <label for="effective_until" class="input-label">
                                Date de fin (optionnelle)
                            </label>
                            <input type="date" 
                                   name="effective_until" 
                                   id="effective_until"
                                   x-model="form.effective_until"
                                   @change="validateForm()"
                                   value="{{ old('effective_until', $isEdit && $sheetPrice->effective_until ? $sheetPrice->effective_until->format('Y-m-d') : '') }}"
                                   class="input-field"
                                   :class="{ 'error': errors.effective_until }">
                            <div x-show="errors.effective_until" class="error-message" x-text="errors.effective_until"></div>
                            <div class="help-text">Laisser vide pour une validité indéfinie</div>
                        </div>
                    </div>

                    {{-- Statut actif --}}
                    <div class="input-group">
                        <div class="flex items-center">
                            <input type="checkbox" 
                                   name="active" 
                                   id="active"
                                   x-model="form.active"
                                   value="1"
                                   {{ old('active', $isEdit ? $sheetPrice->active : true) ? 'checked' : '' }}
                                   class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <label for="active" class="ml-2 block text-sm text-gray-900 dark:text-white">
                                Prix actif
                            </label>
                        </div>
                        <div class="help-text mt-1">Un prix inactif ne sera pas utilisé dans les calculs de devis</div>
                    </div>

                    {{-- Aperçu des calculs --}}
                    <div x-show="showPreview" x-transition class="preview-card">
                        <h4 class="font-semibold mb-3">
                            <i class="fas fa-calculator mr-2"></i>
                            Aperçu du tarif
                        </h4>
                        <div class="grid grid-cols-1 gap-3 text-sm">
                            <div class="flex justify-between">
                                <span class="opacity-90">Prix au m²:</span>
                                <span class="font-semibold" x-text="formatPrice(preview.pricePerM2)"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="opacity-90">Feuille (1m×2m):</span>
                                <span class="font-semibold" x-text="formatPrice(preview.pricePerSheet)"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="opacity-90">10 feuilles:</span>
                                <span class="font-semibold" x-text="formatPrice(preview.priceFor10)"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="opacity-90">100 feuilles:</span>
                                <span class="font-semibold" x-text="formatPrice(preview.priceFor100)"></span>
                            </div>
                        </div>
                    </div>

                    {{-- Avertissement de conflit --}}
                    <div x-show="conflictWarning.show" x-transition class="conflict-warning">
                        <div class="flex items-start">
                            <svg class="w-5 h-5 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                            </svg>
                            <div>
                                <h4 class="font-semibold">Attention - Conflit détecté</h4>
                                <p class="text-sm mt-1 opacity-90" x-text="conflictWarning.message"></p>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            {{-- Actions --}}
            <div class="flex justify-between items-center mt-8 pt-6 border-t border-gray-200 dark:border-gray-700">
                <a href="{{ route('sheet-prices.index') }}" class="btn-secondary">
                    <i class="fas fa-arrow-left mr-2"></i>Annuler
                </a>
                
                <div class="flex space-x-3">
                    {{-- Bouton Debug (à retirer en production) --}}
                    <button type="button" 
                            @click="toggleDebug()" 
                            class="btn-secondary text-xs">
                        Debug
                    </button>
                    
                    <button type="button" 
                            @click="previewPrice()" 
                            class="btn-secondary">
                        <i class="fas fa-eye mr-2"></i>Aperçu
                    </button>
                    
                    <button type="submit" 
                            class="btn-primary"
                            :disabled="isSubmitting">
                        <span x-show="!isSubmitting">
                            <i class="fas fa-save mr-2"></i>
                            {{ $isEdit ? 'Mettre à jour' : 'Créer le prix' }}
                        </span>
                        <span x-show="isSubmitting">
                            <i class="fas fa-spinner fa-spin mr-2"></i>
                            Sauvegarde en cours...
                        </span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function sheetPriceForm() {
    return {
        // Données du formulaire
        form: {
            material_id: '{{ old('material_id', $isEdit ? $sheetPrice->material_id : ($selectedMaterial->id ?? '')) }}',
            thickness_mm: '{{ old('thickness_mm', $isEdit ? $sheetPrice->thickness_mm : '') }}',
            unit_price: '{{ old('unit_price', $isEdit ? $sheetPrice->unit_price : '') }}',
            effective_from: '{{ old('effective_from', $isEdit ? $sheetPrice->effective_from->format('Y-m-d') : date('Y-m-d')) }}',
            effective_until: '{{ old('effective_until', $isEdit && $sheetPrice->effective_until ? $sheetPrice->effective_until->format('Y-m-d') : '') }}',
            active: {{ old('active', $isEdit ? ($sheetPrice->active ? 'true' : 'false') : 'true') }},
            notes: '{{ old('notes', $isEdit ? $sheetPrice->notes : '') }}'
        },
        
        // État du formulaire
        errors: {},
        selectedMaterial: null,
        notesCount: 0,
        showPreview: false,
        isFormValid: true, // Commencer avec true pour permettre la soumission initiale
        isSubmitting: false,
        showDebug: false,
        
        // Aperçu des calculs
        preview: {
            pricePerM2: 0,
            pricePerSheet: 0,
            priceFor10: 0,
            priceFor100: 0
        },
        
        // Avertissement de conflit
        conflictWarning: {
            show: false,
            message: ''
        },
        
        // Initialisation
        init() {
            console.log('Initialisation du formulaire');
            this.updateNotesCount();
            this.onMaterialChange();
            this.calculatePreview();
            this.validateForm();
        },
        
        // Toggle debug
        toggleDebug() {
            this.showDebug = !this.showDebug;
        },
        
        // Gestion du changement de matériau
        onMaterialChange() {
            const select = document.getElementById('material_id');
            const selectedOption = select.selectedOptions[0];
            
            if (selectedOption && selectedOption.value) {
                this.selectedMaterial = {
                    id: selectedOption.value,
                    name: selectedOption.dataset.name,
                    slug: selectedOption.dataset.slug,
                    color: selectedOption.dataset.color || '#6b7280'
                };
            } else {
                this.selectedMaterial = null;
            }
            
            this.validateForm();
        },
        
        // Gestion du changement d'épaisseur
        onThicknessChange() {
            this.calculatePreview();
            this.validateForm();
        },
        
        // Gestion du changement de prix
        onPriceChange() {
            this.calculatePreview();
            this.validateForm();
        },
        
        // Calcul de l'aperçu
        calculatePreview() {
            if (this.form.unit_price && parseFloat(this.form.unit_price) > 0) {
                const unitPrice = parseFloat(this.form.unit_price);
                this.preview = {
                    pricePerM2: unitPrice / 2,
                    pricePerSheet: unitPrice,
                    priceFor10: unitPrice * 10,
                    priceFor100: unitPrice * 100
                };
                this.showPreview = true;
            } else {
                this.showPreview = false;
            }
        },
        
        // Affichage de l'aperçu
        previewPrice() {
            this.calculatePreview();
        },
        
        // Mise à jour du compteur de notes
        updateNotesCount() {
            this.notesCount = this.form.notes ? this.form.notes.length : 0;
        },
        
        // Validation complète du formulaire
        validateForm() {
            this.errors = {};
            
            // Validation des champs obligatoires
            if (!this.form.material_id) {
                this.errors.material_id = 'Le matériau est obligatoire.';
            }
            
            if (!this.form.thickness_mm) {
                this.errors.thickness_mm = 'L\'épaisseur est obligatoire.';
            } else {
                const thickness = parseFloat(this.form.thickness_mm);
                if (isNaN(thickness) || thickness < 0.1 || thickness > 50) {
                    this.errors.thickness_mm = 'L\'épaisseur doit être comprise entre 0.1 et 50 mm.';
                }
            }
            
            if (!this.form.unit_price) {
                this.errors.unit_price = 'Le prix unitaire est obligatoire.';
            } else {
                const price = parseFloat(this.form.unit_price);
                if (isNaN(price) || price <= 0) {
                    this.errors.unit_price = 'Le prix unitaire doit être supérieur à 0.';
                }
            }
            
            if (!this.form.effective_from) {
                this.errors.effective_from = 'La date d\'effet est obligatoire.';
            }
            
            // Validation de la plage de dates
            if (this.form.effective_from && this.form.effective_until) {
                if (this.form.effective_until <= this.form.effective_from) {
                    this.errors.effective_until = 'La date de fin doit être postérieure à la date d\'effet.';
                }
            }
            
            this.isFormValid = Object.keys(this.errors).length === 0;
            
            console.log('Validation result:', {
                isFormValid: this.isFormValid,
                errors: this.errors,
                form: this.form
            });
            
            return this.isFormValid;
        },
        
        // Gestion de la soumission
        handleSubmit(event) {
            console.log('Tentative de soumission du formulaire');
            
            // Empêcher la soumission multiple
            if (this.isSubmitting) {
                console.log('Soumission déjà en cours, annulation');
                event.preventDefault();
                return false;
            }
            
            // Valider le formulaire
            if (!this.validateForm()) {
                console.log('Validation échouée, annulation de la soumission');
                event.preventDefault();
                
                // Scroll vers la première erreur
                const firstErrorField = Object.keys(this.errors)[0];
                const element = document.getElementById(firstErrorField);
                if (element) {
                    element.scrollIntoView({ behavior: 'smooth' });
                    element.focus();
                }
                
                return false;
            }
            
            // Confirmer avant soumission (optionnel - peut être retiré si problématique)
            const confirmSubmission = false; // Mettre à true pour activer la confirmation
            
            if (confirmSubmission) {
                const material = this.selectedMaterial ? this.selectedMaterial.name : 'Matériau sélectionné';
                const action = '{{ $isEdit ? "modifier" : "créer" }}';
                const message = `Confirmer ${action} le prix pour ${material} - ${this.form.thickness_mm}mm à ${this.formatPrice(this.form.unit_price)} ?`;
                
                if (!confirm(message)) {
                    console.log('Confirmation annulée par l\'utilisateur');
                    event.preventDefault();
                    return false;
                }
            }
            
            // Tout est OK, autoriser la soumission
            console.log('Soumission autorisée');
            this.isSubmitting = true;
            
            // Désactiver le bouton pour éviter les doubles soumissions
            // Le formulaire sera soumis normalement après ce return
            return true;
        },
        
        // Formatage du prix
        formatPrice(price) {
            if (!price || isNaN(price)) return '0 FCFA';
            return new Intl.NumberFormat('fr-FR').format(price) + ' FCFA';
        }
    }
}
</script>
@endsection