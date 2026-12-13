<?php

namespace App\Models;

use App\Enums\ModeRecuperation;
use App\Enums\StatutCaution;
use App\Enums\StatutReservation;
use Carbon\Carbon;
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
        // Caution
        'caution_montant', 'caution_statut', 'caution_montant_demande', 'caution_motif',
        'caution_demandee_le', 'caution_montant_retenu', 'caution_decision_motif', 'caution_traitee_le',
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
            // Caution
            'caution_montant'=> 'decimal:2',
            'caution_statut' => StatutCaution::class,
            'caution_montant_demande' => 'decimal:2',
            'caution_demandee_le' => 'datetime',
            'caution_montant_retenu'  => 'decimal:2',
            'caution_traitee_le' => 'datetime',
        ];
    }

    /** À la création, on copie la caution de l'annonce. */
    protected static function booted(): void
    {
        static::creating(function (Reservation $r) {
            if (! array_key_exists('caution_montant', $r->getAttributes())) {
                $r->caution_montant = Annonce::whereKey($r->annonce_id)->value('caution') ?? 0;
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'client_id');
    }

    public function annonce(): BelongsTo
    {
        return $this->belongsTo(Annonce::class);
    }

    /** réservations qui bloquent la période (confirmées, ou en attente non expirées). */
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

    public function etatsDesLieux(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EtatDesLieux::class);
    }

    // --- Caution ---

    /** Dernier instant de la location . */
    public function finDeLocation(): Carbon
    {
        return $this->date_fin->copy()->endOfDay();
    }

    /** Après cet instant, le partenaire ne peut plus demander de retenue : la caution est libérée. */
    public function limiteDemandeRetenue(): Carbon
    {
        return $this->finDeLocation()->addHours(Parametre::valeur('caution_delai_heures'));
    }


    public function peutDemanderRetenue(): bool
    {
        return (float) $this->caution_montant > 0
            && $this->caution_statut === StatutCaution::NonDebitee
            && in_array($this->statut, [StatutReservation::Confirmee, StatutReservation::Terminee], true)
            && $this->date_fin->copy()->startOfDay()->lte(today())
            && now()->lte($this->limiteDemandeRetenue());
    }
}