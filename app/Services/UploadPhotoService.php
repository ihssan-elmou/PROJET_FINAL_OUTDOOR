<?php

namespace App\Services;

use App\Models\Objet;
use App\Models\Photo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UploadPhotoService
{
    private const DOSSIER = 'annonces';

    public function store(Objet $objet, array $fichiers): void
    {
        $aDejaPrincipale = $objet->photos()->where('est_principale', true)->exists();

        foreach (array_values($fichiers) as $i => $fichier) {
            $chemin = $fichier->store(self::DOSSIER, 'public');

            Photo::create([
                'objet_id' => $objet->id,
                'chemin' => 'storage/' . $chemin,
                'est_principale' => ! $aDejaPrincipale && $i === 0,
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