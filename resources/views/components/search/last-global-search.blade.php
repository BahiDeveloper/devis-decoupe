{{-- 
    Composant: Recherche Globale
    Fichier: resources/views/components/search/global-search.blade.php
    
    Description: Composant de recherche intelligente avec suggestions
    Fonctionnalités:
    - Recherche en temps réel avec debounce
    - Suggestions par catégorie (devis, clients, matériaux)
    - Navigation clavier (flèches, entrée, échap)
    - Raccourci clavier Ctrl+K / Cmd+K
    - Historique des recherches
    - Loading states et animations
--}}



<div class="flex items-center space-x-2">
    {{-- COMPOSANT RECHERCHE --}}
    <div x-data="globalSearch()" 
         x-init="init()"
         @keydown.window.ctrl.k.prevent="focusSearch()"
         @keydown.window.cmd.k.prevent="focusSearch()"
         class="relative">
        
        {{-- Bouton de recherche (mode collapsed) --}}
        <button @click="focusSearch()" 
                x-show="!isSearching"
                class="flex items-center px-3 py-2 text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500">
            
            {{-- Icône recherche --}}
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
            </svg>
            
            {{-- Texte et raccourci --}}
            <span class="hidden sm:inline-block mr-2">Rechercher...</span>
            <kbd class="hidden sm:inline-flex items-center px-2 py-1 text-xs font-medium text-gray-400 bg-gray-100 dark:bg-gray-700 dark:text-gray-300 rounded border border-gray-200 dark:border-gray-600">
                <span class="text-xs">⌘K</span>
            </kbd>
        </button>
        
        {{-- Input de recherche (mode actif) --}}
        <div x-show="isSearching" 
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="relative">
            
            {{-- Champ de recherche --}}
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>
                
                <input x-ref="searchInput"
                       x-model="query"
                       @input.debounce.300ms="search()"
                       @keydown.arrow-down.prevent="navigateResults('down')"
                       @keydown.arrow-up.prevent="navigateResults('up')"
                       @keydown.enter.prevent="selectResult()"
                       @keydown.escape="closeSearch()"
                       @blur="closeSearchDelayed()"
                       type="text"
                       placeholder="Rechercher devis, clients, matériaux..."
                       class="block w-full pl-10 pr-10 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                
                {{-- Bouton fermer --}}
                <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                    <button @click="closeSearch()" 
                            class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 focus:outline-none">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>
            
            {{-- Résultats de recherche (votre code existant...) --}}
            {{-- ... --}}
        </div>
    </div>

    {{-- COMPOSANT NOTIFICATIONS (SÉPARÉ) --}}
    

    @include('components.notifications.dropdown')
</div>


