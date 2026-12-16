<?php

namespace App\Http\Requests;

use App\Models\Parametre;
use Illuminate\Foundation\Http\FormRequest;

class UpdateParametresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // l'accès est déjà contrôlé par le middleware « admin »
    }

    public function rules(): array
    {
        $regles = [];
        foreach (Parametre::DEFINITIONS as $cle => $def) {
            $regles[$cle] = ['required', 'integer', 'min:' . $def['min'], 'max:' . $def['max']];
        }
        $regles['remboursement_partiel_jours'][] = 'lt:remboursement_total_jours';

        return $regles;
    }

    public function attributes(): array
    {
        return collect(Parametre::DEFINITIONS)->map(fn ($d) => $d['libelle'])->all();
    }

    public function messages(): array
    {
        return [
            'remboursement_partiel_jours.lt' => 'Le remboursement partiel doit commencer strictement après (moins de jours que) le remboursement total.',
        ];
    }
}