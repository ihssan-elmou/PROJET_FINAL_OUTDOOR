<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date_debut' => ['required', 'date', 'after_or_equal:today'],

            'date_fin' => ['required', 'date', 'after_or_equal:date_debut'],

            'mode_recuperation' => ['required', 'in:retrait,livraison'],

            'adresse_livraison' => [
                'required_if:mode_recuperation,livraison',
                'nullable',
                'string',
                'max:255'
            ],

            'conditions' => ['accepted'],

            'conditions_version' => [
                'required',
                'string',
                Rule::in([config('conditions_location.version')]),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'conditions.accepted' =>
                'Vous devez lire et accepter les conditions de location',

            'conditions_version.required' =>
                'La version des conditions de location est obligatoire.',

            'conditions_version.in' =>
                'Les conditions ont changé. Veuillez les relire et les accepter.',
        ];
    }
}