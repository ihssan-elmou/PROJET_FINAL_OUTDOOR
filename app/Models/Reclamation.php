<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reclamation extends Model
{
   protected $fillable = [
    'reservation_id',
    'auteur_id',
    'espace_auteur',
    'motif',
    'description',
    'statut',
    'date_creation',
    'reponse_admin', // motif de la décision de l'agent
    'montant_demande',
    'montant_accorde',
    'reponse',
    'reponse_texte',
    'date_limite_reponse',
];

    protected $casts = [
        'date_creation'       => 'datetime',
        'date_limite_reponse' => 'datetime',
    ];

    public function photos(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PhotoReclamation::class);
    }

    /** L'autre partie : celle qui doit répondre. */
    public function destinataireId(): int
    {
        return (int) ($this->espace_auteur === 'client'
            ? $this->reservation->annonce->partenaire_id
            : $this->reservation->client_id);
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'auteur_id');
    }
}
