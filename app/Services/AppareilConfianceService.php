<?php

namespace App\Services;

use App\Models\AppareilConfiance;
use App\Models\Utilisateur;
use Illuminate\Support\Str;

class AppareilConfianceService
{
    public const NOM_COOKIE = 'appareil_confiance';

    public const DUREE_JOURS = 30;

    public function creer(Utilisateur $utilisateur): string
    {
        $jeton = Str::random(60);

        $utilisateur->appareilsConfiance()->create([
            'token_hash' => hash('sha256', $jeton),
            'expire_le' => now()->addDays(self::DUREE_JOURS),
        ]);

        return $jeton;
    }
    public function reconnu(Utilisateur $utilisateur, ?string $jeton): bool
    {
        if (! $jeton) {
            return false;
        }

        return $utilisateur->appareilsConfiance()
            ->where('token_hash', hash('sha256', $jeton))
            ->where('expire_le', '>', now())
            ->exists();
    }
    public function oublier(Utilisateur $utilisateur, ?string $jeton): void
    {
        if (! $jeton) {
            return;
        }

        $utilisateur->appareilsConfiance()
            ->where('token_hash', hash('sha256', $jeton))
            ->delete();
    }
}