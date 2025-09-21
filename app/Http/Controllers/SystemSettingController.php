<?php

namespace App\Http\Controllers;

use Illuminate\View\View;
use Illuminate\Http\Request;
use App\Models\SystemSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class SystemSettingController extends Controller
{
    /**
     * Display a listing of system settings grouped by category.
     */
    public function index(Request $request): View
    {
        $query = SystemSetting::with('updatedBy')->ordered();

        // Filtres
        if ($request->filled('category')) {
            $query->byCategory($request->category);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('key', 'like', "%{$search}%")
                  ->orWhere('display_name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $settings = $query->paginate(50)->withQueryString();

        // Grouper par catégorie pour l'affichage
        $settingsByCategory = $settings->getCollection()->groupBy('category');

        // Statistiques
        $stats = [
            'total_settings' => SystemSetting::count(),
            'categories_count' => SystemSetting::distinct('category')->count(),
            'system_settings' => SystemSetting::system()->count(),
            'public_settings' => SystemSetting::public()->count(),
            'encrypted_settings' => SystemSetting::where('is_encrypted', true)->count()
        ];

        // Données pour les filtres
        $categories = SystemSetting::distinct('category')
            ->orderBy('category')
            ->pluck('category');

        $types = [
            'string' => 'Texte',
            'integer' => 'Nombre entier',
            'decimal' => 'Nombre décimal',
            'boolean' => 'Vrai/Faux',
            'json' => 'JSON',
            'date' => 'Date',
            'datetime' => 'Date et heure',
            'email' => 'Email',
            'url' => 'URL',
            'file_path' => 'Chemin de fichier'
        ];

        return view('system-settings.index', compact(
            'settings', 'settingsByCategory', 'stats', 'categories', 'types'
        ));
    }

    /**
     * Display settings by category.
     */
    public function byCategory(string $category): View
    {
        $settings = SystemSetting::byCategory($category)
            ->with('updatedBy')
            ->ordered()
            ->get();

        $categoryInfo = [
            'name' => $category,
            'display_name' => $this->getCategoryDisplayName($category),
            'description' => $this->getCategoryDescription($category),
            'settings_count' => $settings->count()
        ];

        return view('system-settings.by-category', compact('settings', 'categoryInfo'));
    }

    /**
     * Show the form for creating a new setting.
     */
    public function create(): View
    {
        $categories = SystemSetting::distinct('category')
            ->orderBy('category')
            ->pluck('category')
            ->map(function ($cat) {
                return ['value' => $cat, 'label' => $this->getCategoryDisplayName($cat)];
            });

        return view('system-settings.create', compact('categories'));
    }

    /**
     * Store a newly created setting.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'key' => 'required|string|max:100|unique:system_settings,key|regex:/^[a-z_]+$/',
            'category' => 'required|string|max:50',
            'display_name' => 'required|string|max:150',
            'description' => 'nullable|string',
            'value' => 'nullable|string',
            'type' => 'required|in:string,integer,decimal,boolean,json,date,datetime,email,url,file_path',
            'validation_rules' => 'nullable|string',
            'allowed_values' => 'nullable|string',
            'default_value' => 'nullable|string',
            'is_required' => 'boolean',
            'is_encrypted' => 'boolean',
            'is_public' => 'boolean',
            'required_permission' => 'nullable|string|max:100',
            'is_system' => 'boolean',
            'requires_restart' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
            'help_text' => 'nullable|string'
        ]);

        try {
            // Convertir allowed_values en array si c'est une string
            if ($validated['allowed_values']) {
                $validated['allowed_values'] = array_map('trim', explode(',', $validated['allowed_values']));
            }

            $setting = SystemSetting::create($validated);

            return redirect()
                ->route('system-settings.show', $setting)
                ->with('success', "Paramètre '{$setting->display_name}' créé avec succès.");

        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Erreur lors de la création: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified setting.
     */
    public function show(SystemSetting $systemSetting): View
    {
        $systemSetting->load('updatedBy');

        // Historique des modifications (simulé)
        $history = $this->getSettingHistory($systemSetting);

        return view('system-settings.show', compact('systemSetting', 'history'));
    }

    /**
     * Show the form for editing the specified setting.
     */
    public function edit(SystemSetting $systemSetting): View
    {
        if ($systemSetting->is_system) {
            return redirect()
            ->route('system-settings.show', $systemSetting)
            ->with('error', 'Ce paramètre système ne peut pas être modifié.');
        }

        $categories = SystemSetting::distinct('category')
            ->orderBy('category')
            ->pluck('category')
            ->map(function ($cat) {
                return ['value' => $cat, 'label' => $this->getCategoryDisplayName($cat)];
            });

        return view('system-settings.edit', compact('systemSetting', 'categories'));
    }

    /**
     * Update the specified setting.
     */
    public function update(Request $request, SystemSetting $systemSetting): RedirectResponse
    {
        if ($systemSetting->is_system) {
            return back()->with('error', 'Ce paramètre système ne peut pas être modifié.');
        }

        $validated = $request->validate([
            'display_name' => 'required|string|max:150',
            'description' => 'nullable|string',
            'validation_rules' => 'nullable|string',
            'allowed_values' => 'nullable|string',
            'default_value' => 'nullable|string',
            'is_required' => 'boolean',
            'is_encrypted' => 'boolean',
            'is_public' => 'boolean',
            'required_permission' => 'nullable|string|max:100',
            'requires_restart' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
            'help_text' => 'nullable|string',
            'update_reason' => 'nullable|string|max:500'
        ]);

        try {
            // Convertir allowed_values en array si c'est une string
            if ($validated['allowed_values']) {
                $validated['allowed_values'] = array_map('trim', explode(',', $validated['allowed_values']));
            }

            $validated['updated_by'] = auth()->id();

            $systemSetting->update($validated);

            return redirect()
                ->route('system-settings.show', $systemSetting)
                ->with('success', 'Paramètre mis à jour avec succès.');

        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Erreur lors de la mise à jour: ' . $e->getMessage());
        }
    }

    /**
     * Update setting value only.
     */
    public function updateValue(Request $request, SystemSetting $systemSetting): JsonResponse
    {
        if ($systemSetting->is_system && !auth()->user()->hasRole('super_admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Permissions insuffisantes pour modifier ce paramètre système.'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'value' => $this->getValidationRules($systemSetting),
            'reason' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation échouée',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $oldValue = $systemSetting->value;
            $newValue = $request->input('value');

            // Validation personnalisée du paramètre
            $validationErrors = $systemSetting->validateValue($newValue);
            if (!empty($validationErrors)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Valeur invalide',
                    'errors' => $validationErrors
                ], 422);
            }

            $systemSetting->updateValue($newValue, $request->input('reason'));

            return response()->json([
                'success' => true,
                'message' => 'Valeur mise à jour avec succès.',
                'data' => [
                    'old_value' => $oldValue,
                    'new_value' => $systemSetting->value,
                    'formatted_value' => $systemSetting->formatted_value
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk update multiple settings.
     */
    public function bulkUpdate(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'updates' => 'required|array|min:1',
            'updates.*.key' => 'required|exists:system_settings,key',
            'updates.*.value' => 'required',
            'reason' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $updated = 0;
            $errors = [];

            foreach ($request->input('updates') as $update) {
                $setting = SystemSetting::where('key', $update['key'])->first();
                
                if (!$setting) continue;

                if ($setting->is_system && !auth()->user()->hasRole('super_admin')) {
                    $errors[] = "Permissions insuffisantes pour {$setting->key}";
                    continue;
                }

                try {
                    $validationErrors = $setting->validateValue($update['value']);
                    if (!empty($validationErrors)) {
                        $errors[] = "{$setting->key}: " . implode(', ', $validationErrors);
                        continue;
                    }

                    $setting->updateValue($update['value'], $request->input('reason'));
                    $updated++;

                } catch (\Exception $e) {
                    $errors[] = "{$setting->key}: {$e->getMessage()}";
                }
            }

            return response()->json([
                'success' => $updated > 0,
                'message' => "{$updated} paramètre(s) mis à jour.",
                'updated_count' => $updated,
                'errors' => $errors
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified setting.
     */
    public function destroy(SystemSetting $systemSetting): RedirectResponse
    {
        if ($systemSetting->is_system) {
            return back()->with('error', 'Ce paramètre système ne peut pas être supprimé.');
        }

        try {
            $displayName = $systemSetting->display_name;
            $systemSetting->delete();

            return redirect()
                ->route('system-settings.index')
                ->with('success', "Paramètre '{$displayName}' supprimé avec succès.");

        } catch (\Exception $e) {
            return back()
                ->with('error', 'Erreur lors de la suppression: ' . $e->getMessage());
        }
    }

    /**
     * Clear cache for all settings.
     */
    public function clearCache(): JsonResponse
    {
        try {
            Cache::flush(); // Ou plus spécifiquement les clés de settings
            
            return response()->json([
                'success' => true,
                'message' => 'Cache des paramètres vidé avec succès.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression du cache: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export settings configuration.
     */
    public function export(Request $request)
    {
        $format = $request->input('format', 'json');
        $category = $request->input('category');

        try {
            $query = SystemSetting::ordered();
            
            if ($category) {
                $query->byCategory($category);
            }

            $settings = $query->get();

            $exportData = $settings->map(function ($setting) {
                return [
                    'key' => $setting->key,
                    'category' => $setting->category,
                    'display_name' => $setting->display_name,
                    'description' => $setting->description,
                    'value' => $setting->is_encrypted ? '[ENCRYPTED]' : $setting->value,
                    'type' => $setting->type,
                    'default_value' => $setting->default_value,
                    'is_required' => $setting->is_required,
                    'is_public' => $setting->is_public,
                    'is_system' => $setting->is_system
                ];
            });

            if ($format === 'json') {
                return response()->json($exportData)
                    ->header('Content-Disposition', 'attachment; filename="settings.json"');
            }

            // Ici on pourrait ajouter d'autres formats (CSV, Excel, etc.)
            
            return back()->with('info', 'Format d\'export non supporté.');

        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors de l\'export: ' . $e->getMessage());
        }
    }

    /**
     * Import settings configuration.
     */
    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => 'required|file|mimes:json',
            'update_existing' => 'boolean',
            'backup_before_import' => 'boolean'
        ]);

        try {
            $content = file_get_contents($request->file('file')->getPathname());
            $settings = json_decode($content, true);

            if (!$settings) {
                return back()->with('error', 'Fichier JSON invalide.');
            }

            // Backup actuel si demandé
            if ($validated['backup_before_import']) {
                $this->createBackup();
            }

            $imported = 0;
            $updated = 0;

            foreach ($settings as $settingData) {
                if (!isset($settingData['key'])) continue;

                $existing = SystemSetting::where('key', $settingData['key'])->first();

                if ($existing) {
                    if ($validated['update_existing'] && !$existing->is_system) {
                        $existing->update($settingData);
                        $updated++;
                    }
                } else {
                    SystemSetting::create($settingData);
                    $imported++;
                }
            }

            return back()->with('success', 
                "Import terminé. {$imported} paramètres créés, {$updated} mis à jour.");

        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors de l\'import: ' . $e->getMessage());
        }
    }

    /**
     * Get setting value via API.
     */
    public function getValue(string $key): JsonResponse
    {
        try {
            $setting = SystemSetting::where('key', $key)->first();
            
            if (!$setting) {
                return response()->json([
                    'success' => false,
                    'message' => 'Paramètre non trouvé'
                ], 404);
            }

            if (!$setting->is_public && !auth()->check()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Accès non autorisé'
                ], 403);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'key' => $setting->key,
                    'value' => $setting->value,
                    'type' => $setting->type
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper methods.
     */
    private function getCategoryDisplayName(string $category): string
    {
        return match($category) {
            'company' => 'Entreprise',
            'pricing' => 'Tarification',
            'system' => 'Système',
            'email' => 'Email',
            'pdf' => 'PDF',
            'security' => 'Sécurité',
            'api' => 'API',
            default => ucfirst($category)
        };
    }

    private function getCategoryDescription(string $category): string
    {
        return match($category) {
            'company' => 'Informations sur l\'entreprise et coordonnées',
            'pricing' => 'Paramètres de tarification et calculs',
            'system' => 'Configuration système et performance',
            'email' => 'Configuration email et notifications',
            'pdf' => 'Paramètres de génération PDF',
            'security' => 'Paramètres de sécurité et authentification',
            'api' => 'Configuration API et intégrations',
            default => 'Paramètres ' . $category
        };
    }

    private function getValidationRules(SystemSetting $setting): string
    {
        $rules = [];

        if ($setting->is_required) {
            $rules[] = 'required';
        } else {
            $rules[] = 'nullable';
        }

        switch ($setting->type) {
            case 'integer':
                $rules[] = 'integer';
                break;
            case 'decimal':
                $rules[] = 'numeric';
                break;
            case 'boolean':
                $rules[] = 'boolean';
                break;
            case 'email':
                $rules[] = 'email';
                break;
            case 'url':
                $rules[] = 'url';
                break;
            case 'date':
                $rules[] = 'date';
                break;
            case 'datetime':
                $rules[] = 'date';
                break;
            case 'json':
                $rules[] = 'json';
                break;
            default:
                $rules[] = 'string';
        }

        if ($setting->validation_rules) {
            $rules[] = $setting->validation_rules;
        }

        return implode('|', $rules);
    }

    private function getSettingHistory(SystemSetting $setting): array
    {
        // Ici on pourrait implémenter un vrai système d'historique
        return [
            [
                'date' => now()->subDays(5),
                'user' => 'Admin',
                'action' => 'Valeur modifiée',
                'old_value' => 'Ancienne valeur',
                'new_value' => $setting->value
            ]
        ];
    }

    private function createBackup(): void
    {
        $settings = SystemSetting::all()->toArray();
        $backupFile = 'settings_backup_' . now()->format('Y-m-d_H-i-s') . '.json';
        
        Storage::put('backups/' . $backupFile, json_encode($settings, JSON_PRETTY_PRINT));
    }
}