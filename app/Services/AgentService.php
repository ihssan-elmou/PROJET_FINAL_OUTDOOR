<?php

namespace App\Services;

use App\Enums\StatutReservation;
use App\Models\Evaluation;
use App\Models\Notification;
use App\Models\Parametre;
use App\Models\Reservation;
use App\Models\TacheAgent;
use App\Models\Utilisateur;
use App\Notifications\RappelEvaluation;
use App\Notifications\RappelFinPremium;
use App\Notifications\RappelReservation;
use Carbon\Carbon;
use Illuminate\Notifications\Notification as NotificationMail;
use Illuminate\Support\Facades\DB;


class AgentService
{
    
    public const RAPPEL_DEBUT_JOURS  = 1;  
    public const RAPPEL_AVIS_JOURS = 1;  
    public const RELANCE_AVIS_JOURS = 3; 
    public const HEURE_ENVOI  = 9;  
    public const MAX_TENTATIVES = 3;  

    public function __construct(private EvaluationService $evaluations)
    {
    }

    
    // 1. Planification : cree les tâches manquantes 
   

    /** Renvoie le nombre de tâches creees. */
    public function planifier(): int
    {
        return $this->planifierRappelsDebut() + $this->planifierRappelsAvis();
    }

    private function planifierRappelsDebut(): int
    {
        $nb = 0;

        $reservations = Reservation::with('annonce')
            ->where('statut', StatutReservation::Confirmee)
            ->whereDate('date_debut', '>', today())
            ->get();

        foreach ($reservations as $r) {
            $prevue = $this->echeance($r->date_debut->copy()->subDays(self::RAPPEL_DEBUT_JOURS));

            foreach ([$r->client_id, $r->annonce->partenaire_id] as $destinataireId) {
                $nb += $this->creerSiAbsente('rappel_debut', $r->id, $destinataireId, $prevue);
            }
        }

        return $nb;
    }

    private function planifierRappelsAvis(): int
    {
        $nb = 0;

        $reservations = Reservation::with('annonce')
            ->where('statut', StatutReservation::Terminee)
            ->whereDate('date_fin', '>=', today()->subDays(Parametre::valeur('avis_delai_jours')))
            ->get();

        foreach ($reservations as $r) {
            foreach ([$r->client_id, $r->annonce->partenaire_id] as $destinataireId) {
                if ($this->aDejaEvalue($r->id, $destinataireId)) {
                    continue;
                }

                $nb += $this->creerSiAbsente(
                    'rappel_fin', $r->id, $destinataireId,
                    $this->echeance($r->date_fin->copy()->addDays(self::RAPPEL_AVIS_JOURS))
                );

                // Relance : seulement si sa date n'est pas dejà depassee
                $relance = $r->date_fin->copy()->addDays(self::RELANCE_AVIS_JOURS);
                if ($relance->gte(today())) {
                    $nb += $this->creerSiAbsente('relance', $r->id, $destinataireId, $this->echeance($relance));
                }
            }
        }

        return $nb;
    }

    /** Cree la tâche si elle n'existe pas deja. */
    private function creerSiAbsente(string $type, int $reservationId, ?int $destinataireId, Carbon $prevue): int
    {
        if ($destinataireId === null) {
            return 0;
        }

        $existe = TacheAgent::where('type', $type)
            ->where('reservation_id', $reservationId)
            ->where('destinataire_id', $destinataireId)
            ->exists();

        if ($existe) {
            return 0;
        }

        TacheAgent::create([
            'type'            => $type,
            'reservation_id'  => $reservationId,
            'destinataire_id' => $destinataireId,
            'date_prevue'     => $prevue,
            'statut'          => 'en_attente',
        ]);

        return 1;
    }

    /** Jour donne à l'heure d'envoi ; si c'est dejà passe, maintenant. */
    private function echeance(Carbon $jour): Carbon
    {
        $date = $jour->copy()->startOfDay()->setTime(self::HEURE_ENVOI, 0);

        return $date->lt(now()) ? now() : $date;
    }

    // 2. Execution des tâches echues

