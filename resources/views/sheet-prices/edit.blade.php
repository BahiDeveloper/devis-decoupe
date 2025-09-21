{{-- resources/views/sheet-prices/edit.blade.php --}}
@extends('layouts.app')

@section('title', 'Modifier le prix')
@section('meta_description', 'Modifier le prix de feuille pour découpe laser')

@php
    $isEdit = true;
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Prix Feuilles', 'url' => route('sheet-prices.index')],
        ['label' => $sheetPrice->material->name, 'url' => route('sheet-prices.show', $sheetPrice)],
        ['label' => 'Modifier', 'url' => '#']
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
    
    .input-field:disabled {
        background-color: #f3f4f6;
        color: #9ca3af;
        cursor: not-allowed;
    }
    
    .dark .input-field:disabled {
        background-color: #4b5563;
        color: #6b7280;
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
    
    .variation-card {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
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
    
    .readonly-field {
        background-color: #f9fafb;
        color: #6b7280;
        border-color: #d1d5db;
    }
    
    .dark .readonly-field {
        background-color: #374151;
        color: #9ca3af;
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
    
    .btn-primary:hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 16px rgba(59, 130, 246, 0.3);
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
</style>
@endpush

@section('content')
<div class="max-w-4xl mx-auto space-y-6" x-data="sheetPriceEditForm()" x-init="init()">
    
    {{-- Header --}}
    <div class="text-center">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">
            Modifier le prix
        </h1>
        <p class="mt-2 text-gray-600 dark:text-gray-400">
            {{ $sheetPrice->material->name }} - {{ $sheetPrice->formatted_thickness }}
        </p>
    </div>

    {{-- Messages --}}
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

    {{-- Formulaire --}}
    <div class="form-container p-8">
        <form action="{{ route('sheet-prices.update', $sheetPrice) }}" 
              method="POST" 
              @submit="validateForm($event)">
            @csrf
            @method('PUT')
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                
                {{-- Colonne gauche --}}
                <div class="space-y-6">
                    
                    {{-- Matériau (lecture seule) --}}
                    <div class="input-group">
                        <label class="input-label">Matériau</label>
                        <div class="material-preview">
                            <div class="flex items-center">
                                <div class="w-8 h-8 rounded-full mr-3 border-2 border-gray-300"
                                     style="background-color: {{ $sheetPrice->material->color_code ?? '#gray' }}"></div>
                                <div>
                                    <div class="font-semibold text-gray-900 dark:text-white">{{ $sheetPrice->material->name }}</div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">{{ $sheetPrice->material->slug }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="help-text">Le matériau ne peut pas être modifié</div>
                    </div>

                    {{-- Épaisseur (lecture seule) --}}
                    <div class="input-group">
                        <label class="input-label">Épaisseur</label>
                        <input type="text" 
                               value="{{ $sheetPrice->formatted_thickness }}"
                               class="input-field readonly-field"
                               readonly>
                        <div class="help-text">L'épaisseur ne peut pas être modifiée</div>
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
                                   value="{{ old('unit_price', $sheetPrice->unit_price) }}"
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
                                  rows="4"
                                  maxlength="1000"
                                  class="input-field"
                                  placeholder="Notes sur ce prix (révision, conditions particulières, etc.)">{{ old('notes', $sheetPrice->notes) }}</textarea>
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
                                   @change="validateDateRange()"
                                   value="{{ old('effective_from', $sheetPrice->effective_from->format('Y-m-d')) }}"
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
                                   @change="validateDateRange()"
                                   value="{{ old('effective_until', $sheetPrice->effective_until?->format('Y-m-d')) }}"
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
                                   {{ old('active', $sheetPrice->active) ? 'checked' : '' }}
                                   class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <label for="active" class="ml-2 block text-sm text-gray-900 dark:text-white">
                                Prix actif
                            </label>
                        </div>
                        <div class="help-text mt-1">Un prix inactif ne sera pas utilisé dans les calculs de devis</div>
                    </div>

                    {{-- Variation de prix --}}
                    @if($priceVariation['has_previous'])
                        <div class="variation-card">
                            <h4 class="font-semibold mb-3">
                                <i class="fas fa-chart-line mr-2"></i>
                                Variation par rapport au prix précédent
                            </h4>
                            <div class="grid grid-cols-1 gap-2 text-sm">
                                <div class="flex justify-between">
                                    <span class="opacity-90">Prix précédent:</span>
                                    <span class="font-semibold">{{ number_format($priceVariation['previous_price'], 0, ',', ' ') }} FCFA</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="opacity-90">Variation:</span>
                                    <span class="font-semibold">
                                        {{ $priceVariation['is_increase'] ? '+' : '' }}{{ number_format($priceVariation['percentage_change'], 1) }}%
                                        ({{ $priceVariation['is_increase'] ? '+' : '' }}{{ number_format($priceVariation['amount_change'], 0, ',', ' ') }} FCFA)
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Aperçu des calculs --}}
                    <div x-show="showPreview" x-transition class="preview-card">
                        <h4 class="font-semibold mb-3">
                            <i class="fas fa-calculator mr-2"></i>
                            Aperçu du nouveau tarif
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
                            <div class="flex justify-between border-t border-white border-opacity-30 pt-2">
                                <span class="opacity-90">Nouvelle variation:</span>
                                <span class="font-semibold" x-text="getVariationText()"></span>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            {{-- Actions --}}
            <div class="flex justify-between items-center mt-8 pt-6 border-t border-gray-200 dark:border-gray-700">
                <div class="flex space-x-3">
                    <a href="{{ route('sheet-prices.show', $sheetPrice) }}" class="btn-secondary">
                        <i class="fas fa-arrow-left mr-2"></i>Retour aux détails
                    </a>
                    <a href="{{ route('sheet-prices.history', $sheetPrice) }}" class="btn-secondary">
                        <i class="fas fa-history mr-2"></i>Voir historique
                    </a>
                </div>
                
                <div class="flex space-x-3">
                    <button type="button" 
                            @click="previewPrice()" 
                            class="btn-secondary">
                        <i class="fas fa-eye mr-2"></i>Aperçu
                    </button>
                    <button type="submit" 
                            class="btn-primary"
                            :disabled="!isFormValid">
                        <i class="fas fa-save mr-2"></i>
                        Mettre à jour le prix
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function sheetPriceEditForm() {
    return {
        // Données du formulaire
        form: {
            unit_price: '{{ old('unit_price', $sheetPrice->unit_price) }}',
            effective_from: '{{ old('effective_from', $sheetPrice->effective_from->format('Y-m-d')) }}',
            effective_until: '{{ old('effective_until', $sheetPrice->effective_until?->format('Y-m-d')) }}',
            active: {{ old('active', $sheetPrice->active) ? 'true' : 'false' }},
            notes: '{{ old('notes', $sheetPrice->notes) }}'
        },
        
        // Prix original pour calcul de variation
        originalPrice: {{ $sheetPrice->unit_price }},
        
        // État du formulaire
        errors: {},
        notesCount: 0,
        showPreview: false,
        isFormValid: false,
        
        // Aperçu des calculs
        preview: {
            pricePerM2: 0,
            pricePerSheet: 0,
            priceFor10: 0,
            variation: {
                amount: 0,
                percentage: 0,
                isIncrease: false
            }
        },
        
        // Initialisation
        init() {
            this.updateNotesCount();
            this.calculatePreview();
            this.validateForm();
        },
        
        // Gestion du changement de prix
        onPriceChange() {
            this.errors.unit_price = '';
            
            if (this.form.unit_price) {
                const price = parseFloat(this.form.unit_price);
                if (price <= 0) {
                    this.errors.unit_price = 'Le prix unitaire doit être supérieur à 0.';
                }
            }
            
            this.calculatePreview();
            this.validateForm();
        },
        
        // Calcul de l'aperçu avec variation
        calculatePreview() {
            if (this.form.unit_price && parseFloat(this.form.unit_price) > 0) {
                const unitPrice = parseFloat(this.form.unit_price);
                const variationAmount = unitPrice - this.originalPrice;
                const variationPercentage = this.originalPrice > 0 ? (variationAmount / this.originalPrice) * 100 : 0;
                
                this.preview = {
                    pricePerM2: unitPrice / 2,
                    pricePerSheet: unitPrice,
                    priceFor10: unitPrice * 10,
                    variation: {
                        amount: variationAmount,
                        percentage: variationPercentage,
                        isIncrease: variationAmount > 0
                    }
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
        
        // Texte de variation
        getVariationText() {
            if (!this.preview.variation || this.preview.variation.amount === 0) {
                return 'Aucune variation';
            }
            
            const sign = this.preview.variation.isIncrease ? '+' : '';
            const percentage = sign + this.preview.variation.percentage.toFixed(1) + '%';
            const amount = sign + this.formatPrice(this.preview.variation.amount);
            
            return `${percentage} (${amount})`;
        },
        
        // Validation de la plage de dates
        validateDateRange() {
            this.errors.effective_until = '';
            
            if (this.form.effective_from && this.form.effective_until) {
                if (this.form.effective_until <= this.form.effective_from) {
                    this.errors.effective_until = 'La date de fin doit être postérieure à la date d\'effet.';
                }
            }
            
            this.validateForm();
        },
        
        // Mise à jour du compteur de notes
        updateNotesCount() {
            this.notesCount = this.form.notes ? this.form.notes.length : 0;
        },
        
        // Validation complète du formulaire
        validateForm(event = null) {
            this.errors = {};
            
            // Validation des champs obligatoires
            if (!this.form.unit_price) {
                this.errors.unit_price = 'Le prix unitaire est obligatoire.';
            } else {
                const price = parseFloat(this.form.unit_price);
                if (price <= 0) {
                    this.errors.unit_price = 'Le prix unitaire doit être supérieur à 0.';
                }
            }
            
            if (!this.form.effective_from) {
                this.errors.effective_from = 'La date d\'effet est obligatoire.';
            }
            
            // Validation de la plage de dates
            this.validateDateRange();
            
            this.isFormValid = Object.keys(this.errors).length === 0;
            
            // Si c'est un événement de soumission et qu'il y a des erreurs
            if (event && !this.isFormValid) {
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
            
            // Confirmation finale pour la soumission
            if (event && this.isFormValid) {
                let message = `Confirmer la mise à jour du prix à ${this.formatPrice(this.form.unit_price)} ?`;
                
                if (this.preview.variation && Math.abs(this.preview.variation.percentage) > 10) {
                    message += `\n\nAttention: Variation importante de ${this.getVariationText()}`;
                }
                
                if (!confirm(message)) {
                    event.preventDefault();
                    return false;
                }
            }
            
            return true;
        },
        
        // Formatage du prix
        formatPrice(price) {
            if (!price || isNaN(price)) return '0 FCFA';
            return new Intl.NumberFormat('fr-FR').format(Math.abs(price)) + ' FCFA';
        }
    }
}
</script>
@endsection