<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un client qui suit un partenaire : il est prévenu de ses nouvelles annonces et de leurs modifications. */
class SuiviPartenaire extends Model
{
    protected $table = 'suivis_partenaires';

    protected $fillable = ['client_id', 'partenaire_id'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'client_id');
    }

    public function partenaire(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'partenaire_id');
    }
}