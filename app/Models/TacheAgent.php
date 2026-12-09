<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TacheAgent extends Model
{
    protected $table = 'taches_agent';

    protected $fillable = [
        'type', 'reservation_id', 'annonce_id', 'destinataire_id', 'date_prevue',
        'statut', 'nb_tentatives', 'date_execution',
    ];

    protected $casts = [
        'date_prevue'    => 'datetime',
        'date_execution' => 'datetime',
        'nb_tentatives'  => 'integer',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function annonce(): BelongsTo
    {
        return $this->belongsTo(Annonce::class);
    }

    public function destinataire(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'destinataire_id');
    }

    /** Tâches à exécuter maintenant : en attente et dont la date prévue est passée. */
    public function scopeEchues(Builder $query): Builder
    {
        return $query->where('statut', 'en_attente')
                     ->where('date_prevue', '<=', now());
    }
}