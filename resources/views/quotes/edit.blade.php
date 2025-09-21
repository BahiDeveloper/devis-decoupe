{{-- 
    Vue: Modification de Devis avec Client Inline
    Fichier: resources/views/quotes/edit.blade.php
    
    Fonctionnalités:
    - Mode feuilles adaptatif (Client/DYM)
    - Formulaire client inline intégré
    - Calculs automatiques temps réel
    - Validation complète
    - Transaction atomique
    - Pré-remplissage des données existantes
--}}

@extends('layouts.app')

@section('title', 'Modification de Devis')
@section('meta_description', 'Modifier le devis de découpe laser avec gestion client intégrée')

@push('head-scripts')
<style>
    .glass-morphism {
        backdrop-filter: blur(16px) saturate(180%);
        background-color: rgba(255, 255, 255, 0.75);
        border: 1px solid rgba(209, 213, 219, 0.3);
    }
    
    .dark .glass-morphism {
        background-color: rgba(17, 24, 39, 0.75);
        border: 1px solid rgba(75, 85, 99, 0.3);
    }
    
    .gradient-bg {
        background: linear-gradient(135deg, rgb(59, 130, 246) 0%, rgb(139, 92, 246) 100%);
    }
    
    .material-card {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        transform: translateY(0);
    }
    
    .material-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    }
    
    .calculator-display {
        background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
        color: #00ff88;
        font-family: 'Monaco', 'Menlo', monospace;
    }

    .slide-down-enter {
        opacity: 0;
        transform: translateY(-10px);
    }
    
    .slide-down-enter-active {
        opacity: 1;
        transform: translateY(0);
        transition: all 0.3s ease-out;
    }

    .edit-badge {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    }
</style>
@endpush

@section('content')
<div class="max-w-7xl mx-auto" x-data="quoteEditor()" x-init="init()">
    
    {{-- Header avec info devis existant --}}
    <div class="glass-morphism rounded-xl mb-6 overflow-hidden">
        <div class="gradient-bg p-6">
            <div class="flex items-center justify-between text-white">
                <div>
                    <h1 class="text-3xl font-bold flex items-center gap-3">
                        <div class="p-2 bg-white/20 rounded-lg">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                            </svg>
                        </div>
                        Modification du Devis
                        <span class="edit-badge px-3 py-1 rounded-full text-sm font-medium">
                            Mode Édition
                        </span>
                    </h1>
                    <p class="text-blue-100 mt-2">Modification avec mode feuilles adaptatif</p>
                </div>
                <div class="text-right">
                    <div class="text-sm text-blue-200">N° Devis</div>
                    <div class="text-xl font-mono font-bold">{{ $quote->quote_number }}</div>
                    <div class="text-sm text-blue-100 mt-1">
                        Créé le {{ $quote->created_at->format('d/m/Y à H:i') }}
                    </div>
                </div>
            </div>
        </div>
        
        {{-- Barre de progression --}}
        <div class="bg-white dark:bg-gray-800 px-6 py-4">
            <div class="flex items-center justify-between mb-2">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Progression</span>
                <span class="text-sm text-gray-500 dark:text-gray-400" x-text="Math.round(progress) + '%'"></span>
            </div>
            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                <div class="bg-gradient-to-r from-blue-500 to-purple-600 h-2 rounded-full transition-all duration-500 ease-out"
                     :style="'width: ' + progress + '%'"></div>
            </div>
        </div>
    </div>

    <form @submit.prevent="updateQuote()" class="space-y-6">
        @csrf
        @method('PUT')
        
        {{-- Étape 1: Mode Fourniture Feuilles --}}
        <div class="glass-morphism rounded-xl p-6 border-l-4 border-purple-500" 
             x-show="currentStep >= 1" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 transform translate-y-4"
             x-transition:enter-end="opacity-100 transform translate-y-0">
            
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-gray-800 dark:text-white flex items-center gap-3">
                    <div class="w-8 h-8 bg-purple-100 dark:bg-purple-900/30 rounded-full flex items-center justify-center">
                        <span class="text-purple-600 dark:text-purple-400 font-bold">1</span>
                    </div>
                    Mode de Fourniture des Feuilles
                </h2>
                <div class="text-sm text-gray-500 dark:text-gray-400">
                    Étape critique pour la tarification
                </div>
            </div>
            
            <div class="grid md:grid-cols-2 gap-6">
                {{-- Mode DYM Fournit --}}
                <div class="relative">
                    <input type="radio" id="mode-dym" name="client_provides_sheets" value="0" 
                           x-model="formData.client_provides_sheets" class="sr-only">
                    <label for="mode-dym" 
                           :class="formData.client_provides_sheets === '0' ? 
                                   'ring-2 ring-blue-500 bg-blue-50 dark:bg-blue-900/20 border-blue-200 dark:border-blue-700' : 
                                   'border-gray-200 dark:border-gray-700 hover:border-blue-300 dark:hover:border-blue-600'"
                           class="material-card cursor-pointer block p-6 bg-white dark:bg-gray-800 rounded-xl border-2 transition-all duration-300">
                        
                        <div class="flex items-start space-x-4">
                            <div class="flex-shrink-0">
                                <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl flex items-center justify-center">
                                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-4m-5 0H3m2 0h3M9 7h6m-6 4h6m-2 4h2m-6 0h2"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="flex-1">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">
                                    DYM fournit les feuilles
                                </h3>
                                <p class="text-gray-600 dark:text-gray-400 text-sm mb-3">
                                    Tarification complète incluant le coût des matériaux première
                                </p>
                                <div class="space-y-2">
                                    <div class="flex items-center text-sm text-green-600 dark:text-green-400">
                                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                        </svg>
                                        Prix feuille + Découpe + Laser
                                    </div>
                                    <div class="flex items-center text-sm text-green-600 dark:text-green-400">
                                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                        </svg>
                                        Service complet clé en main
                                    </div>
                                </div>
                            </div>
                        </div>
                    </label>
                </div>

                {{-- Mode Client Fournit --}}
                <div class="relative">
                    <input type="radio" id="mode-client" name="client_provides_sheets" value="1" 
                           x-model="formData.client_provides_sheets" class="sr-only">
                    <label for="mode-client" 
                           :class="formData.client_provides_sheets === '1' ? 
                                   'ring-2 ring-orange-500 bg-orange-50 dark:bg-orange-900/20 border-orange-200 dark:border-orange-700' : 
                                   'border-gray-200 dark:border-gray-700 hover:border-orange-300 dark:hover:border-orange-600'"
                           class="material-card cursor-pointer block p-6 bg-white dark:bg-gray-800 rounded-xl border-2 transition-all duration-300">
                        
                        <div class="flex items-start space-x-4">
                            <div class="flex-shrink-0">
                                <div class="w-12 h-12 bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl flex items-center justify-center">
                                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="flex-1">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">
                                    Client fournit les feuilles
                                </h3>
                                <p class="text-gray-600 dark:text-gray-400 text-sm mb-3">
                                    Prestation de découpe uniquement, matière fournie par le client
                                </p>
                                <div class="space-y-2">
                                    <div class="flex items-center text-sm text-orange-600 dark:text-orange-400">
                                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                        </svg>
                                        Découpe + Laser uniquement
                                    </div>
                                    <div class="flex items-center text-sm text-orange-600 dark:text-orange-400">
                                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                        </svg>
                                        Tarification réduite
                                    </div>
                                </div>
                            </div>
                        </div>
                    </label>
                </div>
            </div>
        </div>

        {{-- Étape 2: Information Client (lecture seule en mode édition) --}}
        <div class="glass-morphism rounded-xl p-6 border-l-4 border-green-500" 
             x-show="currentStep >= 2" 
             x-transition:enter="transition ease-out duration-300 delay-150"
             x-transition:enter-start="opacity-0 transform translate-y-4"
             x-transition:enter-end="opacity-100 transform translate-y-0">
            
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-gray-800 dark:text-white flex items-center gap-3">
                    <div class="w-8 h-8 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center">
                        <span class="text-green-600 dark:text-green-400 font-bold">2</span>
                    </div>
                    Information Client
                </h2>
                <span class="text-sm text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/20 px-3 py-1 rounded-full">
                    Non modifiable
                </span>
            </div>

            {{-- Affichage client en lecture seule --}}
            <div class="p-4 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-800">
                <div class="flex items-center space-x-4">
                    <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center">
                        <span class="text-green-600 dark:text-green-400 font-medium text-lg">
                            {{ substr($quote->client->company_name, 0, 1) }}
                        </span>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-medium text-green-800 dark:text-green-300">
                            {{ $quote->client->company_name }}
                        </h3>
                        <div class="text-sm text-green-600 dark:text-green-400 space-y-1">
                            @if($quote->client->contact_name)
                                <p><span class="font-medium">Contact:</span> {{ $quote->client->contact_name }}</p>
                            @endif
                            @if($quote->client->email)
                                <p><span class="font-medium">Email:</span> {{ $quote->client->email }}</p>
                            @endif
                            @if($quote->client->phone)
                                <p><span class="font-medium">Téléphone:</span> {{ $quote->client->phone }}</p>
                            @endif
                            <p><span class="font-medium">Type:</span> 
                                <span class="capitalize">{{ $quote->client->client_type }}</span>
                            </p>
                        </div>
                    </div>
                    <div class="text-right">
                        <a href="{{ route('clients.show', $quote->client) }}" 
                           class="text-green-600 hover:text-green-800 dark:text-green-400 dark:hover:text-green-200 text-sm font-medium">
                            Voir le profil →
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Étape 3: Lignes de Devis --}}
        {{-- Lignes de Devis avec support DXF --}}
        <div class="glass-morphism rounded-xl p-6 border-l-4 border-yellow-500" 
            x-show="currentStep >= 3" 
            x-transition:enter="transition ease-out duration-300 delay-300"
            x-transition:enter-start="opacity-0 transform translate-y-4"
            x-transition:enter-end="opacity-100 transform translate-y-0">
            
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-gray-800 dark:text-white flex items-center gap-3">
                    <div class="w-8 h-8 bg-yellow-100 dark:bg-yellow-900/30 rounded-full flex items-center justify-center">
                        <span class="text-yellow-600 dark:text-yellow-400 font-bold">3</span>
                    </div>
                    Configuration des Lignes
                </h2>
                <button type="button" 
                        @click="addQuoteLine()"
                        class="flex items-center space-x-2 px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-white rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    <span>Ajouter une ligne</span>
                </button>
            </div>

            {{-- Liste des lignes --}}
            <div class="space-y-4">
                <template x-for="(line, index) in formData.lines" :key="index">
                    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                        
                        {{-- 🆕 GRILLE ADAPTÉE AVEC DXF ET TEMPS LASER --}}
                        <div class="grid grid-cols-12 gap-3 items-end">
                            {{-- Matériau --}}
                            <div class="col-span-2">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                    Matériau<span class="text-red-500">*</span>
                                </label>



                                <select x-model="line.material_id" 
                                    @change="updateLineCalculations(index)"
                                    class="block w-full px-2 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-yellow-500 text-sm">
                                    <option value="">Matériau...</option>
                                    <template x-for="material in materials" :key="material.id">
                                        <option :value="material.id" 
                                                x-text="material.name"
                                                :selected="material.id == line.material_id"></option>
                                    </template>
                                </select>
                            </div>

                            {{-- Épaisseur --}}
                            <div class="col-span-1">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                    Ép (mm)<span class="text-red-500">*</span>
                                </label>
                                <select x-model="line.thickness_mm" 
                                        @change="updateLineCalculations(index)"
                                        :disabled="!line.material_id"
                                        class="block w-full px-1 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-yellow-500 disabled:opacity-50 text-sm">
                                    <option value="">--</option>

                                    <template x-for="thickness in getAvailableThicknesses(line.material_id)" :key="thickness.value || thickness">
                                    <option :value="thickness.value || thickness" 
                                            x-text="thickness.label || thickness"
                                            :selected="(thickness.value || thickness) == line.thickness_mm"></option>
                                </template>
                                </select>
                            </div>

                            {{-- Quantité --}}
                            <div class="col-span-1">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                    Qté<span class="text-red-500">*</span>
                                </label>
                                <input type="number" 
                                    x-model.number="line.quantity" 
                                    @input="updateLineCalculations(index)"
                                    min="1" 
                                    class="block w-full px-1 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-yellow-500 text-sm">
                            </div>

                            {{-- Prix unitaire (conditionnel) --}}
                            <div class="col-span-2" x-show="formData.client_provides_sheets === '0'">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                    PU<span class="text-red-500">*</span>
                                </label>
                                <div class="px-3 py-2 bg-gray-50 dark:bg-gray-600 border border-gray-300 dark:border-gray-600 rounded-md text-sm text-gray-900 dark:text-white font-mono">
                                    <span x-text="formatCurrency(line.sheet_unit_price)"></span>
                                </div>
                            </div>

                            {{-- 🆕 Fichier DXF existant ou nouveau --}}
                            <div :class="formData.client_provides_sheets === '0' ? 'col-span-2' : 'col-span-3'">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                    F.DXF
                                </label>
                                <div class="relative">
                                    {{-- Affichage fichier existant --}}
                                    <template x-if="line.existing_dxf_file">
                                        <div class="flex items-center space-x-2">
                                            <div class="flex-1 px-2 py-2 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-700 rounded-md text-xs">
                                                <div class="flex items-center justify-between">
                                                    <span class="text-green-700 dark:text-green-300 truncate" x-text="line.existing_dxf_file.original_name"></span>
                                                    <button type="button" 
                                                            @click="removeExistingDxf(index)"
                                                            class="text-red-500 hover:text-red-700 ml-1">
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                                        </svg>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                    
                                    {{-- Upload nouveau fichier --}}
                                    <template x-if="!line.existing_dxf_file">
                                        <div>
                                            <input type="file" 
                                                :id="'dxf_file_' + index"
                                                accept=".dxf"
                                                @change="handleDxfFileUpload($event, index)"
                                                class="hidden">
                                            <button type="button" 
                                                    @click="$el.previousElementSibling.click()"
                                                    :class="line.dxf_filename ? 'border-green-500 bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-300' : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-500 dark:text-gray-400'"
                                                    class="w-full px-2 py-2 border rounded-md hover:bg-gray-50 dark:hover:bg-gray-600 transition-colors flex items-center justify-center space-x-1 text-xs">
                                                <svg class="w-3 h-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                                                </svg>
                                                <span x-text="line.dxf_filename ? '✓ DXF' : 'DXF'" class="truncate"></span>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            {{-- 🆕 Temps laser --}}
                            <div :class="formData.client_provides_sheets === '0' ? 'col-span-1' : 'col-span-1'">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                    T.laser (s)
                                </label>
                                <div class="relative">
                                    <input type="number" 
                                        x-model.number="line.laser_time_per_sheet" 
                                        @input="updateLineCalculations(index)"
                                        min="0" 
                                        step="1"
                                        placeholder="0"
                                        class="block w-full pl-2 pr-6 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-yellow-500 text-sm">
                                    <div class="absolute inset-y-0 right-0 pr-1 flex items-center pointer-events-none">
                                        <span class="text-gray-400 text-xs">s</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Total ligne --}}
                            <div :class="formData.client_provides_sheets === '0' ? 'col-span-2' : 'col-span-4'">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                    Total ligne<span class="text-red-500">*</span>
                                </label>
                                <div class="px-3 py-2 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-md text-sm font-medium text-green-800 dark:text-green-300 font-mono">
                                    <span x-text="formatCurrency(line.line_total)"></span>
                                </div>
                            </div>

                            {{-- Actions --}}
                            <div class="col-span-1">
                                <label class="block text-sm font-medium text-transparent mb-1">
                                    &nbsp;
                                </label>
                                <button type="button" 
                                        @click="removeQuoteLine(index)"
                                        class="w-full p-2 text-red-600 hover:text-red-800 hover:bg-red-50 dark:hover:bg-red-900/20 rounded transition-colors">
                                    <svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        {{-- Détail des coûts pour cette ligne --}}
                        <div x-show="line.material_id && line.thickness_mm" 
                            x-transition
                            class="mt-4 p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                            <div class="grid grid-cols-4 gap-4 text-sm">
                                <div x-show="formData.client_provides_sheets === '0'">
                                    <span class="text-gray-500 dark:text-gray-400">Feuilles:</span>
                                    <span class="font-medium text-gray-900 dark:text-white font-mono" x-text="formatCurrency(line.sheet_subtotal)"></span>
                                </div>
                                <div>
                                    <span class="text-gray-500 dark:text-gray-400">Découpe:</span>
                                    <span class="font-medium text-gray-900 dark:text-white font-mono" x-text="formatCurrency(line.cutting_subtotal)"></span>
                                </div>
                                <div>
                                    <span class="text-gray-500 dark:text-gray-400">Laser:</span>
                                    <span class="font-medium text-gray-900 dark:text-white font-mono">
                                        <span x-show="line.laser_subtotal > 0" x-text="formatCurrency(line.laser_subtotal)"></span>
                                        <span x-show="line.laser_subtotal === 0" class="text-orange-500">En attente DXF</span>
                                    </span>
                                </div>
                                <div>
                                    <span class="text-gray-500 dark:text-gray-400">Total:</span>
                                    <span class="font-bold text-green-600 dark:text-green-400 font-mono" x-text="formatCurrency(line.line_total)"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- Message si aucune ligne --}}
                <div x-show="formData.lines.length === 0" 
                    class="text-center py-12 text-gray-500 dark:text-gray-400">
                    <svg class="mx-auto h-12 w-12 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    <p>Aucune ligne ajoutée. Cliquez sur "Ajouter une ligne" pour commencer.</p>
                </div>
            </div>
        </div>

        {{-- Étape 4: Résumé et Totaux --}}
        <div class="glass-morphism rounded-xl p-6 border-l-4 border-indigo-500" 
             x-show="currentStep >= 4" 
             x-transition:enter="transition ease-out duration-300 delay-450"
             x-transition:enter-start="opacity-0 transform translate-y-4"
             x-transition:enter-end="opacity-100 transform translate-y-0">
            
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-gray-800 dark:text-white flex items-center gap-3">
                    <div class="w-8 h-8 bg-indigo-100 dark:bg-indigo-900/30 rounded-full flex items-center justify-center">
                        <span class="text-indigo-600 dark:text-indigo-400 font-bold">4</span>
                    </div>
                    Résumé et Totaux
                </h2>
            </div>

            <div class="grid lg:grid-cols-2 gap-6">
                {{-- Calculatrice des totaux --}}
                <div class="calculator-display rounded-xl p-6">
                    <h3 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 0v5h5a2 2 0 012 2v2a2 2 0 01-2 2H9a2 2 0 01-2-2v-2a2 2 0 012-2h6V7z"></path>
                        </svg>
                        Calcul Automatique
                    </h3>
                    
                    <div class="space-y-3">
                        <div class="flex justify-between items-center py-2 border-b border-gray-600" x-show="formData.client_provides_sheets === '0'">
                            <span class="text-gray-300">Coût Feuilles:</span>
                            <span class="font-mono text-lg" x-text="formatCurrency(totals.subtotal_sheets)"></span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-600">
                            <span class="text-gray-300">Forfait Découpe:</span>
                            <span class="font-mono text-lg" x-text="formatCurrency(totals.subtotal_cutting)"></span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-600">
                            <span class="text-gray-300">Temps Laser:</span>
                            <span class="font-mono text-lg">
                                <span x-show="totals.subtotal_laser > 0" x-text="formatCurrency(totals.subtotal_laser)"></span>
                                <span x-show="totals.subtotal_laser === 0" class="text-orange-400">En attente DXF</span>
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-600">
                            <span class="text-gray-300">Préparation:</span>
                            <span class="font-mono text-lg" x-text="formatCurrency(totals.preparation_fee_amount)"></span>
                        </div>
                        <div class="flex justify-between items-center py-3 border-t-2 border-white/20">
                            <span class="text-white font-bold text-lg">Total HT:</span>
                            <span class="font-mono text-xl font-bold" x-text="formatCurrency(totals.total_ht)"></span>
                        </div>
                        {{-- <div class="flex justify-between items-center py-2">
                            <span class="text-gray-300">TVA (18%):</span>
                            <span class="font-mono text-lg" x-text="formatCurrency(totals.tva_amount)"></span>
                        </div> --}}

                        <div class="flex justify-between items-center py-2">
                            <span class="text-gray-300">TVA (<span x-text="defaults?.tva_rate || 18"></span>%):</span>
                            <span class="font-mono text-lg" x-text="formatCurrency(totals.tva_amount)"></span>
                        </div>

                        <div class="flex justify-between items-center py-3 border-t-2 border-green-400">
                            <span class="text-green-400 font-bold text-xl">Total TTC:</span>
                            <span class="font-mono text-2xl font-bold text-green-400" x-text="formatCurrency(totals.total_ttc)"></span>
                        </div>
                    </div>
                </div>

                {{-- Frais de préparation et notes --}}
                <div class="space-y-6">
                    <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                        <h4 class="font-medium text-gray-900 dark:text-white mb-3">Frais de Préparation DXF</h4>
                        <div class="space-y-2">
                            <template x-for="prep in preparationFees" :key="prep.id">
                                <label class="flex items-center space-x-3">
                                    <input type="radio" 
                                           name="preparation_fee_id" 
                                           :value="prep.id" 
                                           x-model="formData.preparation_fee_id"
                                           @change="calculateTotals()"
                                           class="text-indigo-600 focus:ring-indigo-500">
                                    <div class="flex-1 flex justify-between">
                                        <span class="text-sm text-gray-700 dark:text-gray-300" x-text="prep.display_name"></span>
                                        <span class="text-sm font-medium text-gray-900 dark:text-white font-mono" x-text="formatCurrency(prep.fee_amount)"></span>
                                    </div>
                                </label>
                            </template>
                        </div>
                    </div>

                    {{-- Notes --}}
                    <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Notes internes
                        </label>
                        <textarea x-model="formData.notes"
                                  name="notes"
                                  rows="4"
                                  placeholder="Notes ou commentaires sur ce devis..."
                                  class="block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-none"></textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- Actions finales --}}
        <div class="flex items-center justify-between pt-6 border-t border-gray-200 dark:border-gray-700">
            <div class="flex space-x-3">
                <a href="{{ route('quotes.show', $quote) }}" 
                   class="flex items-center space-x-2 px-6 py-3 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    <span>Retour</span>
                </a>

                <button type="button" 
                        @click="saveDraft()"
                        class="flex items-center space-x-2 px-6 py-3 border border-amber-300 dark:border-amber-600 text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-900/20 rounded-lg hover:bg-amber-100 dark:hover:bg-amber-900/40 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                    </svg>
                    <span>Sauver Brouillon</span>
                </button>
            </div>

            <div class="flex space-x-3">
                {{-- <button type="button" 
                        @click="previewQuote()"
                        :disabled="!canUpdateQuote()"
                        class="flex items-center space-x-2 px-6 py-3 border border-blue-500 text-blue-600 bg-blue-50 dark:bg-blue-900/20 rounded-lg hover:bg-blue-100 dark:hover:bg-blue-900/40 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                    </svg>
                    <span>Prévisualiser</span>
                </button> --}}

                <button type="submit" 
                        :disabled="!canUpdateQuote() || isSubmitting"
                        :class="canUpdateQuote() && !isSubmitting ? 
                               'bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white' : 
                               'bg-gray-300 dark:bg-gray-600 text-gray-500 dark:text-gray-400 cursor-not-allowed'"
                        class="flex items-center space-x-2 px-8 py-3 rounded-lg font-medium transition-all duration-200 shadow-lg">
                    <svg x-show="!isSubmitting" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    <svg x-show="isSubmitting" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="m4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span x-text="isSubmitting ? 'Mise à jour...' : 'Mettre à jour le Devis'"></span>
                </button>
            </div>
        </div>
    </form>
