{{-- Exemple d'intégration dans votre menu de navigation --}}
{{-- À adapter selon votre structure de layout actuelle --}}

<nav class="sidebar-navigation">
    {{-- Autres éléments de menu... --}}
    
    {{-- Section Administration avec Laravel Spatie --}}
    @canany(['manage permissions', 'manage roles', 'manage users'])
        <div class="menu-section">
            <h3 class="menu-section-title">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                </svg>
                Administration
            </h3>
            
            <ul class="menu-items">
                {{-- Gestion des Permissions --}}
                @can('manage permissions')
                    <li class="menu-item">
                        <a href="{{ route('manage-permissions.index') }}" 
                           class="menu-link {{ request()->routeIs('manage-permissions.*') ? 'active' : '' }}">
                            <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                            </svg>
                            <span>Gestion des Permissions</span>
                            <span class="menu-badge">
                                Laravel Spatie
                            </span>
                        </a>
                    </li>
                @endcan

                {{-- Gestion des Rôles --}}
                @can('manage roles')
                    <li class="menu-item">
                        <a href="{{ route('roles.index') }}" 
                           class="menu-link {{ request()->routeIs('roles.*') ? 'active' : '' }}">
                            <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            </svg>
                            <span>Gestion des Rôles</span>
                        </a>
                    </li>
                @endcan

                {{-- Gestion des Utilisateurs --}}
                @can('manage users')
                    <li class="menu-item">
                        <a href="{{ route('users.index') }}" 
                           class="menu-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                            <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                            </svg>
                            <span>Gestion des Utilisateurs</span>
                        </a>
                    </li>
                @endcan
            </ul>
        </div>
    @endcanany

    {{-- Autres sections de menu... --}}
</nav>

{{-- CSS pour le style du menu (à ajouter à votre feuille de style) --}}
<style>
.menu-section {
    margin-bottom: 2rem;
}

.menu-section-title {
    display: flex;
    align-items: center;
    font-size: 0.875rem;
    font-weight: 600;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 0.5rem;
    padding: 0 1rem;
}

.menu-items {
    list-style: none;
    padding: 0;
    margin: 0;
}

.menu-item {
    margin-bottom: 0.25rem;
}

.menu-link {
    display: flex;
    align-items: center;
    padding: 0.75rem 1rem;
    color: #374151;
    text-decoration: none;
    border-radius: 0.5rem;
    transition: all 0.2s ease;
    margin: 0 0.5rem;
}

.menu-link:hover {
    background-color: #f3f4f6;
    color: #1f2937;
    transform: translateX(4px);
}

.menu-link.active {
    background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
    color: white;
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

.menu-badge {
    margin-left: auto;
    font-size: 0.625rem;
    background-color: #10b981;
    color: white;
    padding: 0.125rem 0.375rem;
    border-radius: 0.375rem;
    font-weight: 500;
}

.menu-link.active .menu-badge {
    background-color: rgba(255, 255, 255, 0.2);
}

.dark .menu-link {
    color: #d1d5db;
}

.dark .menu-link:hover {
    background-color: #374151;
    color: #f9fafb;
}

.dark .menu-section-title {
    color: #9ca3af;
}
</style>

{{-- Alternative avec menu déroulant --}}
<div class="menu-dropdown" x-data="{ open: false }">
    <button @click="open = !open" 
            class="menu-dropdown-trigger"
            :class="{ 'active': open }">
        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
        </svg>
        <span>Administration</span>
        <svg class="w-4 h-4 ml-auto transform transition-transform" 
             :class="{ 'rotate-180': open }" 
             fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
        </svg>
    </button>
    
    <div x-show="open" 
         x-transition
         class="menu-dropdown-content">
        @can('manage permissions')
            <a href="{{ route('manage-permissions.index') }}" class="dropdown-item">
                <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                </svg>
                Gestion des Permissions
            </a>
        @endcan
        
        @can('manage roles')
            <a href="{{ route('roles.index') }}" class="dropdown-item">
                <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
                Gestion des Rôles
            </a>
        @endcan
        
        @can('manage users')
            <a href="{{ route('users.index') }}" class="dropdown-item">
                <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                </svg>
                Gestion des Utilisateurs
            </a>
        @endcan
    </div>
</div>

{{-- 
Instructions d'utilisation :

1. Adaptez la structure HTML selon votre layout existant
2. Les directives @can/@canany utilisent automatiquement Laravel Spatie
3. Ajoutez les styles CSS à votre feuille de style principale
4. Utilisez Alpine.js pour les menus déroulants si nécessaire
5. Les routes doivent correspondre à celles définies dans les fichiers de routes

Avantages de cette approche :
- Sécurité automatique avec les directives @can de Laravel Spatie
- Interface cohérente avec votre design existant
- Navigation intuitive pour les administrateurs
- Permissions granulaires par fonctionnalité
--}}