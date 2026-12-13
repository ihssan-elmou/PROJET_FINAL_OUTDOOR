<?php

namespace App\Services;

/**
 * Les règles de l'agent, sans base de données (faciles à expliquer et à tester).
 * $depart et $retour : cases des états des lieux VALIDÉS par les deux, sinon null.
 */
class RegleReclamation
{
    /** @return array{0: bool, 1: string} [acceptée ?, motif de la décision] */
    public static function decider(
        string $espace,
        string $motif,
        ?string $reponse,
        ?array $depart,
        ?array $retour
    ): array {
        if ($reponse === 'acceptee') {
            return [true, "L'autre partie a accepté."];
        }

        // La case de l'état des lieux porte le nom du motif (sans « materiel_ »)
        $case = str_replace('materiel_', '', $motif);

        if ($motif !== 'autre') {
            if ($espace === 'partenaire' && $depart !== null && $retour !== null) {
                if ($depart[$case]) {
                    return [false, 'Le problème était déjà noté au départ.'];
                }

                return $retour[$case]
                    ? [true, 'Nouveau problème confirmé par les états des lieux.']
                    : [false, "L'état des lieux de retour ne signale pas ce problème."];
            }

            if ($espace === 'client' && $depart !== null) {
                return $depart[$case]
                    ? [true, "Problème confirmé par l'état des lieux de départ."]
                    : [false, "L'état des lieux de départ ne signale pas ce problème."];
            }
        }

        return $reponse === null
            ? [true, 'Aucune réponse dans les 48 h et photo fournie.']
            : [false, "Contestation sans preuve validée : c'est à celui qui réclame de prouver."];
    }
}
