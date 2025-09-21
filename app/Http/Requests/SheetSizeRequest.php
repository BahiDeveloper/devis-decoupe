<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form Request pour la validation des tailles de feuilles
 */
class SheetSizeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'designation' => [
                'required',
                'string',
                'max:255',
                Rule::unique('sheet_sizes', 'designation')->ignore($this->route('sheet_size'))
            ],
            'width_mm' => 'nullable|numeric|min:0',
            'height_mm' => 'nullable|numeric|min:0',
            'active' => 'sometimes|boolean'
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'designation.required' => 'La désignation est obligatoire.',
            'designation.unique' => 'Une taille avec cette désignation existe déjà.',
            'designation.max' => 'La désignation ne peut pas dépasser 255 caractères.',
            'width_mm.numeric' => 'La largeur doit être un nombre.',
            'width_mm.min' => 'La largeur doit être positive.',
            'height_mm.numeric' => 'La hauteur doit être un nombre.',
            'height_mm.min' => 'La hauteur doit être positive.',
            'active.boolean' => 'Le statut doit être vrai ou faux.'
        ];
    }
}