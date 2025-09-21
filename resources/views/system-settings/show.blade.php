{{-- resources/views/system-settings/show.blade.php --}}
@extends('layouts.app')

@section('title', 'Paramètre: ' . $systemSetting->display_name)
@section('meta_description', 'Détails du paramètre système - DYM Manufacture')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Paramètres Système', 'url' => route('system-settings.index')],
        ['label' => $systemSetting->display_name, 'url' => '#']
    ];
@endphp

@push('head-scripts')
<style>
    .detail-container {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 16px;
        box-shadow: 0 4px 25px -2px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
    }
    
    .dark .detail-container {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }
    
    .info-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 12px;
        color: white;
        position: relative;
        overflow: hidden;
    }
    
    .info-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        transition: left 0.5s;
    }
    
    .info-card:hover::before {
        left: 100%;
    }
    
    .property-row {
        border-bottom: 1px solid #e5e7eb;
        padding: 1rem 0;
    }
    
    .dark .property-row {
        border-bottom-color: #374151;
    }
    
    .property-row:last-child {
        border-bottom: none;
    }
    
    .value-display {
        font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
        background: rgba(0, 0, 0, 0.05);
        padding: 0.75rem;
        border-radius: 0.5rem;
        font-size: 0.875rem;
        word-break: break-all;
    }
    
    .dark .value-display {
        background: rgba(255, 255, 255, 0.05);
    }
    
    .status-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.75rem;
        border-radius: 0.5rem;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
    }
    
    .history-item {
        border-left: 3px solid #3b82f6;
        padding-left: 1rem;
        margin-bottom: 1rem;
        position: relative;
    }
    
    .history-item::before {
        content: '';
        position: absolute;
        left: -6px;
        top: 0.5rem;
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: #3b82f6;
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
    
    .edit-mode {
        background: #fef3c7;
        border: 2px solid #f59e0b;
    }
    
    .dark .edit-mode {
        background: rgba(245, 158, 11, 0.1);
        border-color: #f59e0b;
    }
</style>
@endpush

@section('content')
<div class="max-w-6xl mx-auto space-y-8" x-data="settingDetail()" x-init="init()">
    
    {{-- Header avec actions --}}
    <div class="detail-container p-8 animate-slide-in">
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between">
            <div class="flex-1">
                <div class="flex items-center space-x-3 mb-4">
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">{{ $systemSetting->display_name }}</h1>
                    
                    {{-- Badges de statut --}}
                    @if($systemSetting->is_system)
                        <span class="status-badge bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                            <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M10 12a2 2 0 100-4 2 2 0 000 4z"/>
                                <path fill-rule="evenodd" d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.064 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd"/>
                            </svg>
                            Système
                        </span>
                    @endif
                    
                    @if($systemSetting->is_public)
                        <span class="status-badge bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                            <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M10 12a2 2 0 100-4 2 2 0 000 4z"/>
                                <path fill-rule="evenodd" d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.064 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd"/>
                            </svg>
                            Public
                        </span>
                    @endif
                    
                    @if($systemSetting->is_required)
                        <span class="status-badge bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200">
                            <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                            </svg>
                            Requis
                        </span>
                    @endif
                    
                    @if($systemSetting->is_encrypted)
                        <span class="status-badge bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200">
                            <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                            </svg>
                            Chiffré
                        </span>
                    @endif
                </div>
                
                <div class="text-gray-600 dark:text-gray-400 space-y-2">
                    <p class="font-mono text-sm bg-gray-100 dark:bg-gray-800 px-2 py-1 rounded inline-block">{{ $systemSetting->key }}</p>
                    @if($systemSetting->description)
                        <p class="text-sm">{{ $systemSetting->description }}</p>
                    @endif
                </div>
            </div>
            
            <div class="mt-4 lg:mt-0 flex flex-wrap items-center gap-3">
                @unless($systemSetting->is_system && !auth()->user()->hasRole('super_admin'))
                    <button @click="toggleEditMode()" 
                            x-show="!editMode"
                            class="flex items-center space-x-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                        </svg>
                        <span>Modifier valeur</span>
                    </button>
                    
                    <div x-show="editMode" class="flex space-x-2">
                        <button @click="saveValue()" 
                                class="flex items-center space-x-2 px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                            <span>Sauvegarder</span>
                        </button>
                        <button @click="cancelEdit()" 
                                class="flex items-center space-x-2 px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                            <span>Annuler</span>
                        </button>
                    </div>
                @endunless
                
                @unless($systemSetting->is_system)
                    <a href="{{ route('system-settings.edit', $systemSetting) }}" 
                       class="flex items-center space-x-2 px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                        <span>Configurer</span>
                    </a>
                @endunless
                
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

    {{-- Contenu principal --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 fade-in-delayed">
        
        {{-- Valeur actuelle --}}
        <div class="lg:col-span-2 space-y-8">
            {{-- Valeur --}}
            <div class="detail-container p-6" :class="{ 'edit-mode': editMode }">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Valeur Actuelle</h3>
                
                <div x-show="!editMode">
                    @if($systemSetting->is_encrypted)
                        <div class="flex items-center space-x-3 p-4 bg-gray-100 dark:bg-gray-800 rounded-lg">
                            <svg class="w-6 h-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                            </svg>
                            <div>
                                <p class="font-medium text-gray-900 dark:text-white">Valeur chiffrée</p>
                                <p class="text-sm text-gray-600 dark:text-gray-400">Cette valeur est stockée de manière sécurisée</p>
                            </div>
                        </div>
                    @else
                        <div class="value-display">
                            {{ $systemSetting->formatted_value ?? $systemSetting->value ?? 'Non défini' }}
                        </div>
                    @endif
                    
                    @if($systemSetting->help_text)
                        <div class="mt-4 p-3 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-700 rounded-lg">
                            <p class="text-sm text-blue-800 dark:text-blue-200">
                                <svg class="w-4 h-4 inline mr-1" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                                </svg>
                                {{ $systemSetting->help_text }}
                            </p>
                        </div>
                    @endif
                </div>
                
                <div x-show="editMode" x-transition>
                    <div class="space-y-4">
                        @if($systemSetting->type === 'boolean')
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Nouvelle valeur</label>
                                <select x-model="editValue" class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="1">Vrai</option>
                                    <option value="0">Faux</option>
                                </select>
                            </div>
                        @elseif($systemSetting->allowed_values)
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Nouvelle valeur</label>
                                <select x-model="editValue" class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    @foreach($systemSetting->allowed_values as $allowedValue)
                                        <option value="{{ $allowedValue }}">{{ $allowedValue }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Nouvelle valeur</label>
                                @if($systemSetting->type === 'json')
                                    <textarea x-model="editValue" 
                                              rows="4"
                                              class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono text-sm"></textarea>
                                @else
                                    <input type="{{ $systemSetting->type === 'integer' ? 'number' : ($systemSetting->type === 'email' ? 'email' : 'text') }}" 
                                           x-model="editValue"
                                           class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @endif
                            </div>
                        @endif
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Raison du changement (optionnel)</label>
                            <input type="text" 
                                   x-model="editReason"
                                   placeholder="Expliquez pourquoi vous modifiez cette valeur..."
                                   class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                </div>
            </div>
            
            {{-- Historique --}}
            @if(count($history) > 0)
                <div class="detail-container p-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Historique des modifications</h3>
                    
                    <div class="space-y-4">
                        @foreach($history as $entry)
                            <div class="history-item">
                                <div class="flex items-start justify-between">
                                    <div>
                                        <p class="font-medium text-gray-900 dark:text-white">{{ $entry['action'] }}</p>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">Par {{ $entry['user'] }}</p>
                                        @if(isset($entry['old_value']) && isset($entry['new_value']))
                                            <div class="mt-2 text-xs">
                                                <span class="text-red-600 dark:text-red-400">- {{ $entry['old_value'] }}</span><br>
                                                <span class="text-green-600 dark:text-green-400">+ {{ $entry['new_value'] }}</span>
                                            </div>
                                        @endif
                                    </div>
                                    <span class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $entry['date']->diffForHumans() }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
        
        {{-- Informations du paramètre --}}
        <div class="space-y-6">
            {{-- Carte d'informations --}}
            <div class="info-card p-6">
                <h3 class="text-lg font-semibold mb-4">Informations</h3>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="opacity-90">Catégorie:</span>
                        <span class="font-medium">{{ ucfirst($systemSetting->category) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Type:</span>
                        <span class="font-medium">{{ $systemSetting->type }}</span>
                    </div>
                    @if($systemSetting->default_value)
                        <div class="flex justify-between">
                            <span class="opacity-90">Valeur par défaut:</span>
                            <span class="font-medium font-mono">{{ $systemSetting->default_value }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between">
                        <span class="opacity-90">Créé le:</span>
                        <span class="font-medium">{{ $systemSetting->created_at->format('d/m/Y') }}</span>
                    </div>
                    @if($systemSetting->updated_at != $systemSetting->created_at)
                        <div class="flex justify-between">
                            <span class="opacity-90">Modifié le:</span>
                            <span class="font-medium">{{ $systemSetting->updated_at->format('d/m/Y H:i') }}</span>
                        </div>
                    @endif
                    @if($systemSetting->updatedBy)
                        <div class="flex justify-between">
                            <span class="opacity-90">Modifié par:</span>
                            <span class="font-medium">{{ $systemSetting->updatedBy->name }}</span>
                        </div>
                    @endif
                </div>
            </div>
            
            {{-- Propriétés détaillées --}}
            <div class="detail-container p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Propriétés</h3>
                
                <div class="space-y-4">
                    @if($systemSetting->validation_rules)
                        <div class="property-row">
                            <div class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Règles de validation</div>
                            <div class="text-sm text-gray-600 dark:text-gray-400 font-mono">{{ $systemSetting->validation_rules }}</div>
                        </div>
                    @endif
                    
                    @if($systemSetting->allowed_values)
                        <div class="property-row">
                            <div class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Valeurs autorisées</div>
                            <div class="text-sm text-gray-600 dark:text-gray-400">
                                @foreach($systemSetting->allowed_values as $value)
                                    <span class="inline-block bg-gray-100 dark:bg-gray-700 px-2 py-1 rounded text-xs mr-1 mb-1">{{ $value }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    
                    @if($systemSetting->required_permission)
                        <div class="property-row">
                            <div class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Permission requise</div>
                            <div class="text-sm text-gray-600 dark:text-gray-400 font-mono">{{ $systemSetting->required_permission }}</div>
                        </div>
                    @endif
                    
                    <div class="property-row">
                        <div class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Ordre d'affichage</div>
                        <div class="text-sm text-gray-600 dark:text-gray-400">{{ $systemSetting->sort_order ?? 0 }}</div>
                    </div>
                    
                    @if($systemSetting->requires_restart)
                        <div class="property-row">
                            <div class="flex items-center space-x-2">
                                <svg class="w-4 h-4 text-orange-500" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                </svg>
                                <span class="text-sm text-orange-600 dark:text-orange-400 font-medium">Redémarrage requis après modification</span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    
</div>

{{-- Script Alpine.js --}}
<script>
function settingDetail() {
    return {
        editMode: false,
        editValue: '{{ $systemSetting->value }}',
        editReason: '',
        originalValue: '{{ $systemSetting->value }}',
        
        init() {
            // Initialisation
        },
        
        toggleEditMode() {
            this.editMode = true;
            this.editValue = this.originalValue;
            this.editReason = '';
        },
        
        cancelEdit() {
            this.editMode = false;
            this.editValue = this.originalValue;
            this.editReason = '';
        },
        
        saveValue() {
            if (this.editValue === this.originalValue) {
                this.editMode = false;
                return;
            }
            
            fetch(`/system-settings/{{ $systemSetting->key }}/update-value`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    value: this.editValue,
                    reason: this.editReason
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (window.showNotification) {
                        window.showNotification('success', data.message);
                    }
                    this.originalValue = this.editValue;
                    this.editMode = false;
                    
                    // Actualiser la page pour voir les changements
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    if (window.showNotification) {
                        window.showNotification('error', data.message);
                    }
                    if (data.errors) {
                        console.error('Erreurs de validation:', data.errors);
                    }
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                if (window.showNotification) {
                    window.showNotification('error', 'Erreur lors de la mise à jour');
                }
            });
        }
    }
}
</script>
@endsection