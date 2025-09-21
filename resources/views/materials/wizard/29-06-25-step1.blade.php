@extends('layouts.app')

@section('title', 'Nouveau Matériau - Étape 1/3')

@section('content')
<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Header avec progression -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-4">
                <h1 class="text-3xl font-bold text-gray-900">Créer un nouveau matériau</h1>
                <a href="{{ route('materials.index') }}" 
                   class="text-gray-500 hover:text-gray-700 flex items-center">
                    <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Annuler
                </a>
            </div>
            
            <!-- Barre de progression -->
            <div class="w-full bg-gray-200 rounded-full h-2 mb-4">
                <div class="bg-blue-600 h-2 rounded-full" style="width: 33%"></div>
            </div>
            
            <!-- Étapes -->
            <div class="flex justify-between text-sm">
                <div class="flex items-center text-blue-600 font-medium">
                    <div class="w-8 h-8 bg-blue-600 text-white rounded-full flex items-center justify-center mr-2">1</div>
                    Informations générales
                </div>
                <div class="flex items-center text-gray-400">
                    <div class="w-8 h-8 bg-gray-300 text-gray-600 rounded-full flex items-center justify-center mr-2">2</div>
                    Prix et forfaits
                </div>
                <div class="flex items-center text-gray-400">
                    <div class="w-8 h-8 bg-gray-300 text-gray-600 rounded-full flex items-center justify-center mr-2">3</div>
                    Révision finale
                </div>
            </div>
        </div>

        <!-- Formulaire Principal -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 md:p-8" 
             x-data="materialWizardStep1()">
            
            <!-- Messages d'état -->
            <div x-show="showSuccess" 
                 x-transition 
                 class="mb-6 p-4 bg-green-50 border border-green-200 rounded-md">
                <p class="text-green-800" x-text="successMessage"></p>
            </div>
            
            <div x-show="showError" 
                 x-transition 
                 class="mb-6 p-4 bg-red-50 border border-red-200 rounded-md">
                <p class="text-red-800" x-text="errorMessage"></p>
            </div>

            <form @submit.prevent="submitStep1">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    
                    <!-- Nom du matériau -->
                    <div class="md:col-span-2">
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                            Nom du matériau *
                        </label>
                        <input type="text" 
                               id="name" 
                               x-model="form.name"
                               @input="validateField('name', $event.target.value)"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               :class="{'border-red-300 bg-red-50': errors.name, 'border-green-300 bg-green-50': validations.name}"
                               placeholder="Ex: Acier galvanisé, Inox 304, Aluminium..."
                               required>
                        <div x-show="errors.name" class="mt-1 text-sm text-red-600" x-text="errors.name"></div>
                        <div x-show="validations.name" class="mt-1 text-sm text-green-600" x-text="validations.name"></div>
                    </div>

                    <!-- Slug (URL) -->
                    <div class="md:col-span-2">
                        <label for="slug" class="block text-sm font-medium text-gray-700 mb-2">
                            Slug (URL)
                            <span class="text-gray-500 text-xs">Généré automatiquement si vide</span>
                        </label>
                        <input type="text" 
                               id="slug" 
                               x-model="form.slug"
                               @input="validateField('slug', $event.target.value)"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               :class="{'border-red-300 bg-red-50': errors.slug, 'border-green-300 bg-green-50': validations.slug}"
                               placeholder="Ex: acier-galvanise">
                        <div x-show="errors.slug" class="mt-1 text-sm text-red-600" x-text="errors.slug"></div>
                        <div x-show="validations.slug" class="mt-1 text-sm text-green-600" x-text="validations.slug"></div>
                    </div>

                    <!-- Description -->
                    <div class="md:col-span-2">
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                            Description
                        </label>
                        <textarea id="description" 
                                  x-model="form.description"
                                  rows="3"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                  placeholder="Description détaillée du matériau, ses propriétés, utilisations..."></textarea>
                    </div>

                    <!-- Couleur -->
                    <div>
                        <label for="color_code" class="block text-sm font-medium text-gray-700 mb-2">
                            Couleur d'affichage
                        </label>
                        <div class="flex items-center space-x-3">
                            <input type="color" 
                                   id="color_code" 
                                   x-model="form.color_code"
                                   class="h-10 w-16 border border-gray-300 rounded cursor-pointer">
                            <input type="text" 
                                   x-model="form.color_code"
                                   class="flex-1 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                   pattern="^#[0-9A-Fa-f]{6}$"
                                   placeholder="#4A5568">
                        </div>
                        <p class="mt-1 text-xs text-gray-500">Couleur utilisée pour l'affichage dans les listes et graphiques</p>
                    </div>

                    <!-- Ordre de tri -->
                    <div>
                        <label for="sort_order" class="block text-sm font-medium text-gray-700 mb-2">
                            Ordre de tri
                        </label>
                        <input type="number" 
                               id="sort_order" 
                               x-model.number="form.sort_order"
                               min="0"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="0">
                        <p class="mt-1 text-xs text-gray-500">Plus le nombre est élevé, plus le matériau apparaît en bas de liste</p>
                    </div>
                </div>

                <!-- Preview en temps réel -->
                <div class="mt-8 p-4 bg-gray-50 rounded-lg border border-gray-200">
                    <h4 class="font-medium text-gray-900 mb-3">Aperçu</h4>
                    <div class="flex items-center space-x-3">
                        <div class="w-4 h-4 rounded-full border border-gray-300" 
                             :style="`background-color: ${form.color_code}`"></div>
                        <div>
                            <p class="font-medium text-gray-900" x-text="form.name || 'Nom du matériau'"></p>
                            <p class="text-sm text-gray-500" x-text="form.slug || 'slug-automatique'"></p>
                            <p class="text-xs text-gray-400" x-text="form.description || 'Description du matériau'"></p>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="mt-8 flex justify-between">
                    <a href="{{ route('materials.wizard.cancel') }}" 
                       class="px-4 py-2 text-gray-600 hover:text-gray-800 flex items-center">
                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        Annuler
                    </a>
                    
                    <button type="submit" 
                            :disabled="isLoading || !isValid"
                            class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed flex items-center">
                        <span x-show="!isLoading">
                            Étape suivante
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
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function materialWizardStep1() {
    return {
        form: {
            name: '',
            slug: '',
            description: '',
            color_code: '#4A5568',
            sort_order: 0
        },
        errors: {},
        validations: {},
        isLoading: false,
        showSuccess: false,
        showError: false,
        successMessage: '',
        errorMessage: '',

        get isValid() {
            return this.form.name.length >= 2 && 
                   Object.keys(this.errors).length === 0;
        },

        async validateField(field, value) {
            try {
                const response = await fetch('{{ route("materials.wizard.validate.field") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ field, value })
                });

                const data = await response.json();
                
                if (data.valid) {
                    delete this.errors[field];
                    this.validations[field] = data.message;
                } else {
                    delete this.validations[field];
                    this.errors[field] = data.message;
                }
            } catch (error) {
                console.error('Erreur validation:', error);
            }
        },

        async submitStep1() {
            this.isLoading = true;
            this.showError = false;
            this.showSuccess = false;

            try {
                const response = await fetch('{{ route("materials.wizard.process.step1") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(this.form)
                });

                const data = await response.json();

                if (data.success) {
                    this.successMessage = data.message;
                    this.showSuccess = true;
                    
                    // Redirection vers étape 2 après un délai
                    setTimeout(() => {
                        window.location.href = '{{ route("materials.wizard.step2") }}';
                    }, 1000);
                } else {
                    this.errorMessage = data.message;
                    this.showError = true;
                    
                    if (data.errors) {
                        this.errors = data.errors;
                    }
                }
            } catch (error) {
                this.errorMessage = 'Erreur de connexion. Veuillez réessayer.';
                this.showError = true;
                console.error('Erreur soumission:', error);
            } finally {
                this.isLoading = false;
            }
        }
    }
}
</script>
@endpush
@endsection