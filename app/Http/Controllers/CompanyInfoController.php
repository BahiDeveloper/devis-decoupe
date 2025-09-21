<?php

namespace App\Http\Controllers;

use Illuminate\View\View;
use App\Models\CompanyInfo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class CompanyInfoController extends Controller
{
    /**
     * Afficher le formulaire de modification des informations d'entreprise
     */
    public function edit(): View
    {
        $company = CompanyInfo::get();
        // dd($company);
        return view('company-info.edit', compact('company'));
    }

    /**
     * Mettre à jour les informations d'entreprise
     */
    public function update(Request $request)
    {
        // Validation
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',                              // ✅ OBLIGATOIRE
            'phone' => 'required|string|regex:/^[0-9]{10}$/',                 // ✅ OBLIGATOIRE + 10 chiffres
            'phone_1' => 'nullable|string|max:20',
            'website' => 'nullable|url|max:255',
            'address' => 'required|string|max:500',                           // ✅ OBLIGATOIRE
            'postal_code' => 'nullable|string|max:10',
            'city' => 'required|string|max:100',                              // ✅ OBLIGATOIRE
            'country' => 'required|string|max:100',
            'siret' => 'nullable|string|max:50',
            'tva_rate' => 'nullable|numeric|min:0|max:100',
            'quote_validity_days' => 'nullable|integer|min:1|max:365',
            'laser_cost_per_second' => 'required|numeric|min:0',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,svg|max:2048',
        ]);

        try {
            // Récupérer l'enregistrement unique des informations de l'entreprise
            // (Il devrait toujours y en avoir un seul dans la table)
            
            $companyInfo = CompanyInfo::firstOrFail();
           
            $logoUploaded = false;
            $logoUrl = $companyInfo->logo_url;

            // Traitement du logo si présent
            if ($request->hasFile('logo')) {
                // Supprimer l'ancien logo s'il existe
                if ($companyInfo->logo_path && Storage::disk('public')->exists($companyInfo->logo_path)) {
                    Storage::disk('public')->delete($companyInfo->logo_path);
                }

                // Stocker le nouveau logo
                $logoPath = $request->file('logo')->store('logos', 'public');
                $validated['logo_path'] = $logoPath;
                $logoUploaded = true;
                // $logoUrl = Storage::disk('public')->url($logoPath);
                $logoUrl = asset('storage/' . $logoPath);

            }

            // dd($validated);
            // On met à jour les informations système
            $companyInfo->update($validated);

            // on recharger le modèle pour avoir les dernières données
            $companyInfo->refresh();
            // Vérifier si le profil est maintenant complet
            $profileComplete = $companyInfo->isComplete();

            // on s'assure que l'url du logo est correcte
            if ($logoUploaded) {
                // Vérifier que le fichier existe vraiment
                if (Storage::disk('public')->exists($companyInfo->logo_path)) {
                    // $logoUrl = Storage::disk('public')->url($companyInfo->logo_path);
                    $logoUrl = asset('storage/' . $companyInfo->logo_path);
                    
                    // Debug: vérifier l'URL générée
                    Log::info('Logo uploadé avec succès', [
                        'logo_path' => $companyInfo->logo_path,
                        'logo_url' => $logoUrl,
                        'file_exists' => Storage::disk('public')->exists($companyInfo->logo_path),
                    ]);
                } else {
                    Log::error('Fichier logo introuvable après upload', [
                        'logo_path' => $companyInfo->logo_path
                    ]);
                    $logoUrl = null;
                }
            } else {
                $logoUrl = $companyInfo->logo_url; // Utiliser l'URL existante
            }


            // Préparer la réponse pour les requêtes AJAX
            // if ($request->expectsJson()) {
            //     return response()->json([
            //         'success' => true,
            //         'message' => $logoUploaded 
            //             ? 'Informations de l\'entreprise et logo mis à jour avec succès.'
            //             : 'Informations de l\'entreprise mises à jour avec succès.',
            //         'company' => [
            //             'id' => $companyInfo->id,
            //             'name' => $companyInfo->name,
            //             'profile_complete' => $profileComplete,
            //         ],
            //         'logo_uploaded' => $logoUploaded,
            //         'logo_url' => $logoUrl,
            //         'profile_complete' => $profileComplete,
            //         'timestamp' => now()->toISOString(),
            //     ], 200);
            // }

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $logoUploaded 
                        ? 'Informations de l\'entreprise et logo mis à jour avec succès.'
                        : 'Informations de l\'entreprise mises à jour avec succès.',
                    'company' => [
                        'id' => $companyInfo->id,
                        'name' => $companyInfo->name,
                        'profile_complete' => $profileComplete,
                    ],
                    'logo_uploaded' => $logoUploaded,
                    'logo_url' => $logoUrl,
                    'logo_path' => $companyInfo->logo_path,  // 🆕 Ajouter aussi le path pour debug
                    'profile_complete' => $profileComplete,
                    'timestamp' => now()->toISOString(),
                    // 🆕 Informations de debug
                    'debug' => config('app.debug') ? [
                        'storage_path' => storage_path('app/public/logos'),
                        'public_path' => public_path('storage/logos'),
                        'symlink_exists' => is_link(public_path('storage')),
                    ] : null,
                ], 200);
            }

            // Pour les requêtes normales, flash message et redirection
            $flashMessage = $logoUploaded 
                ? 'Informations de l\'entreprise et logo mis à jour avec succès.'
                : 'Informations de l\'entreprise mises à jour avec succès.';

            return redirect()
                ->route('company-info.edit')
                ->with('success', $flashMessage);

        } catch (\Exception $e) {
            Log::error('Erreur mise à jour company info: ' . $e->getMessage(), [
                'data' => $validated,
                'error' => $e->getTraceAsString()
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Une erreur est survenue lors de la mise à jour. Veuillez réessayer.',
                    'error' => config('app.debug') ? $e->getMessage() : null,
                ], 500);
            }

            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['general' => 'Une erreur est survenue lors de la mise à jour.']);
        }
    }


    /**
     * Supprimer le logo
     */
    public function deleteLogo(Request $request)
    {
        try {
            // Récupérer l'enregistrement unique des informations de l'entreprise
            $companyInfo = CompanyInfo::firstOrFail();
            
            $logoDeleted = false;
            
            // Supprimer le fichier physique s'il existe
            if ($companyInfo->logo_path && Storage::disk('public')->exists($companyInfo->logo_path)) {
                Storage::disk('public')->delete($companyInfo->logo_path);
                $logoDeleted = true;
            }
            
            // Mettre à jour la base de données
            $companyInfo->update(['logo_path' => null]);

            // Vérifier si le profil est encore complet après suppression du logo
            $profileComplete = $companyInfo->isComplete();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Logo supprimé avec succès.',
                    'company' => [
                        'id' => $companyInfo->id,
                        'name' => $companyInfo->name,
                        'logo_path' => null,
                        'logo_url' => null,
                        'profile_complete' => $profileComplete,
                    ],
                    'logo_deleted' => $logoDeleted,
                    'profile_complete' => $profileComplete,
                    'timestamp' => now()->toISOString(),
                ]);
            }

            return redirect()
                ->route('company-info.edit')
                ->with('success', 'Logo supprimé avec succès.');

        } catch (\Exception $e) {
            \Log::error('Erreur suppression logo: ' . $e->getMessage(), [
                'error' => $e->getTraceAsString()
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la suppression du logo.',
                    'error' => config('app.debug') ? $e->getMessage() : null,
                ], 500);
            }

            return redirect()
                ->back()
                ->withErrors(['logo' => 'Erreur lors de la suppression du logo.']);
        }
    }

    /**
     * API pour récupérer les informations d'entreprise
     */
    public function getInfo()
    {
        $company = CompanyInfo::get();
        
        return response()->json([
            'success' => true,
            'data' => $company->getForDocuments()
        ]);
    }
}