<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Photo extends Model
{
    protected $table = 'photos';
    public $timestamps = false;

    protected $fillable = ['annonce_id', 'chemin'];

    public function annonce(): BelongsTo
    {
        return $this->belongsTo(Annonce::class, 'annonce_id');
    }

    protected function url(): Attribute
    {
        return Attribute::get(function () {
            $chemin = ltrim($this->chemin, '/');

            if (Str::startsWith($chemin, ['http://', 'https://'])) {
                return $chemin;
            }

            return Str::startsWith($chemin, ['images/', 'storage/'])
                ? asset($chemin)
                : asset('storage/' . $chemin);
        });
    }
}