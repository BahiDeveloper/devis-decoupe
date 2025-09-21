{{-- Ajout du modal d'édition après le modal de création --}}

{{-- MODAL D'ÉDITION --}}
<div x-cloak
     x-show="showEditModal" 
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-50 overflow-y-auto modal-backdrop"
     @click.self="closeEditModal()"
     style="display: none;">
    
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 transition-opacity" aria-hidden="true">
            <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
        </div>
        
        {{-- Modal Panel --}}
        <div x-show="showEditModal"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             class="inline-block align-bottom modal-content rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            
            {{-- Header --}}
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        <span x-show="editPrice">Modifier le prix</span>
                        <div x-show="editPrice" class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                            <span x-text="editPrice?.material_name"></span> - <span x-text="editPrice?.thickness_mm"></span>mm
                        </div>
                    </h3>
                    <button @click="closeEditModal()" 
                            class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Body --}}
            <form @submit.prevent="submitEditForm()" class="px-6 py-4">
                
                {{-- Matériau (non modifiable dans l'édition) --}}
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Matériau
                    </label>
                    <div class="flex items-center p-3 bg-gray-50 dark:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600">
                        <div class="w-6 h-6 rounded-full mr-3 border-2 border-gray-200"
                             x-show="editPrice"
                             :style="`background-color: ${editPrice?.material_color}`"></div>
                        <div>
                            <div class="text-sm font-medium text-gray-900 dark:text-white" x-text="editPrice?.material_name"></div>
                            <div class="text-xs text-gray-500 dark:text-gray-400" x-text="editPrice?.material_slug"></div>
                        </div>
                    </div>
                    <div class="text-gray-500 text-xs mt-1">Le matériau ne peut pas être modifié</div>
                </div>

                {{-- Épaisseur --}}
                <div class="mb-4">
                    <label for="edit_thickness_mm" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Épaisseur (mm) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" 
                           id="edit_thickness_mm"
                           x-model="editForm.thickness_mm"
                           @input="calculateEditPreview()"
                           step="0.1" 
                           min="0.1" 
                           max="50"
                           class="input-field" 
                           :class="{ 'error': editFormErrors.thickness_mm }"
                           placeholder="Ex: 2.0"
                           required>
                    <div x-show="editFormErrors.thickness_mm" 
                         class="text-red-500 text-sm mt-1" 
                         x-text="editFormErrors.thickness_mm"></div>
                    <div class="text-gray-500 text-xs mt-1">Épaisseur entre 0.1 et 50 mm</div>
                </div>

                {{-- Prix unitaire --}}
                <div class="mb-4">
                    <label for="edit_unit_price" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Prix unitaire (FCFA HT) <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="number" 
                               id="edit_unit_price"
                               x-model="editForm.unit_price"
                               @input="calculateEditPreview()"
                               min="0"
                               step="1"
                               class="input-field pr-16" 
                               :class="{ 'error': editFormErrors.unit_price }"
                               placeholder="Ex: 20000"
                               required>
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                            <span class="text-gray-500 text-sm">FCFA</span>
                        </div>
                    </div>
                    <div x-show="editFormErrors.unit_price" 
                         class="text-red-500 text-sm mt-1" 
                         x-text="editFormErrors.unit_price"></div>
                    <div class="text-gray-500 text-xs mt-1">Prix pour une feuille de 1m × 2m (2m²)</div>
                </div>

                {{-- Statut --}}
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Statut
                    </label>
                    <div class="flex items-center space-x-4">
                        <label class="flex items-center">
                            <input type="radio" 
                                   x-model="editForm.active" 
                                   :value="true"
                                   class="text-blue-600 focus:ring-blue-500">
                            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Actif</span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" 
                                   x-model="editForm.active" 
                                   :value="false"
                                   class="text-blue-600 focus:ring-blue-500">
                            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Inactif</span>
                        </label>
                    </div>
                </div>

                {{-- Période de validité --}}
                <div class="mb-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="edit_effective_from" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Date de début <span class="text-red-500">*</span>
                            </label>
                            <input type="date" 
                                   id="edit_effective_from"
                                   x-model="editForm.effective_from"
                                   class="input-field" 
                                   :class="{ 'error': editFormErrors.effective_from }"
                                   required>
                            <div x-show="editFormErrors.effective_from" 
                                 class="text-red-500 text-sm mt-1" 
                                 x-text="editFormErrors.effective_from"></div>
                        </div>
                        <div>
                            <label for="edit_effective_until" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Date de fin (optionnel)
                            </label>
                            <input type="date" 
                                   id="edit_effective_until"
                                   x-model="editForm.effective_until"
                                   class="input-field" 
                                   :class="{ 'error': editFormErrors.effective_until }">
                            <div x-show="editFormErrors.effective_until" 
                                 class="text-red-500 text-sm mt-1" 
                                 x-text="editFormErrors.effective_until"></div>
                            <div class="text-gray-500 text-xs mt-1">Laisser vide pour une validité permanente</div>
                        </div>
                    </div>
                </div>

                {{-- Notes --}}
                <div class="mb-4">
                    <label for="edit_notes" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Notes (optionnel)
                    </label>
                    <textarea id="edit_notes"
                              x-model="editForm.notes"
                              rows="3"
                              class="input-field resize-none"
                              placeholder="Informations supplémentaires..."></textarea>
                </div>

                {{-- Aperçu prix --}}
                <div x-show="showEditPreview" 
                     x-transition
                     class="mb-4 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
                    <h4 class="font-medium text-blue-900 dark:text-blue-300 mb-2">Aperçu du tarif</h4>
                    <div class="grid grid-cols-2 gap-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-blue-700 dark:text-blue-400">Prix au m²:</span>
                            <span class="font-semibold text-blue-900 dark:text-blue-300" x-text="formatPrice(editPreview.pricePerM2)"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-blue-700 dark:text-blue-400">10 feuilles:</span>
                            <span class="font-semibold text-blue-900 dark:text-blue-300" x-text="formatPrice(editPreview.priceFor10)"></span>
                        </div>
                    </div>
                    {{-- Affichage de la variation de prix --}}
                    <div x-show="editPreview.priceChange !== 0" class="mt-2 pt-2 border-t border-blue-200 dark:border-blue-700">
                        <div class="flex justify-between items-center">
                            <span class="text-blue-700 dark:text-blue-400">Variation:</span>
                            <span :class="editPreview.priceChange > 0 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400'" 
                                  class="font-semibold">
                                <span x-text="editPreview.priceChange > 0 ? '+' : ''"></span><span x-text="formatPrice(Math.abs(editPreview.priceChange))"></span>
                                (<span x-text="(editPreview.priceChange > 0 ? '+' : '') + editPreview.percentageChange.toFixed(1)"></span>%)
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                    <button type="button" 
                            @click="closeEditModal()" 
                            class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Annuler
                    </button>
                    <button type="submit" 
                            class="btn-primary"
                            :disabled="isSubmittingEdit">
                        <span x-show="!isSubmittingEdit">
                            <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                            </svg>
                            Sauvegarder
                        </span>
                        <span x-show="isSubmittingEdit">
                            <svg class="w-4 h-4 mr-2 inline animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path>
                            </svg>
                            Sauvegarde...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>