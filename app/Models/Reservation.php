<?php

namespace App\Models;

use App\Enums\ModeRecuperation;
use App\Enums\StatutReservation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    protected $fillable = [
        'client_id', 'annonce_id', 'date_debut', 'date_fin', 'statut',
        'mode_recuperation', 'adresse_livraison', 'frais_livraison',
        'prix_total', 'date_expiration', 'annulee_par', 'tardive',
        'date_annulation', 'etait_confirmee',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            'date_expiration'   => 'datetime',
            'statut' => StatutReservation::class,
            'mode_recuperation' => ModeRecuperation::class,
            'tardive'  => 'boolean',
            'date_annulation' => 'datetime',
            'etait_confirmee' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'client_id');
    }

    public function annonce(): BelongsTo
    {
        return $this->belongsTo(Annonce::class);
    }

    /** R6 : réservations qui bloquent la période (confirmées, ou en attente non expirées). */
    public function scopeBloquantes(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->where('statut', StatutReservation::Confirmee)
              ->orWhere(function ($q) {
                  $q->where('statut', StatutReservation::EnAttente)
                    ->where('date_expiration', '>', now());
              });
        });
    }

    public function scopeChevauchant(Builder $query, $debut, $fin): Builder
    {
        return $query->where('date_debut', '<=', $fin)->where('date_fin', '>=', $debut);
    }

    /** Demandes encore ouvertes : en attente et non expirées. */
    public function scopeEnAttente(Builder $query): Builder
    {
        return $query->where('statut', StatutReservation::EnAttente)
            ->where(function ($q) {
                $q->whereNull('date_expiration')
                    ->orWhere('date_expiration', '>', now());
            });
    }

    public function evaluations(): \Illuminate\Database\Eloquent\Relations\HasMany
{
    return $this->hasMany(Evaluation::class);
}
public function reclamations(): \Illuminate\Database\Eloquent\Relations\HasMany
{
    return $this->hasMany(Reclamation::class);
}

}