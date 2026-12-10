<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TarifPremium extends Model
{
    protected $table = 'tarifs_premium';

    protected $fillable = ['categorie_id', 'jours', 'prix'];
}