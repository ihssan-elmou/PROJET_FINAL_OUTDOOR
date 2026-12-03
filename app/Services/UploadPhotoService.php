<?php

namespace App\Services;

use App\Models\Annonce;
use App\Models\Photo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UploadPhotoService
{
    private const DOSSIER = 'annonces';

    /** Enregistre les fichiers et crée les lignes dans la table photos. */
    public function store(Annonce $annonce, array $fichiers): void
    {
        foreach ($fichiers as $fichier) {
            $chemin = $fichier->store(self::DOSSIER, 'public');   

            Photo::create([
                'annonce_id' => $annonce->id,
                'chemin'     => 'storage/' . $chemin,              
            ]);
        }
    }

    
    public function delete(Photo $photo): void
    {
        if (Str::startsWith($photo->chemin, 'storage/' . self::DOSSIER . '/')) {
            Storage::disk('public')->delete(Str::after($photo->chemin, 'storage/'));
        }

        $photo->delete();
    }
}