</div>

{{-- Script Alpine.js adapté pour l'édition --}}
{{-- <script>
function quoteEditor() {
    return {
        // ========== ÉTAT DU FORMULAIRE ==========
        currentStep: 4, // Toutes les étapes visibles en mode édition
        progress: 100, // 100% car toutes les données sont présentes
        isSubmitting: false,
        
        // ========== DONNÉES DU DEVIS EXISTANT ==========
        originalQuote: @json($quote),
        
        formData: {
            client_provides_sheets: '{{ $quote->client_provides_sheets ? "1" : "0" }}',
            selectedClient: @json($quote->client), // Client non modifiable
            lines: [],
            preparation_fee_id: '{{ $quote->preparation_fee_id }}',
            notes: `{{ addslashes($quote->notes ?? "") }}`
        },
        
        // ========== TOTAUX ==========
        totals: {
            subtotal_sheets: 0,
            subtotal_cutting: 0,
            subtotal_laser: 0,
            preparation_fee_amount: 0,
            total_ht: 0,
            tva_amount: 0,
            total_ttc: 0
        },

        // ========== DONNÉES DE RÉFÉRENCE ==========
        materials: [],
        preparationFees: [],

        // ========== PRIX ET FORFAITS ==========
        sheetPrices: {},
        cuttingFees: {},
        availableThicknesses: {},

        // ========== INITIALISATION ==========
        async init() {
            console.log('🚀 Début initialisation édition devis...');
            
            // 1. D'ABORD injecter les données BD
            this.injectBackendData();
            
            // 2. Logs détaillés pour vérifier les données chargées
            console.log('📊 Données chargées pour édition:');
            console.log('- Matériaux:', this.materials.length, this.materials);
            console.log('- Frais préparation:', this.preparationFees.length, this.preparationFees);
            console.log('- Prix feuilles:', Object.keys(this.sheetPrices).length, 'matériaux');
            console.log('- Forfaits découpe:', Object.keys(this.cuttingFees).length, 'matériaux');
            console.log('- Épaisseurs disponibles:', Object.keys(this.availableThicknesses).length, 'matériaux');
            console.log('- Détail épaisseurs:', this.availableThicknesses);
            
            // 3. Vérification et correction des données d'épaisseur
            this.normalizeThicknessData();
            
            // 4. SEULEMENT si les données BD sont vides, utiliser les fallbacks
            this.initializeDefaultDataIfNeeded();
            
            // 5. API en dernier recours seulement
            if (Object.keys(this.sheetPrices).length === 0) {
                console.log('🔄 Chargement des données de tarification depuis l\'API...');
                await this.loadPricingData();
            }
            
            // 6. ATTENDRE que tout soit chargé avant les lignes
            await this.$nextTick();
            
            // 7. Charger les lignes existantes du devis
            this.loadExistingQuoteLines();
            
            // 8. FORCER un recalcul après chargement complet
            await this.$nextTick();
            this.recalculateAllLines();
            
            // 9. Calculer les totaux
            this.calculateTotals();
            
            console.log('✅ Initialisation édition terminée');
        },

        // ========== INJECTION DES DONNÉES BACKEND (ajout de la méthode manquante) ==========
        injectBackendData() {
            // Ces variables globales seront définies dans le HTML
            if (typeof window.backendData !== 'undefined') {
                this.materials = window.backendData.materials || [];
                this.preparationFees = window.backendData.preparationFees || [];
                this.sheetPrices = window.backendData.sheetPrices || {};
                this.cuttingFees = window.backendData.cuttingFees || {};
                this.availableThicknesses = window.backendData.availableThicknesses || {};
            }
        },

        // ========== CHARGER LES LIGNES EXISTANTES ==========
        loadExistingQuoteLines() {
            // Utiliser les données avec DXF préparées par le contrôleur
            const existingLines = @json($quoteLinesWithDxf ?? []);
            
            console.log('🔄 Chargement des lignes existantes:', existingLines);
            console.log('🔍 Épaisseurs disponibles globalement:', this.availableThicknesses);
            
            this.formData.lines = existingLines.map((line, index) => {
                console.log(`📝 Ligne ${index}: matériau ${line.material_id}, épaisseur ${line.thickness_mm}`);
                
                // 🆕 Vérifier que l'épaisseur existe pour ce matériau
                const availableThicknesses = this.getAvailableThicknesses(String(line.material_id));
                if (!availableThicknesses.includes(String(line.thickness_mm))) {
                    console.warn(`⚠️ Épaisseur ${line.thickness_mm} non trouvée pour matériau ${line.material_id}`);
                    console.log('Available:', availableThicknesses);
                }
                
                return {
                    id: line.id,
                    material_id: String(line.material_id), // 🆕 Conversion en string pour les <select>
                    thickness_mm: String(line.thickness_mm), // 🆕 Conversion en string pour les <select>
                    quantity: Number(line.quantity), // Garder en number pour les calculs
                    line_type: line.line_type,
                    sheet_unit_price: Number(line.sheet_unit_price),
                    cutting_fee: Number(line.cutting_fee),
                    laser_time_per_sheet: Number(line.laser_time_per_sheet),
                    laser_cost_per_second: Number(line.laser_cost_per_second || 10),
                    sheet_subtotal: Number(line.sheet_subtotal),
                    cutting_subtotal: Number(line.cutting_subtotal),
                    laser_subtotal: Number(line.laser_subtotal),
                    line_total: Number(line.line_total),
                    include_sheet_price: Boolean(line.include_sheet_price),
                    
                    // Données DXF
                    existing_dxf_file: line.existing_dxf_file,
                    has_dxf_file: Boolean(line.has_dxf_file),
                    dxf_file: null, // Pour nouveaux uploads
                    dxf_filename: line.dxf_filename || '',
                    laser_time_confirmed: Boolean(line.laser_time_confirmed),
                    
                    // Flags pour suppression/remplacement
                    delete_existing_dxf: false,
                    replace_existing_dxf: false
                };
            });

            console.log('✅ Lignes chargées et formatées:', this.formData.lines);

            // Recalculer tous les totaux de lignes pour s'assurer de la cohérence
            this.formData.lines.forEach((line, index) => {
                this.updateLineCalculations(index);
            });
        },

        // Normalise les données d'épaisseur
        normalizeThicknessData() {
            console.log('🔧 Normalisation des données d\'épaisseur...');
            
            // Convertir toutes les épaisseurs disponibles en strings pour cohérence
            Object.keys(this.availableThicknesses).forEach(materialId => {
                if (Array.isArray(this.availableThicknesses[materialId])) {
                    this.availableThicknesses[materialId] = this.availableThicknesses[materialId].map(thickness => String(thickness));
                }
            });
            
            // Normaliser les prix de feuilles (clés en string)
            const normalizedSheetPrices = {};
            Object.keys(this.sheetPrices).forEach(materialId => {
                normalizedSheetPrices[materialId] = {};
                Object.keys(this.sheetPrices[materialId] || {}).forEach(thickness => {
                    normalizedSheetPrices[materialId][String(thickness)] = this.sheetPrices[materialId][thickness];
                });
            });
            this.sheetPrices = normalizedSheetPrices;
            
            // Normaliser les forfaits de découpe (clés en string)
            const normalizedCuttingFees = {};
            Object.keys(this.cuttingFees).forEach(materialId => {
                normalizedCuttingFees[materialId] = {};
                Object.keys(this.cuttingFees[materialId] || {}).forEach(thickness => {
                    normalizedCuttingFees[materialId][String(thickness)] = this.cuttingFees[materialId][thickness];
                });
            });
            this.cuttingFees = normalizedCuttingFees;
            
            console.log('✅ Normalisation terminée');
            console.log('📋 Épaisseurs normalisées:', this.availableThicknesses);
        },

        // Recalcule toutes les lignes
        recalculateAllLines() {
            console.log('🔄 Recalcul de toutes les lignes...');
            
            this.formData.lines.forEach((line, index) => {
                if (line.material_id && line.thickness_mm) {
                    console.log(`🔢 Recalcul ligne ${index}: matériau ${line.material_id}, épaisseur ${line.thickness_mm}`);
                    this.updateLineCalculations(index);
                }
            });
            
            console.log('✅ Recalcul terminé');
        },

        // ========== 🆕 DIAGNOSTIC SEULEMENT - PAS DE DONNÉES PAR DÉFAUT ==========
        initializeDefaultDataIfNeeded() {
            // 🆕 DIAGNOSTIC SEULEMENT - pas de fallback pour débugger facilement
            if (!this.materials || this.materials.length === 0) {
                console.error('❌ PROBLÈME : Aucun matériau chargé depuis la BD !');
                console.log('🔍 window.backendData:', window.backendData);
            } else {
                console.log('✅ Matériaux chargés depuis la BD:', this.materials.length);
            }
            
            if (!this.preparationFees || this.preparationFees.length === 0) {
                console.error('❌ PROBLÈME : Aucun frais de préparation chargé depuis la BD !');
            } else {
                console.log('✅ Frais de préparation chargés depuis la BD:', this.preparationFees.length);
            }
            
            if (!this.sheetPrices || Object.keys(this.sheetPrices).length === 0) {
                console.error('❌ PROBLÈME : Aucun prix de feuille chargé depuis la BD !');
            } else {
                console.log('✅ Prix feuilles chargés depuis la BD:', Object.keys(this.sheetPrices).length, 'matériaux');
            }
            
            if (!this.availableThicknesses || Object.keys(this.availableThicknesses).length === 0) {
                console.error('❌ PROBLÈME : Aucune épaisseur chargée depuis la BD !');
            } else {
                console.log('✅ Épaisseurs chargées depuis la BD:', Object.keys(this.availableThicknesses).length, 'matériaux');
                console.log('📋 Détail épaisseurs:', this.availableThicknesses);
            }
        },

        // ========== CHARGEMENT TARIFICATION ==========

        async loadPricingData() {
            try {
                const response = await fetch('/api/pricing-data');
                const data = await response.json();
                this.sheetPrices = data.sheet_prices || {};
                this.cuttingFees = data.cutting_fees || {};
                console.log('✅ Données chargées depuis API:', data);
            } catch (error) {
                console.error('❌ ERREUR chargement tarifs depuis API:', error);
                // 🆕 PAS DE FALLBACK - on veut voir le problème !
            }
        },

       getAvailableThicknesses(materialId) {
            if (!materialId) return [];
            
            // 🆕 UNIQUEMENT les données BD, pas de fallback
            if (this.availableThicknesses && this.availableThicknesses[materialId]) {
                console.log(`📋 Épaisseurs pour matériau ${materialId}:`, this.availableThicknesses[materialId]);
                return this.availableThicknesses[materialId];
            }
            
            console.warn(`⚠️ Aucune épaisseur trouvée pour le matériau ${materialId}`);
            console.log('📊 Épaisseurs disponibles globalement:', this.availableThicknesses);
            return [];
        },

        // ========== GESTION DES LIGNES ==========
        addQuoteLine() {
            this.formData.lines.push({
                id: null, // Nouvelle ligne sans ID
                material_id: '',
                thickness_mm: '',
                quantity: 1,
                line_type: this.formData.client_provides_sheets === '1' ? 'cutting_only' : 'sheet_and_cutting',
                sheet_unit_price: 0,
                cutting_fee: 0,
                laser_time_per_sheet: 0,
                laser_cost_per_second: 10,
                sheet_subtotal: 0,
                cutting_subtotal: 0,
                laser_subtotal: 0,
                line_total: 0,
                include_sheet_price: this.formData.client_provides_sheets === '0',
                existing_dxf_file: null,
                dxf_file: null,
                dxf_filename: '',
                has_dxf_file: false
            });
        },

        removeQuoteLine(index) {
            this.formData.lines.splice(index, 1);
            this.calculateTotals();
        },

        // ========== GESTION DXF ==========
        handleDxfFileUpload(event, index) {
            const file = event.target.files[0];
            if (file) {
                // Validation taille (10MB max)
                if (file.size > 10 * 1024 * 1024) {
                    if (typeof showErrorToast === 'function') {
                        showErrorToast('Fichier trop volumineux', 'La taille maximale est de 10MB.');
                    }
                    event.target.value = '';
                    return;
                }
                
                // Validation extension
                if (!file.name.toLowerCase().endsWith('.dxf')) {
                    if (typeof showErrorToast === 'function') {
                        showErrorToast('Format invalide', 'Seuls les fichiers .dxf sont acceptés.');
                    }
                    event.target.value = '';
                    return;
                }
                
                // Stocker le fichier et le nom
                this.formData.lines[index].dxf_file = file;
                this.formData.lines[index].dxf_filename = file.name;
                
                // Marquer pour suppression de l'ancien fichier si présent
                if (this.formData.lines[index].existing_dxf_file) {
                    this.formData.lines[index].replace_existing_dxf = true;
                }
                
                if (typeof showSuccessToast === 'function') {
                    showSuccessToast('Fichier ajouté', `${file.name} prêt pour upload.`);
                }
            } else {
                // Fichier retiré
                this.formData.lines[index].dxf_file = null;
                this.formData.lines[index].dxf_filename = '';
                this.formData.lines[index].replace_existing_dxf = false;
            }
        },

        removeExistingDxf(index) {
            const line = this.formData.lines[index];
            if (line.existing_dxf_file) {
                // Marquer pour suppression
                line.delete_existing_dxf = true;
                line.existing_dxf_file = null;
                line.has_dxf_file = false;
                line.dxf_filename = '';
                
                if (typeof showInfoToast === 'function') {
                    showInfoToast('Fichier marqué', 'Le fichier DXF sera supprimé lors de la sauvegarde.');
                }
            }
        },

        needsFormData() {
            return this.formData.lines.some(line => 
                line.dxf_file || line.delete_existing_dxf || line.replace_existing_dxf
            );
        },

        // ========== CALCULS ==========
        updateLineCalculations(index) {
            const line = this.formData.lines[index];
            
            if (!line.material_id || !line.thickness_mm || !line.quantity) {
                return;
            }

            // Prix de la feuille (seulement si DYM fournit)
            if (this.formData.client_provides_sheets === '0') {
                line.sheet_unit_price = this.sheetPrices[line.material_id] && this.sheetPrices[line.material_id][line.thickness_mm] ? this.sheetPrices[line.material_id][line.thickness_mm] : 0;
                line.sheet_subtotal = line.sheet_unit_price * line.quantity;
                line.include_sheet_price = true;
                line.line_type = 'sheet_and_cutting';
            } else {
                line.sheet_unit_price = 0;
                line.sheet_subtotal = 0;
                line.include_sheet_price = false;
                line.line_type = 'cutting_only';
            }

            // Forfait de découpe
            line.cutting_fee = this.cuttingFees[line.material_id] && this.cuttingFees[line.material_id][line.thickness_mm] ? this.cuttingFees[line.material_id][line.thickness_mm] : 0;
            line.cutting_subtotal = line.cutting_fee * line.quantity;

            // Coût laser
            line.laser_subtotal = line.laser_time_per_sheet ? 
                (line.laser_time_per_sheet * line.laser_cost_per_second * line.quantity) : 0;

            // Total de la ligne
            line.line_total = line.sheet_subtotal + line.cutting_subtotal + line.laser_subtotal;

            this.calculateTotals();
        },

        calculateTotals() {
            this.totals.subtotal_sheets = this.formData.lines.reduce((sum, line) => sum + (line.sheet_subtotal || 0), 0);
            this.totals.subtotal_cutting = this.formData.lines.reduce((sum, line) => sum + (line.cutting_subtotal || 0), 0);
            this.totals.subtotal_laser = this.formData.lines.reduce((sum, line) => sum + (line.laser_subtotal || 0), 0);
            
            const selectedPrepFee = this.preparationFees.find(p => p.id == this.formData.preparation_fee_id);
            this.totals.preparation_fee_amount = selectedPrepFee ? selectedPrepFee.fee_amount : 0;
            
            this.totals.total_ht = this.totals.subtotal_sheets + this.totals.subtotal_cutting + 
                                this.totals.subtotal_laser + this.totals.preparation_fee_amount;
            this.totals.tva_amount = this.totals.total_ht * 0.18;
            this.totals.total_ttc = this.totals.total_ht + this.totals.tva_amount;
        },

        // ========== VALIDATION ==========
        canUpdateQuote() {
            return this.formData.client_provides_sheets && 
                this.formData.selectedClient && 
                this.formData.lines.length > 0 &&
                this.formData.lines.every(line => line.material_id && line.thickness_mm && line.quantity > 0);
        },

        // ========== UTILITAIRES ==========
        formatCurrency(amount) {
            return new Intl.NumberFormat('fr-FR', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            }).format(amount || 0) + ' FCFA';
        },

        // ========== ACTIONS ==========
        saveDraft() {
            console.log('Sauvegarde brouillon de la modification...', this.formData);
            if (typeof showInfoToast === 'function') {
                showInfoToast('Brouillon', 'Fonction de sauvegarde en brouillon à implémenter.');
            }
        },

        previewQuote() {
            if (!this.canUpdateQuote()) {
                if (typeof showWarningToast === 'function') {
                    showWarningToast(
                        'Aperçu impossible',
                        'Complétez le formulaire pour voir l\'aperçu du devis.'
                    );
                }
                return;
            }
            
            if (typeof showInfoToast === 'function') {
                showInfoToast('Aperçu', 'Fonction de prévisualisation à implémenter.');
            }
            console.log('👀 Prévisualisation modification:', {
                client: this.formData.selectedClient,
                lines: this.formData.lines,
                totals: this.totals
            });
        },

        // ========== MISE À JOUR PRINCIPALE ==========
        async updateQuote() {
            if (!this.canUpdateQuote()) {
                if (typeof showWarningToast === 'function') {
                    showWarningToast(
                        'Formulaire incomplet',
                        'Veuillez remplir tous les champs obligatoires avant de soumettre.'
                    );
                }
                return;
            }

            if (this.isSubmitting) {
                if (typeof showInfoToast === 'function') {
                    showInfoToast('Traitement en cours', 'Veuillez patienter...');
                }
                return;
            }

            this.isSubmitting = true;
            
            let processingToastId = null;
            if (typeof showInfoToast === 'function') {
                processingToastId = showInfoToast(
                    'Mise à jour en cours...',
                    'Traitement de votre devis, veuillez patienter.',
                    { autoClose: false }
                );
            }
            
            try {
                // Détecter si FormData est nécessaire
                const hasFileOperations = this.needsFormData();
                
                if (hasFileOperations) {
                    await this.updateQuoteWithFiles(processingToastId);
                } else {
                    await this.updateQuoteWithJson(processingToastId);
                }
                
            } catch (error) {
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
                
                if (typeof showErrorToast === 'function') {
                    showErrorToast(errorTitle, errorMessage, {
                        duration: 10000
                    });
                }
                
            } finally {
                this.isSubmitting = false;
            }
        },

        // Mise à jour avec FormData (pour les fichiers)
        async updateQuoteWithFiles(processingToastId) {
            const formData = new FormData();

            // Méta-données
            formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
            formData.append('_method', 'PUT');
            formData.append('client_provides_sheets', this.formData.client_provides_sheets === '1' ? '1' : '0');
            formData.append('preparation_fee_id', this.formData.preparation_fee_id || '');
            formData.append('notes', this.formData.notes || '');

            // Lignes avec gestion des fichiers
            this.formData.lines.forEach((line, index) => {
                // Données de base de la ligne
                Object.keys(line).forEach(key => {
                    if (['dxf_file', 'existing_dxf_file', 'delete_existing_dxf', 'replace_existing_dxf'].includes(key)) {
                        // Gestion spéciale des fichiers
                        if (key === 'dxf_file' && line[key]) {
                            formData.append(`lines[${index}][${key}]`, line[key]);
                        } else if (key === 'delete_existing_dxf' && line[key]) {
                            formData.append(`lines[${index}][${key}]`, '1');
                        } else if (key === 'replace_existing_dxf' && line[key]) {
                            formData.append(`lines[${index}][${key}]`, '1');
                        }
                    } else if (!['has_dxf_file', 'dxf_filename', 'laser_time_confirmed'].includes(key)) {
                        // Données normales
                        let value = line[key];
                        if (key === 'include_sheet_price') {
                            value = line[key] ? '1' : '0';
                        }
                        if (value !== null && value !== undefined) {
                            formData.append(`lines[${index}][${key}]`, value);
                        }
                    }
                });
            });

            const response = await fetch('{{ route("quotes.update", $quote) }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: formData
            });

            await this.handleUpdateResponse(response, processingToastId);
        },

        // Mise à jour avec JSON (sans fichiers)
        async updateQuoteWithJson(processingToastId) {
            const submitData = {
                client_provides_sheets: this.formData.client_provides_sheets === '1',
                preparation_fee_id: this.formData.preparation_fee_id,
                notes: this.formData.notes,
                lines: this.formData.lines.map(line => ({
                    id: line.id,
                    material_id: line.material_id,
                    thickness_mm: parseFloat(line.thickness_mm),
                    quantity: parseInt(line.quantity),
                    line_type: line.line_type,
                    sheet_unit_price: line.sheet_unit_price,
                    cutting_fee: line.cutting_fee,
                    laser_time_per_sheet: line.laser_time_per_sheet,
                    include_sheet_price: line.include_sheet_price
                }))
            };

            const response = await fetch('{{ route("quotes.update", $quote) }}', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: JSON.stringify(submitData)
            });

            await this.handleUpdateResponse(response, processingToastId);
        },

        // Gérer la réponse de mise à jour (commun aux deux méthodes)
        async handleUpdateResponse(response, processingToastId) {
            if (processingToastId && window.toastManager) {
                window.toastManager.hide(processingToastId);
            }

            const result = await response.json();

            if (response.ok && result.success) {
                console.log('✅ Devis mis à jour avec succès:', result);
                
                let successMessage = result.message || 'Le devis a été mis à jour avec succès.';
                
                if (result.quote) {
                    successMessage += ` (N° ${result.quote.quote_number})`;
                }

                if (typeof showSuccessToast === 'function') {
                    showSuccessToast(
                        'Devis mis à jour ! ✅',
                        successMessage,
                        { duration: 4000 }
                    );
                }
                
                setTimeout(() => {
                    if (result.redirect) {
                        window.location.href = result.redirect;
                    } else {
                        window.location.href = '{{ route("quotes.show", $quote) }}';
                    }
                }, 1500);

            } else {
                console.error('❌ Erreur lors de la mise à jour:', result);
                this.handleValidationErrors(result);
            }
        },

        // Gérer les erreurs de validation
        handleValidationErrors(result) {
            let errorTitle = 'Erreur de validation';
            let errorMessage = result.message || 'Les données soumises contiennent des erreurs.';
            
            if (result.errors && typeof result.errors === 'object') {
                const errorDetails = [];
                const fieldLabels = {
                    'client_provides_sheets': 'Mode de fourniture des feuilles',
                    'preparation_fee_id': 'Frais de préparation',
                    'lines': 'Lignes du devis',
                    'lines.*.material_id': 'Matériau',
                    'lines.*.thickness_mm': 'Épaisseur',
                    'lines.*.quantity': 'Quantité'
                };
                
                Object.entries(result.errors).forEach(([field, messages]) => {
                    const fieldLabel = fieldLabels[field] || field;
                    
                    if (Array.isArray(messages)) {
                        messages.forEach(message => {
                            errorDetails.push(`${fieldLabel}: ${message}`);
                        });
                    } else if (typeof messages === 'string') {
                        errorDetails.push(`${fieldLabel}: ${messages}`);
                    }
                });
                
                if (errorDetails.length > 0) {
                    errorMessage = errorDetails.join(' • ');
                }
            }
            
            if (typeof showErrorToast === 'function') {
                showErrorToast(errorTitle, errorMessage, {
                    duration: 8000
                });
            }
            
            console.group('🔍 Détails des erreurs de validation');
            console.log('Response status:', result.status);
            console.log('Errors:', result.errors);
            console.log('Message:', result.message);
            console.groupEnd();
        }
    }
}

window.backendData = {
    materials: {!! json_encode($materials ?? []) !!},
    preparationFees: {!! json_encode($preparationFees ?? []) !!},
    sheetPrices: {!! json_encode($sheetPrices ?? (object)[]) !!},
    cuttingFees: {!! json_encode($cuttingFees ?? (object)[]) !!},
    availableThicknesses: {!! json_encode($availableThicknesses ?? (object)[]) !!}
};

console.log('🚀 Données injectées depuis le backend pour édition:', window.backendData);
</script> --}}


