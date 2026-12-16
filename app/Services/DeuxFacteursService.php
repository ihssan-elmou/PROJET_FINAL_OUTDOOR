<?php

namespace App\Services;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\Hash;
use App\Notifications\CodeDeuxFacteurs;

class DeuxFacteursService
{
    public const DUREE_MINUTES = 10;

    public const MAX_TENTATIVES = 5;
    
    public function envoyer(Utilisateur $utilisateur, string $type = 'connexion'): void
    {
            $code = $this->generer($utilisateur, $type);

        $utilisateur->notify(new CodeDeuxFacteurs($code, $type));
    }
        
    public function generer(Utilisateur $utilisateur, string $type = 'connexion'): string
    {
       $utilisateur->codes2fa()
       ->where('type', $type)
       ->where('utilise', false)
       ->update(['utilise' => true]);

        $code = (string) random_int(100000, 999999);

        $utilisateur->codes2fa()->create([
            'code_hash' => Hash::make($code),
            'expire_le' => now()->addMinutes(self::DUREE_MINUTES),
            'type' => $type,
            'utilise' => false,
            'tentatives' => 0,
        ]);

        return $code;
    }

    public function verifier(Utilisateur $utilisateur, string $code, string $type): bool
    {
       $code2fa = $utilisateur->codes2fa()
       ->where('type', $type)
       ->where('utilise', false)
       ->latest('id')
       ->first();

        if (! $code2fa || now()->greaterThan($code2fa->expire_le)) {
            return false;
        }

        if ($code2fa->tentatives >= self::MAX_TENTATIVES) {
            return false;
        }

        if (! Hash::check($code, $code2fa->code_hash)) {
            $code2fa->increment('tentatives');

            return false;
        }

        $code2fa->update(['utilise' => true]);

        return true;
    }
}
