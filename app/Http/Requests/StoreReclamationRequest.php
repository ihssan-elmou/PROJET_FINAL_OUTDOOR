<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReclamationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'motif' => ['required', Rule::in(['materiel_endommage', 'materiel_manquant', 'non_conforme', 'autre'])],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'montant_demande' => ['required', 'numeric', 'gt:0'],
            'photos' => ['required', 'array', 'min:1', 'max:3'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}