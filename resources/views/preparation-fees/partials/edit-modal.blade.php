{{-- resources/views/preparation-fees/partials/edit-modal.blade.php --}}

{{-- MODAL DE MODIFICATION DES FRAIS DE PRÉPARATION --}}
<div x-cloak
     x-show="showEditModal" 
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-50 overflow-y-auto"
     style="background-color: rgba(0, 0, 0, 0.5); backdrop-filter: blur(4px); display: none;"
     @click.self="closeEditModal()"
     @keydown.escape="closeEditModal()">
    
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
             class="inline-block align-bottom bg-white dark:bg-gray-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            
            {{-- Header --}}
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        Modifier le frais de préparation
                    </h3>
                    <button @click="closeEditModal()" 
                            class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Body --}}
            <form @submit.prevent="submitEditForm()" class="px-6 py-4">
                
                {{-- Niveau --}}
                <div class="mb-4">
                    <label for="edit_level" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Niveau <span class="text-red-500">*</span>
                    </label>
                    <input type="text" 
                           id="edit_level"
                           x-model="editForm.level"
                           class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition-colors" 
                           :class="{ 'border-red-500 focus:ring-red-500': editFormErrors.level }"
                           placeholder="Ex: ready, adjustment, vectorization..."
                           required>
                    <div x-show="editFormErrors.level" 
                         class="text-red-500 text-sm mt-1" 
                         x-text="editFormErrors.level"></div>
                    <div class="text-gray-500 text-xs mt-1">Niveau de préparation du fichier</div>
                </div>

                {{-- Description --}}
                <div class="mb-4">
                    <label for="edit_description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Description <span class="text-red-500">*</span>
                    </label>
                    <textarea id="edit_description"
                              x-model="editForm.description"
                              rows="3"
                              class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition-colors"
                              :class="{ 'border-red-500 focus:ring-red-500': editFormErrors.description }"
                              placeholder="Description détaillée du niveau de préparation..."
                              required></textarea>
                    <div x-show="editFormErrors.description" 
                         class="text-red-500 text-sm mt-1" 
                         x-text="editFormErrors.description"></div>
                </div>

                {{-- Montant frais --}}
                <div class="mb-4">
                    <label for="edit_fee_amount" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Montant du frais (FCFA HT) <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="number" 
                               id="edit_fee_amount"
                               x-model="editForm.fee_amount"
                               min="0"
                               step="1"
                               class="w-full px-3 py-2 pr-16 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition-colors" 
                               :class="{ 'border-red-500 focus:ring-red-500': editFormErrors.fee_amount }"
                               placeholder="Ex: 10000"
                               required>
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                            <span class="text-gray-500 text-sm">FCFA</span>
                        </div>
                    </div>
                    <div x-show="editFormErrors.fee_amount" 
                         class="text-red-500 text-sm mt-1" 
                         x-text="editFormErrors.fee_amount"></div>
                    <div class="text-gray-500 text-xs mt-1">Montant fixe pour ce niveau (0 = gratuit)</div>
                </div>

                {{-- Sort Order --}}
                <div class="mb-4">
                    <label for="edit_sort_order" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Ordre d'affichage
                    </label>
                    <input type="number" 
                           id="edit_sort_order"
                           x-model="editForm.sort_order"
                           min="0"
                           step="1"
                           class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition-colors"
                           placeholder="Ex: 1, 2, 3...">
                    <div class="text-gray-500 text-xs mt-1">Plus le chiffre est petit, plus l'élément apparaît en premier</div>
                </div>

                {{-- Statut --}}
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Statut
                    </label>
                    <label class="flex items-center">
                        <input type="checkbox" 
                               x-model="editForm.active"
                               class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 transition-colors">
                        <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Frais actif</span>
                    </label>
                </div>

                {{-- Actions --}}
                <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                    <button type="button" 
                            @click="closeEditModal()" 
                            class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Annuler
                    </button>
                    <button type="submit" 
                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                            :disabled="isSubmittingEdit">
                        <span x-show="!isSubmittingEdit" class="flex items-center">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                            Modifier le frais
                        </span>
                        <span x-show="isSubmittingEdit" class="flex items-center">
                            <svg class="w-4 h-4 mr-2 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path>
                            </svg>
                            Modification...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Styles CSS spécifiques au modal --}}
<style>
    /* Styles pour le modal d'édition */
    .modal-edit {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    }

    .dark .modal-edit {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }

    /* Animation pour les erreurs */
    .error-shake {
        animation: shake 0.5s ease-in-out;
    }

    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-5px); }
        75% { transform: translateX(5px); }
    }

    /* Focus states améliorés */
    .form-input:focus {
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .form-input.error:focus {
        box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
    }
</style>