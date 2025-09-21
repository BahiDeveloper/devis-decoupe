<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form Request pour la validation des données matériaux
 * 
 * Centralise toutes les règles de validation pour les matériaux
 * Gère automatiquement la création et la mise à jour
 * 
 * Fichier : app/Http/Requests/MaterialRequest.php
 */
class MaterialRequest extends FormRequest
{
    /**
     * Détermine si l'utilisateur est autorisé à faire cette requête
     * 
     * @return bool
     */
    public function authorize(): bool
    {
        // Délègue l'autorisation à la Policy MaterialPolicy
        // Si pas de material (création), vérifie la permission 'create'
        // Si material existe (mise à jour), vérifie la permission 'update'
        if ($this->route('material')) {
            return $this->user()->can('update', $this->route('material'));
        }
        
        return $this->user()->can('create', \App\Models\Material::class);
    }

    /**
     * Règles de validation pour les données matériaux
     * 
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Récupère l'ID du matériau pour les règles d'unicité (mise à jour)
        $materialId = $this->route('material')?->id;

        return [
            // Nom du matériau - obligatoire, unique, longueur limitée
            'name' => [
                'required',
                'string',
                'max:100',
                'min:2',
                // Règle d'unicité qui ignore l'ID actuel en cas de mise à jour
                Rule::unique('materials', 'name')->ignore($materialId)
            ],

            // Slug - optionnel (auto-généré), unique si fourni
            'slug' => [
                'nullable',
                'string',
                'max:100',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', // Format slug valide
                Rule::unique('materials', 'slug')->ignore($materialId)
            ],

            // Description - optionnelle, limitée en taille
            'description' => [
                'nullable',
                'string',
                'max:1000'
            ],

            // Code couleur hexadécimal - optionnel, format strict
            'color_code' => [
                'nullable',
                'string',
                'size:7', // Exactement 7 caractères (#RRGGBB)
                'regex:/^#[0-9A-Fa-f]{6}$/' // Format hexadécimal valide
            ],

            // Statut actif - booléen, par défaut true
            'active' => [
                'boolean'
            ],

            // Ordre d'affichage - entier positif
            'sort_order' => [
                'integer',
                'min:0',
                'max:9999'
            ]
        ];
    }

    /**
     * Messages d'erreur personnalisés pour une meilleure UX
     * 
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            // Messages pour le nom
            'name.required' => 'Le nom du matériau est obligatoire.',
            'name.string' => 'Le nom doit être une chaîne de caractères.',
            'name.max' => 'Le nom ne peut pas dépasser 100 caractères.',
            'name.min' => 'Le nom doit contenir au moins 2 caractères.',
            'name.unique' => 'Ce nom de matériau existe déjà.',

            // Messages pour le slug
            'slug.string' => 'Le slug doit être une chaîne de caractères.',
            'slug.max' => 'Le slug ne peut pas dépasser 100 caractères.',
            'slug.regex' => 'Le slug doit contenir uniquement des lettres minuscules, des chiffres et des tirets.',
            'slug.unique' => 'Ce slug existe déjà.',

            // Messages pour la description
            'description.string' => 'La description doit être une chaîne de caractères.',
            'description.max' => 'La description ne peut pas dépasser 1000 caractères.',

            // Messages pour le code couleur
            'color_code.string' => 'Le code couleur doit être une chaîne de caractères.',
            'color_code.size' => 'Le code couleur doit contenir exactement 7 caractères (#RRGGBB).',
            'color_code.regex' => 'Le code couleur doit être au format hexadécimal (#RRGGBB).',

            // Messages pour le statut actif
            'active.boolean' => 'Le statut actif doit être vrai ou faux.',

            // Messages pour l\'ordre d\'affichage
            'sort_order.integer' => 'L\'ordre d\'affichage doit être un nombre entier.',
            'sort_order.min' => 'L\'ordre d\'affichage ne peut pas être négatif.',
            'sort_order.max' => 'L\'ordre d\'affichage ne peut pas dépasser 9999.',
        ];
    }

    /**
     * Noms d'attributs personnalisés pour les messages d'erreur
     * 
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nom du matériau',
            'slug' => 'slug',
            'description' => 'description',
            'color_code' => 'code couleur',
            'active' => 'statut actif',
            'sort_order' => 'ordre d\'affichage'
        ];
    }

    /**
     * Prépare les données pour la validation
     * 
     * Nettoie et formate automatiquement certains champs
     */
    protected function prepareForValidation(): void
    {
        // Nettoie le nom (supprime espaces en trop, met en forme)
        if ($this->has('name')) {
            $this->merge([
                'name' => trim($this->name)
            ]);
        }

        // Nettoie le slug si fourni
        if ($this->has('slug') && $this->slug) {
            $this->merge([
                'slug' => strtolower(trim($this->slug))
            ]);
        }

        // Nettoie la description
        if ($this->has('description')) {
            $this->merge([
                'description' => $this->description ? trim($this->description) : null
            ]);
        }

        // Formate le code couleur (majuscules)
        if ($this->has('color_code') && $this->color_code) {
            $this->merge([
                'color_code' => strtoupper(trim($this->color_code))
            ]);
        }

        // Assure que active est défini (défaut: true pour création)
        if (!$this->has('active') && !$this->route('material')) {
            $this->merge(['active' => true]);
        }

        // Assure que sort_order est défini (défaut: 0)
        if (!$this->has('sort_order')) {
            $this->merge(['sort_order' => 0]);
        }
    }

    /**
     * Configuration de la validation après échec
     * 
     * Permet d'ajouter des erreurs personnalisées si nécessaire
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // Validation métier supplémentaire si nécessaire
            
            // Exemple: vérifier si le matériau peut être désactivé
            if ($this->route('material') && $this->has('active') && !$this->active) {
                $material = $this->route('material');
                
                // Vérifie si le matériau est utilisé dans des devis actifs
                $hasActiveQuotes = $material->quoteLines()
                    ->whereHas('quote', function ($query) {
                        $query->whereIn('status', ['brouillon', 'provisoire', 'envoye']);
                    })->exists();

                if ($hasActiveQuotes) {
                    $validator->errors()->add(
                        'active', 
                        'Impossible de désactiver ce matériau car il est utilisé dans des devis en cours.'
                    );
                }
            }

            // Validation du slug personnalisé si fourni
            if ($this->has('slug') && $this->slug) {
                // Vérifie que le slug ne contient pas de mots réservés
                $reservedSlugs = ['admin', 'api', 'www', 'mail', 'test'];
                if (in_array(strtolower($this->slug), $reservedSlugs)) {
                    $validator->errors()->add('slug', 'Ce slug est réservé et ne peut pas être utilisé.');
                }
            }
        });
    }
}