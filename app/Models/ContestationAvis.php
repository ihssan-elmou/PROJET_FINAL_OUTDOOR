<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContestationAvis extends Model
{
    protected $table = 'contestations_avis';

    /** Motifs proposés au partenaire ou au client qui conteste un avis. */
           public const MOTIFS = [
        'reponses_inexactes' => 'Les réponses ne correspondent pas à la réalité',
        'represailles'       => "Avis donné en représailles d'un désaccord",
        'autre_reservation'  => "L'avis concerne une autre location",
        'autre'              => 'Autre motif (à préciser)',
    ];

        /** Délai pour contester, en jours après la publication de l'avis. */
    public const DELAI_JOURS = 7;
    protected $fillable = ['evaluation_id', 'auteur_id', 'motif', 'details', 'statut', 'reponse_admin', 'traitee_le'];

    protected $casts = [
        'traitee_le' => 'datetime',
    ];

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'auteur_id');
    }
}