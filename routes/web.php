<?php

use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Application;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\PdfController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\DxfFileController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\QuotePdfController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\QuoteLineController;
use App\Http\Controllers\SheetSizeController;
use App\Http\Controllers\CuttingFeeController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\SheetPriceController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\CompanyInfoController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\QuoteHistoryController;
use App\Http\Controllers\SystemSettingController;
use App\Http\Controllers\MaterialWizardController;
use App\Http\Controllers\PreparationFeeController;
use App\Http\Controllers\ManagePermissionController;
use App\Http\Controllers\NotificationStreamController;

/*
|--------------------------------------------------------------------------
| Web Routes - DYM Manufacture Devis System
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('login'); // Assurez-vous que votre route de connexion est nommée 'login'
});

Route::middleware('auth')->group(function () {
    
    Route::middleware(['verified'])->group(function () {
    
        // =============================================================================
        // DASHBOARD & ANALYTICS
        // =============================================================================
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/analytics', [DashboardController::class, 'analytics'])->name('dashboard.analytics');
        Route::get('/dashboard/stats', [DashboardController::class, 'getStats'])->name('dashboard.stats');
    


        // Routes protégées par permissions - Accessible aux administrateurs et super-admin
        // Route::middleware(['role:admin|super-admin'])->group(function () {
            
        // Routes principales des rôles (RESTful)
        Route::resource('roles', RoleController::class)->except(['create', 'edit']);
        
        // Routes spéciales pour les actions avancées
        Route::prefix('roles')->name('roles.')->group(function () {
            
            // Action en lot
            Route::post('bulk-action', [RoleController::class, 'bulkAction'])
                ->name('bulk-action');
            
            // Suppression forcée (super-admin uniquement)
            Route::delete('{role}/force', [RoleController::class, 'forceDestroy'])
                ->name('force-destroy')
                ->middleware('role:super-admin');
            
            // Duplication d'un rôle
            Route::post('{role}/duplicate', [RoleController::class, 'duplicate'])
                ->name('duplicate');
            
            // Export des rôles
            Route::get('export', [RoleController::class, 'export'])
                ->name('export');
            
            // Import des rôles (pour plus tard)
            Route::post('import', [RoleController::class, 'import'])
                ->name('import')
                ->middleware('role:super-admin');
            
            // Statistiques avancées
            Route::get('stats', [RoleController::class, 'getStats'])
                ->name('stats');
            
            // Recherche rapide (pour autocomplete)
            Route::get('search', [RoleController::class, 'search'])
                ->name('search');
        });


        // GESTION DES PERMISSIONS
        
        // Gestion des permissions (super-admin uniquement)
        Route::prefix('permissions')->name('permissions.')->group(function () {
            
            Route::get('/', [PermissionController::class, 'index'])
                ->name('index');
            
            Route::post('/', [PermissionController::class, 'store'])
                ->name('store');
            
            Route::put('{permission}', [PermissionController::class, 'update'])
                ->name('update');
            
            Route::delete('{permission}', [PermissionController::class, 'destroy'])
                ->name('destroy');
            
            // Synchronisation des permissions depuis le code
            Route::post('sync', [PermissionController::class, 'syncPermissions'])
                ->name('sync');
        });
            
        // ====================================================================================
        // GESTION DES UTILISATEURS
        // =====================================================================================
        Route::resource('users', UserController::class);
        Route::post('users/bulk-action', [UserController::class, 'bulkAction']);





        // ================================================================================
        // MANAGEMENT D EPERMISSIONS DE USERS:ROLES ON VERIFIERA APRES AVEC L'EXISTANT DE SPERMISSION
        // ET VOIC CE QU'ON PEUT SUPPRIMER ET CONSERVER
       
            // ->middleware('permission:manage permissions'); // Spatie permission middleware
        
        // Routes pour la gestion des permissions des rôles
        Route::prefix('manage-permissions')->name('manage-permissions.')->group(function () {
            Route::get('/', [ManagePermissionController::class, 'index'])
            ->name('index');

            // Attribution/retrait de permissions à un rôle
            Route::post('/assign-role-permissions', [ManagePermissionController::class, 'assignPermissionsToRole'])
                ->name('assign-role-permissions');
            
            // Attribution/retrait de permissions directes à un utilisateur
            Route::post('/assign-user-permissions', [ManagePermissionController::class, 'assignPermissionsToUser'])
                ->name('assign-user-permissions');
            
            // Récupérer les permissions d'un rôle spécifique
            Route::get('/role-permissions', [ManagePermissionController::class, 'getRolePermissions'])
                ->name('get-role-permissions');
            
            // Récupérer les permissions d'un utilisateur spécifique
            Route::get('/user-permissions', [ManagePermissionController::class, 'getUserPermissions'])
                ->name('get-user-permissions');
            
            // Recherche de permissions
            Route::get('/search-permissions', [ManagePermissionController::class, 'searchPermissions'])
                ->name('search-permissions');
            
            // Statistiques des permissions
            Route::get('/stats', [ManagePermissionController::class, 'getPermissionStats'])
                ->name('stats');
        });


        /********** DEBUT BLOC WIZARD **************/
            Route::prefix('materials/wizard')->name('materials.wizard.')->group(function () {
                Route::get('/', [MaterialWizardController::class, 'index'])->name('index');
                Route::post('/create', [MaterialWizardController::class, 'create'])->name('create');
            });
        /************** FIN BLOC WIZARD  **************/
        



        // Matériaux
        Route::prefix('materials')->name('materials.')->group(function () {
            // CRUD classique
            Route::get('/', [MaterialController::class, 'index'])->name('index');
            Route::get('/create', [MaterialController::class, 'create'])->name('create');
            Route::post('/', [MaterialController::class, 'store'])->name('store');
            Route::get('/{material}', [MaterialController::class, 'show'])->name('show');
            Route::get('/{material}/edit', [MaterialController::class, 'edit'])->name('edit');
            Route::put('/{material}', [MaterialController::class, 'update'])->name('update');
            Route::delete('/{material}', [MaterialController::class, 'destroy'])->name('destroy');
            
            // Actions spécifiques
            Route::get('/{material}/export', [MaterialController::class, 'export'])->name('export');
            Route::post('/{material}/toggle-status', [MaterialController::class, 'toggleStatus'])->name('toggle.status'); // ← Changé ici
            Route::post('/bulk-action', [MaterialController::class, 'bulkAction'])->name('bulk.action'); // ← Aussi corrigé
            
            // API endpoints pour matériaux
            Route::get('/{material}/pricing', [MaterialController::class, 'getPricing'])->name('pricing');
            Route::post('/{material}/calculate-cost', [MaterialController::class, 'calculateCost'])->name('calculate.cost'); // ← Aussi corrigé

            /**
             * API pour récupérer les matériaux (optionnel)
             * GET /materials/api?active=true&search=acier&has_pricing=complete
             */
            Route::get('/materials/api', [MaterialController::class, 'api'])
                ->name('materials.api');
        });
            
        //les tailles des feuilles
        // Routes CRUD pour les tailles de feuilles
        Route::resource('sheet-sizes', SheetSizeController::class);
        
        // Actions spéciales
        Route::post('sheet-sizes/bulk-update', [SheetSizeController::class, 'bulkUpdate'])->name('sheet-sizes.bulk-update');
        // Actions en masse (bulk operations)
        Route::post('sheet-sizes/bulk-update', [SheetSizeController::class, 'bulkUpdate'])
            ->name('sheet-sizes.bulk-update');

        // API pour récupérer les tailles (utilisé dans les sélecteurs d'autres formulaires)
        Route::get('api/sheet-sizes', [SheetSizeController::class, 'getSizes'])
            ->name('api.sheet-sizes.get-sizes');

        // Import et export
        Route::post('sheet-sizes/import', [SheetSizeController::class, 'import'])
            ->name('sheet-sizes.import');
            
        Route::get('sheet-sizes/export', [SheetSizeController::class, 'export'])
            ->name('sheet-sizes.export');
        Route::get('api/sheet-sizes', [SheetSizeController::class, 'getSizes'])->name('api.sheet-sizes.get-sizes');


        // Prix des feuilles
        Route::resource('sheet-prices', SheetPriceController::class);
        Route::get('materials/{material}/sheet-prices', [SheetPriceController::class, 'byMaterial'])->name('sheet-prices.by-material');
        Route::post('sheet-prices/bulk-update', [SheetPriceController::class, 'bulkUpdate'])->name('sheet-prices.bulk-update');
        Route::get('sheet-prices/{sheetPrice}/history', [SheetPriceController::class, 'history'])->name('sheet-prices.history');
        
        // Forfaits de découpe
        Route::resource('cutting-fees', CuttingFeeController::class);
        // Route::get('materials/{material}/cutting-fees', [CuttingFeeController::class, 'byMaterial'])->name('cutting-fees.by-material');
        Route::post('cutting-fees/bulk-update', [CuttingFeeController::class, 'bulkUpdate'])->name('cutting-fees.bulk-update');
        
        // Route::resource('cutting-fees', CuttingFeeController::class);
        
        // Routes spécialisées pour les forfaits
        Route::prefix('cutting-fees')->name('cutting-fees.')->group(function () {
            // Vue par matériau spécifique
            Route::get('/material/{material}', [CuttingFeeController::class, 'byMaterial'])
                ->name('by-material');
            
            // Rapport de couverture des épaisseurs
            Route::get('/reports/coverage', [CuttingFeeController::class, 'coverageReport'])
                ->name('coverage-report');
            
            // Modification en lot de plusieurs forfaits
            Route::post('/bulk-update', [CuttingFeeController::class, 'bulkUpdate'])
                ->name('bulk-update');
            
            // Import depuis fichier Excel/CSV
            Route::post('/import', [CuttingFeeController::class, 'import'])
                ->name('import');
            
            // Clonage de forfaits entre matériaux
            Route::post('/clone', [CuttingFeeController::class, 'cloneToMaterial'])
                ->name('clone');
            
            // Suggestions de structure optimale
            Route::get('/material/{material}/suggestions', [CuttingFeeController::class, 'suggestOptimal'])
                ->name('suggest-optimal');
        });
        
        // route spécialisées pour les frais de préparation
        Route::resource('preparation-fees', PreparationFeeController::class);
        Route::post('/preparation-fees/bulk-delete', [PreparationFeeController::class, 'bulkDelete'])->name('preparation-fees.bulk-delete');

        // Routes API pour intégration JavaScript
        // Route::prefix('api/cutting-fees')->name('api.cutting-fees.')->group(function () {
        //     // Calcul de forfait pour matériau + épaisseur
        //     Route::get('/calculate', [CuttingFeeController::class, 'getFee'])
        //          ->name('calculate');
            
        //     // Vérification couverture d'un matériau
        //     Route::get('/coverage/{material}', [CuttingFeeController::class, 'checkCoverage'])
        //          ->name('coverage');
        // });


        // =============================================================================
            // API ROUTES POUR INTÉGRATIONS
        // =============================================================================
        Route::prefix('api')->name('api.')->group(function () {
            
            // Import temps laser depuis logiciel CAM
            Route::post('laser-time/import', [ApiController::class, 'importLaserTime'])->name('laser-time.import');
            Route::post('quotes/{quote}/laser-time', [ApiController::class, 'updateLaserTime'])->name('quotes.laser-time');
            
            // Endpoints pour frontend AJAX
            Route::middleware('auth')->group(function () {
                Route::get('materials/{material}/pricing', [ApiController::class, 'getMaterialPricing'])->name('materials.pricing');
                Route::get('quotes/{quote}/calculate', [ApiController::class, 'calculateQuote'])->name('quotes.calculate');
                Route::post('quotes/quick-quote', [ApiController::class, 'quickQuote'])->name('quotes.quick');
                Route::get('dashboard/widgets', [ApiController::class, 'dashboardWidgets'])->name('dashboard.widgets');
            });

            Route::get('/pricing-data', [ApiController::class, 'getPricingData'])->name('pricing-data');
        });




        // Frais de préparation
        Route::resource('preparation-fees', PreparationFeeController::class);
        Route::post('preparation-fees/{preparationFee}/toggle-status', [PreparationFeeController::class, 'toggleStatus'])->name('preparation-fees.toggle-status');
    
        // =============================================================================
        // GESTION CLIENTS
        // =============================================================================
        Route::resource('clients', ClientController::class);
        Route::get('clients/{client}/quotes', [ClientController::class, 'quotes'])->name('clients.quotes');
        Route::get('clients/{client}/stats', [ClientController::class, 'stats'])->name('clients.stats');
        Route::post('clients/{client}/toggle-status', [ClientController::class, 'toggleStatus'])->name('clients.toggle-status');
        Route::get('clients-search', [ClientController::class, 'search'])->name('clients.search');
        Route::post('/clients/bulk-action', [ClientController::class, 'bulkAction'])->name('clients.bulk-action');

    
        // =============================================================================
        // GESTION DES DEVIS (CŒUR MÉTIER)
        // =============================================================================
        Route::resource('quotes', QuoteController::class);
        
        // Actions spécifiques aux devis
        Route::post('quotes/{quote}/duplicate', [QuoteController::class, 'duplicate'])->name('quotes.duplicate');
        Route::post('quotes/{quote}/send', [QuoteController::class, 'send'])->name('quotes.send');
        Route::post('quotes/{quote}/accept', [QuoteController::class, 'accept'])->name('quotes.accept');
        Route::post('quotes/{quote}/refuse', [QuoteController::class, 'refuse'])->name('quotes.refuse');
        Route::post('quotes/{quote}/cancel', [QuoteController::class, 'cancel'])->name('quotes.cancel');
        Route::post('quotes/{quote}/switch-mode', [QuoteController::class, 'switchMode'])->name('quotes.switch-mode');
        Route::post('quotes/{quote}/finalize', [QuoteController::class, 'finalize'])->name('quotes.finalize');

        Route::post('quotes/bulk-delete', [QuoteController::class, 'bulkDelete'])->name('quotes.bulk-delete');
        Route::get('quotes/export', [QuoteController::class, 'export'])->name('quotes.export');
        Route::get('quotes/{quote}/export/{format}', [QuoteController::class, 'exportSingle'])->name('quotes.export-single');

        // Vues spécialisées
        Route::get('quotes/{quote}/preview', [QuoteController::class, 'preview'])->name('quotes.preview');
        Route::get('quotes/{quote}/timeline', [QuoteController::class, 'timeline'])->name('quotes.timeline');
        
        // Filtres et recherche
        Route::get('quotes-by-status/{status}', [QuoteController::class, 'byStatus'])->name('quotes.by-status');
        Route::get('quotes-search', [QuoteController::class, 'search'])->name('quotes.search');
        

        // Routes PDF pour les devis
        // Route::prefix('quotes/{quote}')->group(function () {
        // Télécharger le PDF
        Route::get('/quotes/{quote}/pdf', [QuotePdfController::class, 'generatePdf'])->name('quotes.pdf');
        
        // Prévisualiser le PDF dans le navigateur
        Route::get('/quotes/{quote}/pdf/preview', [QuotePdfController::class, 'previewPdf'])
             ->name('quotes.pdf.preview');
        
        // Envoyer le PDF par email au client
        Route::post('/quotes/{quote}/send-pdf', [QuotePdfController::class, 'sendPdfToClient'])
             ->name('quotes.send-pdf');
        // });

        // =============================================================================
        // LIGNES DE DEVIS
        // =============================================================================
        Route::resource('quotes.lines', QuoteLineController::class)->shallow();
        Route::post('quote-lines/{quoteLine}/switch-mode', [QuoteLineController::class, 'switchMode'])->name('quote-lines.switch-mode');
        Route::post('quote-lines/{quoteLine}/update-laser-time', [QuoteLineController::class, 'updateLaserTime'])->name('quote-lines.update-laser-time');
        Route::post('quote-lines/reorder', [QuoteLineController::class, 'reorder'])->name('quote-lines.reorder');
        
        // =============================================================================
        // FICHIERS DXF
        // =============================================================================
        Route::resource('dxf-files', DxfFileController::class)->except(['create', 'edit']);
        Route::post('quotes/{quote}/upload-dxf', [DxfFileController::class, 'upload'])->name('dxf-files.upload');
        Route::get('dxf-files/{dxfFile}/download', [DxfFileController::class, 'download'])->name('dxf-files.download');
        Route::post('dxf-files/{dxfFile}/process', [DxfFileController::class, 'process'])->name('dxf-files.process');
        Route::post('dxf-files/{dxfFile}/cancel', [DxfFileController::class, 'cancel'])->name('dxf-files.cancel');
        Route::get('dxf-files/{dxfFile}/analysis', [DxfFileController::class, 'analysis'])->name('dxf-files.analysis');
    
        // =============================================================================
        // HISTORIQUE
        // =============================================================================
        Route::get('quotes/{quote}/history', [QuoteHistoryController::class, 'index'])->name('quote-histories.index');
        Route::get('quote-histories/{quoteHistory}', [QuoteHistoryController::class, 'show'])->name('quote-histories.show');
        // Route::get('activity-log', [QuoteHistoryController::class, 'activityLog'])->name('activity-log');
        
        // =============================================================================
        // GÉNÉRATION PDF
        // =============================================================================
        Route::get('quotes/{quote}/pdf', [PdfController::class, 'generateQuote'])->name('pdf.quote');
        Route::get('quotes/{quote}/pdf/download', [PdfController::class, 'downloadQuote'])->name('pdf.quote.download');
        Route::post('quotes/{quote}/pdf/email', [PdfController::class, 'emailQuote'])->name('pdf.quote.email');
        Route::get('reports/quotes/pdf', [PdfController::class, 'quotesReport'])->name('pdf.quotes-report');
        
        // =============================================================================
        // PARAMÈTRES SYSTÈME
        // =============================================================================
        Route::resource('system-settings', SystemSettingController::class);
        Route::post('system-settings/{systemSetting}/update-value', [SystemSettingController::class, 'updateValue'])->name('system-settings.update-value');
        Route::get('settings-by-category/{category}', [SystemSettingController::class, 'byCategory'])->name('system-settings.by-category');
        Route::post('system-settings/bulk-update', [SystemSettingController::class, 'bulkUpdate'])->name('system-settings.bulk-update');
    


        // Informations d'entreprise
        Route::prefix('company-info')->name('company-info.')->group(function () {
            Route::get('/edit', [CompanyInfoController::class, 'edit'])->name('edit');
            Route::put('/update', [CompanyInfoController::class, 'update'])->name('update');
            Route::delete('/logo', [CompanyInfoController::class, 'deleteLogo'])->name('delete-logo');
        }); 


        // =============================================================================
        // RECHERCHE GLOBALE
        // =============================================================================
        Route::get('search', [SearchController::class, 'index'])->name('search');
        Route::get('search/global', [SearchController::class, 'global'])->name('search.global');
        Route::get('search/suggestions', [SearchController::class, 'suggestions'])->name('search.suggestions');
        
        Route::get('/search-dashboard', function () {
            return view('search.index', [
                'query' => request()->get('q', ''),
                'results' => []
            ]);
        })->name('search.index');

        // =============================================================================
        // RAPPORTS & EXPORTS
        // =============================================================================
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/quotes', [ReportController::class, 'quotes'])->name('reports.quotes');
        Route::get('reports/clients', [ReportController::class, 'clients'])->name('reports.clients');
        Route::get('reports/financial', [ReportController::class, 'financial'])->name('reports.financial');
        Route::post('reports/export', [ReportController::class, 'export'])->name('reports.export');
        
        // =============================================================================
        // PROFIL UTILISATEUR
        // =============================================================================



        // ROUTES NOTIFICATIONS (nouvelles/corrigées)
        Route::prefix('notifications')->name('notifications.')->group(function () {
            // Liste des notifications
            Route::get('/', [NotificationController::class, 'index']) // permet d'afficher les notification dans la navbar
                ->name('index');

            Route::get('/listing', [NotificationController::class, 'listing'])
                ->name('listing');
            
            // Compteur de notifications non lues
            Route::get('/unread-count', [NotificationController::class, 'unreadCount'])
                ->name('unread-count');

            Route::get('/recent', [NotificationController::class, 'getRecent'])
            ->name('recent');
            
            // Marquer une notification comme lue
            Route::patch('/{notification}/read', [NotificationController::class, 'markAsRead'])
                ->name('mark-read');
            
            // Marquer une notification comme traitée
            Route::patch('/{notification}/acknowledge', [NotificationController::class, 'acknowledge'])
                ->name('acknowledge');
            
            // Marquer toutes les notifications comme lues
            Route::post('/mark-all-read', [NotificationController::class, 'markAllAsRead'])
                ->name('mark-all-read');

            Route::post('/bulk-action', [NotificationController::class, 'bulkAction'])
            ->name('bulk-action');

            Route::delete('/{notification}', [NotificationController::class, 'destroy'])
            ->name('destroy');

            /**
             * ROUTE PRINCIPALE SSE
             * 
             * GET /notifications/stream
             * 
             * Cette route établit une connexion SSE persistante avec le navigateur.
             * Elle envoie les nouvelles notifications en temps réel à l'utilisateur connecté.
             * 
             * Utilisation côté JavaScript :
             * const eventSource = new EventSource('/notifications/stream');
             */
            Route::get('/notifications/stream', [NotificationStreamController::class, 'stream'])
                ->name('notifications.stream');
            Route::get('/notifications/ping', [NotificationStreamController::class, 'ping'])
                ->name('notifications.ping');
            Route::post('/notifications/force-disconnect/{userId}', [NotificationStreamController::class, 'forceDisconnect'])
                ->name('notifications.force-disconnect')
                ->where('userId', '[0-9]+');
            Route::get('/notifications/connection-stats', [NotificationStreamController::class, 'getConnectionStats'])
                ->name('notifications.connection-stats');
        });






        // 🎯 Routes principales des logs d'activité
        Route::prefix('activity-logs')->name('activity-logs.')->group(function () {
            
            // Liste des activités avec filtres
            Route::get('/', [ActivityLogController::class, 'index'])->name('index');
            
            // Détail d'une activité
            Route::get('/{activity}', [ActivityLogController::class, 'show'])->name('show');
            
            // Export des activités
            Route::post('/export', [ActivityLogController::class, 'export'])->name('export');
            
            // API pour récupération AJAX
            Route::get('/api/data', [ActivityLogController::class, 'api'])->name('api');
            
            // Nettoyage des anciens logs (admin seulement)
            Route::delete('/cleanup', [ActivityLogController::class, 'cleanup'])
                ->name('cleanup')
                ->middleware('can:manage-system'); // Adapter selon vos permissions
        });

    });
});

require __DIR__.'/auth.php';

