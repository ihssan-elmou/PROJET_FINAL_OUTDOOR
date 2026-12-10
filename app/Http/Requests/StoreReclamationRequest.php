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
        ];
    }
}