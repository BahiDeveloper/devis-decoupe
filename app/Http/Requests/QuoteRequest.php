<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Http\FormRequest;

class QuoteRequest extends FormRequest
{
    /**
     * Détermine si l'utilisateur est autorisé à faire cette requête
     */
    public function authorize(): bool
    {
        return Auth::check(); // Seuls les utilisateurs connectés peuvent créer des devis
    }

    /**
     * Règles de validation principales
     */
    public function rules(): array
    {
        return [
            // === CONFIGURATION GÉNÉRALE ===
            'client_provides_sheets' => [
                'required',
                'boolean'
            ],
            'preparation_fee_id' => [
                'nullable',
                'exists:preparation_fees,id'
            ],
            'notes' => [
                'nullable',
                'string',
                'max:1000'
            ],
            
            // === GESTION CLIENT ===
            // Client existant
            'client_id' => [
                'nullable',
                'exists:clients,id',
                'required_without:new_client.company_name' // Obligatoire si pas de nouveau client
            ],
            
            // Nouveau client (obligatoire si pas de client_id)
            'new_client' => [
                'nullable',
                'array',
                'required_without:client_id' // Obligatoire si pas de client existant
            ],
            'new_client.company_name' => [
                'required_with:new_client',
                'string',
                'max:255'
            ],
            'new_client.contact_name' => [
                'nullable',
                'string',
                'max:255'
            ],
            'new_client.email' => [
                'nullable',
                'email',
                'max:255',
                'unique:clients,email' // L'email doit être unique
            ],
            'new_client.phone' => [
                'nullable',
                'string',
                'max:20'
            ],
            'new_client.address' => [
                'nullable',
                'string',
                'max:500'
            ],
            'new_client.city' => [
                'nullable',
                'string',
                'max:100'
            ],
            'new_client.postal_code' => [
                'nullable',
                'string',
                'max:20'
            ],
            'new_client.client_type' => [
                'required_with:new_client',
                'in:particulier,entreprise,administration'
            ],
            
            // === LIGNES DE DEVIS ===
            'lines' => [
                'required',
                'array',
                'min:1', // Au moins une ligne
                'max:50' // Maximum 50 lignes pour éviter les abus
            ],
            'lines.*.material_id' => [
                'required',
                'exists:materials,id'
            ],
            'lines.*.thickness_mm' => [
                'required',
                'numeric',
                'min:0.1',
                'max:50'
            ],
            'lines.*.quantity' => [
                'required',
                'integer',
                'min:1',
                'max:1000'
            ],
            'lines.*.line_type' => [
                'required',
                'in:sheet_and_cutting,cutting_only'
            ],
            'lines.*.sheet_unit_price' => [
                'nullable',
                'numeric',
                'min:0'
            ],
            'lines.*.cutting_fee' => [
                'nullable',
                'numeric',
                'min:0'
            ],
            'lines.*.laser_time_per_sheet' => [
                'nullable',
                'numeric',
                'min:0'
            ],
            'lines.*.include_sheet_price' => [
                'required',
                'boolean'
            ]
        ];
    }

    /**
     * Messages d'erreur personnalisés
     */
    public function messages(): array
    {
        return [
            // Messages généraux
            'client_provides_sheets.required' => 'Le mode de fourniture des feuilles doit être spécifié.',
            'client_provides_sheets.boolean' => 'Le mode de fourniture des feuilles doit être vrai ou faux.',
            
            // Messages client
            'client_id.required_without' => 'Un client existant ou un nouveau client doit être sélectionné.',
            'client_id.exists' => 'Le client sélectionné n\'existe pas.',
            'new_client.required_without' => 'Les informations du nouveau client sont requises.',
            'new_client.company_name.required_with' => 'Le nom de l\'entreprise est obligatoire.',
            'new_client.email.email' => 'L\'adresse email n\'est pas valide.',
            'new_client.email.unique' => 'Cette adresse email est déjà utilisée par un autre client.',
            'new_client.client_type.required_with' => 'Le type de client doit être spécifié.',
            'new_client.client_type.in' => 'Le type de client doit être : particulier, entreprise ou administration.',
            
            // Messages lignes
            'lines.required' => 'Au moins une ligne de devis est requise.',
            'lines.min' => 'Au moins une ligne de devis est requise.',
            'lines.max' => 'Maximum 50 lignes autorisées par devis.',
            'lines.*.material_id.required' => 'Le matériau est obligatoire pour chaque ligne.',
            'lines.*.material_id.exists' => 'Le matériau sélectionné n\'existe pas.',
            'lines.*.thickness_mm.required' => 'L\'épaisseur est obligatoire.',
            'lines.*.thickness_mm.min' => 'L\'épaisseur minimale est 0.1mm.',
            'lines.*.thickness_mm.max' => 'L\'épaisseur maximale est 50mm.',
            'lines.*.quantity.required' => 'La quantité est obligatoire.',
            'lines.*.quantity.min' => 'La quantité minimale est 1.',
            'lines.*.quantity.max' => 'La quantité maximale est 1000.',
            'lines.*.line_type.required' => 'Le type de ligne est obligatoire.',
            'lines.*.line_type.in' => 'Le type de ligne doit être "sheet_and_cutting" ou "cutting_only".',
        ];
    }

