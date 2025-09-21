
Route::prefix('api')->middleware('auth')->group(function () {
    
    // Données tarification
    Route::get('/pricing-data', [QuoteController::class, 'getPricingData'])
        ->name('api.pricing-data');
    
    // Matériaux et épaisseurs
    Route::get('/materials/{material}/thicknesses', [QuoteController::class, 'getAvailableThicknesses'])
        ->name('api.materials.thicknesses');

});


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

    // Route::get('/pricing-data', [ApiController::class, 'getPricingData'])->name('pricing-data');
});




// =============================================================================
// ROUTES PUBLIQUES (POUR CLIENTS)
// =============================================================================
Route::prefix('client')->name('client.')->group(function () {
    Route::get('quote/{quote}/view', [QuoteController::class, 'clientView'])->name('quote.view');
    Route::post('quote/{quote}/accept', [QuoteController::class, 'clientAccept'])->name('quote.accept');
    Route::post('quote/{quote}/refuse', [QuoteController::class, 'clientRefuse'])->name('quote.refuse');
});