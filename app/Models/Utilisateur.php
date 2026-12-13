<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Utilisateur extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'utilisateurs';

    
    protected $fillable = [
        'nom', 'prenom', 'surnom', 'email', 'password',
        'telephone', 'adresse', 'ville', 'est_partenaire','reservations_bloquees_jusqua',
        'nb_blocages_reservation',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'est_partenaire'   => 'boolean',
        'est_admin'        => 'boolean',
        'date_inscription' => 'datetime',
        'password'         => 'hashed',
        'reservations_bloquees_jusqua' => 'datetime',
        'nb_blocages_reservation' => 'integer',
    ];

    
    public function objets(): HasMany
    {
    return $this->hasMany(Objet::class, 'proprietaire_id');
    }

    public function annonces(): HasManyThrough
   {
    return $this->hasManyThrough(Annonce::class, Objet::class, 'proprietaire_id', 'objet_id');
   }

    public function appareilsConfiance(): HasMany
   {
    return $this->hasMany(AppareilConfiance::class, 'utilisateur_id');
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


    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'utilisateur_id');
    }
}
