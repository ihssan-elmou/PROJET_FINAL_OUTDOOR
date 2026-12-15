<?php

namespace App\Services;

use App\Models\Annonce;
use App\Models\Notification;
use App\Models\SuiviPartenaire;

/**
 * Prévient (dans le site) les clients qui suivent un partenaire :
 * - quand il publie une nouvelle annonce ;
 * - quand il modifie un champ important d'une annonce.
 */
class NotificationAnnonceService
{
    /** Champs dont la modification est notifiée, avec le libellé affiché au client. */
    public const CHAMPS_IMPORTANTS = [
        'prix_jour'          => 'le prix',
        'ville'              => 'la localisation',
        'latitude'           => 'la localisation',
        'longitude'          => 'la localisation',
        'date_dispo'         => 'les dates de disponibilité',
        'date_fin_dispo'     => 'les dates de disponibilité',
        'caution'            => 'la caution',
        'livraison_possible' => 'la livraison',
        'frais_livraison'    => 'la livraison',
    ];

    /** Valeurs actuelles des champs importants : à appeler AVANT la modification. */
    public function etatImportant(Annonce $annonce): array
    {
        return $annonce->only(array_keys(self::CHAMPS_IMPORTANTS));
    }

    /** Nouvelle annonce : prévient tous les abonnés du partenaire. Renvoie le nombre de clients prévenus. */
    public function nouvelleAnnonce(Annonce $annonce): int
    {
        $partenaire = $annonce->objet->proprietaire;
        $prix = number_format((float) $annonce->prix_jour, 0, ',', ' ');

        return $this->prevenirAbonnes(
            (int) $partenaire->id,
            "{$partenaire->surnom} a publié une nouvelle annonce : « {$annonce->titre} » à {$annonce->ville} ({$prix} MAD/jour)."
        );
    }

   
    public function annonceModifiee(Annonce $annonce, array $avant): int
    {
        if ($annonce->archivee) {
            return 0;
        }

        $changements = $this->changements($avant, $annonce);
        if ($changements === []) {
            return 0;
        }

        $partenaire = $annonce->objet->proprietaire;

        return $this->prevenirAbonnes(
            (int) $partenaire->id,
            "{$partenaire->surnom} a modifié son annonce « {$annonce->titre} » : " . implode(', ', $changements) . '.'
        );
    }


    private function changements(array $avant, Annonce $apres): array
    {
        $libelles = [];

        foreach (self::CHAMPS_IMPORTANTS as $champ => $libelle) {
            if ($this->normaliser($avant[$champ] ?? null) !== $this->normaliser($apres->{$champ})) {
                $libelles[$libelle] = true;
            }
        }

        return array_keys($libelles);
    }


    private function normaliser(mixed $valeur): ?string
    {
        if ($valeur === null || $valeur === '') {
            return null;
        }
        if ($valeur instanceof \DateTimeInterface) {
            return $valeur->format('Y-m-d');
        }
        if (is_bool($valeur)) {
            return $valeur ? '1' : '0';
        }
        if (is_numeric($valeur)) {
            return rtrim(rtrim(number_format((float) $valeur, 6, '.', ''), '0'), '.');
        }

        return (string) $valeur;
    }

    /** Un échec ici ne doit jamais empêcher la publication ou la modification de l'annonce. */
    private function prevenirAbonnes(int $partenaireId, string $message): int
    {
        try {
            $clients = SuiviPartenaire::where('partenaire_id', $partenaireId)->pluck('client_id');

            foreach ($clients as $clientId) {
                Notification::envoyer((int) $clientId, $message);
            }

            return $clients->count();
        } catch (\Throwable $e) {
            report($e);

            return 0;
        }
    }
}