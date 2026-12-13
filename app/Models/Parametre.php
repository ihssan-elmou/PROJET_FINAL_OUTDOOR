<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Parametre extends Model
{
    public $timestamps = false;

    protected $fillable = ['cle', 'valeur'];

    /** Source unique : libellé, valeur par défaut et bornes autorisées. */
    public const DEFINITIONS = [
        'expiration_demande_heures' => ['libelle' => "Expiration d'une demande (heures)", 'defaut' => 24, 'min' => 1, 'max' => 168],
        'annulation_tardive_jours'  => ['libelle' => "Annulation tardive : moins de … jours", 'defaut' => 2, 'min' => 1, 'max' => 14],
        'remboursement_total_jours' => ['libelle' => 'Remboursement à 100 % à partir de … jours',    'defaut' => 7,  'min' => 2, 'max' => 60],
        'remboursement_partiel_jours' => ['libelle' => 'Remboursement partiel à partir de … jours',   'defaut' => 2,  'min' => 1, 'max' => 30],
        'remboursement_partiel_pct' => ['libelle' => 'Pourcentage du remboursement partiel (%)',     'defaut' => 50, 'min' => 1, 'max' => 99],
        'avis_delai_jours' => ['libelle' => "Publication d'un avis seul : jours après la fin", 'defaut' => 7, 'min' => 1, 'max' => 60],
        'premium_prix_7j'  => ['libelle' => 'Prix du Premium 7 jours (DH)',  'defaut' => 90,  'min' => 1, 'max' => 10000],
        'premium_prix_15j' => ['libelle' => 'Prix du Premium 15 jours (DH)', 'defaut' => 150,  'min' => 1, 'max' => 10000],
        'premium_prix_30j' => ['libelle' => 'Prix du Premium 30 jours (DH)', 'defaut' => 200, 'min' => 1, 'max' => 10000],
        'commission_pct'   => ['libelle' => 'Commission de la plateforme (%)', 'defaut' => 10, 'min' => 0, 'max' => 50],
        'paiement_delai_heures' => ['libelle' => 'Délai pour payer après confirmation (heures)', 'defaut' => 24, 'min' => 1, 'max' => 72],
        'caution_delai_heures' => ['libelle' => 'Caution : délai pour demander une retenue après la fin (heures)', 'defaut' => 48, 'min' => 1, 'max' => 168],
        'reclamation_non_conforme_pct' => ['libelle' => 'Objet non conforme (% du prix)', 'defaut' => 100, 'min' => 0, 'max' => 100],
        'reclamation_manquant_pct'     => ['libelle' => 'Pièces manquantes (% du prix)',  'defaut' => 50,  'min' => 0, 'max' => 100],
        'reclamation_endommage_pct'    => ['libelle' => 'Objet endommagé (% du prix)',    'defaut' => 50,  'min' => 0, 'max' => 100],
        'reclamation_autre_pct'        => ['libelle' => 'Autre motif (% du prix)',        'defaut' => 20,  'min' => 0, 'max' => 100],
    ];

    /** Valeur enregistrée par l'admin, sinon valeur par défaut. */
    public static function valeur(string $cle): int
    {
        $defaut = self::DEFINITIONS[$cle]['defaut'];
        $v = static::where('cle', $cle)->value('valeur');

        return $v === null ? $defaut : (int) $v;
    }

    public static function definir(string $cle, int $valeur): void
    {
        static::updateOrCreate(['cle' => $cle], ['valeur' => (string) $valeur]);
    }
}