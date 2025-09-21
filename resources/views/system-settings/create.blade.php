{{-- resources/views/system-settings/create.blade.php --}}
@extends('layouts.app')

@section('title', 'Nouveau Paramètre Système')
@section('meta_description', 'Création d\'un nouveau paramètre système - DYM Manufacture')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Paramètres Système', 'url' => route('system-settings.index')],
        ['label' => 'Nouveau', 'url' => '#']
    ];
@endphp

@push('head-scripts')
<style>
    .form-container {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 16px;
        box-shadow: 0 4px 25px -2px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
    }
    
    .dark .form-container {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }
    
    .form-section {
        border-bottom: 1px solid #e5e7eb;
        padding-bottom: 1.5rem;
        margin-bottom: 1.5rem;
    }
    
    .dark .form-section {
        border-bottom-color: #374151;
    }
    
    .form-section:last-child {
        border-bottom: none;
        margin-bottom: 0;
        padding-bottom: 0;
    }
    
    .help-text {
        font-size: 0.875rem;
        color: #6b7280;
        margin-top: 0.25rem;
    }
    
    .dark .help-text {
        color: #9ca3af;
    }
    
    .toggle-switch {
        position: relative;
        display: inline-block;
        width: 44px;
        height: 24px;
    }
    
    .toggle-switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }
    
    .toggle-slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #ccc;
        transition: 0.3s;
        border-radius: 24px;
    }
    
    .toggle-slider:before {
        position: absolute;
        content: "";
        height: 18px;
        width: 18px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: 0.3s;
        border-radius: 50%;
    }
    
    input:checked + .toggle-slider {
        background-color: #3b82f6;
    }
    
    input:checked + .toggle-slider:before {
        transform: translateX(20px);
    }
    
    .animate-slide-in {
        animation: slideIn 0.6s ease-out;
    }
    
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>
@endpush

