<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'contenu' => [
                'required',
                'string',
                'min:1',
                'max:5000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'contenu.required' => 'Le message ne peut pas être vide.',
            'contenu.string' => 'Le message doit être un texte.',
            'contenu.max' => 'Le message ne doit pas dépasser 5000 caractères.',
        ];
    }
}