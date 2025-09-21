<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SheetPriceRequest extends FormRequest
{
    /**
     * Détermine si l'utilisateur est autorisé à faire cette requête.
     * Pour l'instant, on autorise tous les utilisateurs authentifiés.
     * Peut être modifié plus tard pour inclure des permissions spécifiques.
     */
    public function authorize(): bool
    {
        return true; // ou auth()->check() selon votre système d'auth
    }

    /**
     * Règles de validation pour les prix des feuilles.
     * 
     * RÈGLE PRINCIPALE : Un seul prix par combinaison material_id + thickness_mm
     * - En création : vérifier que la combinaison n'existe pas du tout
     * - En modification : vérifier que la combinaison n'existe pas (sauf pour l'ID actuel)
     */
    public function rules(): array
    {
        $rules = [
            // ===== CHAMPS OBLIGATOIRES =====
            
            // Matériau - obligatoire et doit exister dans la table materials
            'material_id' => [
                'required',
                'integer',
                'exists:materials,id'
            ],
            // Taille de feuille - obligatoire et doit exister dans la table sheet_sizes
            'size_id' => [
                'required',
                'integer',
                'exists:sheet_sizes,id'
            ],
            // Épaisseur - obligatoire, numérique, entre 0.1 et 50mm
            'thickness_mm' => [
                'required',
                'numeric',
                'min:0.1',
                'max:100',
                'regex:/^\d+(\.\d{1})?$/' // Accepte jusqu'à 1 décimale (ex: 2.5, 10.0)
            ],
            
            // Prix unitaire - obligatoire, numérique, minimum 0
            'unit_price' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999.99' // Limite raisonnable pour éviter les erreurs
            ],
            
            // ===== CHAMPS OPTIONNELS =====
            
            // Statut actif - booléen, true par défaut
            'active' => [
                'nullable',
                'boolean'
            ],
            
            // Date d'entrée en vigueur - date valide
            'effective_from' => [
                'nullable',
                'date',
                // 'after_or_equal:today' // Empêche les dates dans le passé (optionnel)
            ],
            
            // Date de fin de validité - optionnelle, doit être après effective_from
            'effective_until' => [
                'nullable',
                'date',
                'after:effective_from'
            ],
            
            // Notes - texte libre, maximum 1000 caractères
            'notes' => [
                'nullable',
                'string',
                'max:1000'
            ]
        ];

        // ===== CONTRAINTE UNIQUE CONDITIONNELLE =====
        
        // Ajout de la règle unique pour material_id + thickness_mm
        // Différente selon le contexte (création vs modification)
        
        // if ($this->isMethod('post')) {
        //     // CRÉATION : la combinaison ne doit pas exister du tout
        //     $rules['thickness_mm'][] = Rule::unique('sheet_prices')
        //         ->where('material_id', $this->input('material_id'));
                
        // } elseif ($this->isMethod('put') || $this->isMethod('patch')) {
        //     // MODIFICATION : la combinaison ne doit pas exister sauf pour l'enregistrement actuel
        //     // On récupère l'ID depuis la route (sheet-prices/{sheetPrice})
        //     $currentId = $this->route('sheetPrice')->id ?? $this->route('sheet_price')->id ?? null;
            
        //     $rules['thickness_mm'][] = Rule::unique('sheet_prices')
        //         ->where('material_id', $this->input('material_id'))
        //         ->ignore($currentId);
        // }

        // Ajout de la règle unique pour material_id + size_id + thickness_mm
// Différente selon le contexte (création vs modification)

        // if ($this->isMethod('post')) {
        //     // CRÉATION : la combinaison ne doit pas exister du tout
        //     $rules['thickness_mm'][] = Rule::unique('sheet_prices')
        //         ->where('material_id', $this->input('material_id'))
        //         ->where('size_id', $this->input('size_id'));
                
        // } elseif ($this->isMethod('put') || $this->isMethod('patch')) {
        //     // MODIFICATION : la combinaison ne doit pas exister sauf pour l'enregistrement actuel
        //     // On récupère l'ID depuis la route (sheet-prices/{sheetPrice})
        //     $currentId = $this->route('sheetPrice')->id ?? $this->route('sheet_price')->id ?? null;
            
        //     $rules['thickness_mm'][] = Rule::unique('sheet_prices')
        //         ->where('material_id', $this->input('material_id'))
        //         ->where('size_id', $this->input('size_id'))
        //         ->ignore($currentId);
        // }

        if ($this->isMethod('post')) {
    // CRÉATION : la combinaison material_id + size_id + thickness_mm ne doit pas exister
    $rules['material_id'][] = Rule::unique('sheet_prices')
        ->where('size_id', $this->input('size_id'))
        ->where('thickness_mm', $this->input('thickness_mm'));
        
} elseif ($this->isMethod('put') || $this->isMethod('patch')) {
    // MODIFICATION : la combinaison ne doit pas exister sauf pour l'enregistrement actuel
    $currentId = $this->route('sheetPrice')->id ?? $this->route('sheet_price')->id ?? null;
    
    $rules['material_id'][] = Rule::unique('sheet_prices')
        ->where('size_id', $this->input('size_id'))
        ->where('thickness_mm', $this->input('thickness_mm'))
        ->ignore($currentId);
}

        return $rules;
    }

    /**
     * Messages d'erreur personnalisés en français.
     * Ces messages remplaceront les messages par défaut de Laravel.
     */
    public function messages(): array
    {
        return [
            // ===== MESSAGES MATÉRIAU =====
            'material_id.required' => 'Le matériau est obligatoire.',
            'material_id.integer' => 'L\'identifiant du matériau doit être un nombre entier.',
            'material_id.exists' => 'Le matériau sélectionné n\'existe pas.',

            // ==== MESSAGES TAILLE ====
            'size_id.required' => 'La taille de feuille est obligatoire.',
            'size_id.integer' => 'L\'identifiant de la taille doit être un nombre entier.',
            'size_id.exists' => 'La taille de feuille sélectionnée n\'existe pas.',

            // ===== MESSAGES ÉPAISSEUR =====
            'thickness_mm.required' => 'L\'épaisseur est obligatoire.',
            'thickness_mm.numeric' => 'L\'épaisseur doit être un nombre.',
            'thickness_mm.min' => 'L\'épaisseur doit être d\'au moins 0.1 mm.',
            'thickness_mm.max' => 'L\'épaisseur ne peut pas dépasser 50 mm.',
            'thickness_mm.regex' => 'L\'épaisseur doit avoir au maximum 1 décimale (ex: 2.5).',
            // 'thickness_mm.unique' => 'Un prix existe déjà pour ce matériau avec cette épaisseur. Modifiez le prix existant ou choisissez une autre épaisseur.',
            // 'thickness_mm.unique' => 'L\'épaisseur de ce matériau existe déjà',
            'thickness_mm.unique' => 'Un prix existe déjà pour ce matériau, cette taille et cette épaisseur.',

            // ===== MESSAGES PRIX =====
            'unit_price.required' => 'Le prix unitaire est obligatoire.',
            'unit_price.numeric' => 'Le prix unitaire doit être un nombre.',
            'unit_price.min' => 'Le prix unitaire ne peut pas être négatif.',
            'unit_price.max' => 'Le prix unitaire est trop élevé (maximum 99,999,999.99).',

            // ===== MESSAGES STATUT =====
            'active.boolean' => 'Le statut actif doit être vrai ou faux.',

            // ===== MESSAGES DATES =====
            // 'effective_from.required' => 'La date d\'entrée en vigueur est obligatoire.',
            'effective_from.date' => 'La date d\'entrée en vigueur doit être une date valide.',
            'effective_from.after_or_equal' => 'La date d\'entrée en vigueur ne peut pas être dans le passé.',
            
            'effective_until.date' => 'La date de fin de validité doit être une date valide.',
            'effective_until.after' => 'La date de fin de validité doit être postérieure à la date d\'entrée en vigueur.',

            // ===== MESSAGES NOTES =====
            'notes.string' => 'Les notes doivent être du texte.',
            'notes.max' => 'Les notes ne peuvent pas dépasser 1000 caractères.',
        ];
    }

    /**
     * Noms des attributs pour les messages d'erreur.
     * Permet d'avoir des messages plus lisibles en français.
     */
    public function attributes(): array
    {
        return [
            'material_id' => 'matériau',
            'size_id' => 'taille de feuille',
            'thickness_mm' => 'épaisseur',
            'unit_price' => 'prix unitaire',
            'active' => 'statut actif',
            'effective_from' => 'date d\'entrée en vigueur',
            'effective_until' => 'date de fin de validité',
            'notes' => 'notes',
        ];
    }

    /**
     * Préparation des données après validation.
     * Applique des valeurs par défaut et des transformations.
     */
    public function passedValidation(): void
    {
        // Valeurs par défaut
        $this->merge([
            'active' => $this->input('active', true), // Actif par défaut
            'effective_from' => $this->input('effective_from', now()->format('Y-m-d')), // Aujourd'hui par défaut
        ]);

        // Nettoyage optionnel des données
        if ($this->has('notes')) {
            $this->merge([
                'notes' => trim($this->input('notes')) ?: null
            ]);
        }
    }

    /**
     * Configuration pour les réponses JSON (AJAX).
     * Laravel utilise automatiquement cette méthode pour les requêtes AJAX.
     */
    public function response(array $errors)
    {
        if ($this->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation détectées.',
                'errors' => $errors
            ], 422);
        }

        return parent::response($errors);
    }
}