@section('content')
<div class="max-w-4xl mx-auto space-y-8" x-data="createSetting()" x-init="init()">
    
    {{-- Header --}}
    <div class="form-container p-8 animate-slide-in">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Nouveau Paramètre Système</h1>
                <p class="text-gray-600 dark:text-gray-400">
                    Créer un nouveau paramètre de configuration système
                </p>
            </div>
            
            <a href="{{ route('system-settings.index') }}" 
               class="flex items-center space-x-2 px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                <span>Retour</span>
            </a>
        </div>
    </div>

    {{-- Formulaire --}}
    <div class="form-container p-8">
        <form action="{{ route('system-settings.store') }}" method="POST" x-ref="form">
            @csrf
            
            {{-- Informations de base --}}
            <div class="form-section">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Informations de base</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {{-- Clé du paramètre --}}
                    <div>
                        <label for="key" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Clé du paramètre <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               id="key" 
                               name="key" 
                               value="{{ old('key') }}"
                               x-model="form.key"
                               @input="generateDisplayName()"
                               required 
                               pattern="[a-z_]+"
                               class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono text-sm">
                        <p class="help-text">Format: lettres minuscules et underscores uniquement (ex: company_name)</p>
                        @error('key')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    {{-- Nom d'affichage --}}
                    <div>
                        <label for="display_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Nom d'affichage <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               id="display_name" 
                               name="display_name" 
                               value="{{ old('display_name') }}"
                               x-model="form.display_name"
                               required 
                               class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="help-text">Nom affiché dans l'interface utilisateur</p>
                        @error('display_name')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    {{-- Catégorie --}}
                    <div>
                        <label for="category" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Catégorie <span class="text-red-500">*</span>
                        </label>
                        <select id="category" 
                                name="category" 
                                x-model="form.category"
                                required 
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Choisir une catégorie</option>
                            <option value="company" {{ old('category') == 'company' ? 'selected' : '' }}>Entreprise</option>
                            <option value="pricing" {{ old('category') == 'pricing' ? 'selected' : '' }}>Tarification</option>
                            <option value="system" {{ old('category') == 'system' ? 'selected' : '' }}>Système</option>
                            <option value="email" {{ old('category') == 'email' ? 'selected' : '' }}>Email</option>
                            <option value="pdf" {{ old('category') == 'pdf' ? 'selected' : '' }}>PDF</option>
                            <option value="security" {{ old('category') == 'security' ? 'selected' : '' }}>Sécurité</option>
                            <option value="api" {{ old('category') == 'api' ? 'selected' : '' }}>API</option>
                            @foreach($categories as $cat)
                                @if(!in_array($cat['value'], ['company', 'pricing', 'system', 'email', 'pdf', 'security', 'api']))
                                    <option value="{{ $cat['value'] }}" {{ old('category') == $cat['value'] ? 'selected' : '' }}>
                                        {{ $cat['label'] }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                        @error('category')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    {{-- Type de données --}}
                    <div>
                        <label for="type" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Type de données <span class="text-red-500">*</span>
                        </label>
                        <select id="type" 
                                name="type" 
                                x-model="form.type"
                                @change="updateTypeHelp()"
                                required 
                                class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Choisir un type</option>
                            <option value="string" {{ old('type') == 'string' ? 'selected' : '' }}>Texte</option>
                            <option value="integer" {{ old('type') == 'integer' ? 'selected' : '' }}>Nombre entier</option>
                            <option value="decimal" {{ old('type') == 'decimal' ? 'selected' : '' }}>Nombre décimal</option>
                            <option value="boolean" {{ old('type') == 'boolean' ? 'selected' : '' }}>Vrai/Faux</option>
                            <option value="json" {{ old('type') == 'json' ? 'selected' : '' }}>JSON</option>
                            <option value="date" {{ old('type') == 'date' ? 'selected' : '' }}>Date</option>
                            <option value="datetime" {{ old('type') == 'datetime' ? 'selected' : '' }}>Date et heure</option>
                            <option value="email" {{ old('type') == 'email' ? 'selected' : '' }}>Email</option>
                            <option value="url" {{ old('type') == 'url' ? 'selected' : '' }}>URL</option>
                            <option value="file_path" {{ old('type') == 'file_path' ? 'selected' : '' }}>Chemin de fichier</option>
                        </select>
                        <p class="help-text" x-text="typeHelp"></p>
                        @error('type')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                
                {{-- Description --}}
                <div class="mt-6">
                    <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Description
                    </label>
                    <textarea id="description" 
                              name="description" 
                              rows="3"
                              x-model="form.description"
                              class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('description') }}</textarea>
                    <p class="help-text">Description détaillée du paramètre et de son utilisation</p>
                    @error('description')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            
            {{-- Valeurs et validation --}}
            <div class="form-section">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Valeurs et validation</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {{-- Valeur par défaut --}}
                    <div>
                        <label for="default_value" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Valeur par défaut
                        </label>
                        <input type="text" 
                               id="default_value" 
                               name="default_value" 
                               value="{{ old('default_value') }}"
                               x-model="form.default_value"
                               class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="help-text">Valeur utilisée si aucune valeur n'est définie</p>
                        @error('default_value')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    {{-- Valeur initiale --}}
                    <div>
                        <label for="value" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Valeur initiale
                        </label>
                        <input type="text" 
                               id="value" 
                               name="value" 
                               value="{{ old('value') }}"
                               x-model="form.value"
                               class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="help-text">Valeur actuelle du paramètre</p>
                        @error('value')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    {{-- Règles de validation --}}
                    <div>
                        <label for="validation_rules" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Règles de validation
                        </label>
                        <input type="text" 
                               id="validation_rules" 
                               name="validation_rules" 
                               value="{{ old('validation_rules') }}"
                               x-model="form.validation_rules"
                               placeholder="Ex: min:1|max:100"
                               class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono text-sm">
                        <p class="help-text">Règles de validation Laravel (optionnel)</p>
                        @error('validation_rules')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    {{-- Valeurs autorisées --}}
                    <div>
                        <label for="allowed_values" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Valeurs autorisées
                        </label>
                        <input type="text" 
                               id="allowed_values" 
                               name="allowed_values" 
                               value="{{ old('allowed_values') }}"
                               x-model="form.allowed_values"
                               placeholder="Ex: option1, option2, option3"
                               class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="help-text">Liste de valeurs séparées par des virgules (optionnel)</p>
                        @error('allowed_values')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
            
            {{-- Options avancées --}}
            <div class="form-section">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Options avancées</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {{-- Ordre de tri --}}
                    <div>
                        <label for="sort_order" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Ordre de tri
                        </label>
                        <input type="number" 
                               id="sort_order" 
                               name="sort_order" 
                               value="{{ old('sort_order', 0) }}"
                               x-model="form.sort_order"
                               min="0"
                               class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="help-text">Ordre d'affichage dans la liste (0 = en premier)</p>
                        @error('sort_order')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    {{-- Permission requise --}}
                    <div>
                        <label for="required_permission" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Permission requise
                        </label>
                        <input type="text" 
                               id="required_permission" 
                               name="required_permission" 
                               value="{{ old('required_permission') }}"
                               x-model="form.required_permission"
                               placeholder="Ex: settings.manage"
                               class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="help-text">Permission nécessaire pour modifier ce paramètre</p>
                        @error('required_permission')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                
                {{-- Texte d'aide --}}
                <div class="mt-6">
                    <label for="help_text" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Texte d'aide
                    </label>
                    <textarea id="help_text" 
                              name="help_text" 
                              rows="2"
                              x-model="form.help_text"
                              placeholder="Instructions ou conseils pour les utilisateurs"
                              class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('help_text') }}</textarea>
                    <p class="help-text">Texte affiché pour aider les utilisateurs</p>
                    @error('help_text')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            
            {{-- Propriétés --}}
            <div class="form-section">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Propriétés</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {{-- Options booléennes --}}
                    <div class="space-y-4">
                        {{-- Requis --}}
                        <div class="flex items-center justify-between">
                            <div>
                                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Paramètre requis</label>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Le paramètre doit avoir une valeur</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" 
                                       name="is_required" 
                                       value="1"
                                       x-model="form.is_required"
                                       {{ old('is_required') ? 'checked' : '' }}>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        
                        {{-- Public --}}
                        <div class="flex items-center justify-between">
                            <div>
                                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Paramètre public</label>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Accessible sans authentification</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" 
                                       name="is_public" 
                                       value="1"
                                       x-model="form.is_public"
                                       {{ old('is_public') ? 'checked' : '' }}>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        
                        {{-- Chiffré --}}
                        <div class="flex items-center justify-between">
                            <div>
                                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Valeur chiffrée</label>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Stockage sécurisé de la valeur</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" 
                                       name="is_encrypted" 
                                       value="1"
                                       x-model="form.is_encrypted"
                                       {{ old('is_encrypted') ? 'checked' : '' }}>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="space-y-4">
                        {{-- Système --}}
                        <div class="flex items-center justify-between">
                            <div>
                                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Paramètre système</label>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Réservé aux super administrateurs</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" 
                                       name="is_system" 
                                       value="1"
                                       x-model="form.is_system"
                                       {{ old('is_system') ? 'checked' : '' }}>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        
                        {{-- Redémarrage requis --}}
                        <div class="flex items-center justify-between">
                            <div>
                                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Redémarrage requis</label>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Nécessite un redémarrage pour prendre effet</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" 
                                       name="requires_restart" 
                                       value="1"
                                       x-model="form.requires_restart"
                                       {{ old('requires_restart') ? 'checked' : '' }}>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            
            {{-- Boutons d'action --}}
            <div class="flex items-center justify-end space-x-4">
                <a href="{{ route('system-settings.index') }}" 
                   class="px-6 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Annuler
                </a>
                
                <button type="submit" 
                        class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors flex items-center space-x-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    <span>Créer le paramètre</span>
                </button>
            </div>
        </form>
    </div>
    
</div>

{{-- Script Alpine.js --}}
<script>
function createSetting() {
    return {
        form: {
            key: '',
            display_name: '',
            category: '',
            type: '',
            description: '',
            value: '',
            default_value: '',
            validation_rules: '',
            allowed_values: '',
            sort_order: 0,
            required_permission: '',
            help_text: '',
            is_required: false,
            is_public: false,
            is_encrypted: false,
            is_system: false,
            requires_restart: false
        },
        typeHelp: '',
        
        init() {
            // Initialisation
        },
        
        generateDisplayName() {
            if (this.form.key && !this.form.display_name) {
                // Convertir snake_case en Title Case
                this.form.display_name = this.form.key
                    .split('_')
                    .map(word => word.charAt(0).toUpperCase() + word.slice(1))
                    .join(' ');
            }
        },
        
        updateTypeHelp() {
            const helpTexts = {
                'string': 'Chaîne de caractères (texte)',
                'integer': 'Nombre entier (ex: 42)',
                'decimal': 'Nombre décimal (ex: 3.14)',
                'boolean': 'Valeur vraie ou fausse (1 ou 0)',
                'json': 'Objet JSON (ex: {"key": "value"})',
                'date': 'Date au format YYYY-MM-DD',
                'datetime': 'Date et heure au format YYYY-MM-DD HH:MM:SS',
                'email': 'Adresse email valide',
                'url': 'URL complète (ex: https://example.com)',
                'file_path': 'Chemin vers un fichier'
            };
            
            this.typeHelp = helpTexts[this.form.type] || '';
        }
    }
}
</script>
@endsection