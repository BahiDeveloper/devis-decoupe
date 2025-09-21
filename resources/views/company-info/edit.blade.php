{{-- resources/views/company-info/edit.blade.php --}}
@extends('layouts.app')

@section('title', 'Informations de l\'entreprise')
@section('meta_description', 'Configuration des informations d\'entreprise - DYM Manufacture')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Informations Entreprise', 'url' => '#']
    ];
@endphp

@push('head-scripts')
<style>
    .company-container {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 16px;
        box-shadow: 0 4px 25px -2px rgba(0, 0, 0, 0.1);
    }
    
    .dark .company-container {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }
    
    .logo-preview {
        transition: all 0.3s ease;
    }
    
    .logo-preview:hover {
        transform: scale(1.05);
    }
    
    .form-group {
        transition: all 0.2s ease;
    }
    
    .form-group:focus-within {
        transform: translateY(-1px);
    }
    
    .animate-fade-in {
        animation: fadeIn 0.6s ease-out;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>
@endpush

@section('content')
<div class="max-w-4xl mx-auto space-y-8">
    
    {{-- Header --}}
    <div class="company-container p-8 animate-fade-in">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">
                    Informations de l'entreprise
                </h1>
                <p class="text-gray-600 dark:text-gray-400">
                    Configurez les informations qui apparaîtront sur vos devis et factures
                </p>
            </div>
            
            @if($company->isComplete())
                <div class="flex items-center space-x-2 text-green-600 dark:text-green-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span class="text-sm font-medium">Profil complet</span>
                </div>
            @else
                <div class="flex items-center space-x-2 text-yellow-600 dark:text-yellow-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                    </svg>
                    <span class="text-sm font-medium">Profil incomplet</span>
                </div>
            @endif
        </div>
    </div>

    {{-- Formulaire --}}

    <form method="POST" 
        action="{{ route('company-info.update') }}" 
        enctype="multipart/form-data" 
        class="space-y-8"
        x-data="companyInfoManager()"
        x-init="init()">
        @csrf
        @method('PUT')
        
        {{-- Informations générales --}}
        <div class="company-container p-8 animate-fade-in" style="animation-delay: 0.1s">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-6">
                Informations générales
            </h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Nom de l'entreprise --}}
                <div class="form-group md:col-span-2">
                    <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Nom de l'entreprise <span class="text-red-500">*</span>
                    </label>
                    <input type="text" 
                           name="name" 
                           id="name"
                           value="{{ old('name', $company->name) }}"
                           class="block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 @error('name') border-red-500 @enderror"
                           required>
                    @error('name')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                
                {{-- Email --}}
               <div class="form-group">
                    <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Email professionnel <span class="text-red-500">*</span>
                    </label>
                    <input type="email" 
                        name="email" 
                        id="email"
                        value="{{ old('email', $company->email) }}"
                        class="block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 @error('email') border-red-500 @enderror"
                        required>
                    @error('email')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                
                {{-- Téléphone principal --}}
                <div class="form-group">
                    <label for="phone" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Téléphone principal <span class="text-red-500">*</span>
                    </label>
                    <input type="tel" 
                        name="phone" 
                        id="phone"
                        value="{{ old('phone', $company->phone) }}"
                        placeholder="0778237230"
                        pattern="[0-9]{10}"
                        maxlength="10"
                        class="block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 @error('phone') border-red-500 @enderror"
                        required>
                    @error('phone')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Format : 10 chiffres (ex: 0778237230)
                    </p>
                </div>
                
                {{-- Téléphone secondaire --}}
                <div class="form-group">
                    <label for="phone_1" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Téléphone secondaire
                    </label>
                    <input type="tel" 
                           name="phone_1" 
                           id="phone_1"
                           value="{{ old('phone_1', $company->phone_1) }}"
                           class="block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 @error('phone_1') border-red-500 @enderror">
                    @error('phone_1')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                
                {{-- Site web --}}
                <div class="form-group md:col-span-2">
                    <label for="website" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Site web
                    </label>
                    <input type="url" 
                           name="website" 
                           id="website"
                           value="{{ old('website', $company->website) }}"
                           placeholder="https://www.example.com"
                           class="block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 @error('website') border-red-500 @enderror">
                    @error('website')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        {{-- Adresse --}}
        <div class="company-container p-8 animate-fade-in" style="animation-delay: 0.2s">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-6">
                Adresse
            </h2>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                {{-- Adresse --}}
                <div class="form-group md:col-span-3">
                    <label for="address" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Adresse complète <span class="text-red-500">*</span>
                    </label>
                    <textarea name="address" 
                            id="address"
                            rows="3"
                            class="block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 @error('address') border-red-500 @enderror"
                            required>{{ old('address', $company->address) }}</textarea>
                    @error('address')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                
                {{-- Code postal --}}
                <div class="form-group">
                    <label for="postal_code" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Code postal
                    </label>
                    <input type="text" 
                           name="postal_code" 
                           id="postal_code"
                           value="{{ old('postal_code', $company->postal_code) }}"
                           class="block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 @error('postal_code') border-red-500 @enderror">
                    @error('postal_code')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                
                {{-- Ville --}}
                <div class="form-group">
                    <label for="city" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Ville <span class="text-red-500">*</span>
                    </label>
                    <input type="text" 
                        name="city" 
                        id="city"
                        value="{{ old('city', $company->city) }}"
                        class="block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 @error('city') border-red-500 @enderror"
                        required>
                    @error('city')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                                
                {{-- Pays --}}
                <div class="form-group">
                    <label for="country" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Pays <span class="text-red-500">*</span>
                    </label>
                    <input type="text" 
                           name="country" 
                           id="country"
                           value="{{ old('country', $company->country) }}"
                           class="block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 @error('country') border-red-500 @enderror"
                           required>
                    @error('country')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        {{-- Informations légales et commerciales --}}
        <div class="company-container p-8 animate-fade-in" style="animation-delay: 0.3s">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-6">
                Informations légales et commerciales
            </h2>
            
           {{-- Dans la section "Informations légales et commerciales" --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- SIRET --}}
                <div class="form-group">
                    <label for="siret" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Numéro SIRET/Registre Commerce
                    </label>
                    <input type="text" 
                        name="siret" 
                        id="siret"
                        value="{{ old('siret', $company->siret) }}"
                        class="block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 @error('siret') border-red-500 @enderror">
                    @error('siret')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                
                {{-- Taux TVA --}}
                <div class="form-group">
                    <label for="tva_rate" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Taux de TVA par défaut (%)
                    </label>
                    <input type="number" 
                        name="tva_rate" 
                        id="tva_rate"
                        value="{{ old('tva_rate', $company->tva_rate ?? 18) }}"
                        step="1"
                        min="0"
                        max="100"
                        class="block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 @error('tva_rate') border-red-500 @enderror">
                    @error('tva_rate')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                
                {{-- ✅ AJOUTÉ - Validité des devis --}}
                <div class="form-group">
                    <label for="quote_validity_days" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Validité des devis (jours)
                    </label>
                    <input type="number" 
                        name="quote_validity_days" 
                        id="quote_validity_days"
                        value="{{ old('quote_validity_days', $company->quote_validity_days ?? 30) }}"
                        min="1"
                        max="365"
                        class="block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 @error('quote_validity_days') border-red-500 @enderror">
                    @error('quote_validity_days')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Nombre de jours pendant lesquels un devis reste valide
                    </p>
                </div>
                
                {{-- ✅ AJOUTÉ - Coût laser par seconde --}}
                <div class="form-group">
                    <label for="laser_cost_per_second" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Coût laser par seconde (FCFA) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" 
                        name="laser_cost_per_second" 
                        id="laser_cost_per_second"
                        value="{{ old('laser_cost_per_second', $company->laser_cost_per_second ?? 10) }}"
                        step="0.01"
                        min="0"
                        class="block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 @error('laser_cost_per_second') border-red-500 @enderror"
                        required>
                    @error('laser_cost_per_second')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Tarif appliqué pour chaque seconde de découpe laser
                    </p>
                </div>
            </div>
        </div>

        {{-- Logo --}}
        <div class="company-container p-8 animate-fade-in" style="animation-delay: 0.4s">
    <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-6">
        Logo de l'entreprise
    </h2>
    
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        {{-- Upload du logo --}}
        <div class="form-group">
            <label for="logo" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                Choisir un logo
            </label>
            
            {{-- Zone de drop avec aperçu intégré --}}
            <div id="upload-zone" class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 dark:border-gray-600 border-dashed rounded-lg hover:border-blue-400 dark:hover:border-blue-500 transition-colors cursor-pointer min-h-[200px]"
                onclick="document.getElementById('logo').click()">
                
                {{-- Contenu par défaut (quand aucune image) --}}
                <div id="default-content" class="space-y-1 text-center flex flex-col items-center justify-center">
                    <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                        <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <div class="text-sm text-gray-600 dark:text-gray-400">
                        <span class="font-medium text-blue-600 hover:text-blue-500">Télécharger un fichier</span>
                        <span class="pl-1">ou glisser-déposer</span>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        PNG, JPG, SVG jusqu'à 2MB
                    </p>
                </div>
                
                {{-- Aperçu de la nouvelle image --}}
                <div id="preview-content" class="hidden text-center flex flex-col items-center justify-center w-full">
                    <div class="relative">
                        <img id="preview-img" 
                             src="" 
                             alt="Aperçu" 
                             class="max-h-40 max-w-full object-contain mx-auto rounded mb-3 shadow-md border border-gray-200 dark:border-gray-600">
                        
                        {{-- Bouton pour supprimer l'aperçu --}}
                        <button type="button" 
                                onclick="clearImagePreview()" 
                                class="absolute -top-2 -right-2 bg-red-500 hover:bg-red-600 text-white rounded-full w-6 h-6 flex items-center justify-center text-xs transition-colors">
                            ✕
                        </button>
                    </div>
                    
                    <p class="text-sm text-green-600 dark:text-green-400 font-medium">✓ Nouvelle image sélectionnée</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Cliquez pour changer ou utilisez le bouton ✕ pour annuler</p>
                </div>
                
                <input id="logo" 
                    name="logo" 
                    type="file" 
                    class="sr-only" 
                    accept="image/jpeg,image/png,image/jpg,image/svg+xml"
                    onchange="previewImage(this)">
            </div>
            
            @error('logo')
                <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>

        {{-- Aperçu du logo actuel (si existant) --}}
        @if($company->logo_path)
            <div class="flex flex-col items-center justify-center">
                <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-4">Logo actuel</p>
                <div class="logo-preview p-4 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 shadow-sm">
                    <img src="{{ $company->logo_url }}" 
                        alt="Logo {{ $company->name }}" 
                        class="max-h-32 max-w-full object-contain">
                </div>
                <button type="button" 
                        @click="deleteLogo()"
                        class="mt-4 text-sm text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300 transition-colors flex items-center space-x-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
                    <span>Supprimer le logo</span>
                </button>
            </div>
        @endif
    </div>
</div>

        {{-- Boutons d'action --}}

        <div class="company-container p-8 animate-fade-in" style="animation-delay: 0.5s">
            <div class="flex justify-end space-x-4">
                <a href="{{ route('dashboard') }}" 
                class="px-6 py-3 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Annuler
                </a>
                
                {{-- Bouton avec état de chargement et détection des changements --}}
                <button type="submit" 
                        :disabled="isSubmitting"
                        :class="!isSubmitting ? 
                            'bg-blue-600 hover:bg-blue-700 text-white' : 
                            'bg-gray-300 dark:bg-gray-600 text-gray-500 dark:text-gray-400 cursor-not-allowed'"
                        class="px-8 py-3 rounded-lg transition-colors font-medium flex items-center space-x-2">
                    
                    {{-- Icône de chargement --}}
                    <svg x-show="isSubmitting" 
                        class="w-4 h-4 animate-spin" 
                        fill="none" 
                        viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="m4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    
                    {{-- Icône de sauvegarde normale --}}
                    <svg x-show="!isSubmitting" 
                        class="w-4 h-4" 
                        fill="none" 
                        stroke="currentColor" 
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                    </svg>
                    
                    {{-- Texte du bouton --}}
                    <span x-text="isSubmitting ? 'Enregistrement...' : 'Enregistrer les modifications'"></span>
                </button>
            </div>
            
            {{-- Indicateur de changements --}}
            <div x-show="hasChanges" 
                x-transition
                class="mt-3 flex items-center justify-center text-sm text-amber-600 dark:text-amber-400">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                </svg>
                <span>Vous avez des modifications non sauvegardées</span>
            </div>
        </div>

    </form>
    
</div>

{{-- Script à ajouter à la fin de la vue company-info/edit.blade.php --}}
{{-- Avant la fermeture de @endsection --}}

{{-- Script corrigé à mettre à la fin de company-info/edit.blade.php --}}

{{-- <script>
    
function companyInfoManager() {
    return {
        // État du formulaire
        isSubmitting: false,
        hasChanges: false,
        
        // Données initiales pour détecter les changements
        initialFormData: {},
        
        // Initialisation
        init() {
            console.log('🚀 CompanyInfoManager initialisé');
            
            // Capturer les données initiales du formulaire
            this.captureInitialData();
            
            // Écouter les changements dans le formulaire
            this.setupChangeListeners();
            
            // Gestion de la soumission du formulaire
            this.setupFormSubmission();
        },
        
        // Capturer l'état initial du formulaire
        captureInitialData() {
            const form = this.$el; // Alpine.js donne accès à l'élément
            if (form) {
                const formData = new FormData(form);
                this.initialFormData = Object.fromEntries(formData.entries());
                console.log('📊 Données initiales capturées:', this.initialFormData);
            }
        },
        
        // Configurer les écouteurs de changements
        setupChangeListeners() {
            const form = this.$el;
            if (form) {
                form.addEventListener('input', () => {
                    this.checkForChanges();
                });
                
                form.addEventListener('change', () => {
                    this.checkForChanges();
                });
            }
        },
        
        // Vérifier s'il y a des changements
        checkForChanges() {
            const form = this.$el;
            if (!form) return;
            
            const currentFormData = new FormData(form);
            const currentData = Object.fromEntries(currentFormData.entries());
            
            // Comparer avec les données initiales
            this.hasChanges = JSON.stringify(currentData) !== JSON.stringify(this.initialFormData);
            
            if (this.hasChanges) {
                console.log('✏️ Changements détectés');
            }
        },
        
        // Configuration de la soumission du formulaire
        setupFormSubmission() {
            const form = this.$el;
            if (!form) return;
            
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                console.log('📝 Soumission du formulaire interceptée');
                this.saveCompanyInfo();
            });
        },
        
        // Sauvegarder les informations de l'entreprise
        async saveCompanyInfo() {
            console.log('💾 Début de la sauvegarde...');
            
            // Vérification préalable
            if (!this.validateForm()) {
                showWarningToast(
                    'Formulaire incomplet',
                    'Veuillez remplir tous les champs obligatoires.'
                );
                return;
            }

            // Prévenir les soumissions multiples
            if (this.isSubmitting) {
                showInfoToast('Traitement en cours', 'Veuillez patienter...');
                return;
            }

            this.isSubmitting = true;
            
            // Toast d'information pour indiquer le début du traitement
            const processingToastId = showInfoToast(
                'Mise à jour en cours...',
                'Sauvegarde de vos informations d\'entreprise.',
                { autoClose: false }
            );
            
            try {
                const form = this.$el;
                const formData = new FormData(form);
                
                // Debug: Afficher les données envoyées
                console.log('📤 Données envoyées:');
                for (let [key, value] of formData.entries()) {
                    console.log(`  ${key}: ${value}`);
                }
                
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                // Fermer le toast de traitement
                if (processingToastId && window.toastManager) {
                    window.toastManager.hide(processingToastId);
                }

                console.log('📨 Réponse reçue:', response.status);
                const result = await response.json();
                console.log('📋 Contenu de la réponse:', result);

                // if (response.ok && result.success) {
                //     // 🎉 SUCCÈS
                //     console.log('✅ Informations d\'entreprise mises à jour:', result);
                    
                //     let successMessage = result.message || 'Les informations de l\'entreprise ont été mises à jour avec succès.';
                    
                //     // Ajouter des détails spécifiques si disponibles
                //     if (result.company?.name) {
                //         successMessage = `Les informations de "${result.company.name}" ont été mises à jour.`;
                //     }
                    
                //     if (result.logo_uploaded) {
                //         successMessage += ' Le nouveau logo a été téléchargé.';
                //     }

                //     showSuccessToast(
                //         'Mise à jour réussie ! ✅',
                //         successMessage,
                //         { duration: 4000 }
                //     );
                    
                //     // Mettre à jour les données initiales pour refléter les changements
                //     this.captureInitialData();
                //     this.hasChanges = false;
                    
                //     // Mettre à jour l'indicateur de profil complet si nécessaire
                //     if (result.profile_complete !== undefined) {
                //         this.updateProfileStatus(result.profile_complete);
                //     }
                    
                //     // Si nouveau logo, rafraîchir l'aperçu
                //     if (result.logo_url) {
                //         this.updateLogoPreview(result.logo_url);
                //     }

                // } 
                if (response.ok && result.success) {
    // 🎉 SUCCÈS
    console.log('✅ Informations d\'entreprise mises à jour:', result);
    
    let successMessage = result.message || 'Les informations de l\'entreprise ont été mises à jour avec succès.';
    
    // Ajouter des détails spécifiques si disponibles
    if (result.company?.name) {
        successMessage = `Les informations de "${result.company.name}" ont été mises à jour.`;
    }
    
    if (result.logo_uploaded) {
        successMessage += ' Le nouveau logo a été téléchargé.';
    }

    showSuccessToast(
        'Mise à jour réussie ! ✅',
        successMessage,
        { duration: 4000 }
    );
    
    // Mettre à jour les données initiales pour refléter les changements
    this.captureInitialData();
    this.hasChanges = false;
    
    // Mettre à jour l'indicateur de profil complet si nécessaire
    if (result.profile_complete !== undefined) {
        this.updateProfileStatus(result.profile_complete);
    }
    
    // 🆕 GESTION COMPLETE DU LOGO
    if (result.logo_uploaded && result.logo_url) {
        console.log('🖼️ Nouveau logo uploadé:', result.logo_url);
        
        // 1. Supprimer l'aperçu temporaire
        clearImagePreview();
        
        // 2. Créer ou mettre à jour la section "Logo actuel"
        this.updateCurrentLogoDisplay(result.logo_url, result.company?.name || 'Entreprise');
        
        // 3. Forcer un refresh de l'affichage
        setTimeout(() => {
            this.refreshLogoDisplay(result.logo_url);
        }, 100);
    }

}
                
                else {
                    // ❌ ERREUR - Problème de validation ou autre
                    console.error('❌ Erreur lors de la mise à jour:', result);
                    
                    // Gérer les erreurs de validation
                    if (result.errors) {
                        this.displayValidationErrors(result.errors);
                    } else {
                        const errorMessage = result.message || 'Une erreur est survenue lors de la mise à jour.';
                        showErrorToast('Erreur de mise à jour', errorMessage);
                    }
                }
                
            } catch (error) {
                // 🚨 ERREUR RÉSEAU OU TECHNIQUE
                console.error('🚨 Erreur technique:', error);
                
                // Fermer le toast de traitement si encore ouvert
                if (processingToastId && window.toastManager) {
                    window.toastManager.hide(processingToastId);
                }
                
                // Déterminer le type d'erreur
                let errorTitle = 'Erreur de connexion';
                let errorMessage = 'Impossible de communiquer avec le serveur.';
                
                if (error.name === 'TypeError' && error.message.includes('fetch')) {
                    errorMessage = 'Vérifiez votre connexion internet et réessayez.';
                } else if (error.name === 'SyntaxError') {
                    errorTitle = 'Erreur de format';
                    errorMessage = 'La réponse du serveur est invalide. Contactez le support technique.';
                } else {
                    errorMessage = `Erreur technique : ${error.message}`;
                }
                
                showErrorToast(errorTitle, errorMessage, {
                    duration: 10000
                });
                
            } finally {
                // Réinitialiser l'état de soumission
                this.isSubmitting = false;
            }
        },
        
        // Validation du formulaire
        // Dans le script companyInfoManager, modifier validateForm :
        validateForm() {
            const requiredFields = [
                { name: 'name', label: 'Nom de l\'entreprise' },
                { name: 'email', label: 'Email professionnel' },
                { name: 'phone', label: 'Téléphone principal' },
                { name: 'address', label: 'Adresse' },
                { name: 'city', label: 'Ville' },
                { name: 'country', label: 'Pays' },
                { name: 'laser_cost_per_second', label: 'Coût laser par seconde' }
            ];
            
            for (const field of requiredFields) {
                const input = this.$el.querySelector(`[name="${field.name}"]`);
                if (!input || !input.value.trim()) {
                    console.log(`❌ Champ manquant: ${field.label}`);
                    return false;
                }
            }
            
            // Validation spéciale pour le téléphone
            const phone = this.$el.querySelector('[name="phone"]').value;
            if (!/^[0-9]{10}$/.test(phone)) {
                console.log('❌ Téléphone invalide');
                showErrorToast('Téléphone invalide', 'Le téléphone doit contenir exactement 10 chiffres');
                return false;
            }
            
            console.log('✅ Validation réussie');
            return true;
        },
        
        // Afficher les erreurs de validation
        displayValidationErrors(errors) {
            console.group('🔍 Erreurs de validation');
            
            let errorMessages = [];
            
            Object.keys(errors).forEach(field => {
                const fieldErrors = Array.isArray(errors[field]) ? errors[field] : [errors[field]];
                fieldErrors.forEach(error => {
                    errorMessages.push(`${field}: ${error}`);
                    console.log(`❌ ${field}: ${error}`);
                    
                    // Mettre en surbrillance le champ en erreur
                    const input = this.$el.querySelector(`[name="${field}"]`);
                    if (input) {
                        input.classList.add('border-red-500');
                        input.focus();
                        
                        // Retirer la surbrillance après correction
                        input.addEventListener('input', () => {
                            input.classList.remove('border-red-500');
                        }, { once: true });
                    }
                });
            });
            
            console.groupEnd();
            
            // Afficher un toast avec les erreurs
            const firstError = errorMessages[0] || 'Erreurs de validation détectées.';
            showErrorToast(
                'Erreurs de validation',
                firstError,
                { duration: 8000 }
            );
        },
        
        // Mettre à jour l'indicateur de statut du profil
        updateProfileStatus(isComplete) {
            const statusContainer = document.querySelector('.flex.items-center.space-x-2');
            if (!statusContainer) return;
            
            const statusIcon = statusContainer.querySelector('svg');
            const statusText = statusContainer.querySelector('span');
            
            if (isComplete) {
                // Profil complet
                statusContainer.className = statusContainer.className.replace(/text-yellow-\d+/g, 'text-green-600');
                statusContainer.className = statusContainer.className.replace(/dark:text-yellow-\d+/g, 'dark:text-green-400');
                
                if (statusIcon) {
                    statusIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>';
                }
                
                if (statusText) {
                    statusText.textContent = 'Profil complet';
                }
            } else {
                // Profil incomplet
                statusContainer.className = statusContainer.className.replace(/text-green-\d+/g, 'text-yellow-600');
                statusContainer.className = statusContainer.className.replace(/dark:text-green-\d+/g, 'dark:text-yellow-400');
                
                if (statusIcon) {
                    statusIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>';
                }
                
                if (statusText) {
                    statusText.textContent = 'Profil incomplet';
                }
            }
        },
        
        // Mettre à jour l'aperçu du logo
        updateLogoPreview(logoUrl) {
            const logoImg = document.querySelector('.logo-preview img');
            if (logoImg) {
                logoImg.src = logoUrl;
                
                // Animation de mise à jour
                logoImg.style.opacity = '0.5';
                setTimeout(() => {
                    logoImg.style.opacity = '1';
                }, 200);
            }
        },
        
        // Fonction utilitaire pour supprimer le logo
        async deleteLogo() {
            if (!confirm('Êtes-vous sûr de vouloir supprimer le logo ?')) {
                return;
            }
            
            try {
                const response = await fetch('{{ route("company-info.delete-logo") }}', {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    }
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showSuccessToast(
                        'Logo supprimé',
                        'Le logo a été supprimé avec succès.'
                    );
                    
                    // Supprimer l'aperçu du logo
                    const logoContainer = document.querySelector('.logo-preview').parentElement;
                    if (logoContainer) {
                        logoContainer.remove();
                    }
                } else {
                    showErrorToast('Erreur', 'Impossible de supprimer le logo.');
                }
                
            } catch (error) {
                console.error('Erreur lors de la suppression du logo:', error);
                showErrorToast('Erreur', 'Erreur technique lors de la suppression.');
            }
        }
    }
}

// function previewImage(input) {
//     const defaultContent = document.getElementById('default-content');
//     const previewContent = document.getElementById('preview-content');
//     const previewImg = document.getElementById('preview-img');
//     const uploadZone = document.getElementById('upload-zone');
    
//     if (input.files && input.files[0]) {
//         const file = input.files[0];
        
//         // Vérifier la taille (2MB max)
//         if (file.size > 2 * 1024 * 1024) {
//             alert('Le fichier est trop volumineux. Taille maximale : 2MB');
//             input.value = '';
//             return;
//         }
        
//         const reader = new FileReader();
        
//         reader.onload = function(e) {
//             previewImg.src = e.target.result;
//             defaultContent.classList.add('hidden');
//             previewContent.classList.remove('hidden');
            
//             // Changer la couleur de la bordure pour indiquer qu'une image est sélectionnée
//             uploadZone.classList.remove('border-gray-300');
//             uploadZone.classList.add('border-green-400');
//         }
        
//         reader.readAsDataURL(file);
//     } else {
//         // Remettre l'état par défaut
//         defaultContent.classList.remove('hidden');
//         previewContent.classList.add('hidden');
//         uploadZone.classList.remove('border-green-400');
//         uploadZone.classList.add('border-gray-300');
//     }
// }

function previewImage(input) {
    console.log('🖼️ Preview image déclenchée');
    
    const defaultContent = document.getElementById('default-content');
    const previewContent = document.getElementById('preview-content');
    const previewImg = document.getElementById('preview-img');
    const uploadZone = document.getElementById('upload-zone');
    
    if (input.files && input.files[0]) {
        const file = input.files[0];
        console.log('📁 Fichier sélectionné:', file.name, 'Taille:', file.size);
        
        // Vérifier la taille (2MB max)
        if (file.size > 2 * 1024 * 1024) {
            alert('Le fichier est trop volumineux. Taille maximale : 2MB');
            input.value = '';
            return;
        }
        
        // Vérifier le type de fichier
        const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/svg+xml'];
        if (!allowedTypes.includes(file.type)) {
            alert('Type de fichier non autorisé. Utilisez PNG, JPG ou SVG.');
            input.value = '';
            return;
        }
        
        const reader = new FileReader();
        
        reader.onload = function(e) {
            console.log('✅ Image chargée avec succès');
            
            // Assigner l'image
            previewImg.src = e.target.result;
            previewImg.style.display = 'block';
            
            // Basculer l'affichage
            defaultContent.classList.add('hidden');
            previewContent.classList.remove('hidden');
            
            // Changer le style de la bordure
            uploadZone.classList.remove('border-gray-300', 'dark:border-gray-600');
            uploadZone.classList.add('border-green-400', 'dark:border-green-500', 'bg-green-50', 'dark:bg-green-900/10');
            
            console.log('🎨 Aperçu mis à jour');
        }
        
        reader.onerror = function() {
            console.error('❌ Erreur lors du chargement de l\'image');
            alert('Erreur lors du chargement de l\'image. Veuillez réessayer.');
        }
        
        reader.readAsDataURL(file);
    } else {
        clearImagePreview();
    }
}


// Support du drag & drop
document.addEventListener('DOMContentLoaded', function() {
    const uploadZone = document.getElementById('upload-zone');
    const logoInput = document.getElementById('logo');
    
    if (uploadZone && logoInput) {
        // Empêcher les comportements par défaut
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            uploadZone.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        // Effet visuel pendant le drag
        ['dragenter', 'dragover'].forEach(eventName => {
            uploadZone.addEventListener(eventName, highlight, false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            uploadZone.addEventListener(eventName, unhighlight, false);
        });
        
        function highlight(e) {
            uploadZone.classList.add('border-blue-400', 'bg-blue-50', 'dark:bg-blue-900/20');
        }
        
        function unhighlight(e) {
            uploadZone.classList.remove('border-blue-400', 'bg-blue-50', 'dark:bg-blue-900/20');
        }
        
        // Gérer le drop
        uploadZone.addEventListener('drop', handleDrop, false);
        
        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            
            if (files.length > 0) {
                logoInput.files = files;
                previewImage(logoInput);
            }
        }
    }
});




function clearImagePreview() {
    console.log('🗑️ Suppression de l\'aperçu');
    
    const defaultContent = document.getElementById('default-content');
    const previewContent = document.getElementById('preview-content');
    const previewImg = document.getElementById('preview-img');
    const uploadZone = document.getElementById('upload-zone');
    const logoInput = document.getElementById('logo');
    
    // Réinitialiser l'input
    logoInput.value = '';
    
    // Nettoyer l'image
    previewImg.src = '';
    previewImg.style.display = 'none';
    
    // Basculer l'affichage
    previewContent.classList.add('hidden');
    defaultContent.classList.remove('hidden');
    
    // Remettre le style par défaut
    uploadZone.classList.remove('border-green-400', 'dark:border-green-500', 'bg-green-50', 'dark:bg-green-900/10');
    uploadZone.classList.add('border-gray-300', 'dark:border-gray-600');
    
    console.log('✅ Aperçu supprimé');
}





// Protection contre la perte de données
document.addEventListener('DOMContentLoaded', function() {
    const uploadZone = document.getElementById('upload-zone');
    const logoInput = document.getElementById('logo');
    
    if (uploadZone && logoInput) {
        console.log('🎯 Drag & drop initialisé');
        
        // Empêcher les comportements par défaut
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            uploadZone.addEventListener(eventName, preventDefaults, false);
            document.body.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        // Effet visuel pendant le drag
        ['dragenter', 'dragover'].forEach(eventName => {
            uploadZone.addEventListener(eventName, highlight, false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            uploadZone.addEventListener(eventName, unhighlight, false);
        });
        
        function highlight(e) {
            console.log('🎨 Drag highlight');
            uploadZone.classList.add('border-blue-400', 'bg-blue-50', 'dark:bg-blue-900/20', 'border-solid');
            uploadZone.classList.remove('border-dashed');
        }
        
        function unhighlight(e) {
            console.log('🎨 Drag unhighlight');
            uploadZone.classList.remove('border-blue-400', 'bg-blue-50', 'dark:bg-blue-900/20', 'border-solid');
            uploadZone.classList.add('border-dashed');
        }
        
        // Gérer le drop
        uploadZone.addEventListener('drop', handleDrop, false);
        
        function handleDrop(e) {
            console.log('📥 Fichier déposé');
            const dt = e.dataTransfer;
            const files = dt.files;
            
            if (files.length > 0) {
                logoInput.files = files;
                previewImage(logoInput);
            }
        }
    }
});

console.log('📜 Script CompanyInfoManager chargé');
</script> --}}



















<script>
function companyInfoManager() {
    return {
        // État du formulaire
        isSubmitting: false,
        hasChanges: false,
        
        // Données initiales pour détecter les changements
        initialFormData: {},
        
        // Initialisation
        init() {
            console.log('🚀 CompanyInfoManager initialisé');
            
            // 🆕 Exposer l'instance globalement pour les boutons onclick
            window.companyManagerInstance = this;
            
            // Capturer les données initiales du formulaire
            this.captureInitialData();
            
            // Écouter les changements dans le formulaire
            this.setupChangeListeners();
            
            // Gestion de la soumission du formulaire
            this.setupFormSubmission();
        },
        
        // Capturer l'état initial du formulaire
        captureInitialData() {
            const form = this.$el;
            if (form) {
                const formData = new FormData(form);
                this.initialFormData = Object.fromEntries(formData.entries());
                console.log('📊 Données initiales capturées:', this.initialFormData);
            }
        },
        
        // Configurer les écouteurs de changements
        setupChangeListeners() {
            const form = this.$el;
            if (form) {
                form.addEventListener('input', () => {
                    this.checkForChanges();
                });
                
                form.addEventListener('change', () => {
                    this.checkForChanges();
                });
            }
        },
        
        // Vérifier s'il y a des changements
        checkForChanges() {
            const form = this.$el;
            if (!form) return;
            
            const currentFormData = new FormData(form);
            const currentData = Object.fromEntries(currentFormData.entries());
            
            this.hasChanges = JSON.stringify(currentData) !== JSON.stringify(this.initialFormData);
            
            if (this.hasChanges) {
                console.log('✏️ Changements détectés');
            }
        },
        
        // Configuration de la soumission du formulaire
        setupFormSubmission() {
            const form = this.$el;
            if (!form) return;
            
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                console.log('📝 Soumission du formulaire interceptée');
                this.saveCompanyInfo();
            });
        },
        
        // Sauvegarder les informations de l'entreprise
        async saveCompanyInfo() {
            console.log('💾 Début de la sauvegarde...');
            
            if (!this.validateForm()) {
                showWarningToast(
                    'Formulaire incomplet',
                    'Veuillez remplir tous les champs obligatoires.'
                );
                return;
            }

            if (this.isSubmitting) {
                showInfoToast('Traitement en cours', 'Veuillez patienter...');
                return;
            }

            this.isSubmitting = true;
            
            const processingToastId = showInfoToast(
                'Mise à jour en cours...',
                'Sauvegarde de vos informations d\'entreprise.',
                { autoClose: false }
            );
            
            try {
                const form = this.$el;
                const formData = new FormData(form);
                
                // 🆕 Vérifier s'il y a un nouveau logo
                const logoFile = document.getElementById('logo').files[0];
                const hasNewLogo = !!logoFile;
                
                console.log('📤 Données envoyées, nouveau logo:', hasNewLogo);
                
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                if (processingToastId && window.toastManager) {
                    window.toastManager.hide(processingToastId);
                }

                console.log('📨 Réponse reçue:', response.status);
                const result = await response.json();
                console.log('📋 Contenu de la réponse:', result);

                if (response.ok && result.success) {
                    // 🎉 SUCCÈS
                    console.log('✅ Informations d\'entreprise mises à jour:', result);
                    
                    let successMessage = result.message || 'Les informations de l\'entreprise ont été mises à jour avec succès.';
                    
                    if (result.company?.name) {
                        successMessage = `Les informations de "${result.company.name}" ont été mises à jour.`;
                    }
                    
                    if (result.logo_uploaded) {
                        successMessage += ' Le nouveau logo a été téléchargé.';
                    }

                    showSuccessToast(
                        'Mise à jour réussie ! ✅',
                        successMessage,
                        { duration: 4000 }
                    );
                    
                    this.captureInitialData();
                    this.hasChanges = false;
                    
                    if (result.profile_complete !== undefined) {
                        this.updateProfileStatus(result.profile_complete);
                    }
                    
                    // 🆕 GESTION COMPLETE DU LOGO
                    if (result.logo_uploaded && result.logo_url) {
                        console.log('🖼️ Nouveau logo uploadé:', result.logo_url);
                        
                        // 1. Nettoyer l'aperçu temporaire
                        clearImagePreview();
                        
                        // 2. Attendre un peu pour que le fichier soit bien écrit
                        setTimeout(() => {
                            this.handleLogoUpdate(result.logo_url, result.company?.name || 'Entreprise');
                        }, 500);
                        
                    } else if (hasNewLogo && !result.logo_uploaded) {
                        console.warn('⚠️ Logo sélectionné mais pas uploadé');
                        showWarningToast(
                            'Logo non sauvegardé',
                            'Le logo n\'a pas pu être sauvegardé. Vérifiez la taille et le format.'
                        );
                    }

                } else {
                    // ❌ ERREUR
                    console.error('❌ Erreur lors de la mise à jour:', result);
                    
                    if (result.errors) {
                        this.displayValidationErrors(result.errors);
                    } else {
                        const errorMessage = result.message || 'Une erreur est survenue lors de la mise à jour.';
                        showErrorToast('Erreur de mise à jour', errorMessage);
                    }
                }
                
            } catch (error) {
                // 🚨 ERREUR TECHNIQUE
                console.error('🚨 Erreur technique:', error);
                
                if (processingToastId && window.toastManager) {
                    window.toastManager.hide(processingToastId);
                }
                
                let errorTitle = 'Erreur de connexion';
                let errorMessage = 'Impossible de communiquer avec le serveur.';
                
                if (error.name === 'TypeError' && error.message.includes('fetch')) {
                    errorMessage = 'Vérifiez votre connexion internet et réessayez.';
                } else if (error.name === 'SyntaxError') {
                    errorTitle = 'Erreur de format';
                    errorMessage = 'La réponse du serveur est invalide. Contactez le support technique.';
                } else {
                    errorMessage = `Erreur technique : ${error.message}`;
                }
                
                showErrorToast(errorTitle, errorMessage, {
                    duration: 10000
                });
                
            } finally {
                this.isSubmitting = false;
            }
        },
        
        // 🆕 NOUVELLE FONCTION pour gérer la mise à jour du logo
        handleLogoUpdate(logoUrl, companyName) {
            console.log('🔄 Gestion mise à jour logo:', logoUrl);
            
            // Ajouter un cache buster unique
            const cacheBuster = Date.now();
            const logoUrlWithCache = logoUrl + '?v=' + cacheBuster;
            
            // 1. Chercher ou créer la section logo actuel
            this.createOrUpdateCurrentLogoSection(logoUrlWithCache, companyName);
            
            // 2. Précharger l'image pour s'assurer qu'elle existe
            this.preloadLogoImage(logoUrlWithCache);
        },
        
        // 🆕 Créer ou mettre à jour la section logo actuel
        createOrUpdateCurrentLogoSection(logoUrl, companyName) {
            console.log('🖼️ Création/MAJ section logo actuel');
            
            // Chercher la section existante
            let currentLogoSection = document.querySelector('.current-logo-section');
            
            if (currentLogoSection) {
                // Mettre à jour l'existante
                console.log('♻️ Mise à jour logo existant');
                const logoImg = currentLogoSection.querySelector('img');
                if (logoImg) {
                    logoImg.src = logoUrl;
                    logoImg.alt = `Logo ${companyName}`;
                }
            } else {
                // Créer une nouvelle section
                console.log('🆕 Création nouvelle section logo');
                this.createCurrentLogoSection(logoUrl, companyName);
            }
        },
        
        // 🆕 Créer la section logo actuel (version améliorée)
        createCurrentLogoSection(logoUrl, companyName) {
            // Trouver la grille container
            const logoGrid = document.querySelector('.grid.grid-cols-1.lg\\:grid-cols-2');
            if (!logoGrid) {
                console.error('❌ Container grid non trouvé');
                return;
            }
            
            // HTML pour la section logo actuel
            const currentLogoHTML = `
                <div class="current-logo-section flex flex-col items-center justify-center">
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-4">Logo actuel</p>
                    <div class="logo-preview p-4 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 shadow-sm">
                        <img src="${logoUrl}" 
                            alt="Logo ${companyName}" 
                            class="max-h-32 max-w-full object-contain transition-opacity duration-300"
                            onload="console.log('✅ Logo actuel affiché'); this.style.opacity='1';"
                            onerror="console.error('❌ Erreur chargement logo:', this.src); this.style.opacity='0.5';"
                            style="opacity: 0;">
                    </div>
                    <button type="button" 
                            onclick="window.companyManagerInstance?.deleteLogo()"
                            class="mt-4 text-sm text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300 transition-colors flex items-center space-x-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                        </svg>
                        <span>Supprimer le logo</span>
                    </button>
                </div>
            `;
            
            // Ajouter avec une animation
            logoGrid.insertAdjacentHTML('beforeend', currentLogoHTML);
            
            // Animation d'apparition
            const newSection = logoGrid.querySelector('.current-logo-section:last-child');
            if (newSection) {
                newSection.style.opacity = '0';
                newSection.style.transform = 'translateY(20px)';
                
                requestAnimationFrame(() => {
                    newSection.style.transition = 'all 0.3s ease';
                    newSection.style.opacity = '1';
                    newSection.style.transform = 'translateY(0)';
                });
            }
        },
        
        // 🆕 Précharger l'image pour vérifier qu'elle existe
        preloadLogoImage(logoUrl) {
            console.log('⏳ Préchargement du logo:', logoUrl);
            
            const img = new Image();
            
            img.onload = () => {
                console.log('✅ Logo préchargé avec succès');
                // L'image est prête, forcer un refresh des images existantes
                this.refreshAllLogoImages(logoUrl);
            };
            
            img.onerror = () => {
                console.error('❌ Erreur préchargement logo');
                // Réessayer sans cache buster
                const cleanUrl = logoUrl.split('?')[0];
                setTimeout(() => {
                    this.refreshAllLogoImages(cleanUrl);
                }, 1000);
            };
            
            img.src = logoUrl;
        },
        
        // 🆕 Rafraîchir toutes les images de logo
        refreshAllLogoImages(correctUrl) {
            console.log('🔄 Refresh toutes les images logo');
            
            const logoImages = document.querySelectorAll('img[alt*="Logo"]');
            logoImages.forEach((img, index) => {
                setTimeout(() => {
                    const newUrl = correctUrl + (correctUrl.includes('?') ? '&' : '?') + 'refresh=' + Date.now();
                    console.log(`🖼️ Refresh image ${index + 1}:`, newUrl);
                    img.src = newUrl;
                }, index * 100); // Délai échelonné
            });
        },
        
        // Validation du formulaire
        validateForm() {
            const requiredFields = [
                { name: 'name', label: 'Nom de l\'entreprise' },
                { name: 'email', label: 'Email professionnel' },
                { name: 'phone', label: 'Téléphone principal' },
                { name: 'address', label: 'Adresse' },
                { name: 'city', label: 'Ville' },
                { name: 'country', label: 'Pays' },
                { name: 'laser_cost_per_second', label: 'Coût laser par seconde' }
            ];
            
            for (const field of requiredFields) {
                const input = this.$el.querySelector(`[name="${field.name}"]`);
                if (!input || !input.value.trim()) {
                    console.log(`❌ Champ manquant: ${field.label}`);
                    return false;
                }
            }
            
            // Validation spéciale pour le téléphone
            const phone = this.$el.querySelector('[name="phone"]').value;
            if (!/^[0-9]{10}$/.test(phone)) {
                console.log('❌ Téléphone invalide');
                showErrorToast('Téléphone invalide', 'Le téléphone doit contenir exactement 10 chiffres');
                return false;
            }
            
            console.log('✅ Validation réussie');
            return true;
        },
        
        // Afficher les erreurs de validation
        displayValidationErrors(errors) {
            console.group('🔍 Erreurs de validation');
            
            let errorMessages = [];
            
            Object.keys(errors).forEach(field => {
                const fieldErrors = Array.isArray(errors[field]) ? errors[field] : [errors[field]];
                fieldErrors.forEach(error => {
                    errorMessages.push(`${field}: ${error}`);
                    console.log(`❌ ${field}: ${error}`);
                    
                    const input = this.$el.querySelector(`[name="${field}"]`);
                    if (input) {
                        input.classList.add('border-red-500');
                        input.focus();
                        
                        input.addEventListener('input', () => {
                            input.classList.remove('border-red-500');
                        }, { once: true });
                    }
                });
            });
            
            console.groupEnd();
            
            const firstError = errorMessages[0] || 'Erreurs de validation détectées.';
            showErrorToast(
                'Erreurs de validation',
                firstError,
                { duration: 8000 }
            );
        },
        
        // Mettre à jour l'indicateur de statut du profil
        updateProfileStatus(isComplete) {
            const statusContainer = document.querySelector('.flex.items-center.space-x-2');
            if (!statusContainer) return;
            
            const statusIcon = statusContainer.querySelector('svg');
            const statusText = statusContainer.querySelector('span');
            
            if (isComplete) {
                statusContainer.className = statusContainer.className.replace(/text-yellow-\d+/g, 'text-green-600');
                statusContainer.className = statusContainer.className.replace(/dark:text-yellow-\d+/g, 'dark:text-green-400');
                
                if (statusIcon) {
                    statusIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>';
                }
                
                if (statusText) {
                    statusText.textContent = 'Profil complet';
                }
            } else {
                statusContainer.className = statusContainer.className.replace(/text-green-\d+/g, 'text-yellow-600');
                statusContainer.className = statusContainer.className.replace(/dark:text-green-\d+/g, 'dark:text-yellow-400');
                
                if (statusIcon) {
                    statusIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>';
                }
                
                if (statusText) {
                    statusText.textContent = 'Profil incomplet';
                }
            }
        },
        
        // Fonction utilitaire pour supprimer le logo
        async deleteLogo() {
            if (!confirm('Êtes-vous sûr de vouloir supprimer le logo ?')) {
                return;
            }
            
            try {
                const response = await fetch('{{ route("company-info.delete-logo") }}', {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    }
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showSuccessToast(
                        'Logo supprimé',
                        'Le logo a été supprimé avec succès.'
                    );
                    
                    // 🆕 Supprimer toute la section logo actuel
                    const currentLogoSection = document.querySelector('.current-logo-section');
                    if (currentLogoSection) {
                        currentLogoSection.remove();
                        console.log('🗑️ Section logo actuel supprimée');
                    }
                    
                    // Supprimer aussi l'ancienne section si elle existe
                    const logoContainer = document.querySelector('.logo-preview')?.parentElement;
                    if (logoContainer && !logoContainer.classList.contains('current-logo-section')) {
                        logoContainer.remove();
                    }
                    
                } else {
                    showErrorToast('Erreur', 'Impossible de supprimer le logo.');
                }
                
            } catch (error) {
                console.error('Erreur lors de la suppression du logo:', error);
                showErrorToast('Erreur', 'Erreur technique lors de la suppression.');
            }
        }
    }
}

// 🖼️ FONCTIONS GLOBALES POUR L'APERÇU D'IMAGE

function previewImage(input) {
    console.log('🖼️ Preview image déclenchée');
    
    const defaultContent = document.getElementById('default-content');
    const previewContent = document.getElementById('preview-content');
    const previewImg = document.getElementById('preview-img');
    const uploadZone = document.getElementById('upload-zone');
    
    if (input.files && input.files[0]) {
        const file = input.files[0];
        console.log('📁 Fichier sélectionné:', file.name, 'Taille:', file.size);
        
        // Vérifier la taille (2MB max)
        if (file.size > 2 * 1024 * 1024) {
            alert('Le fichier est trop volumineux. Taille maximale : 2MB');
            input.value = '';
            return;
        }
        
        // Vérifier le type de fichier
        const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/svg+xml'];
        if (!allowedTypes.includes(file.type)) {
            alert('Type de fichier non autorisé. Utilisez PNG, JPG ou SVG.');
            input.value = '';
            return;
        }
        
        const reader = new FileReader();
        
        reader.onload = function(e) {
            console.log('✅ Image chargée avec succès');
            
            // Assigner l'image
            previewImg.src = e.target.result;
            previewImg.style.display = 'block';
            
            // Basculer l'affichage
            defaultContent.classList.add('hidden');
            previewContent.classList.remove('hidden');
            
            // Changer le style de la bordure
            uploadZone.classList.remove('border-gray-300', 'dark:border-gray-600');
            uploadZone.classList.add('border-green-400', 'dark:border-green-500', 'bg-green-50', 'dark:bg-green-900/10');
            
            console.log('🎨 Aperçu mis à jour');
        }
        
        reader.onerror = function() {
            console.error('❌ Erreur lors du chargement de l\'image');
            alert('Erreur lors du chargement de l\'image. Veuillez réessayer.');
        }
        
        reader.readAsDataURL(file);
    } else {
        clearImagePreview();
    }
}

function clearImagePreview() {
    console.log('🗑️ Suppression de l\'aperçu');
    
    const defaultContent = document.getElementById('default-content');
    const previewContent = document.getElementById('preview-content');
    const previewImg = document.getElementById('preview-img');
    const uploadZone = document.getElementById('upload-zone');
    const logoInput = document.getElementById('logo');
    
    // Réinitialiser l'input
    logoInput.value = '';
    
    // Nettoyer l'image
    previewImg.src = '';
    previewImg.style.display = 'none';
    
    // Basculer l'affichage
    previewContent.classList.add('hidden');
    defaultContent.classList.remove('hidden');
    
    // Remettre le style par défaut
    uploadZone.classList.remove('border-green-400', 'dark:border-green-500', 'bg-green-50', 'dark:bg-green-900/10');
    uploadZone.classList.add('border-gray-300', 'dark:border-gray-600');
    
    console.log('✅ Aperçu supprimé');
}

// 🎯 DRAG & DROP AMÉLIORE
document.addEventListener('DOMContentLoaded', function() {
    const uploadZone = document.getElementById('upload-zone');
    const logoInput = document.getElementById('logo');
    
    if (uploadZone && logoInput) {
        console.log('🎯 Drag & drop initialisé');
        
        // Empêcher les comportements par défaut
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            uploadZone.addEventListener(eventName, preventDefaults, false);
            document.body.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        // Effet visuel pendant le drag
        ['dragenter', 'dragover'].forEach(eventName => {
            uploadZone.addEventListener(eventName, highlight, false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            uploadZone.addEventListener(eventName, unhighlight, false);
        });
        
        function highlight(e) {
            console.log('🎨 Drag highlight');
            uploadZone.classList.add('border-blue-400', 'bg-blue-50', 'dark:bg-blue-900/20', 'border-solid');
            uploadZone.classList.remove('border-dashed');
        }
        
        function unhighlight(e) {
            console.log('🎨 Drag unhighlight');
            uploadZone.classList.remove('border-blue-400', 'bg-blue-50', 'dark:bg-blue-900/20', 'border-solid');
            uploadZone.classList.add('border-dashed');
        }
        
        // Gérer le drop
        uploadZone.addEventListener('drop', handleDrop, false);
        
        function handleDrop(e) {
            console.log('📥 Fichier déposé');
            const dt = e.dataTransfer;
            const files = dt.files;
            
            if (files.length > 0) {
                logoInput.files = files;
                previewImage(logoInput);
            }
        }
    }
});

console.log('📜 Script CompanyInfoManager chargé');
</script>
@endsection