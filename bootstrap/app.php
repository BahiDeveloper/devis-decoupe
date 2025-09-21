<?php

use Illuminate\Foundation\Application;
use Spatie\Permission\Middleware\RoleMiddleware;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Illuminate\Http\Request;
use Spatie\Permission\Exceptions\UnauthorizedException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // ✅ AJOUTER CETTE GESTION DES ERREURS DE PERMISSIONS
        $exceptions->render(function (UnauthorizedException $e, Request $request) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Accès refusé',
                    'error' => 'Vous n\'avez pas les permissions nécessaires pour effectuer cette action.',
                    'type' => 'permission_error'
                ], 403);
            }
            
            // Pour les requêtes normales, tu peux rediriger ou afficher une page d'erreur
            return redirect()->back()->with('error', 'Vous n\'avez pas les permissions nécessaires.');
        });
    })// ✅ AJOUTER LES ALIAS ICI
    ->withCommands([
        //
    ])
    ->withProviders([
        // Les providers sont maintenant dans bootstrap/providers.php
    ])
    // ✅ Configuration des aliases (nouveau dans Laravel 11)
    ->withBindings([
        // 'Excel' => Maatwebsite\Excel\Facades\Excel::class,
        // 'PDF' => Barryvdh\DomPDF\Facade\Pdf::class,
    ])
    ->create();
