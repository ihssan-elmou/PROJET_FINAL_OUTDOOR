<?php

namespace App\Support;

use Illuminate\Validation\Rule;

/**
 * Questions posées lors d'une évaluation, par cible, avec leurs valeurs autorisées.
 */
class QuestionsAvis
{
    public const QUESTIONS = [
        // Le client évalue l'objet
        'objet' => [
            'conformite' => ['libelle' => 'L\'objet était-il conforme à l\'annonce ?',
                'valeurs' => ['oui' => 'Oui', 'en_partie' => 'En partie', 'non' => 'Non']],
            'etat' => ['libelle' => 'Dans quel état était l\'objet ?',
                'valeurs' => ['excellent' => 'Excellent', 'bon' => 'Bon', 'moyen' => 'Moyen', 'mauvais' => 'Mauvais']],
            'proprete' => ['libelle' => 'L\'objet était-il propre ?',
                'valeurs' => ['oui' => 'Oui', 'non' => 'Non']],
            'prix' => ['libelle' => 'Le prix était-il justifié ?',
                'valeurs' => ['oui' => 'Oui', 'plutot' => 'Plutôt oui', 'non' => 'Non']],
        ],

        // Le client évalue le partenaire
        'partenaire' => [
            'communication' => ['libelle' => 'Le partenaire a-t-il répondu rapidement ?',
                'valeurs' => ['rapide' => 'Rapidement', 'correct' => 'Correctement', 'lent' => 'Lentement']],
            'ponctualite' => ['libelle' => 'La remise de l\'objet était-elle à l\'heure ?',
                'valeurs' => ['oui' => 'Oui', 'retard_leger' => 'Léger retard', 'retard_important' => 'Retard important']],
            'courtoisie' => ['libelle' => 'Le partenaire était-il courtois ?',
                'valeurs' => ['oui' => 'Oui', 'plutot' => 'Plutôt oui', 'non' => 'Non']],
            'recommande' => ['libelle' => 'Recommanderiez-vous ce partenaire ?',
                'valeurs' => ['oui' => 'Oui', 'peut_etre' => 'Peut-être', 'non' => 'Non']],
        ],

        // Le partenaire évalue le client
        'client' => [
            'etat_retour' => ['libelle' => 'L\'objet a-t-il été rendu en bon état ?',
                'valeurs' => ['oui' => 'Oui', 'legers_defauts' => 'Légers défauts', 'endommage' => 'Endommagé']],
            'proprete_retour' => ['libelle' => 'L\'objet a-t-il été rendu propre ?',
                'valeurs' => ['oui' => 'Oui', 'non' => 'Non']],
            'ponctualite' => ['libelle' => 'Le retour était-il à l\'heure ?',
                'valeurs' => ['oui' => 'Oui', 'retard_leger' => 'Léger retard', 'retard_important' => 'Retard important']],
            'communication' => ['libelle' => 'Le client a-t-il bien communiqué ?',
                'valeurs' => ['rapide' => 'Rapidement', 'correct' => 'Correctement', 'lent' => 'Lentement']],
            'relouer' => ['libelle' => 'Accepteriez-vous de lui relouer ?',
                'valeurs' => ['oui' => 'Oui', 'peut_etre' => 'Peut-être', 'non' => 'Non']],
        ],
    ];

    /** Questions d'une cible (objet, partenaire ou client). */
    public static function pour(string $cible): array
    {
        return self::QUESTIONS[$cible] ?? [];
    }


    public static function regles(string $cible): array
    {
        $questions = self::pour($cible);
        $champ = "reponses_{$cible}";

        $regles = [$champ => ['required', 'array:' . implode(',', array_keys($questions))]];

        foreach ($questions as $cle => $question) {
            $regles["{$champ}.{$cle}"] = ['required', 'string', Rule::in(array_keys($question['valeurs']))];
        }

        return $regles;
    }
}