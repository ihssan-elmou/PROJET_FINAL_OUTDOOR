<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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

    $regles = [];

    if ($estClient) {
        $regles = [
            'note_objet' => ['required', 'integer', 'between:1,5'],
            'commentaire_objet' => ['nullable', 'string', 'max:1000'],
            'note_partenaire' => ['required', 'integer', 'between:1,5'],
            'commentaire_partenaire' => ['nullable', 'string', 'max:1000'],
        ];

        $cibles = ['objet', 'partenaire'];
    } else {
        $regles = [
            'note_client' => ['required', 'integer', 'between:1,5'],
            'commentaire_client' => ['nullable', 'string', 'max:1000'],
        ];

        $cibles = ['client'];
    }

    foreach ($cibles as $cible) {
        $nomChamp = 'reponses_' . $cible;
        $questions = config("questionnaires.$cible");

        $regles[$nomChamp] = ['required', 'array'];

        foreach ($questions as $question) {
            $champ = $nomChamp . '.' . $question['code'];

            $regles[$champ] = [
                'required',
                'string',
                Rule::in(array_keys($question['valeurs'])),
            ];
        }
    }

    return $regles;
}
}