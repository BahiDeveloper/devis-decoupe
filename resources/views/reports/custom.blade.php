{{-- resources/views/reports/custom.blade.php --}}
@extends('layouts.app')

@section('title', 'Rapports Personnalisés')
@section('meta_description', 'Constructeur de rapports personnalisés - DYM Manufacture')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Rapports', 'url' => route('reports.index')],
        ['label' => 'Personnalisés', 'url' => '#']
    ];
@endphp

@push('head-scripts')
<style>
    .builder-container {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 16px;
        box-shadow: 0 4px 25px -2px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
    }
    
    .dark .builder-container {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }
    
    .step-container {
        transition: all 0.5s ease;
        transform: translateX(0);
    }
    
    .step-container.hidden {
        transform: translateX(100px);
        opacity: 0;
        pointer-events: none;
    }
    
    .step-indicator {
        transition: all 0.3s ease;
    }
    
    .step-indicator.active {
        background: linear-gradient(45deg, #3b82f6, #8b5cf6);
        color: white;
        transform: scale(1.1);
    }
    
    .step-indicator.completed {
        background: linear-gradient(45deg, #10b981, #059669);
        color: white;
    }
    
    .metric-selector {
        transition: all 0.3s ease;
        border: 2px solid transparent;
        cursor: pointer;
    }
    
    .metric-selector:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        border-color: #3b82f6;
    }
    
    .metric-selector.selected {
        border-color: #3b82f6;
        background: linear-gradient(145deg, #dbeafe 0%, #bfdbfe 100%);
    }
    
    .dark .metric-selector.selected {
        background: linear-gradient(145deg, #1e3a8a 0%, #1e40af 100%);
        color: white;
    }
    
    .filter-builder {
        background: linear-gradient(145deg, #f8fafc 0%, #e2e8f0 100%);
        border-radius: 12px;
        transition: all 0.3s ease;
    }
    
    .dark .filter-builder {
        background: linear-gradient(145deg, #374151 0%, #1f2937 100%);
    }
    
    .filter-rule {
        transition: all 0.3s ease;
        position: relative;
    }
    
    .filter-rule:hover {
        transform: translateX(4px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }
    
    .preview-container {
        background: linear-gradient(145deg, #f8fafc 0%, #e2e8f0 100%);
        border-radius: 12px;
        min-height: 400px;
        position: relative;
        overflow: hidden;
    }
    
    .dark .preview-container {
        background: linear-gradient(145deg, #374151 0%, #1f2937 100%);
    }
    
    .chart-preview {
        transition: all 0.5s ease;
    }
    
    .loading-spinner {
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    
    .visualization-option {
        transition: all 0.3s ease;
        cursor: pointer;
        border: 2px solid transparent;
    }
    
    .visualization-option:hover {
        transform: scale(1.05);
        border-color: #8b5cf6;
    }
    
    .visualization-option.selected {
        border-color: #8b5cf6;
        background: linear-gradient(145deg, #f3e8ff 0%, #e9d5ff 100%);
    }
    
    .dark .visualization-option.selected {
        background: linear-gradient(145deg, #581c87 0%, #6b21a8 100%);
        color: white;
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
    
    .progress-bar {
        background: linear-gradient(90deg, #3b82f6, #8b5cf6, #06b6d4);
        height: 4px;
        border-radius: 2px;
        transition: width 0.5s ease;
    }
    
    .drag-zone {
        border: 2px dashed #d1d5db;
        border-radius: 8px;
        transition: all 0.3s ease;
    }
    
    .drag-zone.dragover {
        border-color: #3b82f6;
        background-color: rgba(59, 130, 246, 0.05);
    }
    
    .metric-tag {
        background: linear-gradient(45deg, #f59e0b, #d97706);
        color: white;
        padding: 0.25rem 0.75rem;
        border-radius: 1rem;
        font-size: 0.75rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        transition: all 0.2s ease;
    }
    
    .metric-tag:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
    }
</style>
@endpush

@section('content')
<div class="space-y-8" x-data="customReportBuilder()" x-init="init()">
    
    {{-- Header avec progression --}}
    <div class="builder-container p-8 animate-slide-in">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Constructeur de Rapports</h1>
                <p class="text-gray-600 dark:text-gray-400">
                    Créez des rapports sur mesure selon vos besoins spécifiques
                </p>
            </div>
            
            <div class="mt-4 lg:mt-0 flex items-center space-x-4">
                {{-- Sauvegarde --}}
                <button @click="saveReport()" 
                        :disabled="!canSave"
                        :class="canSave ? 'bg-green-600 hover:bg-green-700' : 'bg-gray-400 cursor-not-allowed'"
                        class="flex items-center space-x-2 px-4 py-2 text-white rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3-3m0 0l-3 3m3-3v12"></path>
                    </svg>
                    <span>Sauvegarder</span>
                </button>
                
                {{-- Génération --}}
                <button @click="generateReport()" 
                        :disabled="!canGenerate"
                        :class="canGenerate ? 'bg-blue-600 hover:bg-blue-700' : 'bg-gray-400 cursor-not-allowed'"
                        class="flex items-center space-x-2 px-4 py-2 text-white rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 00-2 2h2a2 2 0 002-2V9a2 2 0 00-2-2V5a2 2 0 00-2-2h-2a2 2 0 00-2 2v6"></path>
                    </svg>
                    <span>Générer</span>
                </button>
            </div>
        </div>
        
        {{-- Indicateurs d'étapes --}}
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center space-x-4">
                <template x-for="(step, index) in steps" :key="index">
                    <div class="flex items-center">
                        <div class="step-indicator w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold border-2 border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400"
                             :class="{
                                'active': currentStep === index,
                                'completed': currentStep > index
                             }"
                             x-text="index + 1"></div>
                        <div class="ml-3 hidden sm:block">
                            <div class="text-sm font-medium text-gray-900 dark:text-white" x-text="step.title"></div>
                            <div class="text-xs text-gray-500 dark:text-gray-400" x-text="step.description"></div>
                        </div>
                        <div x-show="index < steps.length - 1" class="ml-4 w-16 h-1 bg-gray-200 dark:bg-gray-700 rounded">
                            <div class="h-full bg-blue-500 rounded transition-all duration-300" 
                                 :style="`width: ${currentStep > index ? 100 : 0}%`"></div>
                        </div>
                    </div>
                </template>
            </div>
            
            {{-- Barre de progression globale --}}
            <div class="w-32 bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                <div class="progress-bar" :style="`width: ${(currentStep / (steps.length - 1)) * 100}%`"></div>
            </div>
        </div>
    </div>

    {{-- Contenu des étapes --}}
    <div class="builder-container p-8 fade-in-delayed">
        
        {{-- Étape 1: Configuration de base --}}
        <div x-show="currentStep === 0" class="step-container">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Configuration de Base</h2>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                {{-- Informations générales --}}
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Informations Générales</h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Titre du rapport
                            </label>
                            <input type="text" 
                                   x-model="reportConfig.title"
                                   placeholder="Exemple: Rapport des ventes mensuelles"
                                   class="block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Description
                            </label>
                            <textarea x-model="reportConfig.description"
                                      rows="3"
                                      placeholder="Décrivez l'objectif de ce rapport..."
                                      class="block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Catégorie
                            </label>
                            <select x-model="reportConfig.category"
                                    class="block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">Sélectionner une catégorie</option>
                                <option value="financial">Financier</option>
                                <option value="sales">Commercial</option>
                                <option value="operations">Opérationnel</option>
                                <option value="clients">Clients</option>
                                <option value="materials">Matériaux</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                {{-- Période de données --}}
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Période de Données</h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Type de période
                            </label>
                            <select x-model="reportConfig.period.type"
                                    @change="updatePeriodDates()"
                                    class="block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="last_7_days">7 derniers jours</option>
                                <option value="last_30_days">30 derniers jours</option>
                                <option value="last_90_days">90 derniers jours</option>
                                <option value="last_year">Dernière année</option>
                                <option value="current_month">Mois en cours</option>
                                <option value="current_year">Année en cours</option>
                                <option value="custom">Période personnalisée</option>
                            </select>
                        </div>
                        
                        <div x-show="reportConfig.period.type === 'custom'" x-transition class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Date de début
                                </label>
                                <input type="date" 
                                       x-model="reportConfig.period.start_date"
                                       class="block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Date de fin
                                </label>
                                <input type="date" 
                                       x-model="reportConfig.period.end_date"
                                       class="block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        {{-- Aperçu de la période --}}
                        <div class="p-4 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-700 rounded-lg">
                            <div class="flex items-center space-x-2">
                                <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <span class="text-sm font-medium text-blue-900 dark:text-blue-200">Période sélectionnée:</span>
                            </div>
                            <div class="mt-1 text-sm text-blue-800 dark:text-blue-300" x-text="getPeriodDescription()"></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="flex justify-end mt-8">
                <button @click="nextStep()" 
                        :disabled="!isStep0Valid()"
                        :class="isStep0Valid() ? 'bg-blue-600 hover:bg-blue-700' : 'bg-gray-400 cursor-not-allowed'"
                        class="px-6 py-3 text-white rounded-lg transition-colors">
                    Étape suivante
                </button>
            </div>
        </div>
        
        {{-- Étape 2: Sélection des métriques --}}
        <div x-show="currentStep === 1" class="step-container">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Sélection des Métriques</h2>
            
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                {{-- Catégories de métriques --}}
                <div class="lg:col-span-2">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Métriques Disponibles</h3>
                    <div class="space-y-6">
                        <template x-for="category in availableMetrics" :key="category.name">
                            <div>
                                <h4 class="text-md font-medium text-gray-900 dark:text-white mb-3" x-text="category.label"></h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <template x-for="metric in category.metrics" :key="metric.key">
                                        <div class="metric-selector p-4 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800"
                                             :class="{'selected': isMetricSelected(metric.key)}"
                                             @click="toggleMetric(metric)">
                                            <div class="flex items-center justify-between">
                                                <div>
                                                    <h5 class="font-medium text-gray-900 dark:text-white" x-text="metric.label"></h5>
                                                    <p class="text-xs text-gray-600 dark:text-gray-400 mt-1" x-text="metric.description"></p>
                                                </div>
                                                <div class="ml-3">
                                                    <svg x-show="isMetricSelected(metric.key)" class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                    </svg>
                                                    <svg x-show="!isMetricSelected(metric.key)" class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                                    </svg>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
                
                {{-- Métriques sélectionnées --}}
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                        Métriques Sélectionnées (<span x-text="reportConfig.metrics.length"></span>)
                    </h3>
                    <div class="drag-zone p-4 min-h-48"
                         :class="{'dragover': isDragging}">
                        <template x-for="(metric, index) in reportConfig.metrics" :key="metric.key">
                            <div class="metric-tag mb-2 mr-2 cursor-move"
                                 draggable="true"
                                 @dragstart="startDrag(index)"
                                 @dragend="endDrag()">
                                <span x-text="metric.label"></span>
                                <button @click="removeMetric(index)" class="ml-2 text-white hover:text-red-200">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                </button>
                            </div>
                        </template>
                        
                        <div x-show="reportConfig.metrics.length === 0" class="text-center py-8">
                            <svg class="w-12 h-12 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                            <p class="text-gray-500 dark:text-gray-400">Sélectionnez des métriques</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="flex justify-between mt-8">
                <button @click="previousStep()" 
                        class="px-6 py-3 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Étape précédente
                </button>
                <button @click="nextStep()" 
                        :disabled="!isStep1Valid()"
                        :class="isStep1Valid() ? 'bg-blue-600 hover:bg-blue-700' : 'bg-gray-400 cursor-not-allowed'"
                        class="px-6 py-3 text-white rounded-lg transition-colors">
                    Étape suivante
                </button>
            </div>
        </div>
        
        {{-- Étape 3: Filtres --}}
        <div x-show="currentStep === 2" class="step-container">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Configuration des Filtres</h2>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                {{-- Constructeur de filtres --}}
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Règles de Filtrage</h3>
                    <div class="filter-builder p-6">
                        <template x-for="(filter, index) in reportConfig.filters" :key="index">
                            <div class="filter-rule p-4 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 mb-4">
                                <div class="grid grid-cols-3 gap-4 items-center">
                                    <select x-model="filter.field" 
                                            class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        <option value="">Choisir un champ</option>
                                        <option value="client_type">Type de client</option>
                                        <option value="quote_status">Statut devis</option>
                                        <option value="material_type">Type de matériau</option>
                                        <option value="amount_range">Montant</option>
                                        <option value="date_range">Date</option>
                                        <option value="user_id">Commercial</option>
                                    </select>
                                    
                                    <select x-model="filter.operator"
                                            class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        <option value="equals">Égal à</option>
                                        <option value="not_equals">Différent de</option>
                                        <option value="contains">Contient</option>
                                        <option value="greater_than">Supérieur à</option>
                                        <option value="less_than">Inférieur à</option>
                                        <option value="between">Entre</option>
                                    </select>
                                    
                                    <div class="flex items-center space-x-2">
                                        <input type="text" 
                                               x-model="filter.value"
                                               placeholder="Valeur"
                                               class="flex-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        <button @click="removeFilter(index)" 
                                                class="text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-200">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </template>
                        
                        <button @click="addFilter()" 
                                class="w-full p-4 border-2 border-dashed border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 rounded-lg hover:border-blue-500 hover:text-blue-600 transition-colors">
                            <svg class="w-5 h-5 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                            Ajouter un filtre
                        </button>
                    </div>
                </div>
                
                {{-- Aperçu des filtres --}}
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Aperçu des Filtres</h3>
                    <div class="p-6 bg-gray-50 dark:bg-gray-800 rounded-lg">
                        <template x-for="(filter, index) in reportConfig.filters" :key="index">
                            <div x-show="filter.field && filter.operator && filter.value" 
                                 class="mb-3 p-3 bg-white dark:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600">
                                <div class="flex items-center space-x-2 text-sm">
                                    <span class="font-medium text-gray-900 dark:text-white" x-text="getFieldLabel(filter.field)"></span>
                                    <span class="text-gray-500 dark:text-gray-400" x-text="getOperatorLabel(filter.operator)"></span>
                                    <span class="font-medium text-blue-600 dark:text-blue-400" x-text="filter.value"></span>
                                </div>
                            </div>
                        </template>
                        
                        <div x-show="getValidFilters().length === 0" class="text-center py-8">
                            <svg class="w-12 h-12 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                            </svg>
                            <p class="text-gray-500 dark:text-gray-400">Aucun filtre configuré</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="flex justify-between mt-8">
                <button @click="previousStep()" 
                        class="px-6 py-3 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Étape précédente
                </button>
                <button @click="nextStep()" 
                        class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                    Étape suivante
                </button>
            </div>
        </div>
        
        {{-- Étape 4: Visualisation --}}
        <div x-show="currentStep === 3" class="step-container">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Type de Visualisation</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <template x-for="vizType in visualizationTypes" :key="vizType.key">
                    <div class="visualization-option p-6 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800"
                         :class="{'selected': reportConfig.visualization === vizType.key}"
                         @click="reportConfig.visualization = vizType.key">
                        <div class="text-center">
                            <div class="w-16 h-16 mx-auto mb-4 flex items-center justify-center bg-gray-100 dark:bg-gray-700 rounded-lg">
                                <svg class="w-8 h-8 text-gray-600 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path x-show="vizType.key === 'table'" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10V9a2 2 0 012-2h2a2 2 0 012 2v8a2 2 0 01-2 2H9z"></path>
                                    <path x-show="vizType.key === 'chart'" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 00-2 2h2a2 2 0 002-2V9a2 2 0 00-2-2V5a2 2 0 00-2-2h-2a2 2 0 00-2 2v6"></path>
                                    <path x-show="vizType.key === 'mixed'" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"></path>
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2" x-text="vizType.label"></h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400" x-text="vizType.description"></p>
                        </div>
                    </div>
                </template>
            </div>
            
            <div class="flex justify-between">
                <button @click="previousStep()" 
                        class="px-6 py-3 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Étape précédente
                </button>
                <button @click="nextStep()" 
                        :disabled="!reportConfig.visualization"
                        :class="reportConfig.visualization ? 'bg-blue-600 hover:bg-blue-700' : 'bg-gray-400 cursor-not-allowed'"
                        class="px-6 py-3 text-white rounded-lg transition-colors">
                    Aperçu
                </button>
            </div>
        </div>
        
        {{-- Étape 5: Aperçu --}}
        <div x-show="currentStep === 4" class="step-container">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Aperçu du Rapport</h2>
            
            <div class="preview-container p-6">
                <div x-show="isGeneratingPreview" class="flex items-center justify-center h-64">
                    <div class="text-center">
                        <div class="loading-spinner w-12 h-12 border-4 border-blue-600 border-t-transparent rounded-full mx-auto mb-4"></div>
                        <p class="text-gray-600 dark:text-gray-400">Génération de l'aperçu...</p>
                    </div>
                </div>
                
                <div x-show="!isGeneratingPreview" class="chart-preview">
                    {{-- Contenu de l'aperçu généré dynamiquement --}}
                    <div id="previewContent" class="w-full h-96"></div>
                </div>
            </div>
            
            <div class="flex justify-between mt-8">
                <button @click="previousStep()" 
                        class="px-6 py-3 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Modifier
                </button>
                <div class="space-x-4">
                    <button @click="saveReport()" 
                            class="px-6 py-3 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                        Sauvegarder
                    </button>
                    <button @click="generateFinalReport()" 
                            class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                        Générer Rapport Final
                    </button>
                </div>
            </div>
        </div>
    </div>
    
</div>

{{-- Script Alpine.js --}}
<script>
function customReportBuilder() {
    return {
        currentStep: 0,
        isGeneratingPreview: false,
        isDragging: false,
        
        steps: [
            { title: 'Configuration', description: 'Informations de base' },
            { title: 'Métriques', description: 'Données à analyser' },
            { title: 'Filtres', description: 'Critères de sélection' },
            { title: 'Visualisation', description: 'Mode d\'affichage' },
            { title: 'Aperçu', description: 'Résultat final' }
        ],
        
        reportConfig: {
            title: '',
            description: '',
            category: '',
            period: {
                type: 'last_30_days',
                start_date: '',
                end_date: ''
            },
            metrics: [],
            filters: [],
            visualization: ''
        },
        
        availableMetrics: [
            {
                name: 'financial',
                label: 'Métriques Financières',
                metrics: [
                    { key: 'total_revenue', label: 'Chiffre d\'Affaires', description: 'CA total confirmé' },
                    { key: 'pending_revenue', label: 'CA En Attente', description: 'CA des devis en cours' },
                    { key: 'average_quote_value', label: 'Valeur Moyenne', description: 'Valeur moyenne par devis' },
                    { key: 'profit_margin', label: 'Marge Bénéficiaire', description: 'Pourcentage de marge' }
                ]
            },
            {
                name: 'sales',
                label: 'Métriques Commerciales',
                metrics: [
                    { key: 'total_quotes', label: 'Nombre de Devis', description: 'Devis créés dans la période' },
                    { key: 'accepted_quotes', label: 'Devis Acceptés', description: 'Devis validés par les clients' },
                    { key: 'conversion_rate', label: 'Taux de Conversion', description: 'Pourcentage de devis acceptés' },
                    { key: 'quotes_by_status', label: 'Répartition Statuts', description: 'Distribution par statut' }
                ]
            },
            {
                name: 'clients',
                label: 'Métriques Clients',
                metrics: [
                    { key: 'total_clients', label: 'Nombre de Clients', description: 'Clients actifs' },
                    { key: 'new_clients', label: 'Nouveaux Clients', description: 'Clients acquis dans la période' },
                    { key: 'client_retention', label: 'Taux de Rétention', description: 'Fidélisation client' },
                    { key: 'top_clients', label: 'Top Clients', description: 'Clients les plus profitables' }
                ]
            }
        ],
        
        visualizationTypes: [
            { key: 'table', label: 'Tableau', description: 'Données sous forme de tableau' },
            { key: 'chart', label: 'Graphique', description: 'Visualisation graphique' },
            { key: 'mixed', label: 'Mixte', description: 'Tableaux et graphiques' }
        ],
        
        init() {
            this.updatePeriodDates();
        },
        
        // Navigation entre étapes
        nextStep() {
            if (this.currentStep < this.steps.length - 1) {
                this.currentStep++;
                if (this.currentStep === 4) {
                    this.generatePreview();
                }
            }
        },
        
        previousStep() {
            if (this.currentStep > 0) {
                this.currentStep--;
            }
        },
        
        // Validation des étapes
        isStep0Valid() {
            return this.reportConfig.title.trim() !== '' && this.reportConfig.category !== '';
        },
        
        isStep1Valid() {
            return this.reportConfig.metrics.length > 0;
        },
        
        // Gestion de la période
        updatePeriodDates() {
            const now = new Date();
            const today = now.toISOString().split('T')[0];
            
            switch(this.reportConfig.period.type) {
                case 'last_7_days':
                    this.reportConfig.period.start_date = new Date(now.getTime() - 7 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];
                    this.reportConfig.period.end_date = today;
                    break;
                case 'last_30_days':
                    this.reportConfig.period.start_date = new Date(now.getTime() - 30 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];
                    this.reportConfig.period.end_date = today;
                    break;
                case 'last_90_days':
                    this.reportConfig.period.start_date = new Date(now.getTime() - 90 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];
                    this.reportConfig.period.end_date = today;
                    break;
                case 'last_year':
                    this.reportConfig.period.start_date = new Date(now.getFullYear() - 1, now.getMonth(), now.getDate()).toISOString().split('T')[0];
                    this.reportConfig.period.end_date = today;
                    break;
                case 'current_month':
                    this.reportConfig.period.start_date = new Date(now.getFullYear(), now.getMonth(), 1).toISOString().split('T')[0];
                    this.reportConfig.period.end_date = today;
                    break;
                case 'current_year':
                    this.reportConfig.period.start_date = new Date(now.getFullYear(), 0, 1).toISOString().split('T')[0];
                    this.reportConfig.period.end_date = today;
                    break;
            }
        },
        
        getPeriodDescription() {
            const start = new Date(this.reportConfig.period.start_date);
            const end = new Date(this.reportConfig.period.end_date);
            const days = Math.ceil((end - start) / (1000 * 60 * 60 * 24));
            
            return `Du ${start.toLocaleDateString('fr-FR')} au ${end.toLocaleDateString('fr-FR')} (${days} jours)`;
        },
        
        // Gestion des métriques
        isMetricSelected(key) {
            return this.reportConfig.metrics.some(m => m.key === key);
        },
        
        toggleMetric(metric) {
            const index = this.reportConfig.metrics.findIndex(m => m.key === metric.key);
            if (index >= 0) {
                this.reportConfig.metrics.splice(index, 1);
            } else {
                this.reportConfig.metrics.push(metric);
            }
        },
        
        removeMetric(index) {
            this.reportConfig.metrics.splice(index, 1);
        },
        
        // Gestion des filtres
        addFilter() {
            this.reportConfig.filters.push({
                field: '',
                operator: 'equals',
                value: ''
            });
        },
        
        removeFilter(index) {
            this.reportConfig.filters.splice(index, 1);
        },
        
        getValidFilters() {
            return this.reportConfig.filters.filter(f => f.field && f.operator && f.value);
        },
        
        getFieldLabel(field) {
            const labels = {
                'client_type': 'Type de client',
                'quote_status': 'Statut devis',
                'material_type': 'Type de matériau',
                'amount_range': 'Montant',
                'date_range': 'Date',
                'user_id': 'Commercial'
            };
            return labels[field] || field;
        },
        
        getOperatorLabel(operator) {
            const labels = {
                'equals': 'égal à',
                'not_equals': 'différent de',
                'contains': 'contient',
                'greater_than': 'supérieur à',
                'less_than': 'inférieur à',
                'between': 'entre'
            };
            return labels[operator] || operator;
        },
        
        // Drag & Drop
        startDrag(index) {
            this.isDragging = true;
            this.draggedIndex = index;
        },
        
        endDrag() {
            this.isDragging = false;
            this.draggedIndex = null;
        },
        
        // Génération d'aperçu
        generatePreview() {
            this.isGeneratingPreview = true;
            
            // Simuler la génération d'aperçu
            setTimeout(() => {
                this.isGeneratingPreview = false;
                this.renderPreview();
            }, 2000);
        },
        
        renderPreview() {
            const container = document.getElementById('previewContent');
            if (!container) return;
            
            let html = `<div class="bg-white dark:bg-gray-800 rounded-lg p-6">`;
            html += `<h3 class="text-xl font-bold text-gray-900 dark:text-white mb-4">${this.reportConfig.title}</h3>`;
            html += `<p class="text-gray-600 dark:text-gray-400 mb-6">${this.reportConfig.description}</p>`;
            
            if (this.reportConfig.visualization === 'table') {
                html += this.generateTablePreview();
            } else if (this.reportConfig.visualization === 'chart') {
                html += this.generateChartPreview();
            } else {
                html += this.generateMixedPreview();
            }
            
            html += `</div>`;
            container.innerHTML = html;
        },
        
        generateTablePreview() {
            return `
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                ${this.reportConfig.metrics.map(m => `<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">${m.label}</th>`).join('')}
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr><td colspan="${this.reportConfig.metrics.length}" class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">Données d'exemple - Aperçu</td></tr>
                        </tbody>
                    </table>
                </div>
            `;
        },
        
        generateChartPreview() {
            return `
                <div class="h-64 bg-gray-100 dark:bg-gray-700 rounded-lg flex items-center justify-center">
                    <div class="text-center">
                        <svg class="w-16 h-16 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 00-2 2h2a2 2 0 002-2V9a2 2 0 00-2-2V5a2 2 0 00-2-2h-2a2 2 0 00-2 2v6"></path>
                        </svg>
                        <p class="text-gray-500 dark:text-gray-400">Graphique généré avec les métriques sélectionnées</p>
                    </div>
                </div>
            `;
        },
        
        generateMixedPreview() {
            return `
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div>${this.generateTablePreview()}</div>
                    <div>${this.generateChartPreview()}</div>
                </div>
            `;
        },
        
        // Actions principales
        get canSave() {
            return this.reportConfig.title && this.reportConfig.metrics.length > 0;
        },
        
        get canGenerate() {
            return this.canSave && this.reportConfig.visualization;
        },
        
        saveReport() {
            if (!this.canSave) return;
            
            const reportData = {
                title: this.reportConfig.title,
                description: this.reportConfig.description,
                category: this.reportConfig.category,
                metrics: this.reportConfig.metrics.map(m => m.key),
                filters: this.getValidFilters(),
                visualization: this.reportConfig.visualization,
                period: this.reportConfig.period
            };
            
            // Sauvegarder le rapport
            fetch('/reports/custom', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(reportData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (window.showNotification) {
                        window.showNotification('success', 'Rapport sauvegardé avec succès');
                    }
                } else {
                    if (window.showNotification) {
                        window.showNotification('error', data.message);
                    }
                }
            })
            .catch(error => {
                console.error('Erreur sauvegarde:', error);
                if (window.showNotification) {
                    window.showNotification('error', 'Erreur lors de la sauvegarde');
                }
            });
        },
        
        generateReport() {
            this.generateFinalReport();
        },
        
        generateFinalReport() {
            if (!this.canGenerate) return;
            
            if (confirm('Voulez-vous générer le rapport final ?')) {
                // Rediriger vers la page de génération du rapport
                const params = new URLSearchParams();
                params.set('config', JSON.stringify(this.reportConfig));
                window.open(`/reports/generate?${params.toString()}`, '_blank');
            }
        }
    }
}
</script>
@endsection