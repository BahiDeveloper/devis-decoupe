@extends('layouts.app')

@section('title', 'Détails du Rôle - ' . $role->name)
@section('meta_description', 'Détails complets du rôle ' . $role->name . ' avec permissions et utilisateurs associés')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Rôles', 'url' => route('roles.index')],
        ['label' => $role->name, 'url' => '#']
    ];
@endphp

@push('head-scripts')
<meta name="csrf-token" content="{{ csrf_token() }}">
<style>
    /* Directive pour éviter l'affichage flash */
    [x-cloak] { 
        display: none !important; 
    }

    .detail-card {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 12px;
        box-shadow: 0 4px 25px -2px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
    }
    
    .dark .detail-card {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }
    
    .detail-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 35px -2px rgba(0, 0, 0, 0.15);
    }
    
    .stat-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        transition: all 0.3s ease;
    }

    .stat-card:nth-child(2) {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    }

    .stat-card:nth-child(3) {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }

    .stat-card:nth-child(4) {
        background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
    }

    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
    }

    .permission-badge {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        transition: all 0.2s ease;
    }

    .permission-badge:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
    }

    .user-avatar {
        transition: all 0.2s ease;
    }

    .user-avatar:hover {
        transform: scale(1.1);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    }

    .action-button {
        transition: all 0.2s ease;
    }

    .action-button:hover {
        transform: translateY(-1px);
    }

    .fade-in {
        animation: fadeIn 0.5s ease-in;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .slide-in {
        animation: slideIn 0.3s ease-out;
    }

    @keyframes slideIn {
        from { opacity: 0; transform: translateX(-20px); }
        to { opacity: 1; transform: translateX(0); }
    }

    /* Styles pour les modaux */
    .modal-backdrop {
        background-color: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(4px);
    }

    .modal-content {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    }

    .dark .modal-content {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }

    .input-field {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        background-color: #ffffff;
        font-size: 0.875rem;
        transition: all 0.2s;
        outline: none;
    }

    .dark .input-field {
        background-color: #374151;
        border-color: #4b5563;
        color: #ffffff;
    }

    .input-field:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .btn-primary {
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        color: white;
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.2s;
        cursor: pointer;
    }

    .btn-primary:hover:not(:disabled) {
        transform: translateY(-1px);
        box-shadow: 0 8px 16px rgba(59, 130, 246, 0.3);
    }

    /* Permissions grid */
    .permissions-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 0.75rem;
    }

    /* Search input */
    .search-input {
        width: 100%;
        padding: 0.75rem 1rem 0.75rem 2.5rem;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        background-color: #ffffff;
        font-size: 0.875rem;
        transition: all 0.2s;
        outline: none;
    }

    .dark .search-input {
        background-color: #374151;
        border-color: #4b5563;
        color: #ffffff;
    }

    .search-input:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .search-input::placeholder {
        color: #9ca3af;
    }

    .dark .search-input::placeholder {
        color: #6b7280;
    }

    /* Users grid */
    .users-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 1rem;
    }
</style>
@endpush

