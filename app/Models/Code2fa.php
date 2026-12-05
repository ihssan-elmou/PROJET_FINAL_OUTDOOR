<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Code2fa extends Model
{
        protected $table = 'codes_2fa';

        protected $fillable = [
        'utilisateur_id',
        'code_hash',
        'expire_le',
        'type',
        'utilise',
        'tentatives',
        ];

        protected $casts = [
        'expire_le'  => 'datetime',
        'utilise'    => 'boolean',
        'tentatives' => 'integer',
    ];
    
    public function utilisateur()
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }
    
}