{{-- Script Alpine.js pour la logique de recherche --}}
<script>
    function globalSearch() {
        return {
            // État du composant
            isSearching: false,
            query: '',
            results: [],
            loading: false,
            showResults: false,
            selectedIndex: -1,
            searchTimeout: null,
            blurTimeout: null,
            
            // Initialisation
            init() {
                // Écouter les raccourcis clavier globaux
                this.setupKeyboardShortcuts();
            },
            
            // Configuration des raccourcis clavier
            setupKeyboardShortcuts() {
                document.addEventListener('keydown', (e) => {
                    // Ctrl+K ou Cmd+K pour ouvrir la recherche
                    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                        e.preventDefault();
                        this.focusSearch();
                    }
                });
            },
            
            // Donner le focus à la recherche
            focusSearch() {
                this.isSearching = true;
                this.showResults = true;
                this.$nextTick(() => {
                    this.$refs.searchInput.focus();
                });
            },
            
            // Fermer la recherche
            closeSearch() {
                this.isSearching = false;
                this.showResults = false;
                this.query = '';
                this.results = [];
                this.selectedIndex = -1;
                this.loading = false;
                
                // Annuler les timeouts
                if (this.searchTimeout) {
                    clearTimeout(this.searchTimeout);
                }
                if (this.blurTimeout) {
                    clearTimeout(this.blurTimeout);
                }
            },
            
            // Fermer avec délai (pour gérer les clics sur les résultats)
            closeSearchDelayed() {
                this.blurTimeout = setTimeout(() => {
                    this.closeSearch();
                }, 200);
            },
            
            // Effectuer la recherche
            async search() {
                if (this.query.length < 2) {
                    this.results = [];
                    this.selectedIndex = -1;
                    return;
                }
                
                this.loading = true;
                
                try {
                    const response = await fetch(`{{ route('search.global') }}?q=${encodeURIComponent(this.query)}`, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        }
                    });
                    
                    if (response.ok) {
                        const data = await response.json();
                        this.results = data.results || {};
                        this.selectedIndex = -1;
                    } else {
                        console.error('Erreur de recherche:', response.statusText);
                        this.results = [];
                    }
                } catch (error) {
                    console.error('Erreur de recherche:', error);
                    this.results = [];
                } finally {
                    this.loading = false;
                }
            },
            
            // Navigation dans les résultats avec les flèches
            navigateResults(direction) {
                const totalResults = this.getTotalResultsCount();
                
                if (totalResults === 0) return;
                
                if (direction === 'down') {
                    this.selectedIndex = this.selectedIndex < totalResults - 1 ? this.selectedIndex + 1 : 0;
                } else if (direction === 'up') {
                    this.selectedIndex = this.selectedIndex > 0 ? this.selectedIndex - 1 : totalResults - 1;
                }
            },
            
            // Sélectionner le résultat actuel
            selectResult() {
                const selectedResult = this.getSelectedResult();
                if (selectedResult && selectedResult.url) {
                    window.location.href = selectedResult.url;
                }
            },
            
            // Obtenir le nombre total de résultats
            getTotalResultsCount() {
                let total = 0;
                if (this.results.quotes) total += this.results.quotes.length;
                if (this.results.clients) total += this.results.clients.length;
                if (this.results.materials) total += this.results.materials.length;
                return total;
            },
            
            // Obtenir l'index global d'un élément dans une catégorie
            getGlobalIndex(category, localIndex) {
                let globalIndex = 0;
                
                if (category === 'quotes') {
                    return localIndex;
                }
                
                if (this.results.quotes) {
                    globalIndex += this.results.quotes.length;
                }
                
                if (category === 'clients') {
                    return globalIndex + localIndex;
                }
                
                if (this.results.clients) {
                    globalIndex += this.results.clients.length;
                }
                
                if (category === 'materials') {
                    return globalIndex + localIndex;
                }
                
                return globalIndex;
            },
            
            // Obtenir le résultat sélectionné
            getSelectedResult() {
                let currentIndex = 0;
                
                // Vérifier dans les devis
                if (this.results.quotes) {
                    if (this.selectedIndex < currentIndex + this.results.quotes.length) {
                        return this.results.quotes[this.selectedIndex - currentIndex];
                    }
                    currentIndex += this.results.quotes.length;
                }
                
                // Vérifier dans les clients
                if (this.results.clients) {
                    if (this.selectedIndex < currentIndex + this.results.clients.length) {
                        return this.results.clients[this.selectedIndex - currentIndex];
                    }
                    currentIndex += this.results.clients.length;
                }
                
                // Vérifier dans les matériaux
                if (this.results.materials) {
                    if (this.selectedIndex < currentIndex + this.results.materials.length) {
                        return this.results.materials[this.selectedIndex - currentIndex];
                    }
                }
                
                return null;
            }
            
        }
    }

    function notificationDropdown() {
        return {
            isOpen: false,
            
            toggleDropdown() {
                this.isOpen = !this.isOpen;
            },
            
            closeDropdown() {
                this.isOpen = false;
            },
            
            markAllAsRead() {
                // Logique pour marquer comme lu
                console.log('Marquer toutes les notifications comme lues');
                // Vous pouvez ajouter ici un appel AJAX vers votre backend
            }
        }
    }
</script>