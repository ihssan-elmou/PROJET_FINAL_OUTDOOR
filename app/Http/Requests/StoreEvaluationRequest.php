<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // les droits sont contrôlés dans EvaluationService
    }

    public function rules(): array
    {
        $reservation = $this->route('reservation');
        $estClient = $this->user()->id === (int) $reservation->client_id;

        if ($estClient) {
            return [
                'note_objet' => ['required', 'integer', 'between:1,5'],
                'commentaire_objet' => ['nullable', 'string', 'max:1000'],
                'note_partenaire' => ['required', 'integer', 'between:1,5'],
                'commentaire_partenaire' => ['nullable', 'string', 'max:1000'],
            ];
        }

        return [
            'note_client' => ['required', 'integer', 'between:1,5'],
            'commentaire_client' => ['nullable', 'string', 'max:1000'],
        ];
    }
}