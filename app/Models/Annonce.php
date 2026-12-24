<?php

namespace App\Models;

use App\Enums\StatutAnnonce;
use App\Models\Concerns\FiltreAnnonces;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class Annonce extends Model
{
    use HasFactory, FiltreAnnonces;

    protected $table = 'annonces';
    public $timestamps = false;

    protected $with = ['objet'];

    protected $fillable = [
        'objet_id', 'titre', 'description', 'prix_jour', 'duree_min',
        'ville', 'latitude', 'longitude', 'date_dispo', 'date_fin_dispo',
        'caution', 'livraison_possible', 'frais_livraison',
        'premium_debut', 'premium_fin', 'statut',
    ];

    protected $casts = [
        'prix_jour'          => 'decimal:2',
        'latitude'           => 'decimal:6',
        'longitude'          => 'decimal:6',
        'caution'            => 'decimal:2',
        'frais_livraison'    => 'decimal:2',
        'date_dispo'         => 'date',
        'date_fin_dispo'     => 'date',
        'premium_debut'      => 'date',
        'premium_fin'        => 'date',
        'livraison_possible' => 'boolean',
        'statut'             => StatutAnnonce::class,
        'duree_min' => 'integer',
    ];

    // ---------- Relations ----------

    public function objet(): BelongsTo
    {
        return $this->belongsTo(Objet::class, 'objet_id');
    }


    public function partenaire(): HasOneThrough
    {
        return $this->hasOneThrough(Utilisateur::class, Objet::class, 'id', 'id', 'objet_id', 'proprietaire_id');
    }

    public function categorie(): HasOneThrough
    {
        return $this->hasOneThrough(Categorie::class, Objet::class, 'id', 'id', 'objet_id', 'categorie_id');
    }

    public function photos(): HasManyThrough
    {
        return $this->hasManyThrough(Photo::class, Objet::class, 'id', 'objet_id', 'objet_id', 'id')
            ->orderByDesc('photos.est_principale')
            ->orderBy('photos.id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'annonce_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'annonce_id');
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class, 'annonce_id');
    }

    public function disponibilites(): HasMany
   {
    return $this->hasMany(Disponibilite::class, 'annonce_id');
    }

    // ---------- Compatibilité : champs désormais portés par l'objet ----------

    protected function partenaireId(): Attribute
    {
        return Attribute::get(fn () => $this->objet?->proprietaire_id);
    }

    protected function categorieId(): Attribute
    {
        return Attribute::get(fn () => $this->objet?->categorie_id);
    }

    protected function capacite(): Attribute
    {
        return Attribute::get(fn () => $this->objet?->capacite);
    }

    protected function poidsKg(): Attribute
    {
        return Attribute::get(fn () => $this->objet?->poids_kg);
    }

    protected function saison(): Attribute
    {
        return Attribute::get(fn () => $this->objet?->saison);
    }

    /** Archivée = annonce indisponible ou objet archivé */
    protected function archivee(): Attribute
    {
        return Attribute::get(fn () => $this->statut === StatutAnnonce::Indisponible
            || (bool) $this->objet?->archive);
    }

    protected function estPremium(): Attribute
    {
        return Attribute::get(fn () => $this->premium_debut !== null
            && $this->premium_fin !== null
            && $this->premium_debut->lte(today())
            && $this->premium_fin->gte(today()));
    }

    protected function photoPrincipale(): Attribute
    {
        return Attribute::get(fn () => $this->photos->first());
    }

    /**
 * R27 : la période est-elle couverte par les créneaux récurrents ?
 * Sans créneau défini, l'annonce est disponible tous les jours
 * (seules date_dispo et date_fin_dispo s'appliquent).
 */
public function couvre($debut, $fin): bool
{
    $jours = $this->disponibilites->pluck('jour_semaine')->unique()->all();

    if (empty($jours)) {
        return true;
    }

    $jour = \Illuminate\Support\Carbon::parse($debut)->startOfDay();
    $fin  = \Illuminate\Support\Carbon::parse($fin)->startOfDay();

    for (; $jour->lte($fin); $jour->addDay()) {
        if (! in_array($jour->dayOfWeekIso, $jours, true)) {
            return false;
        }
    }

    return true;
}

    
}