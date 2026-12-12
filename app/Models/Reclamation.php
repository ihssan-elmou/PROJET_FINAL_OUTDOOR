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
    'reponse_admin',
];

    protected $casts = [
        'date_creation' => 'datetime',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'auteur_id');
    }
}