<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TacheAgent extends Model
{
    protected $table = 'taches_agent';

    protected $fillable = [
        'type', 'reservation_id', 'destinataire_id', 'date_prevue',
        'statut', 'nb_tentatives', 'date_execution',
    ];

    protected $casts = [
        'date_prevue'    => 'datetime',
        'date_execution' => 'datetime',
        'nb_tentatives'  => 'integer',
    ];
}