<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PhotoReclamation extends Model
{
    protected $table = 'photos_reclamation';

    protected $fillable = ['reclamation_id', 'auteur_id', 'chemin'];
}
