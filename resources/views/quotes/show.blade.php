{{-- 
    Vue: Affichage détaillé d'un devis
    Fichier: resources/views/quotes/show.blade.php
    
    Description: Vue complète d'un devis avec toutes ses informations
    Fonctionnalités:
    - Informations devis et client
    - Lignes avec détails tarification
    - Actions selon statut
    - Historique modifications
    - Fichiers DXF
--}}

@extends('layouts.app')

@section('title', "Devis {$quote->quote_number}")
@section('meta_description', "Détails du devis {$quote->quote_number} pour {$quote->client->company_name}")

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
    
    .status-badge {
        @apply inline-flex items-center px-3 py-1 rounded-full text-sm font-medium;
    }
    
    .status-brouillon { @apply bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300; }
    .status-provisoire { @apply bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300; }
    .status-en_attente_dxf { @apply bg-orange-100 text-orange-800 dark:bg-orange-900/20 dark:text-orange-300; }
    .status-en_attente_temps { @apply bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300; }
    .status-definitif { @apply bg-purple-100 text-purple-800 dark:bg-purple-900/20 dark:text-purple-300; }
    .status-envoye { @apply bg-indigo-100 text-indigo-800 dark:bg-indigo-900/20 dark:text-indigo-300; }
    .status-accepte { @apply bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300; }
    .status-refuse { @apply bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300; }
    .status-expire { @apply bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400; }
    .status-annule { @apply bg-red-100 text-red-600 dark:bg-red-900/20 dark:text-red-400; }
    
    .action-button {
        @apply inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg transition-all duration-200;
    }
    
    .btn-primary { @apply bg-blue-600 hover:bg-blue-700 text-white shadow-lg hover:shadow-xl; }
    .btn-success { @apply bg-green-600 hover:bg-green-700 text-white shadow-lg hover:shadow-xl; }
    .btn-warning { @apply bg-yellow-500 hover:bg-yellow-600 text-white shadow-lg hover:shadow-xl; }
    .btn-danger { @apply bg-red-600 hover:bg-red-700 text-white shadow-lg hover:shadow-xl; }
    .btn-secondary { @apply bg-gray-600 hover:bg-gray-700 text-white shadow-lg hover:shadow-xl; }
    .btn-outline { @apply border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700; }
</style>
@endpush