{{-- <script>
// function quoteEditor() {
//     return {
//         // ========== ÉTAT DU FORMULAIRE ==========
//         currentStep: 4, // Toutes les étapes visibles en mode édition
//         progress: 100, // 100% car toutes les données sont présentes
//         isSubmitting: false,
        
//         // ========== DONNÉES DU DEVIS EXISTANT ==========
//         originalQuote: @json($quote),
        
//         formData: {
//             client_provides_sheets: '{{ $quote->client_provides_sheets ? "1" : "0" }}',
//             selectedClient: @json($quote->client), // Client non modifiable
//             lines: [],
//             preparation_fee_id: '{{ $quote->preparation_fee_id }}',
//             notes: `{{ addslashes($quote->notes ?? "") }}`
//         },
        
//         // ========== TOTAUX ==========
//         totals: {
//             subtotal_sheets: 0,
//             subtotal_cutting: 0,
//             subtotal_laser: 0,
//             preparation_fee_amount: 0,
//             total_ht: 0,
//             tva_amount: 0,
//             total_ttc: 0
//         },

//         // ========== DONNÉES DE RÉFÉRENCE ==========
//         materials: [],
//         preparationFees: [],
//         sheetPrices: {},
//         cuttingFees: {},
//         availableThicknesses: {},
//         defaults: {},

//         // ========== INITIALISATION ==========
//         async init() {
//             console.log('🚀 Début initialisation édition devis...');
            
//             // 1. Injecter les données BD
//             this.injectBackendData();
            
//             // 2. Logs détaillés pour vérifier les données chargées
//             console.log('📊 Données chargées pour édition:');
//             console.log('- Matériaux:', this.materials.length, this.materials);
//             console.log('- Frais préparation:', this.preparationFees.length, this.preparationFees);
//             console.log('- Prix feuilles:', Object.keys(this.sheetPrices).length, 'matériaux');
//             console.log('- Forfaits découpe:', Object.keys(this.cuttingFees).length, 'matériaux');
//             console.log('- Épaisseurs disponibles:', Object.keys(this.availableThicknesses).length, 'matériaux');
            
//             // 3. Vérification et correction des données d'épaisseur
//             this.normalizeThicknessData();
            
//             // 4. Fallbacks si nécessaire
//             this.initializeDefaultDataIfNeeded();
            
//             // 5. API en dernier recours
//             if (Object.keys(this.sheetPrices).length === 0) {
//                 console.log('🔄 Chargement des données depuis l\'API...');
//                 await this.loadPricingData();
//             }
            
//             // 6. Attendre que tout soit chargé
//             await this.$nextTick();
            
//             // 7. Charger les lignes existantes du devis
//             this.loadExistingQuoteLines();
            
//             // 8. Forcer un recalcul après chargement complet
//             await this.$nextTick();
//             this.recalculateAllLines();
            
//             // 9. Calculer les totaux
//             this.calculateTotals();
            
//             console.log('✅ Initialisation édition terminée');
//         },

//         // ========== INJECTION DES DONNÉES BACKEND ==========
//         injectBackendData() {
//             if (typeof window.backendData !== 'undefined') {
//                 // this.materials = window.backendData.materials || [];
//                 this.materials = (window.backendData.materials || []).map(material => ({
//             ...material,
//             id: String(material.id)
//         }));
//                 this.preparationFees = window.backendData.preparationFees || [];
//                 this.sheetPrices = window.backendData.sheetPrices || {};
//                 this.cuttingFees = window.backendData.cuttingFees || {};
//                 this.availableThicknesses = window.backendData.availableThicknesses || {};
//                 this.defaults = window.backendData.defaults || {};
//             }
//         },

//         // ========== NORMALISATION DES DONNÉES ==========
//         normalizeThicknessData() {
//             console.log('🔧 Normalisation des données d\'épaisseur...');
            
//             // Convertir toutes les épaisseurs en strings pour cohérence
//             Object.keys(this.availableThicknesses).forEach(materialId => {
//                 if (Array.isArray(this.availableThicknesses[materialId])) {
//                     this.availableThicknesses[materialId] = this.availableThicknesses[materialId].map(thickness => {
//                         if (typeof thickness === 'object' && thickness.value) {
//                             return {
//                                 value: String(thickness.value),
//                                 label: thickness.label,
//                                 designation: thickness.designation
//                             };
//                         }
//                         return String(thickness);
//                     });
//                 }
//             });
            
//             // Normaliser les prix de feuilles (clés en string)
//             const normalizedSheetPrices = {};
//             Object.keys(this.sheetPrices).forEach(materialId => {
//                 normalizedSheetPrices[materialId] = {};
//                 Object.keys(this.sheetPrices[materialId] || {}).forEach(thickness => {
//                     normalizedSheetPrices[materialId][String(thickness)] = this.sheetPrices[materialId][thickness];
//                 });
//             });
//             this.sheetPrices = normalizedSheetPrices;
            
//             // Normaliser les forfaits de découpe (clés en string)
//             const normalizedCuttingFees = {};
//             Object.keys(this.cuttingFees).forEach(materialId => {
//                 normalizedCuttingFees[materialId] = {};
//                 Object.keys(this.cuttingFees[materialId] || {}).forEach(thickness => {
//                     normalizedCuttingFees[materialId][String(thickness)] = this.cuttingFees[materialId][thickness];
//                 });
//             });
//             this.cuttingFees = normalizedCuttingFees;
            
//             console.log('✅ Normalisation terminée');
//         },

//         // ========== FALLBACKS ==========
//         initializeDefaultDataIfNeeded() {
//             if (!this.materials || this.materials.length === 0) {
//                 console.error('❌ PROBLÈME : Aucun matériau chargé depuis la BD !');
//             } else {
//                 console.log('✅ Matériaux chargés:', this.materials.length);
//             }
            
//             if (!this.preparationFees || this.preparationFees.length === 0) {
//                 console.error('❌ PROBLÈME : Aucun frais de préparation chargé !');
//             } else {
//                 console.log('✅ Frais de préparation chargés:', this.preparationFees.length);
//             }
//         },

//         // ========== CHARGEMENT API ==========
//         async loadPricingData() {
//             try {
//                 const response = await fetch('/api/pricing-data');
//                 const data = await response.json();
//                 if (data.success) {
//                     this.sheetPrices = data.sheet_prices || {};
//                     this.cuttingFees = data.cutting_fees || {};
//                     console.log('✅ Données chargées depuis API');
//                 }
//             } catch (error) {
//                 console.error('❌ ERREUR chargement depuis API:', error);
//             }
//         },

//         // ========== CHARGEMENT DES LIGNES EXISTANTES ==========
//         loadExistingQuoteLines() {
//             const existingLines = @json($quoteLinesWithDxf ?? []);
            
//             console.log('🔄 Chargement des lignes existantes:', existingLines);
            
//             this.formData.lines = existingLines.map((line, index) => {
//                 console.log(`📝 Ligne ${index}: matériau ${line.material_id}, épaisseur ${line.thickness_mm}`);
                
//                 return {
//                     id: line.id,
//                     material_id: String(line.material_id),
//                     thickness_mm: String(line.thickness_mm),
//                     quantity: Number(line.quantity),
//                     line_type: line.line_type,
//                     sheet_unit_price: Number(line.sheet_unit_price),
//                     cutting_fee: Number(line.cutting_fee),
//                     laser_time_per_sheet: Number(line.laser_time_per_sheet),
//                     laser_cost_per_second: Number(line.laser_cost_per_second || this.defaults?.laser_cost_per_second || 10),
//                     sheet_subtotal: Number(line.sheet_subtotal),
//                     cutting_subtotal: Number(line.cutting_subtotal),
//                     laser_subtotal: Number(line.laser_subtotal),
//                     line_total: Number(line.line_total),
//                     include_sheet_price: Boolean(line.include_sheet_price),
                    
//                     // Données DXF améliorées
//                     existing_dxf_file: line.existing_dxf_file,
//                     has_dxf_file: Boolean(line.has_dxf_file),
//                     dxf_file: null,
//                     dxf_filename: line.dxf_filename || '',
//                     laser_time_confirmed: Boolean(line.laser_time_confirmed),
                    
//                     // Flags pour modifications DXF
//                     delete_existing_dxf: false,
//                     replace_existing_dxf: false
//                 };
//             });

//             console.log('✅ Lignes chargées et formatées:', this.formData.lines);
//         },

//         // ========== RECALCUL DES LIGNES ==========
//         recalculateAllLines() {
//             console.log('🔄 Recalcul de toutes les lignes...');
            
//             this.formData.lines.forEach((line, index) => {
//                 if (line.material_id && line.thickness_mm) {
//                     console.log(`🔢 Recalcul ligne ${index}: matériau ${line.material_id}, épaisseur ${line.thickness_mm}`);
//                     this.updateLineCalculations(index);
//                 }
//             });
            
//             console.log('✅ Recalcul terminé');
//         },

//         // ========== GESTION DES ÉPAISSEURS AVEC NOUVEAU FORMAT ==========
//       getAvailableThicknesses(materialId) {
//     if (!materialId) return [];
    
//     if (this.availableThicknesses && this.availableThicknesses[materialId]) {
//         const thicknesses = this.availableThicknesses[materialId];
        
//         // Nouveau format avec objets {value, label}
//         if (thicknesses.length > 0 && typeof thicknesses[0] === 'object' && thicknesses[0].value) {
//             // S'assurer que les valeurs sont des strings pour la comparaison
//             return thicknesses.map(thickness => ({
//                 ...thickness,
//                 value: String(thickness.value) // Forcer la conversion en string
//             }));
//         }
        
//         // Ancien format (array de strings)
//         return thicknesses.map(thickness => ({
//             value: String(thickness),
//             label: thickness + ' mm'
//         }));
//     }
    
//     // Fallback depuis sheetPrices
//     if (this.sheetPrices[materialId]) {
//         return Object.keys(this.sheetPrices[materialId])
//             .sort((a, b) => parseFloat(a) - parseFloat(b))
//             .map(thickness => ({
//                 value: String(thickness), // Forcer la conversion en string
//                 label: thickness + ' mm'
//             }));
//     }
    
//     return [];
// },


function quoteEditor() {
    return {
        // ========== ÉTAT DU FORMULAIRE ==========
        currentStep: 4,
        progress: 100,
        isSubmitting: false,
        
        // ========== DONNÉES DU DEVIS EXISTANT ==========
        originalQuote: @json($quote),
        
        formData: {
            client_provides_sheets: '{{ $quote->client_provides_sheets ? "1" : "0" }}',
            selectedClient: @json($quote->client),
            lines: [],
            preparation_fee_id: '{{ $quote->preparation_fee_id }}',
            notes: `{{ addslashes($quote->notes ?? "") }}`
        },
        
        // ========== TOTAUX ==========
        totals: {
            subtotal_sheets: 0,
            subtotal_cutting: 0,
            subtotal_laser: 0,
            preparation_fee_amount: 0,
            total_ht: 0,
            tva_amount: 0,
            total_ttc: 0
        },

        // ========== DONNÉES DE RÉFÉRENCE ==========
        materials: [],
        preparationFees: [],
        sheetPrices: {},
        cuttingFees: {},
        availableThicknesses: {},
        defaults: {},

        // ========== INITIALISATION ==========
        async init() {
            console.log('🚀 Début initialisation édition devis...');
            
            // 1. Injecter les données BD
            this.injectBackendData();
            
            // 2. Logs de vérification
            console.log('📊 Données chargées pour édition:');
            console.log('- Matériaux:', this.materials.length, this.materials);
            console.log('- Frais préparation:', this.preparationFees.length);
            
            // 3. Normalisation
            this.normalizeThicknessData();
            
            // 4. Fallbacks si nécessaire
            this.initializeDefaultDataIfNeeded();
            
            // 5. API en dernier recours
            if (Object.keys(this.sheetPrices).length === 0) {
                console.log('🔄 Chargement depuis API...');
                await this.loadPricingData();
            }
            
            // 6. Attendre
            await this.$nextTick();
            
            // 7. Charger les lignes existantes
            this.loadExistingQuoteLines();
            
            // 8. Recalcul
            await this.$nextTick();
            this.recalculateAllLines();
            
            // 9. Totaux
            this.calculateTotals();
            
            console.log('✅ Initialisation édition terminée');
        },

        // ========== INJECTION DES DONNÉES BACKEND CORRIGÉE ==========
        injectBackendData() {
            if (typeof window.backendData !== 'undefined') {
                // 🆕 GARDER LE TYPE ORIGINAL DES IDs - PAS DE CONVERSION STRING
                this.materials = window.backendData.materials || [];
                this.preparationFees = window.backendData.preparationFees || [];
                this.sheetPrices = window.backendData.sheetPrices || {};
                this.cuttingFees = window.backendData.cuttingFees || {};
                this.availableThicknesses = window.backendData.availableThicknesses || {};
                this.defaults = window.backendData.defaults || {};
                
                console.log('📊 Matériaux chargés avec IDs originaux:', this.materials.map(m => ({ id: m.id, type: typeof m.id, name: m.name })));
            }
        },

        // ========== NORMALISATION ==========
        normalizeThicknessData() {
            console.log('🔧 Normalisation des données d\'épaisseur...');
            
            // Convertir seulement les épaisseurs disponibles en format uniforme
            Object.keys(this.availableThicknesses).forEach(materialId => {
                if (Array.isArray(this.availableThicknesses[materialId])) {
                    this.availableThicknesses[materialId] = this.availableThicknesses[materialId].map(thickness => {
                        if (typeof thickness === 'object' && thickness.value) {
                            return {
                                value: thickness.value, // Garder le type original
                                label: thickness.label,
                                designation: thickness.designation
                            };
                        }
                        return thickness; // Garder tel quel
                    });
                }
            });
            
            console.log('✅ Normalisation terminée');
        },

        // ========== FALLBACKS ==========
        initializeDefaultDataIfNeeded() {
            if (!this.materials || this.materials.length === 0) {
                console.error('❌ PROBLÈME : Aucun matériau chargé !');
            } else {
                console.log('✅ Matériaux chargés:', this.materials.length);
            }
        },

        // ========== CHARGEMENT API ==========
        async loadPricingData() {
            try {
                const response = await fetch('/api/pricing-data');
                const data = await response.json();
                if (data.success) {
                    this.sheetPrices = data.sheet_prices || {};
                    this.cuttingFees = data.cutting_fees || {};
                    console.log('✅ Données chargées depuis API');
                }
            } catch (error) {
                console.error('❌ ERREUR chargement depuis API:', error);
            }
        },

        // ========== CHARGEMENT DES LIGNES EXISTANTES CORRIGÉ ==========
        loadExistingQuoteLines() {
            const existingLines = @json($quoteLinesWithDxf ?? []);
            
            console.log('🔄 Chargement des lignes existantes:', existingLines);
            console.log('🔍 Matériaux disponibles:', this.materials.map(m => ({ id: m.id, type: typeof m.id, name: m.name })));
            
            this.formData.lines = existingLines.map((line, index) => {
                console.log(`📝 Ligne ${index}: matériau ${line.material_id} (${typeof line.material_id}), épaisseur ${line.thickness_mm}`);
                
                // 🆕 GARDER LE TYPE ORIGINAL - PAS DE CONVERSION STRING
                const materialId = line.material_id;
                const thicknessMm = line.thickness_mm;
                
                // Vérifier que le matériau existe
                const materialExists = this.materials.find(m => m.id == materialId);
                console.log(`🔍 Matériau ${materialId} trouvé:`, materialExists ? '✅' : '❌', materialExists);
                
                return {
                    id: line.id,
                    // 🆕 CONSERVATION DU TYPE ORIGINAL
                    material_id: materialId, // Garder le type original
                    thickness_mm: thicknessMm, // Garder le type original
                    quantity: Number(line.quantity),
                    line_type: line.line_type,
                    sheet_unit_price: Number(line.sheet_unit_price),
                    cutting_fee: Number(line.cutting_fee),
                    laser_time_per_sheet: Number(line.laser_time_per_sheet),
                    laser_cost_per_second: Number(line.laser_cost_per_second || this.defaults?.laser_cost_per_second || 10),
                    sheet_subtotal: Number(line.sheet_subtotal),
                    cutting_subtotal: Number(line.cutting_subtotal),
                    laser_subtotal: Number(line.laser_subtotal),
                    line_total: Number(line.line_total),
                    include_sheet_price: Boolean(line.include_sheet_price),
                    
                    // Données DXF
                    existing_dxf_file: line.existing_dxf_file,
                    has_dxf_file: Boolean(line.has_dxf_file),
                    dxf_file: null,
                    dxf_filename: line.dxf_filename || '',
                    laser_time_confirmed: Boolean(line.laser_time_confirmed),
                    
                    // Flags pour modifications DXF
                    delete_existing_dxf: false,
                    replace_existing_dxf: false
                };
            });

            console.log('✅ Lignes chargées et formatées:', this.formData.lines);
        },

        // ========== RECALCUL DES LIGNES ==========
        recalculateAllLines() {
            console.log('🔄 Recalcul de toutes les lignes...');
            
            this.formData.lines.forEach((line, index) => {
                if (line.material_id && line.thickness_mm) {
                    console.log(`🔢 Recalcul ligne ${index}: matériau ${line.material_id}, épaisseur ${line.thickness_mm}`);
                    this.updateLineCalculations(index);
                }
            });
            
            console.log('✅ Recalcul terminé');
        },

        // ========== GESTION DES ÉPAISSEURS AVEC RECHERCHE FLEXIBLE ==========
        getAvailableThicknesses(materialId) {
            if (!materialId) return [];
            
            // 🆕 RECHERCHE FLEXIBLE PAR ÉGALITÉ LOOSE (==)
            const materialIdKey = Object.keys(this.availableThicknesses).find(key => key == materialId);
            
            if (materialIdKey && this.availableThicknesses[materialIdKey]) {
                const thicknesses = this.availableThicknesses[materialIdKey];
                
                console.log(`📋 Épaisseurs pour matériau ${materialId}:`, thicknesses);
                
                // Nouveau format avec objets {value, label}
                if (thicknesses.length > 0 && typeof thicknesses[0] === 'object' && 'value' in thicknesses[0]) {
                    return thicknesses.map(thickness => ({
                        ...thickness,
                        value: thickness.value // Garder le type original
                    }));
                }
                
                // Ancien format (array de nombres/strings)
                return thicknesses.map(thickness => ({
                    value: thickness, // Garder le type original
                    label: thickness + ' mm'
                }));
            }
            
            // Fallback depuis sheetPrices avec recherche flexible
            const priceKey = Object.keys(this.sheetPrices).find(key => key == materialId);
            if (priceKey && this.sheetPrices[priceKey]) {
                return Object.keys(this.sheetPrices[priceKey])
                    .sort((a, b) => parseFloat(a) - parseFloat(b))
                    .map(thickness => ({
                        value: thickness, // Garder le type original
                        label: thickness + ' mm'
                    }));
            }
            
            console.warn(`⚠️ Aucune épaisseur trouvée pour le matériau ${materialId}`);
            return [];
        },

        // ========== GESTION DES LIGNES ==========
        addQuoteLine() {
            this.formData.lines.push({
                id: null,
                material_id: '',
                thickness_mm: '',
                quantity: 1,
                line_type: this.formData.client_provides_sheets === '1' ? 'cutting_only' : 'sheet_and_cutting',
                sheet_unit_price: 0,
                cutting_fee: 0,
                laser_time_per_sheet: 0,
                laser_cost_per_second: this.defaults?.laser_cost_per_second || 10,
                sheet_subtotal: 0,
                cutting_subtotal: 0,
                laser_subtotal: 0,
                line_total: 0,
                include_sheet_price: this.formData.client_provides_sheets === '0',
                existing_dxf_file: null,
                dxf_file: null,
                dxf_filename: '',
                has_dxf_file: false,
                delete_existing_dxf: false,
                replace_existing_dxf: false
            });
        },

        removeQuoteLine(index) {
            this.formData.lines.splice(index, 1);
            this.calculateTotals();
        },

        // ========== GESTION DXF ==========
        handleDxfFileUpload(event, index) {
            const file = event.target.files[0];
            if (file) {
                if (file.size > 10 * 1024 * 1024) {
                    if (typeof showErrorToast === 'function') {
                        showErrorToast('Fichier trop volumineux', 'La taille maximale est de 10MB.');
                    }
                    event.target.value = '';
                    return;
                }
                
                if (!file.name.toLowerCase().endsWith('.dxf')) {
                    if (typeof showErrorToast === 'function') {
                        showErrorToast('Format invalide', 'Seuls les fichiers .dxf sont acceptés.');
                    }
                    event.target.value = '';
                    return;
                }
                
                this.formData.lines[index].dxf_file = file;
                this.formData.lines[index].dxf_filename = file.name;
                
                if (this.formData.lines[index].existing_dxf_file) {
                    this.formData.lines[index].replace_existing_dxf = true;
                }
                
                if (typeof showSuccessToast === 'function') {
                    showSuccessToast('Fichier ajouté', `${file.name} prêt pour upload.`);
                }
            } else {
                this.formData.lines[index].dxf_file = null;
                this.formData.lines[index].dxf_filename = '';
                this.formData.lines[index].replace_existing_dxf = false;
            }
        },

        removeExistingDxf(index) {
            const line = this.formData.lines[index];
            if (line.existing_dxf_file) {
                line.delete_existing_dxf = true;
                line.existing_dxf_file = null;
                line.has_dxf_file = false;
                line.dxf_filename = '';
                
                if (typeof showInfoToast === 'function') {
                    showInfoToast('Fichier marqué', 'Le fichier DXF sera supprimé lors de la sauvegarde.');
                }
            }
        },

        // ========== CALCULS AVEC RECHERCHE FLEXIBLE ==========
        updateLineCalculations(index) {
            const line = this.formData.lines[index];
            
            if (!line.material_id || !line.thickness_mm || !line.quantity) {
                return;
            }

            console.log(`🔢 Calcul ligne ${index}: matériau ${line.material_id}, épaisseur ${line.thickness_mm}`);

            // 🆕 RECHERCHE FLEXIBLE DANS LES PRIX
            const materialKey = Object.keys(this.sheetPrices).find(key => key == line.material_id);
            const thicknessKey = materialKey ? Object.keys(this.sheetPrices[materialKey] || {}).find(key => key == line.thickness_mm) : null;

            // Prix de la feuille (seulement si DYM fournit)
            if (this.formData.client_provides_sheets === '0') {
                if (materialKey && thicknessKey) {
                    const sheetPriceData = this.sheetPrices[materialKey][thicknessKey];
                    
                    if (sheetPriceData && typeof sheetPriceData === 'object') {
                        line.sheet_unit_price = sheetPriceData.unit_price || 0;
                    } else {
                        line.sheet_unit_price = sheetPriceData || 0;
                    }
                } else {
                    console.warn(`⚠️ Prix feuille non trouvé pour matériau ${line.material_id}, épaisseur ${line.thickness_mm}`);
                    line.sheet_unit_price = 0;
                }

                line.sheet_subtotal = line.sheet_unit_price * line.quantity;
                line.include_sheet_price = true;
                line.line_type = 'sheet_and_cutting';
            } else {
                line.sheet_unit_price = 0;
                line.sheet_subtotal = 0;
                line.include_sheet_price = false;
                line.line_type = 'cutting_only';
            }

            // 🆕 FORFAIT DE DÉCOUPE AVEC RECHERCHE FLEXIBLE
            const cuttingMaterialKey = Object.keys(this.cuttingFees).find(key => key == line.material_id);
            const cuttingThicknessKey = cuttingMaterialKey ? Object.keys(this.cuttingFees[cuttingMaterialKey] || {}).find(key => key == line.thickness_mm) : null;
            
            if (cuttingMaterialKey && cuttingThicknessKey) {
                line.cutting_fee = this.cuttingFees[cuttingMaterialKey][cuttingThicknessKey] || 0;
            } else {
                console.warn(`⚠️ Forfait découpe non trouvé pour matériau ${line.material_id}, épaisseur ${line.thickness_mm}`);
                line.cutting_fee = 0;
            }
            
            line.cutting_subtotal = line.cutting_fee * line.quantity;

            // Coût laser
            const laserCost = this.defaults?.laser_cost_per_second || line.laser_cost_per_second || 10;
            line.laser_subtotal = line.laser_time_per_sheet ? 
                (line.laser_time_per_sheet * laserCost * line.quantity) : 0;

            // Total de la ligne
            line.line_total = line.sheet_subtotal + line.cutting_subtotal + line.laser_subtotal;

            console.log(`✅ Calcul terminé ligne ${index}:`, {
                sheet_unit_price: line.sheet_unit_price,
                cutting_fee: line.cutting_fee,
                line_total: line.line_total
            });

            this.calculateTotals();
        },

        // ========== CALCULS DES TOTAUX ==========
        calculateTotals() {
            const safeNumber = (value) => {
                const num = parseFloat(value);
                return isNaN(num) ? 0 : num;
            };

            this.totals.subtotal_sheets = this.formData.lines.reduce((sum, line) => {
                return sum + safeNumber(line.sheet_subtotal || 0);
            }, 0);
            
            this.totals.subtotal_cutting = this.formData.lines.reduce((sum, line) => {
                return sum + safeNumber(line.cutting_subtotal || 0);
            }, 0);
            
            this.totals.subtotal_laser = this.formData.lines.reduce((sum, line) => {
                return sum + safeNumber(line.laser_subtotal || 0);
            }, 0);
            
            const selectedPrepFee = this.preparationFees.find(p => p.id == this.formData.preparation_fee_id);
            this.totals.preparation_fee_amount = safeNumber(selectedPrepFee?.fee_amount || 0);
            
            this.totals.total_ht = safeNumber(this.totals.subtotal_sheets) + 
                                  safeNumber(this.totals.subtotal_cutting) + 
                                  safeNumber(this.totals.subtotal_laser) + 
                                  safeNumber(this.totals.preparation_fee_amount);
            
            this.totals.tva_amount = safeNumber(this.totals.total_ht * ((this.defaults?.tva_rate || 18) / 100));
            this.totals.total_ttc = safeNumber(this.totals.total_ht) + safeNumber(this.totals.tva_amount);
        },

        // ========== VALIDATION ==========
        canUpdateQuote() {
            return this.formData.client_provides_sheets && 
                   this.formData.selectedClient && 
                   this.formData.lines.length > 0 &&
                   this.formData.lines.every(line => line.material_id && line.thickness_mm && line.quantity > 0);
        },

        // ========== UTILITAIRES ==========
        formatCurrency(amount) {
            return new Intl.NumberFormat('fr-FR', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            }).format(amount || 0) + ' FCFA';
        },

        needsFormData() {
            return this.formData.lines.some(line => 
                line.dxf_file || line.delete_existing_dxf || line.replace_existing_dxf
            );
        },

        // ========== ACTIONS ==========
        async saveDraft() {
            if (this.formData.lines.length === 0) {
                if (typeof showWarningToast === 'function') {
                    showWarningToast('Brouillon vide', 'Ajoutez au moins une ligne avant de sauvegarder.');
                }
                return;
            }

            if (this.isSubmitting) return;
            this.isSubmitting = true;

            let processingToastId = null;
            if (typeof showInfoToast === 'function') {
                processingToastId = showInfoToast(
                    'Sauvegarde en cours...',
                    'Création du brouillon, veuillez patienter.',
                    { autoClose: false }
                );
            }

            try {
                await this.submitQuoteUpdate(true, processingToastId);
            } catch (error) {
                console.error('🚨 Erreur sauvegarde brouillon:', error);
                if (processingToastId && window.toastManager) {
                    window.toastManager.hide(processingToastId);
                }
                if (typeof showErrorToast === 'function') {
                    showErrorToast('Erreur de sauvegarde', 'Impossible de sauvegarder le brouillon.');
                }
            } finally {
                this.isSubmitting = false;
            }
        },

        previewQuote() {
            if (!this.canUpdateQuote()) {
                if (typeof showWarningToast === 'function') {
                    showWarningToast('Aperçu impossible', 'Complétez le formulaire pour voir l\'aperçu.');
                }
                return;
            }
            
            console.log('👀 Prévisualisation modification:', {
                client: this.formData.selectedClient,
                lines: this.formData.lines,
                totals: this.totals
            });
            
            if (typeof showInfoToast === 'function') {
                showInfoToast('Aperçu', 'Fonction de prévisualisation à implémenter.');
            }
        },

        async updateQuote() {
            if (!this.canUpdateQuote()) {
                if (typeof showWarningToast === 'function') {
                    showWarningToast('Formulaire incomplet', 'Veuillez remplir tous les champs obligatoires.');
                }
                return;
            }

            if (this.isSubmitting) {
                if (typeof showInfoToast === 'function') {
                    showInfoToast('Traitement en cours', 'Veuillez patienter...');
                }
                return;
            }

            this.isSubmitting = true;
            
            let processingToastId = null;
            if (typeof showInfoToast === 'function') {
                processingToastId = showInfoToast(
                    'Mise à jour en cours...',
                    'Traitement de votre devis, veuillez patienter.',
                    { autoClose: false }
                );
            }
            
            try {
                await this.submitQuoteUpdate(false, processingToastId);
            } catch (error) {
                console.error('🚨 Erreur technique:', error);
                
                if (processingToastId && window.toastManager) {
                    window.toastManager.hide(processingToastId);
                }
                
                if (typeof showErrorToast === 'function') {
                    showErrorToast('Erreur de connexion', 'Impossible de communiquer avec le serveur.');
                }
            } finally {
                this.isSubmitting = false;
            }
        },

        // ========== SOUMISSION UNIFIÉE ==========
        async submitQuoteUpdate(isDraft, processingToastId) {
            const hasFileOperations = this.needsFormData();
            
            if (hasFileOperations) {
                await this.updateQuoteWithFiles(isDraft, processingToastId);
            } else {
                await this.updateQuoteWithJson(isDraft, processingToastId);
            }
        },

        // Mise à jour avec FormData (pour les fichiers)
        async updateQuoteWithFiles(isDraft, processingToastId) {
            const formData = new FormData();

            formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
            formData.append('_method', 'PUT');
            formData.append('client_provides_sheets', this.formData.client_provides_sheets === '1' ? '1' : '0');
            formData.append('preparation_fee_id', this.formData.preparation_fee_id || '');
            formData.append('notes', this.formData.notes || '');
            
            if (isDraft) {
                formData.append('is_draft', '1');
            }

            this.formData.lines.forEach((line, index) => {
                Object.keys(line).forEach(key => {
                    if (['dxf_file', 'existing_dxf_file', 'delete_existing_dxf', 'replace_existing_dxf'].includes(key)) {
                        if (key === 'dxf_file' && line[key]) {
                            formData.append(`lines[${index}][${key}]`, line[key]);
                        } else if (key === 'delete_existing_dxf' && line[key]) {
                            formData.append(`lines[${index}][${key}]`, '1');
                        } else if (key === 'replace_existing_dxf' && line[key]) {
                            formData.append(`lines[${index}][${key}]`, '1');
                        }
                    } else if (!['has_dxf_file', 'dxf_filename', 'laser_time_confirmed'].includes(key)) {
                        let value = line[key];
                        if (key === 'include_sheet_price') {
                            value = line[key] ? '1' : '0';
                        }
                        if (value !== null && value !== undefined) {
                            formData.append(`lines[${index}][${key}]`, value);
                        }
                    }
                });
            });

            const response = await fetch('{{ route("quotes.update", $quote) }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: formData
            });

            await this.handleUpdateResponse(response, processingToastId, isDraft);
        },

        // Mise à jour avec JSON (sans fichiers)
        async updateQuoteWithJson(isDraft, processingToastId) {
            const submitData = {
                client_provides_sheets: this.formData.client_provides_sheets === '1',
                preparation_fee_id: this.formData.preparation_fee_id,
                notes: this.formData.notes,
                lines: this.formData.lines.map(line => ({
                    id: line.id,
                    material_id: line.material_id,
                    thickness_mm: parseFloat(line.thickness_mm),
                    quantity: parseInt(line.quantity),
                    line_type: line.line_type,
                    sheet_unit_price: line.sheet_unit_price,
                    cutting_fee: line.cutting_fee,
                    laser_time_per_sheet: line.laser_time_per_sheet,
                    include_sheet_price: line.include_sheet_price
                }))
            };
            
            if (isDraft) {
                submitData.is_draft = true;
            }

            const response = await fetch('{{ route("quotes.update", $quote) }}', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: JSON.stringify(submitData)
            });

            await this.handleUpdateResponse(response, processingToastId, isDraft);
        },

        // Gérer la réponse de mise à jour
        async handleUpdateResponse(response, processingToastId, isDraft) {
            if (processingToastId && window.toastManager) {
                window.toastManager.hide(processingToastId);
            }

            const result = await response.json();

            if (response.ok && result.success) {
                console.log('✅ Devis mis à jour avec succès:', result);
                
                let successMessage = result.message || (isDraft ? 'Brouillon sauvegardé avec succès.' : 'Devis mis à jour avec succès.');
                if (result.quote) {
                   successMessage += ` (N° ${result.quote.quote_number})`;
               }

               if (typeof showSuccessToast === 'function') {
                   showSuccessToast(
                       isDraft ? 'Brouillon sauvegardé ! 📝' : 'Devis mis à jour ! ✅',
                       successMessage,
                       { duration: 4000 }
                   );
               }
               
               setTimeout(() => {
                   if (result.redirect) {
                       window.location.href = result.redirect;
                   } else {
                       window.location.href = '{{ route("quotes.show", $quote) }}';
                   }
               }, 1500);

           } else {
               console.error('❌ Erreur lors de la mise à jour:', result);
               this.handleValidationErrors(result);
           }
       },

       // Gérer les erreurs de validation
       handleValidationErrors(result) {
           let errorTitle = 'Erreur de validation';
           let errorMessage = result.message || 'Les données soumises contiennent des erreurs.';
           
           if (typeof showErrorToast === 'function') {
               showErrorToast(errorTitle, errorMessage, { duration: 8000 });
           }
           
           console.group('🔍 Détails des erreurs de validation');
           console.log('Response status:', result.status);
           console.log('Errors:', result.errors);
           console.log('Message:', result.message);
           console.groupEnd();
       },

       // Obtenir la désignation de taille de feuille
       getSheetSizeDesignation(materialId, thickness) {
           if (!materialId || !thickness) return '';
           
           const materialKey = Object.keys(this.sheetPrices).find(key => key == materialId);
           const thicknessKey = materialKey ? Object.keys(this.sheetPrices[materialKey] || {}).find(key => key == thickness) : null;
           
           if (materialKey && thicknessKey) {
               const sheetPriceData = this.sheetPrices[materialKey][thicknessKey];
               if (sheetPriceData && typeof sheetPriceData === 'object') {
                   return sheetPriceData.size_designation || '';
               }
           }
           return '';
       }
   }
}
















        // ========== GESTION DES LIGNES ==========
        addQuoteLine() {
            this.formData.lines.push({
                id: null,
                material_id: '',
                thickness_mm: '',
                quantity: 1,
                line_type: this.formData.client_provides_sheets === '1' ? 'cutting_only' : 'sheet_and_cutting',
                sheet_unit_price: 0,
                cutting_fee: 0,
                laser_time_per_sheet: 0,
                laser_cost_per_second: this.defaults?.laser_cost_per_second || 10,
                sheet_subtotal: 0,
                cutting_subtotal: 0,
                laser_subtotal: 0,
                line_total: 0,
                include_sheet_price: this.formData.client_provides_sheets === '0',
                existing_dxf_file: null,
                dxf_file: null,
                dxf_filename: '',
                has_dxf_file: false,
                delete_existing_dxf: false,
                replace_existing_dxf: false
            });
        },

        removeQuoteLine(index) {
            this.formData.lines.splice(index, 1);
            this.calculateTotals();
        },

        // ========== GESTION DXF ==========
        handleDxfFileUpload(event, index) {
            const file = event.target.files[0];
            if (file) {
                // Validation taille (10MB max)
                if (file.size > 10 * 1024 * 1024) {
                    if (typeof showErrorToast === 'function') {
                        showErrorToast('Fichier trop volumineux', 'La taille maximale est de 10MB.');
                    }
                    event.target.value = '';
                    return;
                }
                
                // Validation extension
                if (!file.name.toLowerCase().endsWith('.dxf')) {
                    if (typeof showErrorToast === 'function') {
                        showErrorToast('Format invalide', 'Seuls les fichiers .dxf sont acceptés.');
                    }
                    event.target.value = '';
                    return;
                }
                
                // Stocker le fichier
                this.formData.lines[index].dxf_file = file;
                this.formData.lines[index].dxf_filename = file.name;
                
                // Marquer pour suppression de l'ancien fichier si présent
                if (this.formData.lines[index].existing_dxf_file) {
                    this.formData.lines[index].replace_existing_dxf = true;
                }
                
                if (typeof showSuccessToast === 'function') {
                    showSuccessToast('Fichier ajouté', `${file.name} prêt pour upload.`);
                }
            } else {
                // Fichier retiré
                this.formData.lines[index].dxf_file = null;
                this.formData.lines[index].dxf_filename = '';
                this.formData.lines[index].replace_existing_dxf = false;
            }
        },

        removeExistingDxf(index) {
            const line = this.formData.lines[index];
            if (line.existing_dxf_file) {
                // Marquer pour suppression
                line.delete_existing_dxf = true;
                line.existing_dxf_file = null;
                line.has_dxf_file = false;
                line.dxf_filename = '';
                
                if (typeof showInfoToast === 'function') {
                    showInfoToast('Fichier marqué', 'Le fichier DXF sera supprimé lors de la sauvegarde.');
                }
            }
        },

        // ========== CALCULS AVEC NOUVEAU FORMAT ==========
        updateLineCalculations(index) {
            const line = this.formData.lines[index];
            
            if (!line.material_id || !line.thickness_mm || !line.quantity) {
                return;
            }

            // Prix de la feuille (seulement si DYM fournit)
            if (this.formData.client_provides_sheets === '0') {
                // 🆕 Gestion du nouveau format avec unit_price
                const sheetPriceData = this.sheetPrices[line.material_id]?.[line.thickness_mm];
                
                if (sheetPriceData && typeof sheetPriceData === 'object') {
                    // Nouveau format avec objet {unit_price, size_designation}
                    line.sheet_unit_price = sheetPriceData.unit_price || 0;
                } else {
                    // Ancien format (nombre direct) - pour compatibilité
                    line.sheet_unit_price = sheetPriceData || 0;
                }

                line.sheet_subtotal = line.sheet_unit_price * line.quantity;
                line.include_sheet_price = true;
                line.line_type = 'sheet_and_cutting';
            } else {
                line.sheet_unit_price = 0;
                line.sheet_subtotal = 0;
                line.include_sheet_price = false;
                line.line_type = 'cutting_only';
            }

            // Forfait de découpe
            line.cutting_fee = this.cuttingFees[line.material_id]?.[line.thickness_mm] || 0;
            line.cutting_subtotal = line.cutting_fee * line.quantity;

            // Coût laser avec valeur dynamique
            const laserCost = this.defaults?.laser_cost_per_second || line.laser_cost_per_second || 10;
            line.laser_subtotal = line.laser_time_per_sheet ? 
                (line.laser_time_per_sheet * laserCost * line.quantity) : 0;

            // Total de la ligne
            line.line_total = line.sheet_subtotal + line.cutting_subtotal + line.laser_subtotal;

            this.calculateTotals();
        },

        // ========== CALCULS DES TOTAUX ==========
        calculateTotals() {
            // Fonction helper pour sécuriser les nombres
            const safeNumber = (value) => {
                const num = parseFloat(value);
                return isNaN(num) ? 0 : num;
            };

            this.totals.subtotal_sheets = this.formData.lines.reduce((sum, line) => {
                return sum + safeNumber(line.sheet_subtotal || 0);
            }, 0);
            
            this.totals.subtotal_cutting = this.formData.lines.reduce((sum, line) => {
                return sum + safeNumber(line.cutting_subtotal || 0);
            }, 0);
            
            this.totals.subtotal_laser = this.formData.lines.reduce((sum, line) => {
                return sum + safeNumber(line.laser_subtotal || 0);
            }, 0);
            
            // Frais de préparation
            const selectedPrepFee = this.preparationFees.find(p => p.id == this.formData.preparation_fee_id);
            this.totals.preparation_fee_amount = safeNumber(selectedPrepFee?.fee_amount || 0);
            
            // Total HT
            this.totals.total_ht = safeNumber(this.totals.subtotal_sheets) + 
                                  safeNumber(this.totals.subtotal_cutting) + 
                                  safeNumber(this.totals.subtotal_laser) + 
                                  safeNumber(this.totals.preparation_fee_amount);
            
            // TVA et TTC
            this.totals.tva_amount = safeNumber(this.totals.total_ht * ((this.defaults?.tva_rate || 18) / 100));
            this.totals.total_ttc = safeNumber(this.totals.total_ht) + safeNumber(this.totals.tva_amount);
        },

        // ========== VALIDATION ==========
        canUpdateQuote() {
            return this.formData.client_provides_sheets && 
                   this.formData.selectedClient && 
                   this.formData.lines.length > 0 &&
                   this.formData.lines.every(line => line.material_id && line.thickness_mm && line.quantity > 0);
        },

        // ========== UTILITAIRES ==========
        formatCurrency(amount) {
            return new Intl.NumberFormat('fr-FR', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            }).format(amount || 0) + ' FCFA';
        },

        needsFormData() {
            return this.formData.lines.some(line => 
                line.dxf_file || line.delete_existing_dxf || line.replace_existing_dxf
            );
        },

        // ========== ACTIONS ==========
        async saveDraft() {
            // Validation minimale pour brouillon
            if (this.formData.lines.length === 0) {
                if (typeof showWarningToast === 'function') {
                    showWarningToast('Brouillon vide', 'Ajoutez au moins une ligne avant de sauvegarder.');
                }
                return;
            }

            if (this.isSubmitting) return;
            this.isSubmitting = true;

            let processingToastId = null;
            if (typeof showInfoToast === 'function') {
                processingToastId = showInfoToast(
                    'Sauvegarde en cours...',
                    'Création du brouillon, veuillez patienter.',
                    { autoClose: false }
                );
            }

            try {
                await this.submitQuoteUpdate(true, processingToastId); // true = isDraft
            } catch (error) {
                console.error('🚨 Erreur sauvegarde brouillon:', error);
                if (processingToastId && window.toastManager) {
                    window.toastManager.hide(processingToastId);
                }
                if (typeof showErrorToast === 'function') {
                    showErrorToast('Erreur de sauvegarde', 'Impossible de sauvegarder le brouillon.');
                }
            } finally {
                this.isSubmitting = false;
            }
        },

        previewQuote() {
            if (!this.canUpdateQuote()) {
                if (typeof showWarningToast === 'function') {
                    showWarningToast('Aperçu impossible', 'Complétez le formulaire pour voir l\'aperçu.');
                }
                return;
            }
            
            console.log('👀 Prévisualisation modification:', {
                client: this.formData.selectedClient,
                lines: this.formData.lines,
                totals: this.totals
            });
            
            if (typeof showInfoToast === 'function') {
                showInfoToast('Aperçu', 'Fonction de prévisualisation à implémenter.');
            }
        },

        async updateQuote() {
            if (!this.canUpdateQuote()) {
                if (typeof showWarningToast === 'function') {
                    showWarningToast('Formulaire incomplet', 'Veuillez remplir tous les champs obligatoires.');
                }
                return;
            }

            if (this.isSubmitting) {
                if (typeof showInfoToast === 'function') {
                    showInfoToast('Traitement en cours', 'Veuillez patienter...');
                }
                return;
            }

            this.isSubmitting = true;
            
            let processingToastId = null;
            if (typeof showInfoToast === 'function') {
                processingToastId = showInfoToast(
                    'Mise à jour en cours...',
                    'Traitement de votre devis, veuillez patienter.',
                    { autoClose: false }
                );
            }
            
            try {
                await this.submitQuoteUpdate(false, processingToastId); // false = normal update
            } catch (error) {
                console.error('🚨 Erreur technique:', error);
                
                if (processingToastId && window.toastManager) {
                    window.toastManager.hide(processingToastId);
                }
                
                if (typeof showErrorToast === 'function') {
                    showErrorToast('Erreur de connexion', 'Impossible de communiquer avec le serveur.');
                }
            } finally {
                this.isSubmitting = false;
            }
        },

        // ========== SOUMISSION UNIFIÉE ==========
        async submitQuoteUpdate(isDraft, processingToastId) {
            const hasFileOperations = this.needsFormData();
            
            if (hasFileOperations) {
                await this.updateQuoteWithFiles(isDraft, processingToastId);
            } else {
                await this.updateQuoteWithJson(isDraft, processingToastId);
            }
        },

        // Mise à jour avec FormData (pour les fichiers)
        async updateQuoteWithFiles(isDraft, processingToastId) {
            const formData = new FormData();

            // Méta-données
            formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
            formData.append('_method', 'PUT');
            formData.append('client_provides_sheets', this.formData.client_provides_sheets === '1' ? '1' : '0');
            formData.append('preparation_fee_id', this.formData.preparation_fee_id || '');
            formData.append('notes', this.formData.notes || '');
            
            if (isDraft) {
                formData.append('is_draft', '1');
            }

            // Lignes avec gestion des fichiers
            this.formData.lines.forEach((line, index) => {
                Object.keys(line).forEach(key => {
                    if (['dxf_file', 'existing_dxf_file', 'delete_existing_dxf', 'replace_existing_dxf'].includes(key)) {
                        if (key === 'dxf_file' && line[key]) {
                            formData.append(`lines[${index}][${key}]`, line[key]);
                        } else if (key === 'delete_existing_dxf' && line[key]) {
                            formData.append(`lines[${index}][${key}]`, '1');
                        } else if (key === 'replace_existing_dxf' && line[key]) {
                            formData.append(`lines[${index}][${key}]`, '1');
                        }
                    } else if (!['has_dxf_file', 'dxf_filename', 'laser_time_confirmed'].includes(key)) {
                        let value = line[key];
                        if (key === 'include_sheet_price') {
                            value = line[key] ? '1' : '0';
                        }
                        if (value !== null && value !== undefined) {
                            formData.append(`lines[${index}][${key}]`, value);
                        }
                    }
                });
            });

            const response = await fetch('{{ route("quotes.update", $quote) }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: formData
            });

            await this.handleUpdateResponse(response, processingToastId, isDraft);
        },

        // Mise à jour avec JSON (sans fichiers)
        async updateQuoteWithJson(isDraft, processingToastId) {
            const submitData = {
                client_provides_sheets: this.formData.client_provides_sheets === '1',
                preparation_fee_id: this.formData.preparation_fee_id,
                notes: this.formData.notes,
                lines: this.formData.lines.map(line => ({
                    id: line.id,
                    material_id: line.material_id,
                    thickness_mm: parseFloat(line.thickness_mm),
                    quantity: parseInt(line.quantity),
                    line_type: line.line_type,
                    sheet_unit_price: line.sheet_unit_price,
                    cutting_fee: line.cutting_fee,
                    laser_time_per_sheet: line.laser_time_per_sheet,
                    include_sheet_price: line.include_sheet_price
                }))
            };
            
            if (isDraft) {
                submitData.is_draft = true;
            }

            const response = await fetch('{{ route("quotes.update", $quote) }}', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: JSON.stringify(submitData)
            });

            await this.handleUpdateResponse(response, processingToastId, isDraft);
        },

        // Gérer la réponse de mise à jour
        async handleUpdateResponse(response, processingToastId, isDraft) {
            if (processingToastId && window.toastManager) {
                window.toastManager.hide(processingToastId);
            }

            const result = await response.json();

            if (response.ok && result.success) {
                console.log('✅ Devis mis à jour avec succès:', result);
                
                let successMessage = result.message || (isDraft ? 'Brouillon sauvegardé avec succès.' : 'Devis mis à jour avec succès.');
                
                if (result.quote) {
                    successMessage += ` (N° ${result.quote.quote_number})`;
                }

                if (typeof showSuccessToast === 'function') {
                    showSuccessToast(
                        isDraft ? 'Brouillon sauvegardé ! 📝' : 'Devis mis à jour ! ✅',
                        successMessage,
                        { duration: 4000 }
                    );
                }
                
                setTimeout(() => {
                    if (result.redirect) {
                        window.location.href = result.redirect;
                    } else {
                        window.location.href = '{{ route("quotes.show", $quote) }}';
                    }
                }, 1500);

            } else {
                console.error('❌ Erreur lors de la mise à jour:', result);
                this.handleValidationErrors(result);
            }
        },

        // Gérer les erreurs de validation
        handleValidationErrors(result) {
            let errorTitle = 'Erreur de validation';
            let errorMessage = result.message || 'Les données soumises contiennent des erreurs.';
            
            if (typeof showErrorToast === 'function') {
                showErrorToast(errorTitle, errorMessage, { duration: 8000 });
            }
            
            console.group('🔍 Détails des erreurs de validation');
            console.log('Response status:', result.status);
            console.log('Errors:', result.errors);
            console.log('Message:', result.message);
            console.groupEnd();
        },

        // 🆕 AJOUTER CETTE MÉTHODE ICI
        getSheetSizeDesignation(materialId, thickness) {
            if (!materialId || !thickness) return '';
            
            const sheetPriceData = this.sheetPrices[materialId]?.[thickness];
            if (sheetPriceData && typeof sheetPriceData === 'object') {
                return sheetPriceData.size_designation || '';
            }
            return '';
        }
    


    // Injection des données backend
    // window.backendData = {
    // materials: {!! json_encode($materials ?? []) !!},
    // preparationFees: {!! json_encode($preparationFees ?? []) !!},
    // sheetPrices: {!! json_encode($sheetPrices ?? (object)[]) !!},
    // cuttingFees: {!! json_encode($cuttingFees ?? (object)[]) !!},
    // availableThicknesses: {!! json_encode($availableThicknesses ?? (object)[]) !!},
    // defaults: {!! json_encode($defaults ?? []) !!}
    // };

    // console.log('🚀 Données injectées depuis le backend pour édition:', window.backendData);







    // Injection des données backend
