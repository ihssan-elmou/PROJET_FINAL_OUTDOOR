<?php

namespace App\Http\Requests;

use App\Services\PremiumService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePremiumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->est_partenaire;
    }

    public function rules(): array
    {
        return [
            'annonce_id' => ['required', 'integer', 'exists:annonces,id'],
            'formule'    => ['required', 'integer', Rule::in(PremiumService::FORMULES)],
        ];
    }

    public function messages(): array
    {
        return [
            'annonce_id.required' => 'Choisissez une annonce.',
            'annonce_id.exists'   => 'Cette annonce est introuvable.',
            'formule.required'    => 'Choisissez une formule.',
            'formule.in'          => 'Formule invalide.',
        ];
    }
}