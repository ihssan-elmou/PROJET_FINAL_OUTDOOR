<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Utilisateur extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'utilisateurs';

    protected $fillable = [
        'nom', 'prenom', 'surnom', 'email', 'password',
        'telephone', 'adresse', 'ville', 'est_partenaire', 'est_admin',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password'         => 'hashed',
            'est_partenaire'   => 'boolean',
            'est_admin'        => 'boolean',
            'date_inscription' => 'datetime',
        ];
    }

    // Relations ajoutées par Afnan : annonces(), reservations()...
}