window.backendData = {
  materials: {!! json_encode($materials ?? []) !!},
  preparationFees: {!! json_encode($preparationFees ?? []) !!},
  sheetPrices: {!! json_encode($sheetPrices ?? (object)[]) !!},
  cuttingFees: {!! json_encode($cuttingFees ?? (object)[]) !!},
  availableThicknesses: {!! json_encode($availableThicknesses ?? (object)[]) !!},
  defaults: {!! json_encode($defaults ?? []) !!}
};

console.log('🚀 Données injectées depuis le backend pour édition:', window.backendData);

// 🆕 DIAGNOSTIC DE PRÉSÉLECTION
document.addEventListener('DOMContentLoaded', function() {
   setTimeout(() => {
       console.group('🔍 DIAGNOSTIC PRÉSÉLECTION MATÉRIAUX');
       
       const materials = window.backendData?.materials || [];
       const lines = @json($quoteLinesWithDxf ?? []);
       
       console.log('📋 Matériaux disponibles:', materials.map(m => ({ 
           id: m.id, 
           type: typeof m.id, 
           name: m.name 
       })));
       
       lines.forEach((line, index) => {
           console.log(`📝 Ligne ${index}:`, {
               material_id: line.material_id,
               material_id_type: typeof line.material_id,
               thickness_mm: line.thickness_mm,
               thickness_type: typeof line.thickness_mm
           });
           
           const materialFound = materials.find(m => m.id == line.material_id);
           console.log(`🔍 Matériau trouvé pour ligne ${index}:`, materialFound ? '✅' : '❌', materialFound);
       });
       
       console.groupEnd();
   }, 1000);
});

