{{-- resources/views/system-settings/edit.blade.php --}}
@extends('layouts.app')

@section('title', 'Modifier: ' . $systemSetting->display_name)
@section('meta_description', 'Modification du paramètre système - DYM Manufacture')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Paramètres Système', 'url' => route('system-settings.index')],
        ['label' => $systemSetting->display_name, 'url' => route('system-settings.show', $systemSetting)],
        ['label' => 'Modifier', 'url' => '#']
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
    
    .readonly-field {
        background-color: #f9fafb;
        border-color: #d1d5db;
        cursor: not-allowed;
    }
    
    .dark .readonly-field {
        background-color: #374151;
        border-color: #4b5563;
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
    
    .warning-box {
        background: linear-gradient(45deg, #fef3c7, #fed7aa);
        border: 2px solid #f59e0b;
        border-radius: 12px;
        padding: 1rem;
        margin-bottom: 1.5rem;
    }
    
    .dark .warning-box {
        background: linear-gradient(45deg, rgba(245, 158, 11, 0.1), rgba(251, 146, 60, 0.1));
        border-color: #f59e0b;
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
    
    .fade-in-delayed {
        animation: fadeInDelayed 0.8s ease-out;
    }
    
    @keyframes fadeInDelayed {
        0% { opacity: 0; transform: translateY(20px); }
        40% { opacity: 0; transform: translateY(20px); }
        100% { opacity: 1; transform: translateY(0); }
    }
</style>
@endpush

@section('content')
<div class="max-w-4xl mx-auto space-y-8" x-data="editSetting()" x-init="init()">
    
    {{-- Header --}}
    <div class="form-container p-8 animate-slide-in">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Modifier le paramètre</h1>
                <p class="text-gray-600 dark:text-gray-400">
                    <span class="font-mono text-sm bg-gray-100 dark:bg-gray-800 px-2 py-1 rounded">{{ $systemSetting->key }}</span>
                </p>
            </div>
            
            <div class="flex space-x-3">
                <a href="{{ route('system-settings.show', $systemSetting) }}" 
                   class="flex items-center space-x-2 px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                    </svg>
                    <span>Voir</span>
                </a>
                
                <a href="{{ route('system-settings.index') }}" 
                   class="flex items-center space-x-2 px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    <span>Retour</span>
                </a>
            </div>
        </div>
    </div>

    @if($systemSetting->requires_restart)
        <div class="warning-box fade-in-delayed">
            <div class="flex items-start space-x-3">
                <svg class="w-6 h-6 text-orange-600 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                </svg>
                <div>
                    <h3 class="font-semibold text-orange-800 dark:text-orange-200">Attention</h3>
                    <p class="text-sm text-orange-700 dark:text-orange-300">
                        Les modifications de ce paramètre nécessitent un redémarrage de l'application pour prendre effet.
                    </p>
                </div>
            </div>
        </div>
    @endif

    {{-- Formulaire --}}
    <div class="form-container p-8">
        <form action="{{ route('system-settings.update', $systemSetting) }}" method="POST" x-ref="form">
            @csrf
            @method('PUT')
            
            {{-- Informations de base --}}
            <div class="form-section">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Informations de base</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {{-- Clé du paramètre (lecture seule) --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Clé du paramètre
                        </label>
                        <input type="text" 
                               value="{{ $systemSetting->key }}"
                               readonly 
                               class="readonly-field block w-full px-3 py-2 border rounded-lg font-mono text-sm">
                        <p class="help-text">La clé ne peut pas être modifiée après création</p>
                    </div>
                    
                    {{-- Type (lecture seule) --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Type de données
                        </label>
                        <input type="text" 
                               value="{{ $systemSetting->type }}"
                               readonly 
                               class="readonly-field block w-full px-3 py-2 border rounded-lg">
                        <p class="help-text">Le type ne peut pas être modifié après création</p>
                    </div>
                    
                    {{-- Nom d'affichage --}}
                    <div>
                        <label for="display_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Nom d'affichage <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               id="display_name" 
                               name="display_name" 
                               value="{{ old('display_name', $systemSetting->display_name) }}"
                               required 
                               class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @error('display_name')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    {{-- Catégorie (lecture seule) --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Catégorie
                        </label>
                        <input type="text" 
                               value="{{ $systemSetting->category }}"
                               readonly 
                               class="readonly-field block w-full px-3 py-2 border rounded-lg">
                        <p class="help-text">La catégorie ne peut pas être modifiée</p>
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
                              class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('description', $systemSetting->description) }}</textarea>
                    <p class="help-text">Description détaillée du paramètre et de son utilisation</p>
                    @error('description')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            
            {{-- Validation et contraintes --}}
            <div class="form-section">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Validation et contraintes</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {{-- Valeur par défaut --}}
                    <div>
                        <label for="default_value" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Valeur par défaut
                        </label>
                        <input type="text" 
                               id="default_value" 
                               name="default_value" 
                               value="{{ old('default_value', $systemSetting->default_value) }}"
                               class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="help-text">Valeur utilisée si aucune valeur n'est définie</p>
                        @error('default_value')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    {{-- Ordre de tri --}}
                    <div>
                        <label for="sort_order" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Ordre de tri
                        </label>
                        <input type="number" 
                               id="sort_order" 
                               name="sort_order" 
                               value="{{ old('sort_order', $systemSetting->sort_order ?? 0) }}"
                               min="0"
                               class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="help-text">Ordre d'affichage dans la liste (0 = en premier)</p>
                        @error('sort_order')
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
                               value="{{ old('validation_rules', $systemSetting->validation_rules) }}"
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
                               value="{{ old('allowed_values', is_array($systemSetting->allowed_values) ? implode(', ', $systemSetting->allowed_values) : $systemSetting->allowed_values) }}"
                               placeholder="Ex: option1, option2, option3"
                               class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="help-text">Liste de valeurs séparées par des virgules (optionnel)</p>
                        @error('allowed_values')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    {{-- Permission requise --}}
                    <div class="md:col-span-2">
                        <label for="required_permission" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Permission requise
                        </label>
                        <input type="text" 
                               id="required_permission" 
                               name="required_permission" 
                               value="{{ old('required_permission', $systemSetting->required_permission) }}"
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
                              placeholder="Instructions ou conseils pour les utilisateurs"
                              class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('help_text', $systemSetting->help_text) }}</textarea>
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
                                       {{ old('is_required', $systemSetting->is_required) ? 'checked' : '' }}>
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
                                       {{ old('is_public', $systemSetting->is_public) ? 'checked' : '' }}>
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
                                       {{ old('is_encrypted', $systemSetting->is_encrypted) ? 'checked' : '' }}>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="space-y-4">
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
                                       {{ old('requires_restart', $systemSetting->requires_restart) ? 'checked' : '' }}>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            
            {{-- Raison de la modification --}}
            <div class="form-section">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Raison de la modification</h3>
                
                <div>
                    <label for="update_reason" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Expliquez les changements apportés
                    </label>
                    <textarea id="update_reason" 
                              name="update_reason" 
                              rows="3"
                              placeholder="Décrivez les modifications et pourquoi elles sont nécessaires..."
                              class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('update_reason') }}</textarea>
                    <p class="help-text">Cette information sera conservée dans l'historique</p>
                    @error('update_reason')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            
            {{-- Boutons d'action --}}
            <div class="flex items-center justify-between">
                <div class="flex space-x-3">
                    @unless($systemSetting->is_system)
                        <button type="button" 
                                @click="confirmDelete()"
                                class="flex items-center space-x-2 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                            <span>Supprimer</span>
                        </button>
                    @endunless
                </div>
                
                <div class="flex items-center space-x-4">
                    <a href="{{ route('system-settings.show', $systemSetting) }}" 
                       class="px-6 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Annuler
                    </a>
                    
                    <button type="submit" 
                            class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors flex items-center space-x-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        <span>Enregistrer les modifications</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
    
    {{-- Formulaire de suppression caché --}}
    @unless($systemSetting->is_system)
        <form id="deleteForm" action="{{ route('system-settings.destroy', $systemSetting) }}" method="POST" style="display: none;">
            @csrf
            @method('DELETE')
        </form>
    @endunless
    
</div>

{{-- Script Alpine.js --}}
<script>
function editSetting() {
    return {
        init() {
            // Initialisation
        },
        
        confirmDelete() {
            if (confirm('Êtes-vous sûr de vouloir supprimer ce paramètre ?\n\nCette action est irréversible et peut affecter le fonctionnement de l\'application.')) {
                document.getElementById('deleteForm').submit();
            }
        }
    }
}
</script>
@endsection