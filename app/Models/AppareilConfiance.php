<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppareilConfiance extends Model
{
    protected $table = 'appareils_confiance';

    protected $fillable = ['utilisateur_id', 'token_hash', 'expire_le'];

    protected function casts(): array
    {
        return ['expire_le' => 'datetime'];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }
}