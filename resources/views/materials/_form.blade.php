{{-- 
    Formulaire partagé pour la création et modification des matériaux
    
    Fichier : resources/views/materials/_form.blade.php
    
    Ce partial contient les champs communs entre create.blade.php et edit.blade.php
    pour éviter la duplication de code et faciliter la maintenance.
    
    Variables attendues :
    - $material (optionnel) : Instance du matériau pour l'édition
    - $isEditing (boolean) : true pour édition, false pour création
    
    Usage :
    @include('materials._form', ['material' => $material ?? null, 'isEditing' => isset($material)])
--}}

@php
    $isEditing = $isEditing ?? false;
    $material = $material ?? new App\Models\Material();
@endphp

<div x-data="materialForm({{ $isEditing ? 'true' : 'false' }}, @js($material->toArray()))" x-init="init()">
    
    {{-- =============================================================================
         CHAMPS PRINCIPAUX
         ============================================================================= --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Nom du matériau --}}
        <div class="lg:col-span-2 form-field">
            <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                Nom du matériau <span class="text-red-500">*</span>
            </label>
            <input type="text" 
                   id="name" 
                   name="name" 
                   x-model="formData.name"
                   @input="generateSlug(); updatePreview(); validateField('name')"
                   placeholder="Ex: Acier noir, Aluminium, Inox 304..."
                   maxlength="100"
                   required
                   class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                   :class="{ 'border-red-500 dark:border-red-400': errors.name, 'border-green-500 dark:border-green-400': formData.name && !errors.name }">
            
            <div x-show="errors.name" x-text="errors.name" class="mt-1 text-sm text-red-600 dark:text-red-400"></div>
            <div x-show="!errors.name && formData.name" class="mt-1 text-sm text-green-600 dark:text-green-400">
                ✓ Nom valide
            </div>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Le nom doit être unique et clairement identifier le matériau
            </p>
        </div>

        {{-- Couleur d'identification --}}
        <div class="form-field">
            <label for="color_code" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                Couleur d'identification
            </label>
            <div class="flex space-x-2">
                <input type="color" 
                       id="color_code" 
                       name="color_code" 
                       x-model="formData.color_code"
                       @input="updatePreview(); detectChanges()"
                       class="w-12 h-10 border border-gray-300 dark:border-gray-600 rounded-lg cursor-pointer">
                <input type="text" 
                       x-model="formData.color_code"
                       @input="updatePreview(); detectChanges()"
                       placeholder="#RRGGBB"
                       maxlength="7"
                       class="flex-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 font-mono text-sm">
            </div>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Couleur utilisée dans l'interface pour identifier rapidement le matériau
            </p>
        </div>
    </div>

    {{-- =============================================================================
         CONFIGURATION AVANCÉE
         ============================================================================= --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Slug personnalisé --}}
        <div class="form-field">
            <label for="slug" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                Slug (URL) <span class="text-gray-500 text-sm">(optionnel)</span>
            </label>
            <div class="flex">
                <span class="inline-flex items-center px-3 text-sm text-gray-500 bg-gray-50 border border-r-0 border-gray-300 rounded-l-lg dark:bg-gray-600 dark:text-gray-400 dark:border-gray-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path>
                    </svg>
                </span>
                <input type="text" 
                       id="slug" 
                       name="slug" 
                       x-model="formData.slug"
                       @input="validateSlug(); updatePreview(); detectChanges()"
                       placeholder="Auto-généré depuis le nom"
                       maxlength="100"
                       class="flex-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-r-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 font-mono text-sm"
                       :class="{ 'border-red-500 dark:border-red-400': errors.slug, 'border-green-500 dark:border-green-400': formData.slug && !errors.slug }">
            </div>
            <div x-show="errors.slug" x-text="errors.slug" class="mt-1 text-sm text-red-600 dark:text-red-400"></div>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Laissez vide pour génération automatique. Format : lettres minuscules et tirets uniquement
            </p>
        </div>

        {{-- Ordre d'affichage --}}
        <div class="form-field">
            <label for="sort_order" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                Ordre d'affichage
            </label>
            <div class="flex">
                <span class="inline-flex items-center px-3 text-sm text-gray-500 bg-gray-50 border border-r-0 border-gray-300 rounded-l-lg dark:bg-gray-600 dark:text-gray-400 dark:border-gray-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"></path>
                    </svg>
                </span>
                <input type="number" 
                       id="sort_order" 
                       name="sort_order" 
                       x-model.number="formData.sort_order"
                       @input="updatePreview(); detectChanges(); validateField('sort_order')"
                       min="0" 
                       max="9999"
                       step="1"
                       placeholder="0"
                       class="flex-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-r-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div x-show="errors.sort_order" x-text="errors.sort_order" class="mt-1 text-sm text-red-600 dark:text-red-400"></div>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Plus le nombre est faible, plus le matériau apparaîtra en premier dans les listes
            </p>
        </div>
    </div>

    {{-- =============================================================================
         DESCRIPTION
         ============================================================================= --}}
    <div class="form-field">
        <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
            Description <span class="text-gray-500 text-sm">(optionnelle)</span>
        </label>
        <textarea id="description" 
                  name="description" 
                  x-model="formData.description"
                  @input="updateCharCount(); updatePreview(); detectChanges()"
                  rows="3" 
                  maxlength="1000"
                  placeholder="Description détaillée du matériau, ses propriétés, usages recommandés..."
                  class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"></textarea>
        
        <div class="flex justify-between mt-1">
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Description optionnelle pour préciser les caractéristiques du matériau
            </p>
            <span class="text-sm text-gray-500 dark:text-gray-400" 
                  x-text="`${charCount} / 1000`"
                  :class="{ 'text-yellow-600': charCount > 800, 'text-red-600': charCount > 950 }"></span>
        </div>
    </div>

    {{-- =============================================================================
         STATUT D'ACTIVATION
         ============================================================================= --}}
    <div class="form-field">
        <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
            <div class="flex items-center space-x-3">
                <div>
                    <h4 class="text-sm font-medium text-gray-900 dark:text-white">Matériau actif</h4>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        <span x-text="statusDescription"></span>
                    </p>
                </div>
            </div>
            <div class="flex items-center space-x-2">
                <span class="text-sm font-medium" 
                      :class="formData.active ? 'text-green-600 dark:text-green-400' : 'text-gray-500 dark:text-gray-400'">
                    <span x-text="formData.active ? 'Actif' : 'Inactif'"></span>
                </span>
                <button type="button" 
                        @click="formData.active = !formData.active; updatePreview(); detectChanges()"
                        class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                        :class="formData.active ? 'bg-green-600' : 'bg-gray-200 dark:bg-gray-600'">
                    <span class="inline-block h-4 w-4 transform rounded-full bg-white transition-transform"
                          :class="formData.active ? 'translate-x-6' : 'translate-x-1'"></span>
                </button>
            </div>
        </div>
        <input type="hidden" name="active" :value="formData.active ? '1' : '0'">
        
        {{-- Alerte pour l'édition avec usage dans les devis --}}
        <div x-show="isEditing && usageInfo.hasUsage" 
             x-transition
             class="mt-3 bg-blue-50 border border-blue-200 rounded-lg p-3 dark:bg-blue-900/20 dark:border-blue-800">
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                    </svg>
                </div>
                <div class="ml-3">
                    <h4 class="text-sm font-medium text-blue-800 dark:text-blue-200">
                        Impact de la modification
                    </h4>
                    <div class="mt-1 text-sm text-blue-700 dark:text-blue-300">
                        <span x-text="`Ce matériau est utilisé dans ${usageInfo.totalUsage} ligne(s) de devis.`"></span>
                        <div x-show="usageInfo.hasActiveUsage" class="mt-1 font-medium text-yellow-700 dark:text-yellow-300">
                            ⚠️ Prudence requise lors de la désactivation (devis en cours).
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- =============================================================================
         APERÇU EN TEMPS RÉEL (COLLAPSIBLE)
         ============================================================================= --}}
    <div x-show="showPreview" 
         x-transition
         class="bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20 rounded-lg p-4 border border-blue-200 dark:border-blue-800">
        <div class="flex items-center justify-between mb-3">
            <h4 class="text-sm font-medium text-blue-900 dark:text-blue-100">
                <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                </svg>
                Aperçu du matériau
            </h4>
            <button type="button" @click="showPreview = false" class="text-blue-600 hover:text-blue-500 dark:text-blue-400 dark:hover:text-blue-300">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
        
        <div class="flex items-center space-x-4">
            {{-- Couleur prévisualisée --}}
            <div class="w-12 h-12 rounded-full border-2 border-white shadow-lg transition-all duration-300 hover:scale-110"
                 :style="`background-color: ${formData.color_code}`"
                 :title="formData.color_code">
            </div>
            
            {{-- Informations du matériau --}}
            <div class="flex-1">
                <h5 class="text-lg font-medium text-blue-900 dark:text-blue-100" 
                    x-text="formData.name || 'Nom du matériau'"></h5>
                <div class="flex items-center space-x-4 text-sm text-blue-700 dark:text-blue-200">
                    <span class="flex items-center">
                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path>
                        </svg>
                        <span x-text="formData.slug || 'slug-automatique'"></span>
                    </span>
                    <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full"
                          :class="formData.active ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300' : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300'">
                        <span x-text="formData.active ? 'Actif' : 'Inactif'"></span>
                    </span>
                    <span class="text-xs">Ordre: <span x-text="formData.sort_order"></span></span>
                </div>
                <p x-show="formData.description" 
                   x-text="formData.description" 
                   class="mt-1 text-sm text-blue-600 dark:text-blue-200 italic"></p>
            </div>
        </div>
        
        {{-- Indicateur de changements (mode édition) --}}
        <div x-show="isEditing && hasChanges" 
             x-transition
             class="mt-3 flex items-center space-x-2 text-sm text-amber-700 dark:text-amber-300">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
            </svg>
            <span>Des modifications ont été détectées</span>
        </div>
    </div>

    {{-- =============================================================================
         MESSAGES DE VALIDATION
         ============================================================================= --}}
    <div x-show="Object.keys(errors).length > 0" 
         x-transition
         class="bg-red-50 border border-red-200 rounded-lg p-4 dark:bg-red-900/20 dark:border-red-800">
        <div class="flex">
            <div class="flex-shrink-0">
                <svg class="h-5 w-5 text-red-400" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                </svg>
            </div>
            <div class="ml-3">
                <h3 class="text-sm font-medium text-red-800 dark:text-red-200">
                    Veuillez corriger les erreurs suivantes :
                </h3>
                <div class="mt-2 text-sm text-red-700 dark:text-red-300">
                    <ul class="list-disc list-inside space-y-1">
                        <template x-for="(error, field) in errors" :key="field">
                            <li x-text="error"></li>
                        </template>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    {{-- =============================================================================
         ACTIONS ET VALIDATION
         ============================================================================= --}}
    <div class="flex items-center justify-between pt-6 border-t border-gray-200 dark:border-gray-700">
        <div class="flex items-center space-x-3">
            <button type="button" 
                    @click="showPreview = !showPreview"
                    class="flex items-center space-x-2 px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
                <span x-text="showPreview ? 'Masquer l\'aperçu' : 'Aperçu'"></span>
            </button>
            
            {{-- Bouton de comparaison pour l'édition --}}
            <button x-show="isEditing && hasChanges" 
                    x-transition
                    type="button" 
                    @click="showChangesModal = true"
                    class="flex items-center space-x-2 px-4 py-2 border border-amber-300 dark:border-amber-600 text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-900/20 rounded-lg hover:bg-amber-100 dark:hover:bg-amber-900/30 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>Voir les modifications</span>
            </button>
        </div>
        
        <div class="flex items-center space-x-3">
            <a href="{{ $isEditing ? route('materials.show', $material) : route('materials.index') }}" 
               class="flex items-center space-x-2 px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
                <span>{{ $isEditing ? 'Annuler les modifications' : 'Annuler' }}</span>
            </a>
            
            <button type="submit" 
                    :disabled="!isFormValid || submitting"
                    :class="isEditing && hasChanges ? 'bg-amber-600 hover:bg-amber-700' : 'bg-blue-600 hover:bg-blue-700'"
                    class="flex items-center space-x-2 px-6 py-2 disabled:bg-gray-400 text-white rounded-lg transition-colors disabled:cursor-not-allowed">
                <svg x-show="!submitting" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                <svg x-show="submitting" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span x-text="submitting ? (isEditing ? 'Enregistrement...' : 'Création...') : (isEditing ? (hasChanges ? 'Enregistrer les modifications' : 'Aucune modification') : 'Créer le matériau')"></span>
            </button>
        </div>
    </div>
</div>

<script>
function materialForm(isEditing = false, materialData = {}) {
    return {
        // Configuration
        isEditing: isEditing,
        originalData: materialData,
        submitting: false,
        
        // Données du formulaire
        formData: {
            name: materialData.name || '',
            slug: materialData.slug || '',
            description: materialData.description || '',
            color_code: materialData.color_code || '#4A5568',
            active: materialData.active !== undefined ? materialData.active : true,
            sort_order: materialData.sort_order || 0
        },
        
        // État de l'interface
        showPreview: false,
        showChangesModal: false,
        charCount: 0,
        
        // Erreurs de validation
        errors: {},
        
        // Informations d'usage (pour l'édition)
        usageInfo: {
            hasUsage: false,
            totalUsage: 0,
            hasActiveUsage: false
        },
        
        // Initialisation
        init() {
            this.updateCharCount();
            if (this.isEditing) {
                this.loadUsageInfo();
            }
        },
        
        // Génération automatique du slug
        generateSlug() {
            if (!this.isEditing || 
                this.formData.slug === '' || 
                (this.originalData && this.formData.slug === this.originalData.slug)) {
                this.formData.slug = this.slugFromName(this.formData.name);
            }
        },
        
        slugFromName(text) {
            return text
                .toLowerCase()
                .trim()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '') // Supprime les accents
                .replace(/[^a-z0-9\s-]/g, '') // Garde lettres, chiffres, espaces et tirets
                .replace(/\s+/g, '-') // Remplace espaces par tirets
                .replace(/-+/g, '-') // Supprime tirets multiples
                .replace(/^-|-$/g, ''); // Supprime tirets début/fin
        },
        
        // Validation du slug
        validateSlug() {
            if (this.formData.slug && !/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(this.formData.slug)) {
                this.errors.slug = 'Le slug doit contenir uniquement des lettres minuscules, chiffres et tirets';
            } else {
                delete this.errors.slug;
            }
        },
        
        // Validation des champs
        validateField(fieldName) {
            switch (fieldName) {
                case 'name':
                    if (!this.formData.name || this.formData.name.trim().length < 2) {
                        this.errors.name = 'Le nom doit contenir au moins 2 caractères';
                    } else {
                        delete this.errors.name;
                    }
                    break;
                    
                case 'sort_order':
                    const num = parseInt(this.formData.sort_order);
                    if (isNaN(num) || num < 0 || num > 9999) {
                        this.errors.sort_order = 'L\'ordre doit être un nombre entre 0 et 9999';
                    } else {
                        delete this.errors.sort_order;
                    }
                    break;
            }
        },
        
        // Mise à jour du compteur de caractères
        updateCharCount() {
            this.charCount = this.formData.description.length;
        },
        
        // Mise à jour de l'aperçu
        updatePreview() {
            // L'aperçu est mis à jour automatiquement via x-text et :style
        },
        
        // Détection des changements (mode édition)
        detectChanges() {
            if (!this.isEditing) return;
            // La détection se fait via le getter hasChanges
        },
        
        // Getter pour détecter les changements
        get hasChanges() {
            if (!this.isEditing || !this.originalData) return false;
            
            return Object.keys(this.formData).some(key => {
                return this.formData[key] !== this.originalData[key];
            });
        },
        
        // Validation complète du formulaire
        get isFormValid() {
            return this.formData.name.trim().length >= 2 && 
                   Object.keys(this.errors).length === 0;
        },
        
        // Description du statut
        get statusDescription() {
            if (!this.isEditing) {
                return this.formData.active ? 
                    'Un matériau actif peut être utilisé pour créer des devis.' :
                    'Décochez pour créer un matériau en mode brouillon.';
            }
            
            if (this.usageInfo.hasActiveUsage) {
                return 'Attention : Ce matériau est utilisé dans des devis en cours.';
            } else if (this.usageInfo.hasUsage) {
                return 'Ce matériau est utilisé dans des devis mais peut être modifié.';
            } else {
                return 'Ce matériau peut être désactivé sans impact.';
            }
        },
        
        // Chargement des informations d'usage (simulation)
        loadUsageInfo() {
            // Dans une vraie application, ceci serait un appel AJAX
            // Pour la démo, on simule les données
            if (this.originalData.id) {
                this.usageInfo = {
                    hasUsage: this.originalData.quote_lines_count > 0,
                    totalUsage: this.originalData.quote_lines_count || 0,
                    hasActiveUsage: this.originalData.active_quotes_count > 0
                };
            }
        },
        
        // Soumission du formulaire
        submitForm(event) {
            event.preventDefault();
            
            // Validation finale
            this.validateField('name');
            this.validateField('sort_order');
            this.validateSlug();
            
            if (!this.isFormValid) {
                return;
            }
            
            this.submitting = true;
            
            // Soumission du formulaire parent
            event.target.submit();
        }
    }
}
</script>

@push('styles')
<style>
    .form-field {
        transition: all 0.2s ease;
    }
    
    .form-field:focus-within {
        transform: translateY(-1px);
    }
    
    .material-preview-color {
        cursor: pointer;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .material-preview-color:hover {
        transform: scale(1.1);
        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    }
    
    .animate-fade-in {
        animation: fadeIn 0.3s ease-out;
    }
    
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>
@endpush