    /**
     * Validation personnalisée après les règles de base
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $this->validateClientLogic($validator);
            $this->validateLinesConsistency($validator);
        });
    }

    /**
     * Valide la logique client (soit existant, soit nouveau, mais pas les deux)
     */
    protected function validateClientLogic($validator): void
    {
        $hasExistingClient = !empty($this->input('client_id'));
        $hasNewClient = !empty($this->input('new_client.company_name'));

        // Vérifier qu'on a exactement un des deux
        if ($hasExistingClient && $hasNewClient) {
            $validator->errors()->add(
                'client', 
                'Vous ne pouvez pas sélectionner un client existant ET créer un nouveau client en même temps.'
            );
        }

        if (!$hasExistingClient && !$hasNewClient) {
            $validator->errors()->add(
                'client', 
                'Vous devez soit sélectionner un client existant, soit créer un nouveau client.'
            );
        }
    }

    /**
     * Valide la cohérence des lignes avec le mode feuilles
     */
    protected function validateLinesConsistency($validator): void
    {
        $clientProvidesSheets = $this->boolean('client_provides_sheets');
        $lines = $this->input('lines', []);

        foreach ($lines as $index => $line) {
            // Définir les valeurs attendues selon le mode
            $expectedLineType = $clientProvidesSheets ? 'cutting_only' : 'sheet_and_cutting';
            $expectedIncludeSheet = !$clientProvidesSheets;
            
            // Vérifier le type de ligne
            if (($line['line_type'] ?? '') !== $expectedLineType) {
                $validator->errors()->add(
                    "lines.{$index}.line_type",
                    "Le type de ligne doit être '{$expectedLineType}' selon le mode feuilles sélectionné."
                );
            }
            
            // Vérifier l'inclusion du prix feuille
            if (($line['include_sheet_price'] ?? null) !== $expectedIncludeSheet) {
                $validator->errors()->add(
                    "lines.{$index}.include_sheet_price",
                    "L'inclusion du prix feuille doit être " . ($expectedIncludeSheet ? 'activée' : 'désactivée') . " selon le mode feuilles sélectionné."
                );
            }
        }
    }

    /**
     * Prépare les données pour la validation
     */
    protected function prepareForValidation(): void
    {
        // Convertir client_provides_sheets en boolean si c'est une string
        if ($this->has('client_provides_sheets')) {
            $this->merge([
                'client_provides_sheets' => filter_var(
                    $this->input('client_provides_sheets'), 
                    FILTER_VALIDATE_BOOLEAN, 
                    FILTER_NULL_ON_FAILURE
                ) ?? false
            ]);
        }

        // Nettoyer les données du nouveau client si présentes
        if ($this->has('new_client') && is_array($this->input('new_client'))) {
            $newClient = $this->input('new_client');
            
            // Supprimer les champs vides pour éviter les validations inutiles
            $newClient = array_filter($newClient, function($value) {
                return $value !== '' && $value !== null;
            });
            
            $this->merge(['new_client' => $newClient]);
        }
    }

    /**
     * Retourne les données validées avec des transformations
     */
    public function getValidatedData(): array
    {
        $validated = $this->validated();
        
        // S'assurer que les types numériques sont corrects
        if (isset($validated['lines'])) {
            foreach ($validated['lines'] as &$line) {
                $line['thickness_mm'] = (float) $line['thickness_mm'];
                $line['quantity'] = (int) $line['quantity'];
                $line['sheet_unit_price'] = (float) ($line['sheet_unit_price'] ?? 0);
                $line['cutting_fee'] = (float) ($line['cutting_fee'] ?? 0);
                $line['laser_time_per_sheet'] = (float) ($line['laser_time_per_sheet'] ?? 0);
            }
        }
        
        return $validated;
    }
}
