<?php

namespace App\Services;

use App\Enums\StatutReservation;
use App\Models\Evaluation;
use App\Models\Reservation;
use App\Models\Utilisateur;
use DomainException;
use Illuminate\Support\Facades\DB;

class EvaluationService
{
    /** Délai après lequel un avis devient visible même sans réponse de l'autre partie. */
    public const DELAI_PUBLICATION_JOURS = 7;

    public function creer(
        Reservation $reservation,
        Utilisateur $auteur,
        string $cible,
        int $note,
        ?string $commentaire = null
    ): Evaluation {
        if ($reservation->statut !== StatutReservation::Terminee) {
            throw new DomainException("On ne peut évaluer qu'une réservation terminée.");
        }
        if ($note < 1 || $note > 5) {
            throw new DomainException('La note doit être comprise entre 1 et 5.');
        }

       $estClient = (int) $auteur->id === (int) $reservation->client_id;
       $estPartenaire = (int) $auteur->id === (int) $reservation->annonce->partenaire_id;

        if (! $estClient && ! $estPartenaire) {
            throw new DomainException("Vous n'êtes pas concerné par cette réservation.");
        }

        $ciblesAutorisees = $estClient ? ['objet', 'partenaire'] : ['client'];
        if (! in_array($cible, $ciblesAutorisees, true)) {
            throw new DomainException('Cible invalide pour cet auteur.');
        }

        $existe = Evaluation::where('reservation_id', $reservation->id)
            ->where('auteur_id', $auteur->id)
            ->where('cible', $cible)
            ->exists();
        if ($existe) {
            throw new DomainException('Vous avez déjà donné cet avis.');
        }

        return DB::transaction(function () use ($reservation, $auteur, $cible, $note, $commentaire) {
            $evaluation = Evaluation::create([
                'reservation_id' => $reservation->id,
                'auteur_id' => $auteur->id,
                'cible' => $cible,
                'note' => $note,
                'commentaire' => $commentaire,
                'visible' => false,
            ]);

            $this->publierSiComplet($reservation);

            return $evaluation->fresh();
        });
    }

    /** Les avis deviennent visibles quand le client ET le partenaire ont évalué (R9). */
    public function publierSiComplet(Reservation $reservation): void
    {
        $evals = Evaluation::where('reservation_id', $reservation->id)->get();

        $clientAEvalue = $evals->whereIn('cible', ['objet', 'partenaire'])->isNotEmpty();
        $partenaireAEvalue = $evals->where('cible', 'client')->isNotEmpty();

        if ($clientAEvalue && $partenaireAEvalue) {
            Evaluation::where('reservation_id', $reservation->id)->update(['visible' => true]);
        }
    }

    /** Publie les avis restés cachés après le délai (R10). Appelée par l'agent. */
       /** R10 : publie les avis restés seuls, une semaine après la fin de la location. Appelée par l'agent. */
    public function publierEnRetard(): int
    {
        return Evaluation::where('visible', false)
            ->whereHas('reservation', fn ($q) => $q->whereDate('date_fin', '<=', today()->subDays(self::DELAI_PUBLICATION_JOURS)))
            ->update(['visible' => true]);
    }
}