<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Paiement extends Model
{
    protected $fillable = [
        'reservation_id', 'annonce_id', 'type', 'montant', 'commission', 'net_partenaire',
        'montant_rembourse', 'montant_capture', 'statut', 'reference', 'date_paiement',
        'autorisation_expire_le', 'transaction_id', 'duree_jours',
    ];

    protected $casts = [
        'montant'                => 'decimal:2',
        'commission'             => 'decimal:2',
        'net_partenaire'         => 'decimal:2',
        'montant_rembourse'      => 'decimal:2',
        'montant_capture'        => 'decimal:2',
        'date_paiement'          => 'datetime',
        'autorisation_expire_le' => 'datetime',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function annonce(): BelongsTo
    {
        return $this->belongsTo(Annonce::class);
    }
}