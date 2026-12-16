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

    protected $fillable = ['objet_id', 'chemin', 'est_principale'];
    
    protected $casts = [
        'est_principale' => 'boolean',
    ]; 
    
    public function objet(): BelongsTo
   {
    return $this->belongsTo(Objet::class, 'objet_id');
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