<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DecisionCautionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:accorder,refuser'],
            'montant'  => ['required_if:decision,accorder', 'nullable', 'numeric', 'min:0.01'],
            'motif'    => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'decision.required'    => 'Choisissez une décision.',
            'montant.required_if'  => 'Indiquez le montant à retenir.',
            'motif.required' => 'Écrivez le motif de votre décision.',
            'motif.min'=> 'Le motif doit contenir au moins 5 caractères.',
        ];
    }
}