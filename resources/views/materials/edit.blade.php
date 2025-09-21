
{{-- 
    Formulaire d'édition d'un matériau existant - VERSION AVEC INCLUDE
    
    Fichier : resources/views/materials/edit.blade.php
    
    Fonctionnalités :
    - Formulaire pré-rempli avec données existantes
    - Validation en temps réel (via _form.blade.php)
    - Alertes si matériau utilisé dans devis
    - Aperçu des modifications
    - Historique des changements
--}}

{{-- resources/views/materials/edit.blade.php --}}
@extends('layouts.app')

@section('title', 'Modifier ' . $material->name)
@section('meta_description', 'Modifier le matériau ' . $material->name . ' - DYM Manufacture')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Matériaux', 'url' => route('materials.index')],
        ['label' => $material->name, 'url' => route('materials.show', $material)],
        ['label' => 'Modifier', 'url' => '#']
    ];
@endphp

@push('head-scripts')
<style>
    .material-preview-color {
        transition: all 0.3s ease;
        transform: scale(1);
    }
    
    .material-preview-color:hover {
        transform: scale(1.1);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }
    
    .form-field {
        transition: all 0.2s ease;
    }
    
    .form-field:focus-within {
        transform: translateY(-1px);
    }
    
    .info-card {
        background: linear-gradient(145deg, #fef3c7 0%, #fde68a 100%);
        transition: all 0.2s ease;
    }
    
    .dark .info-card {
        background: linear-gradient(145deg, #451a03 0%, #92400e 100%);
    }
    
    .warning-card {
        background: linear-gradient(145deg, #fed7aa 0%, #fdba74 100%);
        transition: all 0.2s ease;
    }
    
    .dark .warning-card {
        background: linear-gradient(145deg, #7c2d12 0%, #ea580c 100%);
    }
    
    .preview-card {
        background: linear-gradient(145deg, #dbeafe 0%, #bfdbfe 100%);
        transition: all 0.3s ease;
    }
    
    .dark .preview-card {
        background: linear-gradient(145deg, #1e3a8a 0%, #1e40af 100%);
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

@section('content')
<div class="space-y-6" x-data="materialEdit()" x-init="init()">
    
    {{-- Header et navigation --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
        {{-- Breadcrumb --}}
        <nav class="flex mb-4" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-1 md:space-x-3">
                <li class="inline-flex items-center">
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center text-sm font-medium text-gray-700 hover:text-blue-600 dark:text-gray-400 dark:hover:text-white">
                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"></path>
                        </svg>
                        Dashboard
                    </a>
                </li>
                <li>
                    <div class="flex items-center">
                        <svg class="w-6 h-6 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"></path>
                        </svg>
                        <a href="{{ route('materials.index') }}" class="ml-1 text-sm font-medium text-gray-700 hover:text-blue-600 md:ml-2 dark:text-gray-400 dark:hover:text-white">Matériaux</a>
                    </div>
                </li>
                <li>
                    <div class="flex items-center">
                        <svg class="w-6 h-6 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"></path>
                        </svg>
                        <a href="{{ route('materials.show', $material) }}" class="ml-1 text-sm font-medium text-gray-700 hover:text-blue-600 md:ml-2 dark:text-gray-400 dark:hover:text-white">{{ $material->name }}</a>
                    </div>
                </li>
                <li aria-current="page">
                    <div class="flex items-center">
                        <svg class="w-6 h-6 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"></path>
                        </svg>
                        <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2 dark:text-gray-400">Modifier</span>
                    </div>
                </li>
            </ol>
        </nav>

        {{-- Titre principal --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center space-x-4">
                {{-- Couleur actuelle --}}
                <div class="material-preview-color w-16 h-16 rounded-full border-4 border-gray-200 dark:border-gray-600 flex-shrink-0"
                     style="background-color: {{ $material->color_code }}"
                     title="{{ $material->color_code }}">
                </div>
                
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Modifier {{ $material->name }}</h1>
                    <p class="mt-2 text-gray-600 dark:text-gray-400">
                        Modifiez les informations du matériau
                    </p>
                </div>
            </div>
            
            <div class="mt-4 lg:mt-0 flex items-center space-x-3">
                <a href="{{ route('materials.show', $material) }}" 
                   class="flex items-center space-x-2 px-4 py-2 border border-blue-300 dark:border-blue-600 text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-900/20 rounded-lg hover:bg-blue-100 dark:hover:bg-blue-900/40 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                    </svg>
                    <span>Voir les détails</span>
                </a>
                <a href="{{ route('materials.index') }}" 
                   class="flex items-center space-x-2 px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    <span>Retour à la liste</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Alertes d'impact --}}
    @if($material->quoteLines()->exists())
        <div class="warning-card rounded-xl p-6 border border-yellow-200 dark:border-yellow-800">
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-6 w-6 text-yellow-600 dark:text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                    </svg>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-yellow-800 dark:text-yellow-200">
                        Attention : Matériau utilisé dans des devis
                    </h3>
                    <div class="mt-2 text-sm text-yellow-700 dark:text-yellow-300">
                        <p>
                            Ce matériau est utilisé dans <strong>{{ $material->quoteLines()->count() }}</strong> ligne(s) de devis.
                            Les modifications peuvent affecter les devis existants.
                        </p>
                        @if($material->quoteLines()->latest()->first())
                            <p class="mt-1 text-xs">
                                Dernière utilisation : {{ $material->quoteLines()->latest()->first()->created_at->diffForHumans() }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Informations actuelles --}}
    <div class="info-card rounded-xl p-6 border border-yellow-200 dark:border-yellow-800">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-yellow-900 dark:text-yellow-100 flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                Informations actuelles
            </h3>
            <span class="text-sm text-yellow-700 dark:text-yellow-300" x-text="hasChanges ? 'Modifications détectées' : 'Aucune modification'"></span>
        </div>
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Identification --}}
            <div>
                <h4 class="text-sm font-medium text-yellow-800 dark:text-yellow-200 mb-2">Identification</h4>
                <div class="space-y-1 text-sm text-yellow-700 dark:text-yellow-300">
                    <p><span class="font-medium">Nom :</span> {{ $material->name }}</p>
                    <p><span class="font-medium">Slug :</span> {{ $material->slug }}</p>
                    <p class="flex items-center">
                        <span class="font-medium mr-2">Statut :</span>
                        <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full {{ $material->active ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300' : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' }}">
                            {{ $material->active ? 'Actif' : 'Inactif' }}
                        </span>
                    </p>
                </div>
            </div>

            {{-- Utilisation --}}
            <div>
                <h4 class="text-sm font-medium text-yellow-800 dark:text-yellow-200 mb-2">Utilisation</h4>
                <div class="space-y-1 text-sm text-yellow-700 dark:text-yellow-300">
                    <p><span class="font-medium">Prix feuilles :</span> {{ $material->sheetPrices()->count() }}</p>
                    <p><span class="font-medium">Forfaits découpe :</span> {{ $material->cuttingFees()->count() }}</p>
                    <p><span class="font-medium">Utilisé dans :</span> {{ $material->quoteLines()->count() }} devis</p>
                </div>
            </div>

            {{-- Description --}}
            <div>
                <h4 class="text-sm font-medium text-yellow-800 dark:text-yellow-200 mb-2">Description</h4>
                <p class="text-sm text-yellow-700 dark:text-yellow-300">
                    {{ $material->description ?: 'Aucune description' }}
                </p>
            </div>
        </div>
    </div>

    {{-- Formulaire de modification --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white flex items-center">
                <svg class="w-5 h-5 mr-2 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                </svg>
                Modifier les informations
            </h3>
        </div>
        
        <form @submit="submitForm" class="p-6 space-y-6">
            @csrf
            @method('PUT')
            
            {{-- Nom et couleur --}}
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
                           @input="generateSlug(); updatePreview(); validateField('name'); detectChanges()"
                           placeholder="Ex: Acier noir, Aluminium, Inox 304..."
                           maxlength="100"
                           required
                           class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                           :class="{ 'border-red-500 dark:border-red-400': errors.name, 'border-green-500 dark:border-green-400': formData.name && !errors.name && hasChanges }">
                    
                    <div x-show="errors.name" x-text="errors.name" class="mt-1 text-sm text-red-600 dark:text-red-400"></div>
                    <div x-show="!errors.name && formData.name && hasChanges" class="mt-1 text-sm text-green-600 dark:text-green-400">
                        ✓ Modification détectée
                    </div>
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
                               class="flex-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 font-mono text-sm"
                               :class="{ 'border-yellow-500 dark:border-yellow-400': formData.color_code !== originalData.color_code }">
                    </div>
                </div>
            </div>

            {{-- Slug et ordre --}}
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
                               :class="{ 'border-red-500 dark:border-red-400': errors.slug, 'border-yellow-500 dark:border-yellow-400': formData.slug !== originalData.slug && !errors.slug }">
                    </div>
                    <div x-show="errors.slug" x-text="errors.slug" class="mt-1 text-sm text-red-600 dark:text-red-400"></div>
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
                               @input="updatePreview(); validateField('sort_order'); detectChanges()"
                               min="0" 
                               max="9999"
                               step="1"
                               class="flex-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-r-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                               :class="{ 'border-yellow-500 dark:border-yellow-400': formData.sort_order !== originalData.sort_order }">
                    </div>
                    <div x-show="errors.sort_order" x-text="errors.sort_order" class="mt-1 text-sm text-red-600 dark:text-red-400"></div>
                </div>
            </div>

            {{-- Description --}}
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
                          class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                          :class="{ 'border-yellow-500 dark:border-yellow-400': formData.description !== originalData.description }"></textarea>
                
                <div class="flex justify-between mt-1">
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Description optionnelle pour préciser les caractéristiques du matériau
                    </p>
                    <span class="text-sm text-gray-500 dark:text-gray-400" 
                          x-text="`${charCount} / 1000`"
                          :class="{ 'text-yellow-600': charCount > 800, 'text-red-600': charCount > 950 }"></span>
                </div>
            </div>

            {{-- Statut d'activation --}}
            <div class="form-field">
                <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-gray-700 rounded-lg"
                     :class="{ 'border-2 border-yellow-300 dark:border-yellow-600': formData.active !== originalData.active }">
                    <div class="flex items-center space-x-3">
                        <div>
                            <h4 class="text-sm font-medium text-gray-900 dark:text-white">Matériau actif</h4>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Un matériau actif peut être utilisé pour créer des devis
                            </p>
                            @if($material->quoteLines()->whereHas('quote', function($q) { $q->whereIn('status', ['brouillon', 'provisoire', 'envoye']); })->exists())
                                <p class="text-xs text-yellow-600 dark:text-yellow-400 mt-1">
                                    ⚠️ Ce matériau est utilisé dans des devis en cours
                                </p>
                            @endif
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
            </div>

            {{-- Aperçu des modifications --}}
            <div x-show="showPreview" 
                 x-transition
                 class="preview-card rounded-lg p-4 border border-blue-200 dark:border-blue-800">
                <div class="flex items-center justify-between mb-3">
                    <h4 class="text-sm font-medium text-blue-900 dark:text-blue-100">
                        <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        Aperçu des modifications
                    </h4>
                    <button type="button" @click="showPreview = false" class="text-blue-600 hover:text-blue-500 dark:text-blue-400 dark:hover:text-blue-300">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                
                <div class="flex items-center space-x-4">
                    {{-- Couleur prévisualisée --}}
                    <div class="material-preview-color w-12 h-12 rounded-full border-2 border-white shadow-lg"
                         :style="`background-color: ${formData.color_code}`"
                         :title="formData.color_code">
                    </div>
                    
                    {{-- Informations du matériau --}}
                    <div class="flex-1">
                        <h5 class="text-lg font-medium text-blue-900 dark:text-blue-100" 
                            x-text="formData.name"></h5>
                        <div class="flex items-center space-x-4 text-sm text-blue-700 dark:text-blue-200">
                            <span class="flex items-center">
                                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path>
                                </svg>
                                <span x-text="formData.slug"></span>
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
            </div>

            {{-- Messages de validation --}}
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

            {{-- Actions --}}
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

                    <button type="button" 
                            x-show="hasChanges"
                            @click="showChanges = !showChanges"
                            class="flex items-center space-x-2 px-4 py-2 border border-yellow-300 dark:border-yellow-600 text-yellow-700 dark:text-yellow-300 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg hover:bg-yellow-100 dark:hover:bg-yellow-900/40 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>Voir les modifications</span>
                    </button>
                </div>
                
                <div class="flex items-center space-x-3">
                    <a href="{{ route('materials.show', $material) }}" 
                       class="flex items-center space-x-2 px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                        <span>Annuler les modifications</span>
                    </a>
                    
                    <button type="submit" 
                            :disabled="!isFormValid || !hasChanges || submitting"
                            class="flex items-center space-x-2 px-6 py-2 rounded-lg transition-colors disabled:cursor-not-allowed"
                            :class="hasChanges ? 'bg-blue-600 hover:bg-blue-700 disabled:bg-gray-400 text-white' : 'bg-gray-200 text-gray-500 cursor-not-allowed'">
                        <svg x-show="!submitting" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        <svg x-show="submitting" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span x-text="submitting ? 'Sauvegarde...' : (hasChanges ? 'Enregistrer les modifications' : 'Aucune modification')"></span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    {{-- Liens vers données associées --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Prix des feuilles --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700 text-center">
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-lg bg-blue-100 dark:bg-blue-900/30 mb-4">
                <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                </svg>
            </div>
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">Prix des feuilles</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">{{ $material->sheetPrices()->count() }} prix configurés</p>
            <a href="{{ route('sheet-prices.by-material', $material) }}" 
               class="inline-flex items-center px-4 py-2 border border-blue-300 dark:border-blue-600 text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-900/20 rounded-lg hover:bg-blue-100 dark:hover:bg-blue-900/40 transition-colors">
                Gérer les prix
            </a>
        </div>

        {{-- Forfaits découpe --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700 text-center">
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-lg bg-yellow-100 dark:bg-yellow-900/30 mb-4">
                <svg class="w-6 h-6 text-yellow-600 dark:text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 4V2a1 1 0 011-1h4a1 1 0 011 1v2h4a1 1 0 110 2h-1v12a2 2 0 01-2 2H6a2 2 0 01-2-2V6H3a1 1 0 110-2h4z"></path>
                </svg>
            </div>
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">Forfaits découpe</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">{{ $material->cuttingFees()->count() }} forfaits configurés</p>
            <a href="{{ route('cutting-fees.by-material', $material) }}" 
               class="inline-flex items-center px-4 py-2 border border-yellow-300 dark:border-yellow-600 text-yellow-700 dark:text-yellow-300 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg hover:bg-yellow-100 dark:hover:bg-yellow-900/40 transition-colors">
                Gérer les forfaits
            </a>
        </div>

        {{-- Utilisé dans devis --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700 text-center">
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-lg bg-green-100 dark:bg-green-900/30 mb-4">
                <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
            </div>
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">Utilisé dans devis</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">{{ $material->quoteLines()->count() }} lignes de devis</p>
            @if($material->quoteLines()->exists())
                <a href="{{ route('quotes.index', ['material_id' => $material->id]) }}" 
                   class="inline-flex items-center px-4 py-2 border border-green-300 dark:border-green-600 text-green-700 dark:text-green-300 bg-green-50 dark:bg-green-900/20 rounded-lg hover:bg-green-100 dark:hover:bg-green-900/40 transition-colors">
                    Voir les devis
                </a>
            @else
                <span class="text-sm text-gray-500 dark:text-gray-400">Aucune utilisation</span>
            @endif
        </div>
    </div>
</div>

<script>
function materialEdit() {
    return {
        // Données originales
        originalData: {
            name: '{{ addslashes($material->name) }}',
            slug: '{{ addslashes($material->slug) }}',
            description: '{{ addslashes($material->description ?? '') }}',
            color_code: '{{ $material->color_code }}',
            active: {{ $material->active ? 'true' : 'false' }},
            sort_order: {{ $material->sort_order }}
        },
        
        // Données du formulaire
        formData: {
            name: '{{ addslashes($material->name) }}',
            slug: '{{ addslashes($material->slug) }}',
            description: '{{ addslashes($material->description ?? '') }}',
            color_code: '{{ $material->color_code }}',
            active: {{ $material->active ? 'true' : 'false' }},
            sort_order: {{ $material->sort_order }}
        },
        
        // État de l'interface
        showPreview: false,
        showChanges: false,
        submitting: false,
        charCount: 0,
        previousName: '{{ addslashes($material->name) }}',
        
        // Erreurs de validation
        errors: {},
        
        // Initialisation
        init() {
            this.updateCharCount();
        },
        
        // Détection des changements
        get hasChanges() {
            return Object.keys(this.originalData).some(key => 
                this.formData[key] !== this.originalData[key]
            );
        },
        
        detectChanges() {
            // La réactivité est gérée par hasChanges
        },
        
        // Génération automatique du slug
        generateSlug() {
            if (!this.formData.slug || this.formData.slug === this.slugFromName(this.previousName)) {
                this.formData.slug = this.slugFromName(this.formData.name);
            }
            this.previousName = this.formData.name;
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
        
        // Validation complète du formulaire
        get isFormValid() {
            return this.formData.name.trim().length >= 2 && 
                   Object.keys(this.errors).length === 0;
        },
        
        // Soumission du formulaire
        submitForm(event) {
            event.preventDefault();
            
            if (!this.hasChanges) {
                // Afficher un message si aucune modification
                if (window.showNotification) {
                    window.showNotification('info', 'Aucune modification à enregistrer.');
                }
                return;
            }
            
            // Validation finale
            this.validateField('name');
            this.validateField('sort_order');
            this.validateSlug();
            
            if (!this.isFormValid) {
                return;
            }
            
            this.submitting = true;
            
            // Création d'un FormData pour la soumission
            const formData = new FormData();
            formData.append('_token', '{{ csrf_token() }}');
            formData.append('_method', 'PUT');
            formData.append('name', this.formData.name.trim());
            formData.append('slug', this.formData.slug.trim());
            formData.append('description', this.formData.description.trim());
            formData.append('color_code', this.formData.color_code);
            formData.append('active', this.formData.active ? '1' : '0');
            formData.append('sort_order', this.formData.sort_order);
            
            // Soumission via fetch avec gestion d'erreur améliorée
            fetch('{{ route('materials.update', $material) }}', {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(async response => {
                const data = await response.json();
                
                if (response.ok && data.success) {
                    // ✅ Succès - affichage du message
                    if (window.showNotification) {
                        if (data.no_changes) {
                            window.showNotification('info', data.message);
                        } else {
                            window.showNotification('success', data.message);
                        }
                    }
                    
                    // Mise à jour des données originales si modifications appliquées
                    if (!data.no_changes && data.material) {
                        this.originalData = { ...data.material };
                    }
                    
                    // Redirection après un court délai pour voir le message
                    setTimeout(() => {
                        if (data.redirect) {
                            window.location.href = data.redirect;
                        } else {
                            window.location.href = '{{ route('materials.show', $material) }}';
                        }
                    }, 1500);
                    
                } else {
                    // ❌ Erreur - affichage des erreurs
                    if (data.errors) {
                        // Erreurs de validation
                        this.errors = data.errors;
                    } else {
                        // Erreur générale
                        this.errors = { general: data.message || 'Erreur lors de la modification' };
                    }
                    
                    // Afficher une notification si disponible
                    if (window.showNotification && data.message) {
                        window.showNotification('error', data.message);
                    }
                }
            })
            .catch(error => {
                console.error('Erreur de réseau:', error);
                
                // Erreur de réseau ou parsing JSON
                this.errors = { general: 'Erreur de connexion. Veuillez réessayer.' };
                
                if (window.showNotification) {
                    window.showNotification('error', 'Erreur de connexion. Veuillez réessayer.');
                }
            })
            .finally(() => {
                this.submitting = false;
            });
        }
    }
}

// Fonction de notification globale
if (typeof window.showNotification === 'undefined') {
    window.showNotification = function(type, message) {
        alert(message);
    };
}
</script>
@endsection
