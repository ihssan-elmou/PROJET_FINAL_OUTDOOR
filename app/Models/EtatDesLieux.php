<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EtatDesLieux extends Model
{
    protected $table = 'etats_des_lieux';

    protected $fillable = [
        'reservation_id', 'moment', 'auteur_id', 'endommage', 'manquant',
        'non_conforme', 'commentaire', 'photos', 'reponse', 'repondu_le',
    ];

    protected $casts = [
        'endommage'    => 'boolean',
        'manquant'     => 'boolean',
        'non_conforme' => 'boolean',
        'photos'       => 'array',
        'repondu_le'   => 'datetime',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }
}
