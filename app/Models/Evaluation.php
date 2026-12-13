<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evaluation extends Model
{
    protected $fillable = [
    'reservation_id', 'auteur_id', 'cible', 'note',
    'commentaire', 'reponses', 'visible', 'date_reponse',
    'masque', 'motif_masquage', 'masque_le',
];

    protected $casts = [
        'note' => 'integer',
        'visible' => 'boolean',
        'date_reponse' => 'datetime',
        'masque' => 'boolean',
        'masque_le' => 'datetime',
        'reponses' => 'array',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'auteur_id');
    }

    public function contestations(): HasMany
   {
    return $this->hasMany(ContestationAvis::class, 'evaluation_id');
   }
}