    /** @return array{executees:int, annulees:int, erreurs:int} */
    public function executer(): array
    {
        $stats = ['executees' => 0, 'annulees' => 0, 'erreurs' => 0];

        $ids = TacheAgent::echues()->orderBy('date_prevue')->pluck('id');

        foreach ($ids as $id) {
            try {
                // Une transaction par tâche : le verrou evite qu'elle soit traitee deux fois
                $resultat = DB::transaction(function () use ($id) {
                    $tache = TacheAgent::whereKey($id)
                        ->where('statut', 'en_attente')
                        ->lockForUpdate()
                        ->first();

                    if (! $tache) {
                        return null; 
                    }

                    $statut = $this->traiter($tache);
                    $tache->update(['statut' => $statut, 'date_execution' => now()]);

                    return $statut;
                });

                if ($resultat === 'executee') {
                    $stats['executees']++;
                } elseif ($resultat === 'annulee') {
                    $stats['annulees']++;
                }
            } catch (\Throwable $e) {
                report($e);
                $stats['erreurs']++;
                $this->enregistrerEchec($id);
            }
        }

        return $stats;
    }

    /** Erreur : on reessaie à la prochaine execution, puis « echec » apres MAX_TENTATIVES. */
    private function enregistrerEchec(int $id): void
    {
        $tache = TacheAgent::find($id);
        if (! $tache) {
            return;
        }

        $n = $tache->nb_tentatives + 1;
        $abandon = $n >= self::MAX_TENTATIVES;

        $tache->update([
            'nb_tentatives'  => $n,
            'statut'         => $abandon ? 'echec' : 'en_attente',
            'date_execution' => $abandon ? now() : null,
        ]);
    }

    /** @return string 'executee' (rappel envoye) ou 'annulee' (devenu inutile) */
    private function traiter(TacheAgent $tache): string
    {
        return match ($tache->type) {
            'rappel_debut'          => $this->rappelDebut($tache),
            'rappel_fin', 'relance' => $this->rappelEvaluation($tache),
            'fin_premium'           => $this->rappelFinPremium($tache),
            default                 => 'annulee',
        };
    }

    private function rappelDebut(TacheAgent $tache): string
    {
        $r = $tache->reservation;
        $u = $tache->destinataire;

        if (! $r || ! $u
            || $r->statut !== StatutReservation::Confirmee
            || $r->date_debut->lt(today())) {
            return 'annulee'; // reservation annulee ou dejà commencee
        }

        $pourPartenaire = (int) $u->id === (int) $r->annonce->partenaire_id;

        $this->prevenir(
            $u,
            new RappelReservation($r, $pourPartenaire),
            "Rappel : « {$r->annonce->titre} » commence le " . $r->date_debut->format('d/m/Y') . '.'
        );

        return 'executee';
    }

    private function rappelEvaluation(TacheAgent $tache): string
    {
        $r = $tache->reservation;
        $u = $tache->destinataire;

        if (! $r || ! $u
            || $r->statut !== StatutReservation::Terminee
            || $this->aDejaEvalue($r->id, $u->id)) {
            return 'annulee'; // avis dejà donne : inutile de relancer
        }

        $relance = $tache->type === 'relance';

        $this->prevenir(
            $u,
            new RappelEvaluation($r, $relance),
            ($relance ? 'Relance : ' : '') . "n'oubliez pas de donner votre avis sur « {$r->annonce->titre} »."
        );

        return 'executee';
    }

    private function rappelFinPremium(TacheAgent $tache): string
    {
        $a = $tache->annonce;
        $u = $tache->destinataire;

        if (! $a || ! $u || $a->premium_fin === null || $a->premium_fin->lt(today())) {
            return 'annulee'; // premium dejà termine ou annonce supprimee
        }

        $this->prevenir(
            $u,
            new RappelFinPremium($a),
            "Le premium de « {$a->titre} » se termine le " . $a->premium_fin->format('d/m/Y') . '.'
        );

        return 'executee';
    }

    
    // 3. Publication des avis restes seuls 
    

    public function publierAvis(): int
    {
        return $this->evaluations->publierEnRetard();
    }

    
    // Outils
    

    private function aDejaEvalue(int $reservationId, int $auteurId): bool
    {
        return Evaluation::where('reservation_id', $reservationId)
            ->where('auteur_id', $auteurId)
            ->exists();
    }

    /** Notification in-app + email */
    private function prevenir(Utilisateur $destinataire, NotificationMail $mail, string $message): void
    {
        Notification::envoyer($destinataire->id, ucfirst($message));

        try {
            $destinataire->notify($mail);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}