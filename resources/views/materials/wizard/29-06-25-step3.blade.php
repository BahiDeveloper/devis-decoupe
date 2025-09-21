@extends('layouts.app')

@section('title', 'Nouveau Matériau - Étape 3/3')

@section('content')
<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Header avec progression -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-4">
                <h1 class="text-3xl font-bold text-gray-900">Révision finale - {{ $materialData['name'] }}</h1>
                <a href="{{ route('materials.wizard.cancel') }}" 
                   class="text-gray-500 hover:text-gray-700 flex items-center">
                    <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Annuler
                </a>
            </div>
            
            <!-- Barre de progression -->
            <div class="w-full bg-gray-200 rounded-full h-2 mb-4">
                <div class="bg-blue-600 h-2 rounded-full" style="width: 100%"></div>
            </div>
            
            <!-- Étapes -->
            <div class="flex justify-between text-sm">
                <div class="flex items-center text-green-600 font-medium">
                    <div class="w-8 h-8 bg-green-600 text-white rounded-full flex items-center justify-center mr-2">✓</div>
                    Informations générales
                </div>
                <div class="flex items-center text-green-600 font-medium">
                    <div class="w-8 h-8 bg-green-600 text-white rounded-full flex items-center justify-center mr-2">✓</div>
                    Prix et forfaits
                </div>
                <div class="flex items-center text-blue-600 font-medium">
                    <div class="w-8 h-8 bg-blue-600 text-white rounded-full flex items-center justify-center mr-2">3</div>
                    Révision finale
                </div>
            </div>
        </div>

        <!-- Container principal -->
        <div x-data="materialWizardStep3()" class="space-y-6">
            
            <!-- Messages d'état -->
            <div x-show="showSuccess" 
                 x-transition 
                 class="p-4 bg-green-50 border border-green-200 rounded-md">
                <p class="text-green-800" x-text="successMessage"></p>
            </div>
            
            <div x-show="showError" 
                 x-transition 
                 class="p-4 bg-red-50 border border-red-200 rounded-md">
                <p class="text-red-800" x-text="errorMessage"></p>
            </div>

            <!-- Résumé du matériau -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4 flex items-center">
                    <div class="w-4 h-4 rounded-full mr-3" style="background-color: {{ $materialData['color_code'] }}"></div>
                    Informations du matériau
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Nom</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $materialData['name'] }}</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Slug (URL)</label>
                        <p class="mt-1 text-sm text-gray-900 font-mono">{{ $materialData['slug'] }}</p>
                    </div>
                    
                    @if($materialData['description'])
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700">Description</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $materialData['description'] }}</p>
                    </div>
                    @endif
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Couleur d'affichage</label>
                        <div class="mt-1 flex items-center">
                            <div class="w-6 h-6 rounded border border-gray-300 mr-2" 
                                 style="background-color: {{ $materialData['color_code'] }}"></div>
                            <span class="text-sm text-gray-900 font-mono">{{ $materialData['color_code'] }}</span>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Ordre de tri</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $materialData['sort_order'] }}</p>
                    </div>
                </div>
            </div>

            <!-- Statistiques générales -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 text-center">
                    <div class="text-3xl font-bold text-blue-600">{{ $summary['total_thicknesses'] }}</div>
                    <div class="text-sm text-gray-600">Épaisseurs</div>
                </div>
                
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 text-center">
                    <div class="text-3xl font-bold text-green-600">{{ number_format($summary['price_range']['min']) }} - {{ number_format($summary['price_range']['max']) }}</div>
                    <div class="text-sm text-gray-600">Prix feuilles (FCFA)</div>
                </div>
                
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 text-center">
                    <div class="text-3xl font-bold text-purple-600">{{ number_format($summary['cutting_range']['min']) }} - {{ number_format($summary['cutting_range']['max']) }}</div>
                    <div class="text-sm text-gray-600">Forfaits découpe (FCFA)</div>
                </div>
                
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 text-center">
                    <div class="text-3xl font-bold text-orange-600">{{ number_format($summary['total_estimated_value']) }}</div>
                    <div class="text-sm text-gray-600">Valeur totale (FCFA)</div>
                </div>
            </div>

            <!-- Détail des prix -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Détail des tarifs</h3>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200 bg-gray-50">
                                <th class="text-left py-3 px-4 font-medium text-gray-900">Épaisseur</th>
                                <th class="text-right py-3 px-4 font-medium text-gray-900">Prix feuille</th>
                                <th class="text-right py-3 px-4 font-medium text-gray-900">Forfait découpe</th>
                                <th class="text-right py-3 px-4 font-medium text-gray-900">Total par feuille</th>
                                <th class="text-center py-3 px-4 font-medium text-gray-900">Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pricingData as $index => $pricing)
                            <tr class="border-b border-gray-100 hover:bg-gray-50">
                                <td class="py-3 px-4 font-medium">{{ $pricing['thickness'] }} mm</td>
                                <td class="py-3 px-4 text-right">{{ number_format($pricing['sheet_price']) }} FCFA</td>
                                <td class="py-3 px-4 text-right">{{ number_format($pricing['cutting_fee']) }} FCFA</td>
                                <td class="py-3 px-4 text-right font-medium">{{ number_format($pricing['sheet_price'] + $pricing['cutting_fee']) }} FCFA</td>
                                <td class="py-3 px-4 text-center">
                                    @if($pricing['active'] ?? true)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                            Actif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                            Inactif
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Preview graphique -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Aperçu graphique des prix</h3>
                
                <div class="space-y-4">
                    @foreach($pricingData as $pricing)
                    <div class="flex items-center space-x-4">
                        <div class="w-16 text-sm font-medium text-gray-700">{{ $pricing['thickness'] }}mm</div>
                        
                        <!-- Barre prix feuille -->
                        <div class="flex-1">
                            <div class="flex items-center mb-1">
                                <span class="text-xs text-gray-600 w-20">Prix feuille</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-blue-600 h-2 rounded-full" 
                                     style="width: {{ ($pricing['sheet_price'] / $summary['price_range']['max']) * 100 }}%"></div>
                            </div>
                        </div>
                        
                        <!-- Barre forfait découpe -->
                        <div class="flex-1">
                            <div class="flex items-center mb-1">
                                <span class="text-xs text-gray-600 w-20">Forfait découpe</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-purple-600 h-2 rounded-full" 
                                     style="width: {{ ($pricing['cutting_fee'] / $summary['cutting_range']['max']) * 100 }}%"></div>
                            </div>
                        </div>
                        
                        <div class="w-32 text-right text-sm font-medium text-gray-900">
                            {{ number_format($pricing['sheet_price'] + $pricing['cutting_fee']) }} FCFA
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <!-- Validation finale -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
                <div class="flex items-start">
                    <div class="flex-shrink-0">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="ml-3 flex-1">
                        <h4 class="text-sm font-medium text-blue-800">Prêt pour la création</h4>
                        <p class="mt-1 text-sm text-blue-700">
                            Votre matériau "<strong>{{ $materialData['name'] }}</strong>" sera créé avec 
                            <strong>{{ $summary['total_thicknesses'] }} épaisseur(s)</strong> configurée(s).
                            Cette action créera automatiquement :
                        </p>
                        <ul class="mt-2 text-sm text-blue-700 list-disc list-inside space-y-1">
                            <li>1 matériau principal</li>
                            <li>{{ $summary['total_thicknesses'] }} prix de feuilles</li>
                            <li>Les forfaits de découpe correspondants</li>
                        </ul>
                        <p class="mt-2 text-sm text-blue-700">
                            <strong>Note :</strong> Une fois créé, vous pourrez modifier ces informations individuellement 
                            dans les sections de gestion des matériaux.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex justify-between">
                <button type="button" 
                        @click="goBack()"
                        class="px-4 py-2 text-gray-600 hover:text-gray-800 flex items-center">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Modifier les prix
                </button>
                
                <button type="button" 
                        @click="completeMaterial()"
                        :disabled="isLoading"
                        class="px-8 py-3 bg-green-600 text-white rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed flex items-center text-lg font-medium">
                    <span x-show="!isLoading">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Créer le matériau
                    </span>
                    <span x-show="isLoading" class="flex items-center">
                        <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Création en cours...
                    </span>
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function materialWizardStep3() {
    return {
        isLoading: false,
        showSuccess: false,
        showError: false,
        successMessage: '',
        errorMessage: '',

        async completeMaterial() {
            this.isLoading = true;
            this.showError = false;
            this.showSuccess = false;

            try {
                const response = await fetch('{{ route("materials.wizard.complete") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });

                const data = await response.json();

                if (data.success) {
                    this.successMessage = data.message;
                    this.showSuccess = true;
                    
                    // Affichage des statistiques de création
                    if (data.statistics) {
                        this.successMessage += ` (${data.statistics.sheet_prices_created} prix et ${data.statistics.cutting_fees_created} forfaits créés)`;
                    }
                    
                    setTimeout(() => {
                        window.location.href = data.redirect;
                    }, 2000);
                } else {
                    this.errorMessage = data.message;
                    this.showError = true;
                }
            } catch (error) {
                this.errorMessage = 'Erreur de connexion. Veuillez réessayer.';
                this.showError = true;
                console.error('Erreur création:', error);
            } finally {
                this.isLoading = false;
            }
        },

        goBack() {
            window.location.href = '{{ route("materials.wizard.step2") }}';
        }
    }
}
</script>
@endpush
@endsection