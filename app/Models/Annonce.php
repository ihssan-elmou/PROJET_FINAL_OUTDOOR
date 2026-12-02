<?php

namespace App\Models;

use App\Models\Concerns\FiltreAnnonces;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Annonce extends Model
{
    use HasFactory, FiltreAnnonces;
    
    protected $table = 'annonces';
    public $timestamps = false;

    protected $fillable = [
        'partenaire_id', 'categorie_id', 'titre', 'description', 'prix_jour',
        'ville', 'latitude', 'longitude', 'date_dispo', 'date_fin_dispo',
        'capacite', 'saison', 'poids_kg', 'caution',
        'livraison_possible', 'frais_livraison',
        'premium_debut', 'premium_fin', 'archivee',
    ];

    protected $casts = [
        'prix_jour'          => 'decimal:2',
        'latitude'           => 'decimal:6',
        'longitude'          => 'decimal:6',
        'poids_kg'           => 'decimal:2',
        'caution'            => 'decimal:2',
        'frais_livraison'    => 'decimal:2',
        'date_dispo'         => 'date',
        'date_fin_dispo'     => 'date',
        'premium_debut'      => 'date',
        'premium_fin'        => 'date',
        'livraison_possible' => 'boolean',
        'archivee'           => 'boolean',
    ];

    //  Relations 

    public function partenaire(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'partenaire_id');
    }

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categorie::class, 'categorie_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class, 'annonce_id');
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
}
