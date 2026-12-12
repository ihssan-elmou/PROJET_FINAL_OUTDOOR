<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DemanderRetenueCautionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->est_partenaire;
    }

    public function rules(): array
    {
        return [
            'montant' => ['required', 'numeric', 'min:0.01'],
            'motif'   => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'montant.required' => 'Indiquez le montant à retenir.',
            'montant.numeric'  => 'Le montant doit être un nombre.',
            'montant.min' => 'Le montant doit être supérieur à 0.',
            'motif.required'   => 'Expliquez pourquoi vous demandez cette retenue.',
            'motif.min'  => 'Le motif doit contenir au moins 10 caractères.',
            'motif.max'  => 'Le motif est trop long (1000 caractères maximum).',
        ];
    }
}