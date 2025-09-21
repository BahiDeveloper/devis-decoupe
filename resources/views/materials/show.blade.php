@extends('layouts.app')

@section('title', 'Matériau - ' . $material->name)

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        
        {{-- Header --}}
        <div class="flex justify-between items-center mb-6">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Matériau - {{ $material->name }}
                </h2>
                <p class="text-gray-600 text-sm mt-1">
                    Créé le {{ $material->created_at->format('d/m/Y à H:i') }}
                </p>
            </div>
            <div class="space-x-2">
                <a href="{{ route('materials.wizard.index') }}" 
                   class="bg-purple-500 hover:bg-purple-700 text-white font-bold py-2 px-4 rounded">
                    <i class="fas fa-magic mr-2"></i>Nouveau Wizard
                </a>
                <a href="{{ route('materials.edit', $material) }}" 
                   class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                    <i class="fas fa-edit mr-2"></i>Modifier
                </a>
                <a href="{{ route('sheet-prices.create', ['material_id' => $material->id]) }}" 
                   class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                    <i class="fas fa-plus mr-2"></i>Ajouter Prix
                </a>
                <a href="{{ route('materials.index') }}" 
                   class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                    <i class="fas fa-arrow-left mr-2"></i>Retour à la liste
                </a>
            </div>
        </div>

        {{-- Messages --}}
        @if (session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                {{ session('error') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Informations principales --}}
            <div class="lg:col-span-2">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-6">
                            <h3 class="text-lg font-semibold text-gray-900">Informations du matériau</h3>
                            <div class="flex items-center space-x-2">
                                @if($material->active)
                                    <span class="px-3 py-1 text-sm font-semibold rounded-full bg-green-100 text-green-800">
                                        <i class="fas fa-check-circle mr-1"></i>Actif
                                    </span>
                                @else
                                    <span class="px-3 py-1 text-sm font-semibold rounded-full bg-red-100 text-red-800">
                                        <i class="fas fa-times-circle mr-1"></i>Inactif
                                    </span>
                                @endif
                                
                                @if($stats['has_complete_pricing'])
                                    <span class="px-3 py-1 text-sm font-semibold rounded-full bg-blue-100 text-blue-800">
                                        <i class="fas fa-tags mr-1"></i>Tarification complète
                                    </span>
                                @else
                                    <span class="px-3 py-1 text-sm font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                        <i class="fas fa-exclamation-triangle mr-1"></i>Tarification incomplète
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            {{-- Identité --}}
                            <div class="bg-gray-50 p-4 rounded-lg">
                                <div class="flex items-center mb-2">
                                    <div class="w-6 h-6 rounded-full mr-3 border border-gray-300" 
                                         style="background-color: {{ $material->color_code ?? '#6B7280' }}"></div>
                                    <h4 class="font-medium text-gray-900">Identité</h4>
                                </div>
                                <div class="text-lg font-semibold text-gray-900">{{ $material->name }}</div>
                                <div class="text-sm text-gray-600 font-mono">{{ $material->slug }}</div>
                                @if($material->description)
                                    <div class="text-sm text-gray-500 mt-2">{{ $material->description }}</div>
                                @endif
                            </div>

                            {{-- Configuration --}}
                            <div class="bg-gray-50 p-4 rounded-lg">
                                <h4 class="font-medium text-gray-900 mb-2">Configuration</h4>
                                <div class="space-y-2">
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-600">Ordre de tri :</span>
                                        <span class="font-medium">{{ $material->sort_order }}</span>
                                    </div>
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-600">Couleur :</span>
                                        <span class="font-mono">{{ $material->color_code ?? '#6B7280' }}</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Épaisseurs disponibles --}}
                            <div class="bg-blue-50 p-4 rounded-lg">
                                <h4 class="font-medium text-gray-900 mb-2">
                                    <i class="fas fa-layer-group text-blue-600 mr-2"></i>Épaisseurs disponibles
                                </h4>
                                <div class="text-3xl font-bold text-blue-600">{{ count($stats['available_thicknesses']) }}</div>
                                @if(count($stats['available_thicknesses']) > 0)
                                    <div class="text-sm text-gray-600 mt-2">
                                        De {{ min($stats['available_thicknesses']) }}mm à {{ max($stats['available_thicknesses']) }}mm
                                    </div>
                                    <div class="flex flex-wrap gap-1 mt-2">
                                        @foreach(array_slice($stats['available_thicknesses'], 0, 6) as $thickness)
                                            <span class="px-2 py-1 bg-blue-100 text-blue-800 text-xs rounded">{{ $thickness }}mm</span>
                                        @endforeach
                                        @if(count($stats['available_thicknesses']) > 6)
                                            <span class="px-2 py-1 bg-gray-100 text-gray-600 text-xs rounded">+{{ count($stats['available_thicknesses']) - 6 }}</span>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            {{-- Gamme de prix --}}
                            <div class="bg-green-50 p-4 rounded-lg">
                                <h4 class="font-medium text-gray-900 mb-2">
                                    <i class="fas fa-coins text-green-600 mr-2"></i>Gamme de prix
                                </h4>
                                @if($material->sheetPrices->count() > 0)
                                    @php
                                        $minPrice = $material->sheetPrices->min('unit_price');
                                        $maxPrice = $material->sheetPrices->max('unit_price');
                                    @endphp
                                    <div class="text-lg font-bold text-green-600">
                                        {{ number_format($minPrice, 0, ',', ' ') }} - {{ number_format($maxPrice, 0, ',', ' ') }} FCFA
                                    </div>
                                    <div class="text-sm text-gray-600">Prix des feuilles (2m²)</div>
                                    <div class="text-xs text-gray-500 mt-1">
                                        Soit {{ number_format($minPrice/2, 0, ',', ' ') }} - {{ number_format($maxPrice/2, 0, ',', ' ') }} FCFA/m²
                                    </div>
                                @else
                                    <div class="text-gray-500">Aucun prix configuré</div>
                                @endif
                            </div>
                        </div>

                        {{-- Tableau des prix de feuilles --}}
                        @if($material->sheetPrices->count() > 0)
                            <div class="mt-6">
                                <h4 class="font-medium text-gray-900 mb-3">
                                    <i class="fas fa-table text-blue-600 mr-2"></i>Prix des feuilles ({{ $material->sheetPrices->count() }})
                                </h4>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Épaisseur</th>
                                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Prix unitaire</th>
                                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Prix/m²</th>
                                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Statut</th>
                                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">
                                            @foreach($material->sheetPrices->sortBy('thickness_mm') as $price)
                                                <tr class="hover:bg-gray-50">
                                                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $price->thickness_mm }}mm</td>
                                                    <td class="px-4 py-3 text-sm text-right text-gray-900">{{ number_format($price->unit_price, 0, ',', ' ') }} FCFA</td>
                                                    <td class="px-4 py-3 text-sm text-right text-gray-600">{{ number_format($price->unit_price / 2, 0, ',', ' ') }} FCFA</td>
                                                    <td class="px-4 py-3 text-center">
                                                        @if($price->active)
                                                            <span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded">Actif</span>
                                                        @else
                                                            <span class="px-2 py-1 text-xs bg-red-100 text-red-800 rounded">Inactif</span>
                                                        @endif
                                                    </td>
                                                    <td class="px-4 py-3 text-center">
                                                        <a href="{{ route('sheet-prices.show', $price) }}" 
                                                           class="text-blue-600 hover:text-blue-900 text-xs mr-2">Voir</a>
                                                        <a href="{{ route('sheet-prices.edit', $price) }}" 
                                                           class="text-gray-600 hover:text-gray-900 text-xs">Modifier</a>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif

                        {{-- Tableau des forfaits de découpe --}}
                        @if($material->cuttingFees->count() > 0)
                            <div class="mt-6">
                                <h4 class="font-medium text-gray-900 mb-3">
                                    <i class="fas fa-cut text-purple-600 mr-2"></i>Forfaits de découpe ({{ $material->cuttingFees->count() }})
                                </h4>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Plage d'épaisseur</th>
                                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Forfait</th>
                                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Statut</th>
                                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">
                                            @foreach($material->cuttingFees->sortBy('thickness_from') as $fee)
                                                <tr class="hover:bg-gray-50">
                                                    <td class="px-4 py-3 text-sm font-medium text-gray-900">
                                                        {{ $fee->thickness_from }}mm - {{ $fee->thickness_to }}mm
                                                    </td>
                                                    <td class="px-4 py-3 text-sm text-right text-gray-900">{{ number_format($fee->fee_amount, 0, ',', ' ') }} FCFA</td>
                                                    <td class="px-4 py-3 text-center">
                                                        @if($fee->active)
                                                            <span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded">Actif</span>
                                                        @else
                                                            <span class="px-2 py-1 text-xs bg-red-100 text-red-800 rounded">Inactif</span>
                                                        @endif
                                                    </td>
                                                    <td class="px-4 py-3 text-center">
                                                        <a href="{{ route('cutting-fees.show', $fee) }}" 
                                                           class="text-blue-600 hover:text-blue-900 text-xs mr-2">Voir</a>
                                                        <a href="{{ route('cutting-fees.edit', $fee) }}" 
                                                           class="text-gray-600 hover:text-gray-900 text-xs">Modifier</a>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Sidebar : Informations complémentaires --}}
            <div class="space-y-6">
                {{-- Statistiques d'utilisation --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">
                            <i class="fas fa-chart-bar mr-2"></i>Statistiques d'utilisation
                        </h3>
                        
                        <div class="space-y-4">
                            <div class="bg-blue-50 p-4 rounded-lg">
                                <div class="text-2xl font-bold text-blue-600">{{ number_format($stats['total_quotes']) }}</div>
                                <div class="text-sm text-gray-600">Utilisations totales</div>
                                <div class="text-xs text-gray-500">Dans les lignes de devis</div>
                            </div>
                            
                            <div class="bg-green-50 p-4 rounded-lg">
                                <div class="text-2xl font-bold text-green-600">{{ number_format($stats['recent_quotes']) }}</div>
                                <div class="text-sm text-gray-600">Utilisations récentes</div>
                                <div class="text-xs text-gray-500">Derniers 30 jours</div>
                            </div>
                            
                            <div class="bg-purple-50 p-4 rounded-lg">
                                <div class="text-2xl font-bold text-purple-600">{{ number_format($stats['total_revenue'], 0, ',', ' ') }}</div>
                                <div class="text-sm text-gray-600">Chiffre d'affaires (FCFA)</div>
                                <div class="text-xs text-gray-500">Devis acceptés</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Actions rapides --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">
                            <i class="fas fa-bolt mr-2"></i>Actions rapides
                        </h3>
                        
                        <div class="space-y-3">
                            <a href="{{ route('materials.wizard.index') }}" 
                               class="w-full bg-purple-500 hover:bg-purple-700 text-white font-bold py-2 px-4 rounded text-sm inline-block text-center">
                                <i class="fas fa-magic mr-2"></i>Nouveau matériau (Wizard)
                            </a>
                            
                            <button onclick="duplicateMaterial()" 
                                    class="w-full bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded text-sm">
                                <i class="fas fa-copy mr-2"></i>Dupliquer ce matériau
                            </button>
                            
                            <a href="{{ route('sheet-prices.create', ['material_id' => $material->id]) }}" 
                               class="w-full bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded text-sm inline-block text-center">
                                <i class="fas fa-plus mr-2"></i>Ajouter prix feuille
                            </a>
                            
                            <a href="{{ route('cutting-fees.create', ['material_id' => $material->id]) }}" 
                               class="w-full bg-orange-500 hover:bg-orange-700 text-white font-bold py-2 px-4 rounded text-sm inline-block text-center">
                                <i class="fas fa-cut mr-2"></i>Ajouter forfait découpe
                            </a>
                            
                            <button onclick="exportMaterialData()" 
                                    class="w-full bg-indigo-500 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded text-sm">
                                <i class="fas fa-download mr-2"></i>Exporter les données
                            </button>
                            
                            <button onclick="toggleStatus()" 
                                    class="w-full {{ $material->active ? 'bg-yellow-500 hover:bg-yellow-700' : 'bg-green-500 hover:bg-green-700' }} text-white font-bold py-2 px-4 rounded text-sm">
                                <i class="fas fa-{{ $material->active ? 'pause' : 'play' }} mr-2"></i>{{ $material->active ? 'Désactiver' : 'Activer' }}
                            </button>
                            
                            <div class="border-t pt-3">
                                <form action="{{ route('materials.destroy', $material) }}" 
                                      method="POST" 
                                      onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce matériau ? Cette action supprimera tous les prix et forfaits associés.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            class="w-full bg-red-500 hover:bg-red-700 text-white font-bold py-2 px-4 rounded text-sm">
                                        <i class="fas fa-trash mr-2"></i>Supprimer ce matériau
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Métadonnées --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">
                            <i class="fas fa-info-circle mr-2"></i>Métadonnées
                        </h3>
                        
                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-600">ID :</span>
                                <span class="font-mono text-gray-900">#{{ $material->id }}</span>
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Slug :</span>
                                <span class="font-mono text-gray-900">{{ $material->slug }}</span>
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Prix configurés :</span>
                                <span class="text-gray-900">{{ $material->sheetPrices->count() }}</span>
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Forfaits configurés :</span>
                                <span class="text-gray-900">{{ $material->cuttingFees->count() }}</span>
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Créé le :</span>
                                <span class="text-gray-900">{{ $material->created_at->format('d/m/Y H:i') }}</span>
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Modifié le :</span>
                                <span class="text-gray-900">{{ $material->updated_at->format('d/m/Y H:i') }}</span>
                            </div>
                            
                            @if($material->created_at != $material->updated_at)
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Dernière modification :</span>
                                    <span class="text-orange-600">{{ $material->updated_at->diffForHumans() }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- État de la tarification --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">
                            <i class="fas fa-chart-pie mr-2"></i>État de la tarification
                        </h3>
                        
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-600">Prix des feuilles</span>
                                <div class="flex items-center">
                                    <span class="text-sm font-medium text-gray-900 mr-2">{{ $material->sheetPrices->count() }}</span>
                                    @if($material->sheetPrices->count() > 0)
                                        <i class="fas fa-check-circle text-green-500"></i>
                                    @else
                                        <i class="fas fa-exclamation-circle text-yellow-500"></i>
                                    @endif
                                </div>
                            </div>
                            
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-600">Forfaits de découpe</span>
                                <div class="flex items-center">
                                    <span class="text-sm font-medium text-gray-900 mr-2">{{ $material->cuttingFees->count() }}</span>
                                    @if($material->cuttingFees->count() > 0)
                                        <i class="fas fa-check-circle text-green-500"></i>
                                    @else
                                        <i class="fas fa-exclamation-circle text-yellow-500"></i>
                                    @endif
                                </div>
                            </div>
                            
                            <div class="pt-3 border-t">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-medium text-gray-900">Tarification complète</span>
                                    @if($stats['has_complete_pricing'])
                                        <span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded">
                                            <i class="fas fa-check mr-1"></i>Oui
                                        </span>
                                    @else
                                        <span class="px-2 py-1 text-xs bg-yellow-100 text-yellow-800 rounded">
                                            <i class="fas fa-exclamation-triangle mr-1"></i>Non
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function duplicateMaterial() {
        if (confirm('Créer une copie de ce matériau avec tous ses prix et forfaits ?')) {
            const newName = prompt('Nom du nouveau matériau:', '{{ $material->name }} (Copie)');
            
            if (newName) {
                // Redirection vers wizard avec données pré-remplies
                const url = new URL('{{ route("materials.wizard.index") }}');
                url.searchParams.set('duplicate_from', '{{ $material->id }}');
                url.searchParams.set('name', newName);
                
                window.location.href = url.toString();
            }
        }
    }

    function exportMaterialData() {
        // Export CSV ou Excel des données du matériau
        window.location.href = '{{ route("materials.export", $material) }}'; // À créer
    }

    function toggleStatus() {
        if (confirm('{{ $material->active ? "Désactiver" : "Activer" }} ce matériau ?')) {
            fetch('{{ route("materials.toggle.status", $material) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Erreur: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Erreur de connexion');
            });
        }
    }

    // Raccourcis clavier
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey || e.metaKey) {
            switch(e.key) {
                case 'e':
                    e.preventDefault();
                    window.location.href = '{{ route("materials.edit", $material) }}';
                    break;
                case 'n':
                    e.preventDefault();
                    window.location.href = '{{ route("materials.wizard.index") }}';
                    break;
                case 'd':
                    e.preventDefault();
                    duplicateMaterial();
                    break;
                case 'p':
                    e.preventDefault();
                    window.location.href = '{{ route("sheet-prices.create", ["material_id" => $material->id]) }}';
                    break;
            }
        }
    });

    // Tooltip pour les raccourcis
    document.addEventListener('DOMContentLoaded', function() {
        const shortcuts = [
            { selector: '[href="{{ route("materials.edit", $material) }}"]', shortcut: 'Ctrl+E' },
            { selector: '[href="{{ route("materials.wizard.index") }}"]', shortcut: 'Ctrl+N' },
            { selector: '[href="{{ route("sheet-prices.create", ["material_id" => $material->id]) }}"]', shortcut: 'Ctrl+P' }
        ];
        
        shortcuts.forEach(item => {
            const element = document.querySelector(item.selector);
            if (element) {
                element.title = element.title ? element.title + ' (' + item.shortcut + ')' : item.shortcut;
            }
        });
    });
</script>
@endpush
@endsection