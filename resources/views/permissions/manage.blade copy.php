@extends('layouts.app')

@section('title', 'Gestion des Permissions')
@section('meta_description', 'Gestion des permissions et autorisations pour les rôles et utilisateurs')

@php
    $breadcrumbs = [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Permissions', 'url' => '#']
    ];
@endphp

@push('head-scripts')
<meta name="csrf-token" content="{{ csrf_token() }}">
<style>
    [x-cloak] { 
        display: none !important; 
    }

    .tab-nav {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 12px;
        box-shadow: 0 4px 25px -2px rgba(0, 0, 0, 0.1);
    }
    
    .dark .tab-nav {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }

    .tab-button {
        transition: all 0.3s ease;
        position: relative;
    }

    .tab-button.active {
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        color: white;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
    }

    .tab-button:not(.active):hover {
        background-color: rgba(59, 130, 246, 0.1);
        transform: translateY(-1px);
    }

    .list-container {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 12px;
        box-shadow: 0 4px 25px -2px rgba(0, 0, 0, 0.1);
        max-height: 600px;
        overflow-y: auto;
    }
    
    .dark .list-container {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }

    .list-item {
        transition: all 0.2s ease;
        border-left: 4px solid transparent;
        cursor: pointer;
    }

    .list-item:hover {
        background-color: rgba(59, 130, 246, 0.05);
        border-left-color: rgba(59, 130, 246, 0.3);
        transform: translateX(2px);
    }

    .list-item.active {
        background: linear-gradient(90deg, rgba(59, 130, 246, 0.1) 0%, transparent 100%);
        border-left-color: #3b82f6;
        box-shadow: inset 0 0 0 1px rgba(59, 130, 246, 0.2);
    }

    .dark .list-item:hover {
        background-color: rgba(59, 130, 246, 0.1);
    }

    .permissions-container {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 12px;
        box-shadow: 0 4px 25px -2px rgba(0, 0, 0, 0.1);
    }
    
    .dark .permissions-container {
        background: linear-gradient(145deg, #1f2937 0%, #111827 100%);
    }

    .permission-group {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        background-color: #f9fafb;
        transition: all 0.2s ease;
    }

    .dark .permission-group {
        border-color: #4b5563;
        background-color: #374151;
    }

    .permission-group:hover {
        border-color: #3b82f6;
        box-shadow: 0 2px 8px rgba(59, 130, 246, 0.1);
    }

    .permission-item {
        transition: all 0.2s ease;
        border-radius: 6px;
    }

    .permission-item:hover {
        background-color: rgba(59, 130, 246, 0.05);
    }

    .permission-checkbox {
        transform: scale(1.1);
    }

    .permission-checkbox:checked {
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        border-color: #3b82f6;
    }

    .btn-primary {
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        color: white;
        border: none;
        padding: 0.75rem 2rem;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.2s;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
    }

    .btn-primary:hover:not(:disabled) {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(59, 130, 246, 0.4);
    }

    .btn-primary:disabled {
        opacity: 0.5;
        cursor: not-allowed;
        transform: none;
    }

    .stat-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 12px;
        padding: 1.5rem;
        color: white;
        transition: transform 0.2s ease;
    }

    .stat-card:hover {
        transform: translateY(-2px);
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

    .fade-in {
        animation: fadeIn 0.3s ease-in;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .slide-in {
        animation: slideIn 0.3s ease-out;
    }

    @keyframes slideIn {
        from { opacity: 0; transform: translateX(20px); }
        to { opacity: 1; transform: translateX(0); }
    }

    .permission-header {
        background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
        border-radius: 8px 8px 0 0;
    }

    .dark .permission-header {
        background: linear-gradient(135deg, #4b5563 0%, #374151 100%);
    }

    .search-input {
        transition: all 0.2s ease;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        padding: 0.75rem 1rem 0.75rem 2.5rem;
    }

    .search-input:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        outline: none;
    }

    .dark .search-input {
        background-color: #374151;
        border-color: #4b5563;
        color: #ffffff;
    }

    .badge {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.75rem;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 500;
    }

    .badge-role {
        background-color: rgba(59, 130, 246, 0.1);
        color: #1d4ed8;
    }

    .badge-direct {
        background-color: rgba(16, 185, 129, 0.1);
        color: #047857;
    }

    .badge-inherited {
        background-color: rgba(245, 158, 11, 0.1);
        color: #92400e;
    }
</style>
@endpush

@section('content')
<div class="space-y-6" x-data="permissionsManager()" x-init="init()">
    
    {{-- Header avec statistiques --}}
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        {{-- Titre principal --}}
        <div class="lg:col-span-1">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Gestion des Permissions</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-400">
                Gérer les autorisations des rôles et utilisateurs
            </p>
        </div>
        
        {{-- Statistiques rapides --}}
        <div class="lg:col-span-3 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-2xl font-bold">{{ $stats['total_permissions'] ?? 0 }}</p>
                        <p class="text-sm opacity-90">Permissions</p>
                    </div>
                    <svg class="w-8 h-8 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.414-7.414l-7.072 7.07a1 1 0 01-1.414 0L1.586 5.586A2 2 0 010 4.172V1a1 1 0 011-1h3.172a2 2 0 011.414.586z"></path>
                    </svg>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-2xl font-bold">{{ $stats['total_roles'] ?? 0 }}</p>
                        <p class="text-sm opacity-90">Rôles</p>
                    </div>
                    <svg class="w-8 h-8 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                </div>
            </div>

            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-2xl font-bold">{{ $stats['total_users'] ?? 0 }}</p>
                        <p class="text-sm opacity-90">Utilisateurs</p>
                    </div>
                    <svg class="w-8 h-8 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                    </svg>
                </div>
            </div>

            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xl font-bold">{{ count($groupedPermissions) }}</p>
                        <p class="text-sm opacity-90">Groupes</p>
                    </div>
                    <svg class="w-8 h-8 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Navigation par onglets --}}
    <div class="tab-nav p-1">
        <div class="flex space-x-1">
            <button @click="activeTab = 'roles'" 
                    :class="activeTab === 'roles' ? 'active' : ''"
                    class="tab-button flex-1 px-6 py-3 text-sm font-medium rounded-lg transition-all duration-300">
                <div class="flex items-center justify-center space-x-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    <span>Permissions par Rôle</span>
                </div>
            </button>
            
            <button @click="activeTab = 'users'" 
                    :class="activeTab === 'users' ? 'active' : ''"
                    class="tab-button flex-1 px-6 py-3 text-sm font-medium rounded-lg transition-all duration-300">
                <div class="flex items-center justify-center space-x-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                    </svg>
                    <span>Permissions par Utilisateur</span>
                </div>
            </button>
        </div>
    </div>

    {{-- Contenu des onglets --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        
        {{-- ONGLET RÔLES --}}
        <template x-if="activeTab === 'roles'">
            <div class="lg:col-span-12 grid grid-cols-1 lg:grid-cols-12 gap-6 fade-in">
                
                {{-- Liste des rôles --}}
                <div class="lg:col-span-4">
                    <div class="list-container">
                        {{-- Header de la liste --}}
                        <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-3">
                                Rôles disponibles
                            </h3>
                            
                            {{-- Recherche --}}
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                    </svg>
                                </div>
                                <input type="text" 
                                       x-model="roleSearch"
                                       @input.debounce.300ms="filterRoles()"
                                       placeholder="Rechercher un rôle..."
                                       class="search-input w-full dark:bg-gray-700 dark:text-white">
                            </div>
                        </div>
                        
                        {{-- Liste des rôles --}}
                        <div class="divide-y divide-gray-200 dark:divide-gray-700">
                            <template x-for="role in filteredRoles" :key="'role-' + role.id">
                                <div @click="selectRole(role.id)" 
                                     :class="selectedRoleId === role.id ? 'active' : ''"
                                     class="list-item p-4">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center text-white font-bold text-sm">
                                                <span x-text="role.name.charAt(0).toUpperCase()"></span>
                                            </div>
                                            <div>
                                                <div class="font-medium text-gray-900 dark:text-white" x-text="role.name"></div>
                                                <div class="text-sm text-gray-500 dark:text-gray-400">
                                                    <span x-text="role.permissions_count || 0"></span> permission(s)
                                                    • <span x-text="role.users_count || 0"></span> utilisateur(s)
                                                </div>
                                            </div>
                                        </div>
                                        <div x-show="selectedRoleId === role.id" class="text-blue-500">
                                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                            </svg>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                        
                        {{-- Message si aucun rôle --}}
                        <div x-show="filteredRoles.length === 0" class="p-8 text-center">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Aucun rôle trouvé</h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Essayez de modifier votre recherche.
                            </p>
                        </div>
                    </div>
                </div>
                
                {{-- Permissions du rôle sélectionné --}}
                <div class="lg:col-span-8">
                    <div x-show="selectedRoleId" class="permissions-container slide-in">
                        {{-- Header des permissions --}}
                        <div class="permission-header p-6 border-b border-gray-200 dark:border-gray-700">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-xl font-semibold text-gray-900 dark:text-white">
                                        Permissions du rôle : <span x-text="selectedRole?.name" class="text-blue-600 dark:text-blue-400"></span>
                                    </h3>
                                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                        <span x-text="selectedRolePermissions.length"></span> permission(s) assignée(s) sur 
                                        <span x-text="allPermissions.length"></span> disponible(s)
                                    </p>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <label class="inline-flex items-center">
                                        <input type="checkbox" 
                                               :checked="selectedRolePermissions.length === allPermissions.length"
                                               @change="toggleAllRolePermissions()"
                                               class="permission-checkbox rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                        <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Tout sélectionner</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        {{-- Recherche des permissions --}}
                        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                    </svg>
                                </div>
                                <input type="text" 
                                       x-model="permissionSearch"
                                       @input.debounce.300ms="filterPermissions()"
                                       placeholder="Rechercher une permission..."
                                       class="search-input w-full dark:bg-gray-700 dark:text-white">
                            </div>
                        </div>
                        
                        {{-- Liste des permissions groupées --}}
                        <div class="p-6 space-y-6 max-h-96 overflow-y-auto">
                            <template x-for="(permissions, group) in filteredPermissionGroups" :key="'group-' + group">
                                <div class="permission-group">
                                    {{-- Header du groupe --}}
                                    <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-600">
                                        <div class="flex items-center justify-between">
                                            <h4 class="font-medium text-gray-900 dark:text-white capitalize" x-text="group"></h4>
                                            <div class="flex items-center space-x-2">
                                                <span class="badge badge-role" x-text="permissions.length + ' permission(s)'"></span>
                                                <label class="inline-flex items-center">
                                                    <input type="checkbox" 
                                                           :checked="permissions.every(p => selectedRolePermissions.includes(p.id))"
                                                           @change="toggleGroupPermissions(group, permissions)"
                                                           class="permission-checkbox rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                                    <span class="ml-1 text-xs text-gray-600 dark:text-gray-400">Tout</span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    {{-- Permissions du groupe --}}
                                    <div class="p-4 space-y-3">
                                        <template x-for="permission in permissions" :key="'perm-' + permission.id">
                                            <label class="permission-item flex items-center p-2 cursor-pointer">
                                                <input type="checkbox" 
                                                       :value="permission.id"
                                                       x-model="selectedRolePermissions"
                                                       class="permission-checkbox rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                                <div class="ml-3 flex-1">
                                                    <div class="text-sm font-medium text-gray-900 dark:text-white" x-text="permission.name"></div>
                                                    <div x-show="permission.description" 
                                                         class="text-xs text-gray-500 dark:text-gray-400" 
                                                         x-text="permission.description"></div>
                                                </div>
                                            </label>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                        
                        {{-- Actions --}}
                        <div class="p-6 border-t border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                            <div class="flex items-center justify-between">
                                <div class="text-sm text-gray-600 dark:text-gray-400">
                                    <span x-text="selectedRolePermissions.length"></span> permission(s) sélectionnée(s)
                                </div>
                                <button @click="saveRolePermissions()" 
                                        :disabled="isLoading"
                                        class="btn-primary">
                                    <span x-show="!isLoading">
                                        <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        Sauvegarder les permissions
                                    </span>
                                    <span x-show="isLoading">
                                        <svg class="w-4 h-4 mr-2 inline animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                        </svg>
                                        Sauvegarde...
                                    </span>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    {{-- Message si aucun rôle sélectionné --}}
                    <div x-show="!selectedRoleId" class="permissions-container">
                        <div class="p-12 text-center">
                            <svg class="mx-auto h-16 w-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            </svg>
                            <h3 class="mt-4 text-xl font-medium text-gray-900 dark:text-white">Sélectionnez un rôle</h3>
                            <p class="mt-2 text-gray-600 dark:text-gray-400">
                                Choisissez un rôle dans la liste de gauche pour gérer ses permissions.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </template>
        
        {{-- ONGLET UTILISATEURS --}}
        <template x-if="activeTab === 'users'">
            <div class="lg:col-span-12 grid grid-cols-1 lg:grid-cols-12 gap-6 fade-in">
                
                {{-- Liste des utilisateurs --}}
                <div class="lg:col-span-4">
                    <div class="list-container">
                        {{-- Header de la liste --}}
                        <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-3">
                                Utilisateurs
                            </h3>
                            
                            {{-- Recherche --}}
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                    </svg>
                                </div>
                                <input type="text" 
                                       x-model="userSearch"
                                       @input.debounce.300ms="filterUsers()"
                                       placeholder="Rechercher un utilisateur..."
                                       class="search-input w-full dark:bg-gray-700 dark:text-white">
                            </div>
                        </div>
                        
                        {{-- Liste des utilisateurs --}}
                        <div class="divide-y divide-gray-200 dark:divide-gray-700">
                            <template x-for="user in filteredUsers" :key="'user-' + user.id">
                                <div @click="selectUser(user.id)" 
                                     :class="selectedUserId === user.id ? 'active' : ''"
                                     class="list-item p-4">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-10 h-10 rounded-full flex items-center justify-center text-white font-semibold text-sm"
                                                 :style="`background: ${getUserColor(user.name)}`">
                                                <span x-text="getUserInitials(user.name)"></span>
                                            </div>
                                            <div>
                                                <div class="font-medium text-gray-900 dark:text-white" x-text="user.name"></div>
                                                <div class="text-sm text-gray-500 dark:text-gray-400" x-text="user.email"></div>
                                                <div class="flex items-center space-x-1 mt-1">
                                                    <template x-for="role in user.roles" :key="'user-role-' + role.id">
                                                        <span class="badge badge-role text-xs" x-text="role.name"></span>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>
                                        <div x-show="selectedUserId === user.id" class="text-blue-500">
                                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                            </svg>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                        
                        {{-- Message si aucun utilisateur --}}
                        <div x-show="filteredUsers.length === 0" class="p-8 text-center">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Aucun utilisateur trouvé</h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Essayez de modifier votre recherche.
                            </p>
                        </div>
                    </div>
                </div>
                
                {{-- Permissions de l'utilisateur sélectionné --}}
                <div class="lg:col-span-8">
                    <div x-show="selectedUserId" class="permissions-container slide-in">
                        {{-- Header des permissions --}}
                        <div class="permission-header p-6 border-b border-gray-200 dark:border-gray-700">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-xl font-semibold text-gray-900 dark:text-white">
                                        Permissions de : <span x-text="selectedUser?.name" class="text-blue-600 dark:text-blue-400"></span>
                                    </h3>
                                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                        <span x-text="selectedUserPermissions.length"></span> permission(s) directe(s) • 
                                        <span x-text="userRolePermissions.length"></span> permission(s) via rôle(s)
                                    </p>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <div class="flex items-center space-x-2">
                                        <span class="badge badge-inherited">Via rôles</span>
                                        <span class="badge badge-direct">Directes</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        {{-- Informations des rôles --}}
                        <div x-show="selectedUser?.roles?.length > 0" class="p-4 bg-blue-50 dark:bg-blue-900/20 border-b border-gray-200 dark:border-gray-700">
                            <div class="flex items-center space-x-2">
                                <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <span class="text-sm text-blue-700 dark:text-blue-300">
                                    Cet utilisateur hérite des permissions via les rôles : 
                                    <template x-for="(role, index) in selectedUser?.roles" :key="'info-role-' + role.id">
                                        <span>
                                            <span class="font-semibold" x-text="role.name"></span><span x-show="index < selectedUser.roles.length - 1">, </span>
                                        </span>
                                    </template>
                                </span>
                            </div>
                        </div>
                        
                        {{-- Recherche des permissions --}}
                        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                    </svg>
                                </div>
                                <input type="text" 
                                       x-model="permissionSearch"
                                       @input.debounce.300ms="filterPermissions()"
                                       placeholder="Rechercher une permission..."
                                       class="search-input w-full dark:bg-gray-700 dark:text-white">
                            </div>
                        </div>
                        
                        {{-- Liste des permissions groupées --}}
                        <div class="p-6 space-y-6 max-h-96 overflow-y-auto">
                            <template x-for="(permissions, group) in filteredPermissionGroups" :key="'user-group-' + group">
                                <div class="permission-group">
                                    {{-- Header du groupe --}}
                                    <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-600">
                                        <div class="flex items-center justify-between">
                                            <h4 class="font-medium text-gray-900 dark:text-white capitalize" x-text="group"></h4>
                                            <div class="flex items-center space-x-2">
                                                <span class="badge badge-direct" x-text="permissions.length + ' permission(s)'"></span>
                                                <label class="inline-flex items-center">
                                                    <input type="checkbox" 
                                                           :checked="permissions.every(p => selectedUserPermissions.includes(p.id))"
                                                           @change="toggleUserGroupPermissions(group, permissions)"
                                                           class="permission-checkbox rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                                    <span class="ml-1 text-xs text-gray-600 dark:text-gray-400">Tout</span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    {{-- Permissions du groupe --}}
                                    <div class="p-4 space-y-3">
                                        <template x-for="permission in permissions" :key="'user-perm-' + permission.id">
                                            <div class="permission-item flex items-center p-2">
                                                <div class="flex items-center space-x-3 flex-1">
                                                    {{-- Checkbox pour permissions directes --}}
                                                    <label class="inline-flex items-center cursor-pointer">
                                                        <input type="checkbox" 
                                                               :value="permission.id"
                                                               x-model="selectedUserPermissions"
                                                               class="permission-checkbox rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                                        <span class="ml-2 text-sm text-gray-600 dark:text-gray-400">Direct</span>
                                                    </label>
                                                    
                                                    {{-- Informations de la permission --}}
                                                    <div class="flex-1">
                                                        <div class="flex items-center space-x-2">
                                                            <div class="text-sm font-medium text-gray-900 dark:text-white" x-text="permission.name"></div>
                                                            {{-- Indicateur si héritée du rôle --}}
                                                            <span x-show="userRolePermissions.includes(permission.id)" 
                                                                  class="badge badge-inherited text-xs">Via rôle</span>
                                                        </div>
                                                        <div x-show="permission.description" 
                                                             class="text-xs text-gray-500 dark:text-gray-400" 
                                                             x-text="permission.description"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                        
                        {{-- Actions --}}
                        <div class="p-6 border-t border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                            <div class="flex items-center justify-between">
                                <div class="text-sm text-gray-600 dark:text-gray-400">
                                    <span x-text="selectedUserPermissions.length"></span> permission(s) directe(s) sélectionnée(s)
                                    • <span x-text="userRolePermissions.length"></span> via rôle(s)
                                </div>
                                <button @click="saveUserPermissions()" 
                                        :disabled="isLoading"
                                        class="btn-primary">
                                    <span x-show="!isLoading">
                                        <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        Sauvegarder les permissions
                                    </span>
                                    <span x-show="isLoading">
                                        <svg class="w-4 h-4 mr-2 inline animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                        </svg>
                                        Sauvegarde...
                                    </span>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    {{-- Message si aucun utilisateur sélectionné --}}
                    <div x-show="!selectedUserId" class="permissions-container">
                        <div class="p-12 text-center">
                            <svg class="mx-auto h-16 w-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                            </svg>
                            <h3 class="mt-4 text-xl font-medium text-gray-900 dark:text-white">Sélectionnez un utilisateur</h3>
                            <p class="mt-2 text-gray-600 dark:text-gray-400">
                                Choisissez un utilisateur dans la liste de gauche pour gérer ses permissions directes.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>

@push('scripts')
<script>
function permissionsManager() {
    return {
        // État des onglets
        activeTab: 'roles',
        
        // Données
        roles: @json($roles),
        users: @json($users),
        allPermissions: @json($permissions),
        groupedPermissions: @json($groupedPermissions),
        stats: @json($stats),
        
        // État de recherche et filtrage
        roleSearch: '',
        userSearch: '',
        permissionSearch: '',
        
        // Données filtrées
        filteredRoles: [],
        filteredUsers: [],
        filteredPermissionGroups: {},
        
        // Sélections
        selectedRoleId: null,
        selectedUserId: null,
        selectedRole: null,
        selectedUser: null,
        
        // Permissions sélectionnées
        selectedRolePermissions: [],
        selectedUserPermissions: [],
        userRolePermissions: [], // Permissions héritées des rôles
        
        // État de chargement
        isLoading: false,
        
        // Initialisation
        init() {
            this.filteredRoles = [...this.roles];
            this.filteredUsers = [...this.users];
            this.filteredPermissionGroups = { ...this.groupedPermissions };
            
            // Sélectionner le premier rôle par défaut
            if (this.roles.length > 0) {
                this.selectRole(this.roles[0].id);
            }
        },
        
        // Gestion des rôles
        filterRoles() {
            if (!this.roleSearch.trim()) {
                this.filteredRoles = [...this.roles];
                return;
            }
            
            const search = this.roleSearch.toLowerCase();
            this.filteredRoles = this.roles.filter(role => 
                role.name.toLowerCase().includes(search)
            );
        },
        
        async selectRole(roleId) {
            if (this.selectedRoleId === roleId) return;
            
            this.selectedRoleId = roleId;
            this.selectedRole = this.roles.find(r => r.id === roleId);
            
            // Charger les permissions du rôle
            await this.loadRolePermissions();
        },
        
        async loadRolePermissions() {
            if (!this.selectedRoleId) return;
            
            this.isLoading = true;
            
            try {
                const response = await fetch(`/permissions/role-permissions?role_id=${this.selectedRoleId}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.selectedRolePermissions = data.role.permissions.map(p => p.id);
                } else {
                    this.showToast('Erreur lors du chargement des permissions', 'error');
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('Erreur de connexion', 'error');
            } finally {
                this.isLoading = false;
            }
        },
        
        async saveRolePermissions() {
            if (!this.selectedRoleId || this.isLoading) return;
            
            this.isLoading = true;
            
            try {
                const response = await fetch('/permissions/assign-permissions-to-role', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        role_id: this.selectedRoleId,
                        permissions: this.selectedRolePermissions
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.showToast('Permissions du rôle mises à jour avec succès !', 'success');
                    
                    // Mettre à jour les données locales
                    const roleIndex = this.roles.findIndex(r => r.id === this.selectedRoleId);
                    if (roleIndex !== -1) {
                        this.roles[roleIndex].permissions_count = data.role.permissions_count;
                    }
                } else {
                    this.showToast(data.message || 'Erreur lors de la sauvegarde', 'error');
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('Erreur de connexion', 'error');
            } finally {
                this.isLoading = false;
            }
        },
        
        // Gestion des utilisateurs
        filterUsers() {
            if (!this.userSearch.trim()) {
                this.filteredUsers = [...this.users];
                return;
            }
            
            const search = this.userSearch.toLowerCase();
            this.filteredUsers = this.users.filter(user => 
                user.name.toLowerCase().includes(search) ||
                user.email.toLowerCase().includes(search)
            );
        },
        
        async selectUser(userId) {
            if (this.selectedUserId === userId) return;
            
            this.selectedUserId = userId;
            this.selectedUser = this.users.find(u => u.id === userId);
            
            // Charger les permissions de l'utilisateur
            await this.loadUserPermissions();
        },
        
        async loadUserPermissions() {
            if (!this.selectedUserId) return;
            
            this.isLoading = true;
            
            try {
                const response = await fetch(`/permissions/user-permissions?user_id=${this.selectedUserId}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.selectedUserPermissions = data.user.direct_permissions.map(p => p.id);
                    this.userRolePermissions = data.user.role_permissions.map(p => p.id);
                } else {
                    this.showToast('Erreur lors du chargement des permissions', 'error');
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('Erreur de connexion', 'error');
            } finally {
                this.isLoading = false;
            }
        },
        
        async saveUserPermissions() {
            if (!this.selectedUserId || this.isLoading) return;
            
            this.isLoading = true;
            
            try {
                const response = await fetch('/permissions/assign-permissions-to-user', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        user_id: this.selectedUserId,
                        permissions: this.selectedUserPermissions
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    this.showToast('Permissions de l\'utilisateur mises à jour avec succès !', 'success');
                } else {
                    this.showToast(data.message || 'Erreur lors de la sauvegarde', 'error');
                }
            } catch (error) {
                console.error('Erreur:', error);
                this.showToast('Erreur de connexion', 'error');
            } finally {
                this.isLoading = false;
            }
        },
        
        // Gestion des permissions
        filterPermissions() {
            if (!this.permissionSearch.trim()) {
                this.filteredPermissionGroups = { ...this.groupedPermissions };
                return;
            }
            
            const search = this.permissionSearch.toLowerCase();
            const filtered = {};
            
            Object.keys(this.groupedPermissions).forEach(group => {
                const permissions = this.groupedPermissions[group].filter(permission => 
                    permission.name.toLowerCase().includes(search) ||
                    (permission.description && permission.description.toLowerCase().includes(search))
                );
                
                if (permissions.length > 0) {
                    filtered[group] = permissions;
                }
            });
            
            this.filteredPermissionGroups = filtered;
        },
        
        // Actions groupées pour les rôles
        toggleAllRolePermissions() {
            if (this.selectedRolePermissions.length === this.allPermissions.length) {
                this.selectedRolePermissions = [];
            } else {
                this.selectedRolePermissions = this.allPermissions.map(p => p.id);
            }
        },
        
        toggleGroupPermissions(group, permissions) {
            const permissionIds = permissions.map(p => p.id);
            const allSelected = permissionIds.every(id => this.selectedRolePermissions.includes(id));
            
            if (allSelected) {
                // Retirer toutes les permissions du groupe
                this.selectedRolePermissions = this.selectedRolePermissions.filter(id => 
                    !permissionIds.includes(id)
                );
            } else {
                // Ajouter toutes les permissions du groupe
                permissionIds.forEach(id => {
                    if (!this.selectedRolePermissions.includes(id)) {
                        this.selectedRolePermissions.push(id);
                    }
                });
            }
        },
        
        // Actions groupées pour les utilisateurs
        toggleUserGroupPermissions(group, permissions) {
            const permissionIds = permissions.map(p => p.id);
            const allSelected = permissionIds.every(id => this.selectedUserPermissions.includes(id));
            
            if (allSelected) {
                // Retirer toutes les permissions du groupe
                this.selectedUserPermissions = this.selectedUserPermissions.filter(id => 
                    !permissionIds.includes(id)
                );
            } else {
                // Ajouter toutes les permissions du groupe
                permissionIds.forEach(id => {
                    if (!this.selectedUserPermissions.includes(id)) {
                        this.selectedUserPermissions.push(id);
                    }
                });
            }
        },
        
        // Méthodes utilitaires
        getUserColor(userName) {
            const colors = [
                'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
                'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)',
                'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)',
                'linear-gradient(135deg, #fa709a 0%, #fee140 100%)',
                'linear-gradient(135deg, #a8edea 0%, #fed6e3 100%)',
                'linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%)',
                'linear-gradient(135deg, #a18cd1 0%, #fbc2eb 100%)'
            ];
            
            let hash = 0;
            for (let i = 0; i < userName.length; i++) {
                hash = userName.charCodeAt(i) + ((hash << 5) - hash);
            }
            
            return colors[Math.abs(hash) % colors.length];
        },
        
        getUserInitials(userName) {
            return userName.split(' ')
                .map(word => word.charAt(0).toUpperCase())
                .join('')
                .substring(0, 2);
        },
        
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