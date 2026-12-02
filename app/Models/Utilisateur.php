<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Utilisateur extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'utilisateurs';

    // Les tables n'ont pas created_at / updated_at
    public $timestamps = false;

    // est_admin n'est volontairement PAS ici : un formulaire ne doit jamais pouvoir le modifier.
    protected $fillable = [
        'nom', 'prenom', 'surnom', 'email', 'password',
        'telephone', 'adresse', 'ville', 'est_partenaire',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'est_partenaire'   => 'boolean',
        'est_admin'        => 'boolean',
        'date_inscription' => 'datetime',
        'password'         => 'hashed',
    ];

    // ---------- Relations ----------

    /** Annonces déposées (rôle partenaire) */
    public function annonces(): HasMany
    {
        return $this->hasMany(Annonce::class, 'partenaire_id');
    }

    /** Réservations faites (rôle client) */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'client_id');
    }

    public function codes2fa(): HasMany
    {
        return $this->hasMany(Code2fa::class, 'utilisateur_id');
    }

    public function evaluationsEcrites(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'auteur_id');
    }

    public function abonnements(): HasMany
    {
        return $this->hasMany(Abonnement::class, 'client_id');
    }

    public function messagesEnvoyes(): HasMany
    {
        return $this->hasMany(Message::class, 'expediteur_id');
    }

    /**
     * Remplace la relation du trait Notifiable (qui vise le format Laravel standard)
     * par notre table "notifications". Ne pas utiliser le canal "database".
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'utilisateur_id');
    }
}
