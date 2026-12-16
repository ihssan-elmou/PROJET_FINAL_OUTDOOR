<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Objet extends Model
{
    use HasFactory;

    protected $table = 'objets';

    protected $fillable = [
        'proprietaire_id', 'categorie_id', 'libelle', 'marque', 'modele',
        'description', 'etat', 'capacite', 'saison', 'poids_kg', 'archive',
    ];

    protected function casts(): array
    {
        return ['poids_kg' => 'decimal:2', 'archive' => 'boolean'];
    }

    public function proprietaire(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'proprietaire_id');
    }

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categorie::class, 'categorie_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class, 'objet_id');
    }

    public function annonces(): HasMany
    {
        return $this->hasMany(Annonce::class, 'objet_id');
    }
}