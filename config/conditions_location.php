<?php

return [

    'version' => '2026-12-25-v2',

    'recapitulatif' => [
        'Annulation possible uniquement avant le jour du début de la location.',
        'Paiement effectué après confirmation du partenaire.',
        'Caution enregistrée et dommages traités sur présentation de preuves.',
        'Réclamation possible pendant la location et jusqu’à 48 heures après sa fin par défaut.',
        'Coordonnées du client accessibles au partenaire après confirmation.',
    ],

    'articles' => [

        'Annulation' =>
            'Le client peut annuler sa réservation uniquement
            avant le jour du début de la location, conformément
            à la politique de remboursement de la plateforme.',

        'Paiement' =>
            'Aucun paiement de location n’est déclenché avant
            la confirmation de la réservation par le partenaire.
            En mode paiement en ligne, le client doit effectuer
            son paiement dans le délai indiqué.',

        'Caution' =>
            'Le montant de la caution est indiqué dans l’annonce
            et enregistré lors de la réservation.
            La caution peut faire l’objet d’une retenue en cas
            de réclamation acceptée.
            La préautorisation bancaire est actuellement simulée.',

        'Responsabilité et dommages' =>
            'Les dommages causés au matériel peuvent faire
            l’objet d’une réclamation accompagnée de justificatifs.
            En cas de désaccord, la plateforme traite
            automatiquement le litige selon les preuves
            et les réponses des parties.',

        'Réclamations' =>
            'Une réclamation peut être déposée pendant la location
            et jusqu’à 48 heures après sa fin par défaut.
            Ce délai peut être modifié par l’administrateur.',

        'Partage des coordonnées' =>
            'Après confirmation de la réservation, le partenaire
            peut accéder aux coordonnées renseignées par le client.
            Les deux parties peuvent communiquer
            via la messagerie interne de la plateforme.',

    ],

];