@section('content')
<div class="max-w-7xl mx-auto space-y-6" x-data="quoteViewer()" x-init="init()">
    
    {{-- Alertes --}}
    {{-- @if(isset($alerts) && count($alerts) > 0)
        <div class="space-y-2">
            @foreach($alerts as $alert)
                <div class="glass-morphism rounded-lg p-4 border-l-4 
                     @if($alert['type'] === 'error') border-red-500 bg-red-50 dark:bg-red-900/20
                     @elseif($alert['type'] === 'warning') border-orange-500 bg-orange-50 dark:bg-orange-900/20
                     @else border-blue-500 bg-blue-50 dark:bg-blue-900/20
                     @endif">
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            @if($alert['type'] === 'error')
                                <svg class="w-5 h-5 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                </svg>
                            @elseif($alert['type'] === 'warning')
                                <svg class="w-5 h-5 text-orange-500" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                </svg>
                            @else
                                <svg class="w-5 h-5 text-blue-500" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                                </svg>
                            @endif
                        </div>
                        <div class="ml-3">
                            <p class="text-sm @if($alert['type'] === 'error') text-red-800 dark:text-red-200 @elseif($alert['type'] === 'warning') text-orange-800 dark:text-orange-200 @else text-blue-800 dark:text-blue-200 @endif">
                                {{ $alert['message'] }}
                            </p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif --}}

    {{-- Header du devis --}}
    <div class="glass-morphism rounded-xl overflow-hidden">
        <div class="bg-gradient-to-r from-blue-600 via-purple-600 to-blue-800 p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <div class="flex items-center space-x-4">
                        <div class="p-3 bg-white/20 rounded-lg">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                        <div>
                            <h1 class="text-3xl font-bold">{{ $quote->quote_number }}</h1>
                            <p class="text-blue-100 mt-1">
                                Devis de découpe laser • 
                                {{ $quote->client_provides_sheets ? 'Client fournit les feuilles' : 'DYM fournit les feuilles' }}
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="text-right">
                    <div class="status-badge status-{{ str_replace(' ', '_', strtolower($quote->status)) }}">
                        {{ ucfirst(str_replace('_', ' ', $quote->status)) }}
                    </div>
                    <div class="mt-2 text-sm text-blue-100">
                        Créé le {{ $quote->created_at->format('d/m/Y à H:i') }}
                    </div>
                    @if($quote->valid_until)
                        <div class="text-sm text-blue-200">
                            Valide jusqu'au {{ $quote->valid_until->format('d/m/Y') }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
        
        {{-- Actions rapides --}}
        {{-- new code --}}
        


            {{-- Actions rapides --}}
            <div class="bg-white dark:bg-gray-800 px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                <div class="flex items-center space-x-3">
                    {{-- Bouton dupliquer (commenté) --}}
                    {{-- @if($quote->status === 'brouillon' || $quote->status === 'provisoire')
                        <button @click="duplicateQuote()" 
                                class="action-button btn-secondary">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                            </svg>
                            Dupliquer
                        </button>
                    @endif --}}
                    
                    {{-- Bouton prévisualisation PDF --}}
                    <a href="{{ route('quotes.pdf.preview', $quote) }}" 
                        target="_blank"
                        class="action-button btn-outline">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        Aperçu
                    </a>
                    
                    {{-- Bouton envoi email --}}
                    {{-- @if($quote->is_finalized && !in_array($quote->status, ['envoye', 'accepte', 'refuse']) && $quote->client->email)
                        <button @click="sendPdfToClient()" 
                                class="action-button btn-warning">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 4.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                            </svg>
                            Envoyer par email
                        </button>
                    @endif --}}
                </div>
            </div>



    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        
        {{-- Colonne principale --}}
        <div class="lg:col-span-2 space-y-6">
            
            {{-- Informations client --}}
            <div class="glass-morphism rounded-xl p-6">
                <h2 class="text-xl font-bold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                    Informations Client
                </h2>
                
                <div class="grid md:grid-cols-2 gap-6">
                    <div class="space-y-3">
                        <div>
                            <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Entreprise</label>
                            <p class="text-lg font-semibold text-gray-900 dark:text-white">{{ $quote->client->company_name ?: $quote->client->name }}</p>
                        </div>
                        
                        @if($quote->client->contact_name)
                            <div>
                                <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Contact</label>
                                <p class="text-gray-900 dark:text-white">{{ $quote->client->contact_name }}</p>
                            </div>
                        @endif
                        
                        <div>
                            <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Type</label>
                            <span class="inline-block px-2 py-1 text-xs bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200 rounded">
                                {{ ucfirst($quote->client->client_type) }}
                            </span>
                        </div>
                    </div>
                    
                    <div class="space-y-3">
                        @if($quote->client->email)
                            <div>
                                <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Email</label>
                                <p class="text-gray-900 dark:text-white">
                                    <a href="mailto:{{ $quote->client->email }}" class="text-blue-600 hover:text-blue-800 dark:text-blue-400">
                                        {{ $quote->client->email }}
                                    </a>
                                </p>
                            </div>
                        @endif
                        
                        @if($quote->client->phone)
                            <div>
                                <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Téléphone</label>
                                <p class="text-gray-900 dark:text-white">
                                    <a href="tel:{{ $quote->client->phone }}" class="text-blue-600 hover:text-blue-800 dark:text-blue-400">
                                        {{ $quote->client->phone }}
                                    </a>
                                </p>
                            </div>
                        @endif
                        
                        @if($quote->client->address)
                            <div>
                                <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Adresse</label>
                                <p class="text-gray-900 dark:text-white text-sm">{{ $quote->client->address }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Lignes du devis --}}
            <div class="glass-morphism rounded-xl p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-bold text-gray-800 dark:text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                        Lignes du Devis
                    </h2>
                    
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $quote->lines->count() }} ligne(s) • 
                        Mode: {{ $quote->client_provides_sheets ? 'Client fournit' : 'DYM fournit' }}
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700">
                                <th class="text-left py-3 px-4 font-medium text-gray-700 dark:text-gray-300">Matériau</th>
                                <th class="text-center py-3 px-2 font-medium text-gray-700 dark:text-gray-300">Ép.</th>
                                <th class="text-center py-3 px-2 font-medium text-gray-700 dark:text-gray-300">Qté</th>
                                @if(!$quote->client_provides_sheets)
                                    <th class="text-right py-3 px-4 font-medium text-gray-700 dark:text-gray-300">P.U. Feuille</th>
                                @endif
                                <th class="text-right py-3 px-4 font-medium text-gray-700 dark:text-gray-300">Découpe</th>
                                <th class="text-right py-3 px-4 font-medium text-gray-700 dark:text-gray-300">Laser</th>
                                <th class="text-right py-3 px-4 font-medium text-gray-700 dark:text-gray-300">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($quote->lines as $line)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                    <td class="py-4 px-4">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-4 h-4 rounded-full" style="background-color: {{ $line->material->color_code }}"></div>
                                            <span class="font-medium text-gray-900 dark:text-white">{{ $line->material->name }}</span>
                                        </div>
                                    </td>
                                    <td class="py-4 px-2 text-center text-sm text-gray-600 dark:text-gray-400">
                                        {{ $line->thickness_mm }}mm
                                    </td>
                                    <td class="py-4 px-2 text-center font-medium text-gray-900 dark:text-white">
                                        {{ $line->quantity }}
                                    </td>
                                    @if(!$quote->client_provides_sheets)
                                        <td class="py-4 px-4 text-right font-mono text-sm text-gray-900 dark:text-white">
                                            {{ number_format($line->sheet_unit_price, 0, ',', ' ') }} FCFA
                                        </td>
                                    @endif
                                    <td class="py-4 px-4 text-right font-mono text-sm text-gray-900 dark:text-white">
                                        {{ number_format($line->cutting_subtotal, 0, ',', ' ') }} FCFA
                                    </td>
                                    <td class="py-4 px-4 text-right font-mono text-sm">
                                        @if($line->laser_subtotal > 0)
                                            <span class="text-gray-900 dark:text-white">{{ number_format($line->laser_subtotal, 0, ',', ' ') }} FCFA</span>
                                        @else
                                            <span class="text-orange-500 text-xs">En attente</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4 text-right font-mono font-semibold text-green-600 dark:text-green-400">
                                        {{ number_format($line->line_total, 0, ',', ' ') }} FCFA
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Fichiers DXF --}}
            @if($quote->dxfFiles->count() > 0)
                <div class="glass-morphism rounded-xl p-6">
                    <h2 class="text-xl font-bold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                        <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        Fichiers DXF
                    </h2>
                    
                    <div class="space-y-3">
                        @foreach($quote->dxfFiles as $file)
                            <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                                <div class="flex items-center space-x-3">
                                    <div class="p-2 bg-purple-100 dark:bg-purple-900/30 rounded">
                                        <svg class="w-4 h-4 text-purple-600 dark:text-purple-400" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z" clip-rule="evenodd"></path>
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="font-medium text-gray-900 dark:text-white">{{ $file->original_name }}</p>
                                        <p class="text-sm text-gray-500 dark:text-gray-400">
                                            Uploadé le {{ $file->uploaded_at->format('d/m/Y à H:i') }}
                                            @if($file->laser_time_seconds)
                                                • Temps laser: {{ number_format($file->laser_time_seconds, 0) }}s
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <div class="status-badge status-{{ $file->status }}">
                                    {{ ucfirst($file->status) }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Sidebar droite --}}
        <div class="space-y-6">
            
            {{-- Totaux --}}
            <div class="glass-morphism rounded-xl p-6">
                <h3 class="text-lg font-bold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                    <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 0v5h5a2 2 0 012 2v2a2 2 0 01-2 2H9a2 2 0 01-2-2v-2a2 2 0 012-2h6V7z"></path>
                    </svg>
                    Récapitulatif
                </h3>
                
                <div class="space-y-3">
                    @if(!$quote->client_provides_sheets && $quote->subtotal_sheets > 0)
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-400">Feuilles:</span>
                            <span class="font-mono text-gray-900 dark:text-white">{{ number_format($quote->subtotal_sheets, 0, ',', ' ') }} FCFA</span>
                        </div>
                    @endif
                    
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Découpe:</span>
                        <span class="font-mono text-gray-900 dark:text-white">{{ number_format($quote->subtotal_cutting, 0, ',', ' ') }} FCFA</span>
                    </div>
                    
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Temps laser:</span>
                        <span class="font-mono text-gray-900 dark:text-white">
                            @if($quote->subtotal_laser > 0)
                                {{ number_format($quote->subtotal_laser, 0, ',', ' ') }} FCFA
                            @else
                                <span class="text-orange-500 text-sm">En attente</span>
                            @endif
                        </span>
                    </div>
                    
                    @if($quote->preparation_fee_amount > 0)
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-400">Préparation:</span>
                            <span class="font-mono text-gray-900 dark:text-white">{{ number_format($quote->preparation_fee_amount, 0, ',', ' ') }} FCFA</span>
                        </div>
                    @endif
                    
                    <div class="border-t border-gray-200 dark:border-gray-700 pt-3">
                        <div class="flex justify-between font-semibold">
                            <span class="text-gray-900 dark:text-white">Total HT:</span>
                            <span class="font-mono text-gray-900 dark:text-white">{{ number_format($quote->total_ht, 0, ',', ' ') }} FCFA</span>
                        </div>
                    </div>
                    
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">TVA ({{ $quote->tva_rate }}%):</span>
                        <span class="font-mono text-gray-900 dark:text-white">{{ number_format($quote->tva_amount, 0, ',', ' ') }} FCFA</span>
                    </div>
                    
                    <div class="border-t-2 border-green-500 pt-3">
                        <div class="flex justify-between text-lg font-bold">
                            <span class="text-green-600 dark:text-green-400">Total TTC:</span>
                            <span class="font-mono text-green-600 dark:text-green-400">{{ number_format($quote->total_ttc, 0, ',', ' ') }} FCFA</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Informations devis --}}
            <div class="glass-morphism rounded-xl p-6">
                <h3 class="text-lg font-bold text-gray-800 dark:text-white mb-4">Informations</h3>
                
                <div class="space-y-3 text-sm">
                    <div>
                        <label class="font-medium text-gray-700 dark:text-gray-300">Créé par:</label>
                        <p class="text-gray-600 dark:text-gray-400">{{ $quote->user->name ?? 'Utilisateur inconnu' }}</p>
                    </div>
                    
                    <div>
                        <label class="font-medium text-gray-700 dark:text-gray-300">Date création:</label>
                        <p class="text-gray-600 dark:text-gray-400">{{ $quote->created_at->format('d/m/Y à H:i') }}</p>
                    </div>
                    
                    @if($quote->updated_at->ne($quote->created_at))
                        <div>
                            <label class="font-medium text-gray-700 dark:text-gray-300">Dernière modification:</label>
                            <p class="text-gray-600 dark:text-gray-400">{{ $quote->updated_at->format('d/m/Y à H:i') }}</p>
                        </div>
                    @endif
                    
                    @if($quote->valid_until)
                        <div>
                            <label class="font-medium text-gray-700 dark:text-gray-300">Validité:</label>
                            <p class="text-gray-600 dark:text-gray-400">{{ $quote->valid_until->format('d/m/Y') }}</p>
                        </div>
                    @endif
                    
                    @if($quote->sent_at)
                        <div>
                            <label class="font-medium text-gray-700 dark:text-gray-300">Envoyé le:</label>
                            <p class="text-gray-600 dark:text-gray-400">{{ $quote->sent_at->format('d/m/Y à H:i') }}</p>
                        </div>
                    @endif
                    
                    @if($quote->accepted_at)
                        <div>
                            <label class="font-medium text-gray-700 dark:text-gray-300">Accepté le:</label>
                            <p class="text-gray-600 dark:text-gray-400">{{ $quote->accepted_at->format('d/m/Y à H:i') }}</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Notes --}}
            @if($quote->notes || $quote->client_notes)
                <div class="glass-morphism rounded-xl p-6">
                    <h3 class="text-lg font-bold text-gray-800 dark:text-white mb-4">Notes</h3>
                    
                    @if($quote->notes)
                        <div class="mb-4">
                            <label class="font-medium text-gray-700 dark:text-gray-300 text-sm">Notes internes:</label>
                            <p class="text-gray-600 dark:text-gray-400 text-sm mt-1 p-3 bg-gray-50 dark:bg-gray-700 rounded">{{ $quote->notes }}</p>
                        </div>
                    @endif
                    
                    @if($quote->client_notes)
                        <div>
                            <label class="font-medium text-gray-700 dark:text-gray-300 text-sm">Notes client:</label>
                            <p class="text-gray-600 dark:text-gray-400 text-sm mt-1 p-3 bg-blue-50 dark:bg-blue-900/20 rounded">{{ $quote->client_notes }}</p>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- Historique --}}
    @if($quote->histories && $quote->histories->count() > 0)
        <div class="glass-morphism rounded-xl p-6">
            <h2 class="text-xl font-bold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                Historique des Modifications
            </h2>
            
            <div class="space-y-3">
                @foreach($quote->histories->take(5) as $history)
                    <div class="flex items-start space-x-3 p-3 bg-gray-50 dark:bg-gray-700 rounded">
                        <div class="flex-shrink-0 w-2 h-2 bg-blue-500 rounded-full mt-2"></div>
                        <div class="flex-1">
                            <p class="text-sm text-gray-900 dark:text-white font-medium">
                                {{ ucfirst(str_replace('_', ' ', $history->action)) }}
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Par {{ $history->user->name ?? 'Système' }} • {{ $history->created_at->format('d/m/Y à H:i') }}
                            </p>
                            @if($history->description)
                                <p class="text-xs text-gray-600 dark:text-gray-300 mt-1">{{ $history->description }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach
                
                @if($quote->histories->count() > 5)
                    <div class="text-center">
                        <a href="{{ route('quotes.timeline', $quote) }}" 
                           class="text-blue-600 hover:text-blue-800 dark:text-blue-400 text-sm">
                            Voir tout l'historique ({{ $quote->histories->count() }} événements)
                        </a>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>

{{-- JavaScript pour les actions --}}
<script>
function quoteViewer() {
    return {
        quote: {
            id: {{ $quote->id }},
            quote_number: '{{ $quote->quote_number }}',
            status: '{{ $quote->status }}',
            total_ttc: {{ $quote->total_ttc }}
        },
        
        init() {
            // Initialisation si nécessaire
        },
        
        async duplicateQuote() {
            if (!confirm('Voulez-vous dupliquer ce devis ?')) return;
            
            try {
                const response = await fetch(`/quotes/${this.quote.id}/duplicate`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });
                
                if (response.ok) {
                    window.location.reload();
                } else {
                    alert('Erreur lors de la duplication');
                }
            } catch (error) {
                console.error('Erreur:', error);
                alert('Erreur de connexion');
            }
        },
        
        async generatePDF() {
            try {
                window.open(`/quotes/${this.quote.id}/pdf`, '_blank');
            } catch (error) {
                console.error('Erreur:', error);
                alert('Erreur lors de la génération du PDF');
            }
        },
        
        async sendToClient() {
            if (!confirm('Envoyer ce devis au client par email ?')) return;
            
            try {
                const response = await fetch(`/quotes/${this.quote.id}/send`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });
                
                if (response.ok) {
                    window.location.reload();
                } else {
                    alert('Erreur lors de l\'envoi');
                }
            } catch (error) {
                console.error('Erreur:', error);
                alert('Erreur de connexion');
            }
        }
    }
}
</script>
@endsection