</script> --}}












<script>
function quoteEditor() {
    return {
        // ========== ÉTAT DU FORMULAIRE ==========
        currentStep: 4,
        progress: 100,
        isSubmitting: false,
        
        // ========== DONNÉES DU DEVIS EXISTANT ==========
        originalQuote: @json($quote),
        
        formData: {
            client_provides_sheets: '{{ $quote->client_provides_sheets ? "1" : "0" }}',
            selectedClient: @json($quote->client),
            lines: [],
            preparation_fee_id: '{{ $quote->preparation_fee_id }}',
            notes: `{{ addslashes($quote->notes ?? "") }}`
        },
        
        // ========== TOTAUX ==========
        totals: {
            subtotal_sheets: 0,
            subtotal_cutting: 0,
            subtotal_laser: 0,
            preparation_fee_amount: 0,
            total_ht: 0,
            tva_amount: 0,
            total_ttc: 0
        },

        // ========== DONNÉES DE RÉFÉRENCE ==========
        materials: [],
        preparationFees: [],
        sheetPrices: {},
        cuttingFees: {},
        availableThicknesses: {},
        defaults: {},

        // ========== INITIALISATION ==========
        async init() {
            console.log('🚀 Début initialisation édition devis...');
            
            // 1. Injecter les données BD
            this.injectBackendData();
            
           // 🆕 DIAGNOSTIC DÉTAILLÉ
        console.group('🔍 DIAGNOSTIC LASER COST');
        console.log('📊 Données defaults chargées:', this.defaults);
        console.log('⚡ Laser Cost depuis defaults:', this.defaults?.laser_cost_per_second);
        console.log('🏢 Type de laser_cost_per_second:', typeof this.defaults?.laser_cost_per_second);
        console.log('🎯 Valeur exacte:', JSON.stringify(this.defaults?.laser_cost_per_second));
        console.groupEnd();
                        
            // 3. Normalisation
            this.normalizeThicknessData();
            
            // 4. Fallbacks si nécessaire
            this.initializeDefaultDataIfNeeded();
            
            // 5. API en dernier recours
            if (Object.keys(this.sheetPrices).length === 0) {
                console.log('🔄 Chargement depuis API...');
                await this.loadPricingData();
            }
            
            // 6. Attendre
            await this.$nextTick();
            
            // 7. Charger les lignes existantes
            this.loadExistingQuoteLines();
            this.forcePreselection();
            // 8. Recalcul
            await this.$nextTick();
            this.recalculateAllLines();
            
            // 9. Totaux
            this.calculateTotals();
            
            console.log('✅ Initialisation édition terminée');
        },

        // ========== INJECTION DES DONNÉES BACKEND CORRIGÉE ==========
        injectBackendData() {
            if (typeof window.backendData !== 'undefined') {
                // 🆕 GARDER LE TYPE ORIGINAL DES IDs - PAS DE CONVERSION STRING
                this.materials = window.backendData.materials || [];
                this.preparationFees = window.backendData.preparationFees || [];
                this.sheetPrices = window.backendData.sheetPrices || {};
                this.cuttingFees = window.backendData.cuttingFees || {};
                this.availableThicknesses = window.backendData.availableThicknesses || {};
                this.defaults = window.backendData.defaults || {};
                
                console.log('📊 Matériaux avec IDs originaux:', this.materials.map(m => ({ id: m.id, type: typeof m.id, name: m.name })));
            }
        },

        // ========== NORMALISATION ==========
        normalizeThicknessData() {
            console.log('🔧 Normalisation des données d\'épaisseur...');
            
            Object.keys(this.availableThicknesses).forEach(materialId => {
                if (Array.isArray(this.availableThicknesses[materialId])) {
                    this.availableThicknesses[materialId] = this.availableThicknesses[materialId].map(thickness => {
                        if (typeof thickness === 'object' && thickness.value) {
                            return {
                                value: thickness.value,
                                label: thickness.label,
                                designation: thickness.designation
                            };
                        }
                        return thickness;
                    });
                }
            });
            
            console.log('✅ Normalisation terminée');
        },

        // ========== FALLBACKS ==========
        initializeDefaultDataIfNeeded() {
            if (!this.materials || this.materials.length === 0) {
                console.error('❌ PROBLÈME : Aucun matériau chargé !');
            } else {
                console.log('✅ Matériaux chargés:', this.materials.length);
            }
        },

        // ========== CHARGEMENT API ==========
        async loadPricingData() {
            try {
                const response = await fetch('/api/pricing-data');
                const data = await response.json();
                if (data.success) {
                    this.sheetPrices = data.sheet_prices || {};
                    this.cuttingFees = data.cutting_fees || {};
                    console.log('✅ Données chargées depuis API');
                }
            } catch (error) {
                console.error('❌ ERREUR chargement depuis API:', error);
            }
        },

        // ========== CHARGEMENT DES LIGNES EXISTANTES CORRIGÉ ==========
        loadExistingQuoteLines() {
            const existingLines = @json($quoteLinesWithDxf ?? []);
            
            console.log('🔄 Chargement des lignes existantes:', existingLines);
            console.log('🔍 Matériaux disponibles:', this.materials.map(m => ({ id: m.id, type: typeof m.id, name: m.name })));
            
            this.formData.lines = existingLines.map((line, index) => {
                console.log(`📝 Ligne ${index}: matériau ${line.material_id} (${typeof line.material_id}), épaisseur ${line.thickness_mm}`);
                
                // 🆕 GARDER LE TYPE ORIGINAL - PAS DE CONVERSION STRING
                const materialId = line.material_id;
                const thicknessMm = line.thickness_mm;
                
                // Vérifier que le matériau existe
                const materialExists = this.materials.find(m => m.id == materialId);
                console.log(`🔍 Matériau ${materialId} trouvé:`, materialExists ? '✅' : '❌', materialExists);
                
                return {
                    id: line.id,
                    // 🆕 CONSERVATION DU TYPE ORIGINAL
                    material_id: materialId,
                    thickness_mm: thicknessMm,
                    quantity: Number(line.quantity),
                    line_type: line.line_type,
                    sheet_unit_price: Number(line.sheet_unit_price),
                    cutting_fee: Number(line.cutting_fee),
                    laser_time_per_sheet: Number(line.laser_time_per_sheet),

                    // laser_cost_per_second: Number(line.laser_cost_per_second || this.defaults?.laser_cost_per_second || 10),
                    // laser_cost_per_second: Number(line.laser_cost_per_second || this.defaults?.laser_cost_per_second),
                    laser_cost_per_second: Number(line.laser_cost_per_second || this.defaults?.laser_cost_per_second || 0),

                    sheet_subtotal: Number(line.sheet_subtotal),

                    cutting_subtotal: Number(line.cutting_subtotal),
                    laser_subtotal: Number(line.laser_subtotal),
                    line_total: Number(line.line_total),
                    include_sheet_price: Boolean(line.include_sheet_price),
                    
                    // Données DXF
                    existing_dxf_file: line.existing_dxf_file,
                    has_dxf_file: Boolean(line.has_dxf_file),
                    dxf_file: null,
                    dxf_filename: line.dxf_filename || '',
                    laser_time_confirmed: Boolean(line.laser_time_confirmed),
                    
                    // Flags pour modifications DXF
                    delete_existing_dxf: false,
                    replace_existing_dxf: false
                };
            });

            console.log('✅ Lignes chargées et formatées:', this.formData.lines);
        },

        // ========== RECALCUL DES LIGNES ==========
        recalculateAllLines() {
            console.log('🔄 Recalcul de toutes les lignes...');
            
            this.formData.lines.forEach((line, index) => {
                if (line.material_id && line.thickness_mm) {
                    console.log(`🔢 Recalcul ligne ${index}: matériau ${line.material_id}, épaisseur ${line.thickness_mm}`);
                    this.updateLineCalculations(index);
                }
            });
            
            console.log('✅ Recalcul terminé');
        },




        // Mise à jour avec JSON (sans fichiers)
        async updateQuoteWithJson(isDraft, processingToastId) {
            const submitData = {
                client_provides_sheets: this.formData.client_provides_sheets === '1',
                preparation_fee_id: this.formData.preparation_fee_id,
                notes: this.formData.notes,
                lines: this.formData.lines.map(line => ({
                    id: line.id,
                    material_id: line.material_id,
                    thickness_mm: parseFloat(line.thickness_mm),
                    quantity: parseInt(line.quantity),
                    line_type: line.line_type,
                    sheet_unit_price: line.sheet_unit_price,
                    cutting_fee: line.cutting_fee,
                    laser_time_per_sheet: line.laser_time_per_sheet,
                    include_sheet_price: line.include_sheet_price
                }))
            };
            
            if (isDraft) {
                submitData.is_draft = true;
            }

            const response = await fetch('{{ route("quotes.update", $quote) }}', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: JSON.stringify(submitData)
            });

            await this.handleUpdateResponse(response, processingToastId, isDraft);
        },


         // Gérer la réponse de mise à jour (commun aux deux méthodes)
        async handleUpdateResponse(response, processingToastId) {
            if (processingToastId && window.toastManager) {
                window.toastManager.hide(processingToastId);
            }

            const result = await response.json();

            if (response.ok && result.success) {
                console.log('✅ Devis mis à jour avec succès:', result);
                
                let successMessage = result.message || 'Le devis a été mis à jour avec succès.';
                
                if (result.quote) {
                    successMessage += ` (N° ${result.quote.quote_number})`;
                }

                if (typeof showSuccessToast === 'function') {
                    showSuccessToast(
                        'Devis mis à jour ! ✅',
                        successMessage,
                        { duration: 4000 }
                    );
                }
                
                setTimeout(() => {
                    if (result.redirect) {
                        window.location.href = result.redirect;
                    } else {
                        window.location.href = '{{ route("quotes.show", $quote) }}';
                    }
                }, 1500);

            } else {
                console.error('❌ Erreur lors de la mise à jour:', result);
                this.handleValidationErrors(result);
            }
        },


         // Mise à jour avec FormData (pour les fichiers)
        async updateQuoteWithFiles(processingToastId) {
            const formData = new FormData();

            // Méta-données
            formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
            formData.append('_method', 'PUT');
            formData.append('client_provides_sheets', this.formData.client_provides_sheets === '1' ? '1' : '0');
            formData.append('preparation_fee_id', this.formData.preparation_fee_id || '');
            formData.append('notes', this.formData.notes || '');

            // Lignes avec gestion des fichiers
            this.formData.lines.forEach((line, index) => {
                // Données de base de la ligne
                Object.keys(line).forEach(key => {
                    if (['dxf_file', 'existing_dxf_file', 'delete_existing_dxf', 'replace_existing_dxf'].includes(key)) {
                        // Gestion spéciale des fichiers
                        if (key === 'dxf_file' && line[key]) {
                            formData.append(`lines[${index}][${key}]`, line[key]);
                        } else if (key === 'delete_existing_dxf' && line[key]) {
                            formData.append(`lines[${index}][${key}]`, '1');
                        } else if (key === 'replace_existing_dxf' && line[key]) {
                            formData.append(`lines[${index}][${key}]`, '1');
                        }
                    } else if (!['has_dxf_file', 'dxf_filename', 'laser_time_confirmed'].includes(key)) {
                        // Données normales
                        let value = line[key];
                        if (key === 'include_sheet_price') {
                            value = line[key] ? '1' : '0';
                        }
                        if (value !== null && value !== undefined) {
                            formData.append(`lines[${index}][${key}]`, value);
                        }
                    }
                });
            });

            const response = await fetch('{{ route("quotes.update", $quote) }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: formData
            });

            await this.handleUpdateResponse(response, processingToastId);
        },


        // ========== GESTION DES ÉPAISSEURS AVEC RECHERCHE FLEXIBLE ==========
        getAvailableThicknesses(materialId) {
            if (!materialId) return [];
            
            // 🆕 RECHERCHE FLEXIBLE PAR ÉGALITÉ LOOSE (==)
            const materialIdKey = Object.keys(this.availableThicknesses).find(key => key == materialId);
            
            if (materialIdKey && this.availableThicknesses[materialIdKey]) {
                const thicknesses = this.availableThicknesses[materialIdKey];
                
                console.log(`📋 Épaisseurs pour matériau ${materialId}:`, thicknesses);
                
                // Nouveau format avec objets {value, label}
                if (thicknesses.length > 0 && typeof thicknesses[0] === 'object' && 'value' in thicknesses[0]) {
                    return thicknesses.map(thickness => ({
                        ...thickness,
                        value: thickness.value
                    }));
                }
                
                // Ancien format (array de nombres/strings)
                return thicknesses.map(thickness => ({
                    value: thickness,
                    label: thickness + ' mm'
                }));
            }
            
            // Fallback depuis sheetPrices avec recherche flexible
            const priceKey = Object.keys(this.sheetPrices).find(key => key == materialId);
            if (priceKey && this.sheetPrices[priceKey]) {
                return Object.keys(this.sheetPrices[priceKey])
                    .sort((a, b) => parseFloat(a) - parseFloat(b))
                    .map(thickness => ({
                        value: thickness,
                        label: thickness + ' mm'
                    }));
            }
            
            console.warn(`⚠️ Aucune épaisseur trouvée pour le matériau ${materialId}`);
            return [];
        },

        // ========== GESTION DES LIGNES ==========
        addQuoteLine() {
            this.formData.lines.push({
                id: null,
                material_id: '',
                thickness_mm: '',
                quantity: 1,
                line_type: this.formData.client_provides_sheets === '1' ? 'cutting_only' : 'sheet_and_cutting',
                sheet_unit_price: 0,
                cutting_fee: 0,
                laser_time_per_sheet: 0,
                // laser_cost_per_second: this.defaults?.laser_cost_per_second || 10,
                laser_cost_per_second: this.defaults?.laser_cost_per_second || 0,

                sheet_subtotal: 0,
                cutting_subtotal: 0,
                laser_subtotal: 0,
                line_total: 0,
                include_sheet_price: this.formData.client_provides_sheets === '0',
                existing_dxf_file: null,
                dxf_file: null,
                dxf_filename: '',
                has_dxf_file: false,
                delete_existing_dxf: false,
                replace_existing_dxf: false
            });
        },

        removeQuoteLine(index) {
            this.formData.lines.splice(index, 1);
            this.calculateTotals();
        },

        // ========== GESTION DXF ==========
        handleDxfFileUpload(event, index) {
            const file = event.target.files[0];
            if (file) {
                if (file.size > 10 * 1024 * 1024) {
                    if (typeof showErrorToast === 'function') {
                        showErrorToast('Fichier trop volumineux', 'La taille maximale est de 10MB.');
                    }
                    event.target.value = '';
                    return;
                }
                
                if (!file.name.toLowerCase().endsWith('.dxf')) {
                    if (typeof showErrorToast === 'function') {
                        showErrorToast('Format invalide', 'Seuls les fichiers .dxf sont acceptés.');
                    }
                    event.target.value = '';
                    return;
                }
                
                this.formData.lines[index].dxf_file = file;
                this.formData.lines[index].dxf_filename = file.name;
                
                if (this.formData.lines[index].existing_dxf_file) {
                    this.formData.lines[index].replace_existing_dxf = true;
                }
                
                if (typeof showSuccessToast === 'function') {
                    showSuccessToast('Fichier ajouté', `${file.name} prêt pour upload.`);
                }
            } else {
                this.formData.lines[index].dxf_file = null;
                this.formData.lines[index].dxf_filename = '';
                this.formData.lines[index].replace_existing_dxf = false;
            }
        },

         // ========== SOUMISSION UNIFIÉE ==========
        async submitQuoteUpdate(isDraft, processingToastId) {
            const hasFileOperations = this.needsFormData();
            
            if (hasFileOperations) {
                await this.updateQuoteWithFiles(isDraft, processingToastId);
            } else {
                await this.updateQuoteWithJson(isDraft, processingToastId);
            }
        },

        removeExistingDxf(index) {
            const line = this.formData.lines[index];
            if (line.existing_dxf_file) {
                line.delete_existing_dxf = true;
                line.existing_dxf_file = null;
                line.has_dxf_file = false;
                line.dxf_filename = '';
                
                if (typeof showInfoToast === 'function') {
                    showInfoToast('Fichier marqué', 'Le fichier DXF sera supprimé lors de la sauvegarde.');
                }
            }
        },

        // ========== CALCULS AVEC RECHERCHE FLEXIBLE ==========
        updateLineCalculations(index) {
            const line = this.formData.lines[index];
            
            if (!line.material_id || !line.thickness_mm || !line.quantity) {
                return;
            }

            console.log(`🔢 Calcul ligne ${index}: matériau ${line.material_id}, épaisseur ${line.thickness_mm}`);

            // 🆕 RECHERCHE FLEXIBLE DANS LES PRIX
            const materialKey = Object.keys(this.sheetPrices).find(key => key == line.material_id);
            const thicknessKey = materialKey ? Object.keys(this.sheetPrices[materialKey] || {}).find(key => key == line.thickness_mm) : null;

            // Prix de la feuille (seulement si DYM fournit)
            if (this.formData.client_provides_sheets === '0') {
                if (materialKey && thicknessKey) {
                    const sheetPriceData = this.sheetPrices[materialKey][thicknessKey];
                    
                    if (sheetPriceData && typeof sheetPriceData === 'object') {
                        line.sheet_unit_price = sheetPriceData.unit_price || 0;
                    } else {
                        line.sheet_unit_price = sheetPriceData || 0;
                    }
                } else {
                    console.warn(`⚠️ Prix feuille non trouvé pour matériau ${line.material_id}, épaisseur ${line.thickness_mm}`);
                    line.sheet_unit_price = 0;
                }

                line.sheet_subtotal = line.sheet_unit_price * line.quantity;
                line.include_sheet_price = true;
                line.line_type = 'sheet_and_cutting';
            } else {
                line.sheet_unit_price = 0;
                line.sheet_subtotal = 0;
                line.include_sheet_price = false;
                line.line_type = 'cutting_only';
            }

            // 🆕 FORFAIT DE DÉCOUPE AVEC RECHERCHE FLEXIBLE
            const cuttingMaterialKey = Object.keys(this.cuttingFees).find(key => key == line.material_id);
            const cuttingThicknessKey = cuttingMaterialKey ? Object.keys(this.cuttingFees[cuttingMaterialKey] || {}).find(key => key == line.thickness_mm) : null;
            
            if (cuttingMaterialKey && cuttingThicknessKey) {
                line.cutting_fee = this.cuttingFees[cuttingMaterialKey][cuttingThicknessKey] || 0;
            } else {
                console.warn(`⚠️ Forfait découpe non trouvé pour matériau ${line.material_id}, épaisseur ${line.thickness_mm}`);
                line.cutting_fee = 0;
            }
            
            line.cutting_subtotal = line.cutting_fee * line.quantity;

            // Coût laser
            // const laserCost = this.defaults?.laser_cost_per_second || line.laser_cost_per_second || 10;
            const laserCost = this.defaults?.laser_cost_per_second || line.laser_cost_per_second || 0;

            line.laser_subtotal = line.laser_time_per_sheet ? 
                (line.laser_time_per_sheet * laserCost * line.quantity) : 0;

            // Total de la ligne
            line.line_total = line.sheet_subtotal + line.cutting_subtotal + line.laser_subtotal;

            console.log(`✅ Calcul terminé ligne ${index}:`, {
                sheet_unit_price: line.sheet_unit_price,
                cutting_fee: line.cutting_fee,
                line_total: line.line_total
            });

            this.calculateTotals();
        },

        // ========== CALCULS DES TOTAUX ==========
        calculateTotals() {
            const safeNumber = (value) => {
                const num = parseFloat(value);
                return isNaN(num) ? 0 : num;
            };

            this.totals.subtotal_sheets = this.formData.lines.reduce((sum, line) => {
                return sum + safeNumber(line.sheet_subtotal || 0);
            }, 0);
            
            this.totals.subtotal_cutting = this.formData.lines.reduce((sum, line) => {
                return sum + safeNumber(line.cutting_subtotal || 0);
            }, 0);
            
            this.totals.subtotal_laser = this.formData.lines.reduce((sum, line) => {
                return sum + safeNumber(line.laser_subtotal || 0);
            }, 0);
            
            const selectedPrepFee = this.preparationFees.find(p => p.id == this.formData.preparation_fee_id);
            this.totals.preparation_fee_amount = safeNumber(selectedPrepFee?.fee_amount || 0);
            
            this.totals.total_ht = safeNumber(this.totals.subtotal_sheets) + 
                                  safeNumber(this.totals.subtotal_cutting) + 
                                  safeNumber(this.totals.subtotal_laser) + 
                                  safeNumber(this.totals.preparation_fee_amount);
            
            // this.totals.tva_amount = safeNumber(this.totals.total_ht * ((this.defaults?.tva_rate || 18) / 100));
            // this.totals.tva_amount = safeNumber(this.totals.total_ht * ((this.defaults?.tva_rate) / 100));
            // this.totals.total_ttc = safeNumber(this.totals.total_ht) + safeNumber(this.totals.tva_amount);

            this.totals.tva_amount = safeNumber(this.totals.total_ht * ((this.defaults?.tva_rate) / 100));
            this.totals.total_ttc = safeNumber(this.totals.total_ht) + safeNumber(this.totals.tva_amount);
        },

        // ========== VALIDATION ==========
        canUpdateQuote() {
            return this.formData.client_provides_sheets && 
                   this.formData.selectedClient && 
                   this.formData.lines.length > 0 &&
                   this.formData.lines.every(line => line.material_id && line.thickness_mm && line.quantity > 0);
        },

        // ========== UTILITAIRES ==========
        formatCurrency(amount) {
            return new Intl.NumberFormat('fr-FR', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            }).format(amount || 0) + ' FCFA';
        },

        needsFormData() {
            return this.formData.lines.some(line => 
                line.dxf_file || line.delete_existing_dxf || line.replace_existing_dxf
            );
        },

        // ========== ACTIONS (VERSION SIMPLIFIÉE POUR TEST) ==========
       async saveDraft() {
            if (this.formData.lines.length === 0) {
                if (typeof showWarningToast === 'function') {
                    showWarningToast('Brouillon vide', 'Ajoutez au moins une ligne avant de sauvegarder.');
                }
                return;
            }

            if (this.isSubmitting) return;
            this.isSubmitting = true;

            let processingToastId = null;
            if (typeof showInfoToast === 'function') {
                processingToastId = showInfoToast(
                    'Sauvegarde en cours...',
                    'Création du brouillon, veuillez patienter.',
                    { autoClose: false }
                );
            }

            try {
                await this.submitQuoteUpdate(true, processingToastId);
            } catch (error) {
                console.error('🚨 Erreur sauvegarde brouillon:', error);
                if (processingToastId && window.toastManager) {
                    window.toastManager.hide(processingToastId);
                }
                if (typeof showErrorToast === 'function') {
                    showErrorToast('Erreur de sauvegarde', 'Impossible de sauvegarder le brouillon.');
                }
            } finally {
                this.isSubmitting = false;
            }
        },

        previewQuote() {
            console.log('Prévisualisation...');
            if (typeof showInfoToast === 'function') {
                showInfoToast('Aperçu', 'Fonction à implémenter.');
            }
        },

        // async updateQuote() {
        //     console.log('Mise à jour du devis...');
        //     if (typeof showInfoToast === 'function') {
        //         showInfoToast('Update', 'Fonction à implémenter.');
        //     }
        // },
          async updateQuote() {
            if (!this.canUpdateQuote()) {
                if (typeof showWarningToast === 'function') {
                    showWarningToast(
                        'Formulaire incomplet',
                        'Veuillez remplir tous les champs obligatoires avant de soumettre.'
                    );
                }
                return;
            }

            if (this.isSubmitting) {
                if (typeof showInfoToast === 'function') {
                    showInfoToast('Traitement en cours', 'Veuillez patienter...');
                }
                return;
            }

            this.isSubmitting = true;
            
            let processingToastId = null;
            if (typeof showInfoToast === 'function') {
                processingToastId = showInfoToast(
                    'Mise à jour en cours...',
                    'Traitement de votre devis, veuillez patienter.',
                    { autoClose: false }
                );
            }
            
            try {
                // Détecter si FormData est nécessaire
                const hasFileOperations = this.needsFormData();
                
                if (hasFileOperations) {
                    await this.updateQuoteWithFiles(processingToastId);
                } else {
                    await this.updateQuoteWithJson(processingToastId);
                }
                
            } catch (error) {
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
                
                if (typeof showErrorToast === 'function') {
                    showErrorToast(errorTitle, errorMessage, {
                        duration: 10000
                    });
                }
                
            } finally {
                this.isSubmitting = false;
            }
        },

































        forcePreselection() {
    console.log('🔧 Forçage présélection...');
    this.formData.lines.forEach((line, index) => {
        console.log(`Ligne ${index}:`, line.material_id, typeof line.material_id);
        
        // Forcer la correspondance
        const material = this.materials.find(m => m.id == line.material_id);
        if (material) {
            console.log(`✅ Matériau trouvé:`, material);
            // Forcer la valeur
            line.material_id = material.id;
        }
    });
},
    }
}

