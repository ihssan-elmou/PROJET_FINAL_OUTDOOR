<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Parametre extends Model
{
    public $timestamps = false;

    protected $fillable = ['cle', 'valeur'];

    /** Source unique : libellé, valeur par défaut et bornes autorisées. */
    public const DEFINITIONS = [
        'expiration_demande_heures'  => ['libelle' => "Expiration d'une demande (heures)",           'defaut' => 48, 'min' => 1, 'max' => 168],
        'annulation_tardive_jours'   => ['libelle' => "Annulation tardive : moins de … jours",       'defaut' => 2,  'min' => 1, 'max' => 14],
        'remboursement_total_jours'  => ['libelle' => 'Remboursement à 100 % à partir de … jours',    'defaut' => 7,  'min' => 2, 'max' => 60],
        'remboursement_partiel_jours' => ['libelle' => 'Remboursement partiel à partir de … jours',   'defaut' => 2,  'min' => 1, 'max' => 30],
        'remboursement_partiel_pct'  => ['libelle' => 'Pourcentage du remboursement partiel (%)',     'defaut' => 50, 'min' => 1, 'max' => 99],
        'avis_delai_jours'           => ['libelle' => "Publication d'un avis seul : jours après la fin", 'defaut' => 7, 'min' => 1, 'max' => 60],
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