@section('content')
<div class="space-y-6" x-data="roleShow()" x-init="init()">
    
    {{-- Header avec informations principales --}}
    <div class="detail-card p-6 fade-in">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
            {{-- Informations du rôle --}}
            <div class="flex items-center space-x-4">
                <div class="w-16 h-16 rounded-full flex items-center justify-center text-white font-bold text-xl flex-shrink-0"
                     style="background: {{ $role->name === 'super-admin' ? 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)' : ($role->name === 'admin' ? 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)' : 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)') }}">
                    {{ strtoupper(substr($role->name, 0, 2)) }}
                </div>
                
                <div>
                    <div class="flex items-center space-x-3">
                        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">{{ $role->name }}</h1>
                        @if(in_array($role->name, ['super-admin', 'admin']))
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-400">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                </svg>
                                Rôle Système
                            </span>
                        @endif
                    </div>
                    
                    <p class="text-gray-600 dark:text-gray-400 mt-1">
                        {{ $role->description ?: 'Aucune description disponible' }}
                    </p>
                    
                    <div class="flex items-center space-x-4 mt-2 text-sm text-gray-500 dark:text-gray-400">
                        <span>Guard: <span class="font-medium">{{ $role->guard_name }}</span></span>
                        <span>•</span>
                        <span>Créé le {{ $role->created_at->format('d/m/Y à H:i') }}</span>
                        @if($role->updated_at != $role->created_at)
                            <span>•</span>
                            <span>Modifié le {{ $role->updated_at->format('d/m/Y à H:i') }}</span>
                        @endif
                    </div>
                </div>
            </div>
            
            {{-- Actions --}}
            <div class="mt-6 lg:mt-0 flex items-center space-x-3">
                <a href="{{ route('roles.index') }}" 
                   class="action-button inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                    </svg>
                    Retour à la liste
                </a>
                
                @if(!in_array($role->name, ['super-admin', 'admin']) || auth()->user()->hasRole('super-admin'))
                    <button @click="openEditModal()" 
                            class="action-button inline-flex items-center px-4 py-2 bg-yellow-600 hover:bg-yellow-700 text-white rounded-lg transition-colors">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                        </svg>
                        Modifier
                    </button>
                @endif
                
                @if(!in_array($role->name, ['super-admin', 'admin']))
                    <button @click="duplicateRole()" 
                            class="action-button inline-flex items-center px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg transition-colors">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                        </svg>
                        Dupliquer
                    </button>
                    
                    @if($role->users->count() === 0)
                        <button @click="openDeleteModal()" 
                                class="action-button inline-flex items-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                            Supprimer
                        </button>
                    @endif
                @endif
            </div>
        </div>
    </div>

    {{-- Statistiques rapides --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="stat-card rounded-lg p-6 text-white slide-in">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ $role->users->count() }}</p>
                    <p class="text-sm opacity-90">Utilisateurs</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div class="stat-card rounded-lg p-6 text-white slide-in" style="animation-delay: 0.1s;">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ $role->permissions->count() }}</p>
                    <p class="text-sm opacity-90">Permissions</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div class="stat-card rounded-lg p-6 text-white slide-in" style="animation-delay: 0.2s;">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-2xl font-bold">{{ $role->guard_name }}</p>
                    <p class="text-sm opacity-90">Guard</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div class="stat-card rounded-lg p-6 text-white slide-in" style="animation-delay: 0.3s;">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xl font-bold">{{ $role->created_at->diffForHumans() }}</p>
                    <p class="text-sm opacity-90">Créé</p>
                </div>
                <div class="p-3 bg-white bg-opacity-20 rounded-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Contenu principal avec onglets --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        {{-- Colonne principale --}}
        <div class="lg:col-span-2 space-y-6">
            
            {{-- Section Permissions --}}
            <div class="detail-card p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-semibold text-gray-900 dark:text-white flex items-center">
                        <svg class="w-5 h-5 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                        Permissions (<span x-text="filteredPermissions.length"></span>)
                    </h2>
                    
                    @if(!in_array($role->name, ['super-admin', 'admin']) || auth()->user()->hasRole('super-admin'))
                        <button @click="openEditModal()" 
                                class="text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-200 text-sm font-medium">
                            Gérer les permissions
                        </button>
                    @endif
                </div>
                
                @if($role->permissions->count() > 0)
                    {{-- Zone de recherche --}}
                    <div class="mb-6">
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                            </div>
                            <input type="text" 
                                   x-model="permissionSearch"
                                   @input="filterPermissions()"
                                   placeholder="Rechercher une permission..."
                                   class="search-input">
                        </div>
                        
                        {{-- Compteur et clear --}}
                        <div class="flex items-center justify-between mt-2">
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                <span x-text="filteredPermissions.length"></span> permission(s) 
                                <span x-show="permissionSearch.length > 0">
                                    trouvée(s) pour "<span x-text="permissionSearch" class="font-medium"></span>"
                                </span>
                            </p>
                            
                            <button x-show="permissionSearch.length > 0" 
                                    @click="clearPermissionSearch()"
                                    class="text-sm text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-200 font-medium">
                                Effacer
                            </button>
                        </div>
                    </div>

                    {{-- Grid des permissions --}}
                    <div class="permissions-grid">
                        <template x-for="permission in filteredPermissions" :key="permission.id">
                            <div class="permission-badge p-3 rounded-lg text-white">
                                <div class="flex items-start space-x-2">
                                    <div class="p-1.5 bg-white bg-opacity-20 rounded-lg flex-shrink-0">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h3 class="font-medium text-white truncate text-sm" x-text="permission.name"></h3>
                                        <p x-show="permission.description" 
                                           class="text-xs text-white opacity-80 mt-1" 
                                           x-text="permission.description"></p>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Message aucun résultat --}}
                    <div x-show="filteredPermissions.length === 0 && permissionSearch.length > 0" 
                         x-transition
                         class="text-center py-8">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Aucune permission trouvée</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Aucune permission ne correspond à "<span x-text="permissionSearch" class="font-medium"></span>"
                        </p>
                        <div class="mt-4">
                            <button @click="clearPermissionSearch()" 
                                    class="text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-200 text-sm font-medium">
                                Effacer la recherche
                            </button>
                        </div>
                    </div>
                @else
                    <div class="text-center py-8">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                        <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Aucune permission</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Ce rôle n'a aucune permission assignée.</p>
                        @if(!in_array($role->name, ['super-admin', 'admin']) || auth()->user()->hasRole('super-admin'))
                            <div class="mt-6">
                                <button @click="openEditModal()" 
                                        class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                    </svg>
                                    Ajouter des permissions
                                </button>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Section Utilisateurs --}}
            <div class="detail-card p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-semibold text-gray-900 dark:text-white flex items-center">
                        <svg class="w-5 h-5 mr-2 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                        </svg>
                        Utilisateurs ({{ $role->users->count() }})
                    </h2>
                    
                    <a href="#" class="text-green-600 hover:text-green-800 dark:text-green-400 dark:hover:text-green-200 text-sm font-medium">
                        Voir tous les utilisateurs
                    </a>
                </div>
                
                @if($role->users->count() > 0)
                    <div class="users-grid">
                        @foreach($role->users as $user)
                            <div class="flex items-center space-x-4 p-4 bg-gray-50 dark:bg-gray-800 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                                <div class="user-avatar w-12 h-12 rounded-full bg-gradient-to-r from-blue-500 to-purple-600 flex items-center justify-center text-white font-semibold">
                                    {{ strtoupper(substr($user->name, 0, 2)) }}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ $user->name }}</p>
                                    <p class="text-sm text-gray-500 dark:text-gray-400 truncate">{{ $user->email }}</p>
                                    @if($user->created_at)
                                        <p class="text-xs text-gray-400 dark:text-gray-500">Inscrit le {{ $user->created_at->format('d/m/Y') }}</p>
                                    @endif
                                </div>
                                <div class="flex-shrink-0">
                                    <a href="#" class="text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-200">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-8">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                        </svg>
                        <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Aucun utilisateur</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Ce rôle n'est assigné à aucun utilisateur pour le moment.</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Sidebar --}}
        <div class="space-y-6">
            {{-- Informations techniques --}}
            <div class="detail-card p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center">
                    <svg class="w-5 h-5 mr-2 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Informations
                </h3>
                
                <dl class="space-y-3">
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">ID</dt>
                        <dd class="text-sm text-gray-900 dark:text-white font-mono">#{{ $role->id }}</dd>
                    </div>
                    
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Guard</dt>
                        <dd class="text-sm text-gray-900 dark:text-white">{{ $role->guard_name }}</dd>
                    </div>
                    
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Date de création</dt>
                        <dd class="text-sm text-gray-900 dark:text-white">{{ $role->created_at->format('d/m/Y à H:i') }}</dd>
                    </div>
                    
                    <div>
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Dernière modification</dt>
                        <dd class="text-sm text-gray-900 dark:text-white">{{ $role->updated_at->format('d/m/Y à H:i') }}</dd>
                    </div>
                    
                    @if($role->updated_at != $role->created_at)
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Modifié il y a</dt>
                            <dd class="text-sm text-gray-900 dark:text-white">{{ $role->updated_at->diffForHumans() }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            {{-- Actions rapides --}}
            <div class="detail-card p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center">
                    <svg class="w-5 h-5 mr-2 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                    Actions rapides
                </h3>
                
                <div class="space-y-3">
                    @if(!in_array($role->name, ['super-admin', 'admin']) || auth()->user()->hasRole('super-admin'))
                        <button @click="openEditModal()" 
                                class="w-full action-button flex items-center justify-center px-4 py-2 bg-yellow-600 hover:bg-yellow-700 text-white rounded-lg transition-colors text-sm">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                            </svg>
                            Modifier le rôle
                        </button>
                    @endif
                    
                    @if(!in_array($role->name, ['super-admin', 'admin']))
                        <button @click="duplicateRole()" 
                                class="w-full action-button flex items-center justify-center px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg transition-colors text-sm">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                            </svg>
                            Dupliquer le rôle
                        </button>
                    @endif
                    
                    <button @click="exportRole()" 
                            class="w-full action-button flex items-center justify-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors text-sm">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        Exporter
                    </button>
                    
                    @if(!in_array($role->name, ['super-admin', 'admin']) && $role->users->count() === 0)
                        <button @click="openDeleteModal()" 
                                class="w-full action-button flex items-center justify-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors text-sm">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                            Supprimer le rôle
                        </button>
                    @endif
                </div>
            </div>

            {{-- Historique récent (placeholder) --}}
            <div class="detail-card p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center">
                    <svg class="w-5 h-5 mr-2 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Activité récente
                </h3>
                
                <div class="space-y-3 text-sm">
                    <div class="flex items-center space-x-3">
                        <div class="w-2 h-2 bg-green-500 rounded-full"></div>
                        <span class="text-gray-600 dark:text-gray-400">Rôle créé le {{ $role->created_at->format('d/m/Y') }}</span>
                    </div>
                    
                    @if($role->updated_at != $role->created_at)
                        <div class="flex items-center space-x-3">
                            <div class="w-2 h-2 bg-blue-500 rounded-full"></div>
                            <span class="text-gray-600 dark:text-gray-400">Dernière modification {{ $role->updated_at->diffForHumans() }}</span>
                        </div>
                    @endif
                    
                    <div class="flex items-center space-x-3">
                        <div class="w-2 h-2 bg-purple-500 rounded-full"></div>
                        <span class="text-gray-600 dark:text-gray-400">{{ $role->permissions->count() }} permission(s) assignées</span>
                    </div>
                    
                    <div class="flex items-center space-x-3">
                        <div class="w-2 h-2 bg-orange-500 rounded-full"></div>
                        <span class="text-gray-600 dark:text-gray-400">{{ $role->users->count() }} utilisateur(s) avec ce rôle</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL DE SUPPRESSION --}}
    <div x-cloak
         x-show="showDeleteModal" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto modal-backdrop"
         @click.self="closeDeleteModal()"
         style="display: none;">
        
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
            </div>
            
            {{-- Modal Panel --}}
            <div x-show="showDeleteModal"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="inline-block align-bottom modal-content rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full">
                
                {{-- Header avec icône danger --}}
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="w-10 h-10 bg-red-100 dark:bg-red-900/20 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.314 15.5c-.77.833.192 2.5 1.732 2.5z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                Confirmer la suppression
                            </h3>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Cette action est irréversible
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Body --}}
                <div class="px-6 py-4">
                    <p class="text-gray-700 dark:text-gray-300">
                        Êtes-vous sûr de vouloir supprimer définitivement le rôle <strong>{{ $role->name }}</strong> ?
                    </p>
                </div>

                {{-- Actions --}}
                <div class="px-6 py-4 bg-gray-50 dark:bg-gray-800 flex justify-end space-x-3">
                    <button type="button" 
                            @click="closeDeleteModal()" 
                            class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-600 transition-colors">
                        Annuler
                    </button>
                    <button type="button" 
                            @click="confirmDelete()"
                            :disabled="isDeleting"
                            class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                        <span x-show="!isDeleting" class="flex items-center">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                            Supprimer
                        </span>
                        <span x-show="isDeleting" class="flex items-center">
                            <svg class="w-4 h-4 mr-2 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                            </svg>
                            Suppression...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function roleShow() {
    return {
        role: @json($role),
        
        // État des modaux
        showDeleteModal: false,
        
        // État de soumission
        isDeleting: false,
        
        // Recherche des permissions
        permissionSearch: '',
        filteredPermissions: [],
        
        // Initialisation
        init() {
            this.setupEventListeners();
            this.initializePermissions();
        },
        
        setupEventListeners() {
            // Écouter les événements clavier
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    this.closeDeleteModal();
                }
            });
        },
        
        // Initialiser les permissions
        initializePermissions() {
            this.filteredPermissions = this.role.permissions || [];
        },
        
        // Filtrer les permissions
        filterPermissions() {
            if (!this.permissionSearch.trim()) {
                this.filteredPermissions = this.role.permissions || [];
                return;
            }
            
            const search = this.permissionSearch.toLowerCase();
            this.filteredPermissions = (this.role.permissions || []).filter(permission => {
                return permission.name.toLowerCase().includes(search) ||
                       (permission.description && permission.description.toLowerCase().includes(search));
            });
        },
        
        // Effacer la recherche des permissions
        clearPermissionSearch() {
            this.permissionSearch = '';
            this.filteredPermissions = this.role.permissions || [];
        },
        
        // Gestion des modaux
        openEditModal() {
            window.location.href = '/roles/' + this.role.id + '/edit';
        },
        
        openDeleteModal() {
            this.showDeleteModal = true;
        },
        
        closeDeleteModal() {
            this.showDeleteModal = false;
        },
        
        // Actions
        async duplicateRole() {
            try {
                const response = await fetch('/roles/bulk-action', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'duplicate',
                        roles: [this.role.id]
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.showToast('Rôle dupliqué avec succès !', 'success');
                    setTimeout(() => {
                        window.location.href = '/roles';
                    }, 1500);
                } else {
                    this.showToast(data.message || 'Erreur lors de la duplication', 'error');
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('Erreur de connexion', 'error');
            }
        },
        
        async exportRole() {
            this.showToast('Fonctionnalité d\'export en cours de développement', 'info');
        },
        
        async confirmDelete() {
            if (this.isDeleting) return;
            
            this.isDeleting = true;
            
            try {
                const response = await fetch(`/roles/${this.role.id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    }
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.showToast('Rôle supprimé avec succès !', 'success');
                    setTimeout(() => {
                        window.location.href = '/roles';
                    }, 1500);
                } else {
                    this.showToast(data.message || 'Erreur lors de la suppression', 'error');
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('Erreur de connexion', 'error');
            } finally {
                this.isDeleting = false;
            }
        },
        
        // Méthodes utilitaires
        showToast(message, type = 'info') {
            // Créer un élément toast
            const toast = document.createElement('div');
            toast.className = `fixed top-4 right-4 z-50 px-6 py-4 rounded-lg shadow-lg transform transition-all duration-300 translate-x-full`;
            
            // Styles selon le type
            const styles = {
                success: 'bg-green-500 text-white',
                error: 'bg-red-500 text-white',
                warning: 'bg-yellow-500 text-white',
                info: 'bg-blue-500 text-white'
            };
            
            toast.className += ` ${styles[type] || styles.info}`;
            toast.textContent = message;
            
            document.body.appendChild(toast);
            
            // Animation d'entrée
            setTimeout(() => {
                toast.classList.remove('translate-x-full');
            }, 100);
            
            // Auto-suppression
            setTimeout(() => {
                toast.classList.add('translate-x-full');
                setTimeout(() => {
                    if (document.body.contains(toast)) {
                        document.body.removeChild(toast);
                    }
                }, 300);
            }, 3000);
        }
    };
}
</script>
@endpush
@endsection