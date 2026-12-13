<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Évaluation de l'objet par le client
    |--------------------------------------------------------------------------
    */

    'objet' => [
        [
            'code' => 'conforme',
            'libelle' => 'Conforme à l’annonce ?',
            'type' => 'choix',
            'valeurs' => [
                'oui' => 'Oui',
                'en_partie' => 'En partie',
                'non' => 'Non',
            ],
        ],
        [
            'code' => 'etat',
            'libelle' => 'État de l’objet',
            'type' => 'choix',
            'valeurs' => [
                'excellent' => 'Excellent',
                'bon' => 'Bon',
                'moyen' => 'Moyen',
                'mauvais' => 'Mauvais',
            ],
        ],
        [
            'code' => 'propre',
            'libelle' => 'Propre ?',
            'type' => 'choix',
            'valeurs' => [
                'oui' => 'Oui',
                'non' => 'Non',
            ],
        ],
        [
            'code' => 'prix_justifie',
            'libelle' => 'Prix justifié ?',
            'type' => 'choix',
            'valeurs' => [
                'oui' => 'Oui',
                'plutot' => 'Plutôt',
                'non' => 'Non',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Évaluation du partenaire par le client
    |--------------------------------------------------------------------------
    */

    'partenaire' => [
        [
            'code' => 'rapidite',
            'libelle' => 'A répondu rapidement ?',
            'type' => 'choix',
            'valeurs' => [
                'rapide' => 'Rapide',
                'correct' => 'Correct',
                'lent' => 'Lent',
            ],
        ],
        [
            'code' => 'remise_heure',
            'libelle' => 'Remise à l’heure ?',
            'type' => 'choix',
            'valeurs' => [
                'oui' => 'Oui',
                'retard_leger' => 'Retard léger',
                'retard_important' => 'Retard important',
            ],
        ],
        [
            'code' => 'courtois',
            'libelle' => 'Courtois ?',
            'type' => 'choix',
            'valeurs' => [
                'oui' => 'Oui',
                'plutot' => 'Plutôt',
                'non' => 'Non',
            ],
        ],
        [
            'code' => 'recommandation',
            'libelle' => 'Le recommanderiez-vous ?',
            'type' => 'choix',
            'valeurs' => [
                'oui' => 'Oui',
                'peut_etre' => 'Peut-être',
                'non' => 'Non',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Évaluation du client par le partenaire
    |--------------------------------------------------------------------------
    */

    'client' => [
        [
            'code' => 'objet_bon_etat',
            'libelle' => 'Objet rendu en bon état ?',
            'type' => 'choix',
            'valeurs' => [
                'oui' => 'Oui',
                'legers_defauts' => 'Légers défauts',
                'endommage' => 'Endommagé',
            ],
        ],
        [
            'code' => 'rendu_propre',
            'libelle' => 'Rendu propre ?',
            'type' => 'choix',
            'valeurs' => [
                'oui' => 'Oui',
                'non' => 'Non',
            ],
        ],
        [
            'code' => 'retour_heure',
            'libelle' => 'Retour à l’heure ?',
            'type' => 'choix',
            'valeurs' => [
                'oui' => 'Oui',
                'retard_leger' => 'Retard léger',
                'retard_important' => 'Retard important',
            ],
        ],
        [
            'code' => 'communication',
            'libelle' => 'A bien communiqué ?',
            'type' => 'choix',
            'valeurs' => [
                'rapide' => 'Rapide',
                'correct' => 'Correct',
                'lent' => 'Lent',
            ],
        ],
        [
            'code' => 'relouer',
            'libelle' => 'Accepteriez-vous de lui relouer ?',
            'type' => 'choix',
            'valeurs' => [
                'oui' => 'Oui',
                'peut_etre' => 'Peut-être',
                'non' => 'Non',
            ],
        ],
    ],

];