// Injection des données backend
window.backendData = {
   materials: {!! json_encode($materials ?? []) !!},
   preparationFees: {!! json_encode($preparationFees ?? []) !!},
   sheetPrices: {!! json_encode($sheetPrices ?? (object)[]) !!},
   cuttingFees: {!! json_encode($cuttingFees ?? (object)[]) !!},
   availableThicknesses: {!! json_encode($availableThicknesses ?? (object)[]) !!},
   defaults: {!! json_encode($defaults ?? []) !!}
};

console.log('🚀 Données injectées depuis le backend pour édition:', window.backendData);

// 🆕 DIAGNOSTIC DE PRÉSÉLECTION
document.addEventListener('DOMContentLoaded', function() {
   setTimeout(() => {
       console.group('🔍 DIAGNOSTIC PRÉSÉLECTION MATÉRIAUX');
       
       const materials = window.backendData?.materials || [];
       const lines = @json($quoteLinesWithDxf ?? []);
       
       console.log('📋 Matériaux disponibles:', materials.map(m => ({ 
           id: m.id, 
           type: typeof m.id, 
           name: m.name 
       })));
       
       lines.forEach((line, index) => {
           console.log(`📝 Ligne ${index}:`, {
               material_id: line.material_id,
               material_id_type: typeof line.material_id,
               thickness_mm: line.thickness_mm,
               thickness_type: typeof line.thickness_mm
           });
           
           const materialFound = materials.find(m => m.id == line.material_id);
           console.log(`🔍 Matériau trouvé pour ligne ${index}:`, materialFound ? '✅' : '❌', materialFound);
       });
       
       console.groupEnd();
   }, 1000);
});
</script>
@endsection