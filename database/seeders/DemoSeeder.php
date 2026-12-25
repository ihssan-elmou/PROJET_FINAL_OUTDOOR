<?php

namespace Database\Seeders;

use App\Enums\ModeRecuperation;
use App\Enums\StatutCaution;
use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\ContestationAvis;
use App\Models\EtatDesLieux;
use App\Models\Evaluation;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Objet;
use App\Models\Paiement;
use App\Models\Parametre;
use App\Models\Reclamation;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\ReservationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
                // Le partenaire de démonstration reprend les objets de deux partenaires du seed,
        // avec leurs annonces, réservations et avis.
        $demo = Utilisateur::where('email', 'partenaire@example.com')->first();
        if ($demo) {
            $anciens = Utilisateur::whereIn('surnom', ['youssef.benali', 'salma.elidrissi'])->pluck('id');
            Objet::whereIn('proprietaire_id', $anciens)->update(['proprietaire_id' => $demo->id]);
        }
        $annonces = Annonce::actives()->take(3)->get();
        $client2  = Utilisateur::where('email', 'client2@example.com')->first();
        $client   = Utilisateur::where('email', 'client@example.com')->first();

        if ($annonces->isEmpty() || ! $client2 || ! $client) {
            return;
        }

        // Annonce en premium actif
        $annonces[0]->update([
            'premium_debut' => today()->subDays(2),
            'premium_fin'   => today()->addDays(28),
        ]);

        $a = $annonces[0];
        $b = $annonces[$annonces->count() - 1];

        // Création d'une réservation de démonstration
        $res = function ($annonce, $user, int $d, int $f, StatutReservation $statut, array $extra = []) {
            return Reservation::create(array_merge([
                'client_id'         => $user->id,
                'annonce_id'        => $annonce->id,
                'date_debut'        => today()->addDays($d),
                'date_fin'          => today()->addDays($f),
                'statut'            => $statut,
                'mode_recuperation' => ModeRecuperation::Retrait,
                'frais_livraison'   => 0,
                'prix_total'        => 500,
            ], $extra));
        };

        // Paiement lié à une réservation
        $pay = function (Reservation $r, string $statut, float $rembourse = 0) {
            $montant    = (float) $r->prix_total;
            $commission = round($montant * 0.10, 2);
            return Paiement::create([
                'reservation_id'    => $r->id,
                'annonce_id'        => $r->annonce_id,
                'type'              => 'location',
                'montant'           => $montant,
                'commission'        => $commission,
                'net_partenaire'    => round($montant - $commission, 2),
                'montant_rembourse' => $rembourse,
                'statut'            => $statut,
                'reference'         => 'PAY-' . strtoupper(Str::random(10)),
                'transaction_id'    => $statut === 'en_attente' ? null : 'demo_' . Str::random(8),
                'date_paiement'     => $statut === 'en_attente' ? null : now(),
            ]);
        };

        // 1. Confirmée, en attente de paiement
        $r1 = $res($a, $client2, 40, 43, StatutReservation::Confirmee);
        $pay($r1, 'en_attente');

        // 2. Confirmée et payée
        $r2 = $res($a, $client, 50, 53, StatutReservation::Confirmee);
        $pay($r2, 'paye');

        // 3. Location en cours, payée
        $r3 = $res($a, $client2, -1, 2, StatutReservation::Confirmee);
        $pay($r3, 'paye');

        // 4. Expirée
        $res($a, $client2, 60, 62, StatutReservation::Expiree);

        // 5. Annulée par le client, remboursée à 100 %
        $r5 = $res($a, $client2, 70, 73, StatutReservation::Annulee, [
            'annulee_par' => 'client', 'date_annulation' => now(),
            'etait_confirmee' => true, 'tardive' => false,
        ]);
        $pay($r5, 'rembourse', 500);

        // 6. Annulée tardivement par le client, remboursement partiel (50 %)
        $r6 = $res($b, $client, 1, 3, StatutReservation::Annulee, [
            'annulee_par' => 'client', 'date_annulation' => now(),
            'etait_confirmee' => true, 'tardive' => true,
        ]);
        $pay($r6, 'rembourse_partiel', 250);

        // 7. Annulée par le partenaire, remboursée à 100 %
        $r7 = $res($a, $client2, 80, 82, StatutReservation::Annulee, [
            'annulee_par' => 'partenaire', 'date_annulation' => now(),
            'etait_confirmee' => true, 'tardive' => false,
        ]);
        $pay($r7, 'rembourse', 500);

        // 8. Terminée, caution libérée
        $r8 = $res($a, $client2, -20, -17, StatutReservation::Terminee, [
            'caution_statut' => StatutCaution::Liberee, 'caution_traitee_le' => now(),
        ]);
        $pay($r8, 'paye');

        // 9. Terminée, caution retenue
        $r9 = $res($b, $client2, -30, -27, StatutReservation::Terminee, [
            'caution_statut'         => StatutCaution::Retenue,
            'caution_montant_retenu' => 100,
            'caution_decision_motif' => 'Dégât constaté sur le matériel',
            'caution_traitee_le'     => now(),
        ]);
        $pay($r9, 'paye');

        // Avis sur la réservation 8 : publié, puis contesté par le partenaire
        $avisClient = Evaluation::create([
            'reservation_id' => $r8->id, 'auteur_id' => $client2->id, 'cible' => 'objet',
            'note' => 2, 'commentaire' => 'Matériel pas tout à fait conforme.',
            'visible' => true, 'date_reponse' => now(),
        ]);
        ContestationAvis::create([
            'evaluation_id' => $avisClient->id,
            'auteur_id'     => $a->partenaire_id,
            'motif'         => array_key_first(ContestationAvis::MOTIFS),
            'statut'        => 'ouverte',
        ]);

        // Avis sur la réservation 9 : masqué par l'administrateur
        Evaluation::create([
            'reservation_id' => $r9->id, 'auteur_id' => $client2->id, 'cible' => 'partenaire',
            'note' => 1, 'commentaire' => 'Avis injurieux (exemple masqué).',
            'visible' => false, 'masque' => true,
            'motif_masquage' => 'Contenu inapproprié', 'masque_le' => now(),
            'date_reponse' => now(),
        ]);

                // Cas des commentaires : visibles quand les deux sont reçus, ou 1 semaine après
        // Cas 1 : client ET partenaire ont répondu → les deux commentaires sont visibles
        $c1 = $res($a, $client, -14, -12, StatutReservation::Terminee);
        $pay($c1, 'paye');
        Evaluation::create([
            'reservation_id' => $c1->id, 'auteur_id' => $client->id, 'cible' => 'objet',   // ← ICI : 'partenaire' devient 'objet'
            'note' => 5, 'commentaire' => 'Partenaire accueillant, matériel conforme.',
            'visible' => true, 'date_reponse' => now()->subDays(11),
        ]);
        Evaluation::create([
            'reservation_id' => $c1->id, 'auteur_id' => $a->partenaire_id, 'cible' => 'client',  // ← celui-ci ne change pas
            'note' => 4, 'commentaire' => 'Client ponctuel, matériel rendu propre.',
            'visible' => true, 'date_reponse' => now()->subDays(11),
        ]);

        // Cas 2 : un seul a répondu, location finie il y a 2 jours → commentaire caché (en attente)
        $m  = $annonces[1] ?? $b;
        $c2 = $res($m, $client2, -4, -2, StatutReservation::Terminee);
        $pay($c2, 'paye');
        Evaluation::create([
            'reservation_id' => $c2->id, 'auteur_id' => $client2->id, 'cible' => 'partenaire',
            'note' => 4, 'commentaire' => 'Très bien, en attente de l\'avis du partenaire.',
            'visible' => false, 'date_reponse' => now()->subDay(),
        ]);

        // Cas 3 : un seul a répondu, location finie il y a 9 jours → commentaire unilatéral affiché
        $c3 = $res($b, $client, -11, -9, StatutReservation::Terminee);
        $pay($c3, 'paye');
        Evaluation::create([
            'reservation_id' => $c3->id, 'auteur_id' => $client->id, 'cible' => 'objet',
            'note' => 5, 'commentaire' => 'Matériel en très bon état (le partenaire n\'a pas répondu).',
            'visible' => true, 'date_reponse' => now()->subDays(8),
        ]);

                // Relances de l'agent : le partenaire n'a pas encore laissé son commentaire
        // Cas 2 : relance prévue demain (en attente)
        \Illuminate\Support\Facades\DB::table('taches_agent')->insert([
            'type'            => 'relance',
            'reservation_id'  => $c2->id,
            'annonce_id'      => $m->id,
            'destinataire_id' => $m->partenaire_id,
            'date_prevue'     => now()->addDay(),
            'statut'          => 'en_attente',
            'nb_tentatives'   => 0,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        // Cas 3 : relance déjà envoyée, puis publication du commentaire après une semaine
        \Illuminate\Support\Facades\DB::table('taches_agent')->insert([
            [
                'type'            => 'relance',
                'reservation_id'  => $c3->id,
                'annonce_id'      => $b->id,
                'destinataire_id' => $b->partenaire_id,
                'date_prevue'     => now()->subDays(5),
                'statut'          => 'executee',
                'nb_tentatives'   => 1,
                'date_execution'  => now()->subDays(5),
                'created_at'      => now(),
                'updated_at'      => now(),
            ],
            [
                'type'            => 'publication',
                'reservation_id'  => $c3->id,
                'annonce_id'      => $b->id,
                'destinataire_id' => $client->id,
                'date_prevue'     => now()->subDay(),
                'statut'          => 'executee',
                'nb_tentatives'   => 1,
                'date_execution'  => now()->subDay(),
                'created_at'      => now(),
                'updated_at'      => now(),
            ],
        ]);

                // Réclamation ouverte : le client conteste la conformité (location en cours)
        Reclamation::create([
            'reservation_id'      => $r3->id,
            'auteur_id'           => $client2->id,
            'espace_auteur'       => 'client',
            'motif'               => 'non_conforme',        
            'description'         => 'Le matériel ne correspond pas à l\'annonce.',
            'statut'              => 'ouverte',
            'date_creation'       => now(),
            'montant_demande'     => 100,
            'date_limite_reponse' => now()->addHours(48),
        ]);

        // Réclamation traitée : le partenaire obtient une retenue sur la caution
        Reclamation::create([
            'reservation_id'  => $r9->id,
            'auteur_id'       => $b->partenaire_id,
            'espace_auteur'   => 'partenaire',
            'motif'           => 'materiel_endommage',
            'description'     => 'Dégât constaté au retour.',
            'statut'          => 'cloturee',
            'date_creation'   => now()->subDays(25),
            'montant_demande' => 100,
            'montant_accorde' => 100,
            'reponse'         => 'acceptee',
            'reponse_admin'   => 'Réclamation acceptée.',
        ]);

                // Les réservations confirmées du seed initial n'avaient pas de paiement
        Reservation::where('statut', StatutReservation::Confirmee)
            ->whereNotIn('id', Paiement::pluck('reservation_id'))
            ->get()
            ->each(fn ($r) => $pay($r, 'paye'));

        // ---------- Données de soutenance ----------
        if ($demo) {
            $this->cautionsRaisonnables();
            $this->casDeDemonstration($client, $client2, $demo);
            $this->dureesMinimales();
            $this->montantsCoherents();
            $this->messagerie();
            $this->favorisSuivisAlertes($client, $client2, $demo);
        }
    }

    /** Aucune caution au-dessus de 10 fois le prix par jour. */
    private function cautionsRaisonnables(): void
    {
        foreach (Annonce::all() as $annonce) {
            $max = 10 * (float) $annonce->prix_jour;

            if ((float) $annonce->caution > $max) {
                $annonce->update(['caution' => $max]);
                Reservation::where('annonce_id', $annonce->id)->update(['caution_montant' => $max]);
            }
        }
    }

    /** Une réservation pour chaque situation à montrer au jury. */
    private function casDeDemonstration(Utilisateur $client, Utilisateur $client2, Utilisateur $demo): void
    {
        $annonce = function (string $debutTitre) use ($demo) {
            $a = Annonce::where('titre', 'like', $debutTitre . '%')->first();
            $a?->objet->update(['proprietaire_id' => $demo->id]);

            return $a?->fresh();
        };

        // Annonce sans réservation : sert à montrer la durée minimale en direct
        $annonce('Caravane Adria');

        $reserver = function (?Annonce $a, Utilisateur $u, int $d, int $f, StatutReservation $statut) {
            if (! $a) {
                return null;
            }

            $debut = today()->addDays($d);
            $fin   = today()->addDays($f);
            [$frais, $total] = app(ReservationService::class)->calculerPrix($a, $debut, $fin, ModeRecuperation::Retrait);

            $r = Reservation::create([
                'client_id'         => $u->id,
                'annonce_id'        => $a->id,
                'date_debut'        => $debut,
                'date_fin'          => $fin,
                'statut'            => $statut,
                'mode_recuperation' => ModeRecuperation::Retrait,
                'frais_livraison'   => $frais,
                'prix_total'        => $total,
                'date_expiration'   => $statut === StatutReservation::EnAttente
                    ? now()->addHours(Parametre::valeur('expiration_demande_heures'))
                    : null,
            ]);

            if ($statut !== StatutReservation::EnAttente) {
                $this->payer($r);
            }

            return $r;
        };

        $etat = function (?Reservation $r, string $moment, int $auteur, ?string $reponse, array $plus = []) {
            if (! $r) {
                return;
            }

            EtatDesLieux::create(array_merge([
                'reservation_id' => $r->id,
                'moment'         => $moment,
                'auteur_id'      => $auteur,
                'endommage'      => false,
                'manquant'       => false,
                'non_conforme'   => false,
                'commentaire'    => 'Matériel complet et propre.',
                'photos'         => ['images/seed/1.jpg'],
                'reponse'        => $reponse,
                'repondu_le'     => $reponse ? now() : null,
            ], $plus));
        };

        // 1. En cours : état des lieux de départ à valider par le client
        $r = $reserver($annonce('Kit bivouac'), $client, -1, 3, StatutReservation::Confirmee);
        $etat($r, 'depart', $demo->id, null);

        // 2. Se termine aujourd'hui : état des lieux de retour à remplir en direct
        $r = $reserver($annonce('Sac à dos'), $client2, -3, 0, StatutReservation::Confirmee);
        $etat($r, 'depart', $demo->id, 'valide');

        // 3. Finie hier : les deux états des lieux validés, réclamation encore possible
        $r = $reserver($annonce('Bâtons'), $client, -5, -1, StatutReservation::Terminee);
        $etat($r, 'depart', $demo->id, 'valide');
        $etat($r, 'retour', $demo->id, 'valide');

        // 4. Désaccord sur l'état des lieux de retour
        $r = $reserver($annonce('Auvent'), $client2, -9, -6, StatutReservation::Terminee);
        $etat($r, 'depart', $demo->id, 'valide');
        $etat($r, 'retour', $demo->id, 'desaccord', [
            'endommage'   => true,
            'commentaire' => 'Déchirure constatée sur une paroi latérale.',
        ]);

        // 5. Demande en attente : à confirmer ou refuser en direct
        $reserver($annonce('Bivy'), $client, 5, 8, StatutReservation::EnAttente);
    }

    private function payer(Reservation $r): void
    {
        $montant    = (float) $r->prix_total;
        $commission = round($montant * 0.10, 2);

        Paiement::create([
            'reservation_id' => $r->id,
            'annonce_id'     => $r->annonce_id,
            'type'           => 'location',
            'montant'        => $montant,
            'commission'     => $commission,
            'net_partenaire' => round($montant - $commission, 2),
            'statut'         => 'paye',
            'reference'      => 'PAY-' . strtoupper(Str::random(10)),
            'transaction_id' => 'demo_' . Str::random(8),
            'date_paiement'  => now(),
        ]);
    }

    /** La durée minimale ne dépasse jamais une réservation déjà enregistrée. */
    private function dureesMinimales(): void
    {
        $souhaits = [2, 3, 2, 1, 2, 1, 1, 2, 2, 1, 1, 2, 1, 2, 1, 3, 5, 2, 3, 2, 1, 2, 2];

        foreach (Annonce::with('disponibilites')->orderBy('id')->get() as $i => $annonce) {
            $min = $souhaits[$i % count($souhaits)];

            foreach (Reservation::where('annonce_id', $annonce->id)->get() as $r) {
                $min = min($min, (int) $r->date_debut->diffInDays($r->date_fin) + 1);
            }

            // Annonces ouvertes seulement certains jours (week-end) : 2 jours au plus
            if ($annonce->disponibilites->isNotEmpty()) {
                $min = min($min, 2);
            }

            $annonce->update(['duree_min' => max(1, $min)]);
        }
    }

    /** Aligne les anciens montants (500 DH fixes) sur les nouveaux prix. */
    private function montantsCoherents(): void
    {
        foreach (Reservation::with('annonce')->get() as $r) {
            [, $total] = app(ReservationService::class)
                ->calculerPrix($r->annonce, $r->date_debut, $r->date_fin, $r->mode_recuperation);

            foreach (Paiement::where('reservation_id', $r->id)->where('type', 'location')->get() as $p) {
                $part       = $p->montant > 0 ? (float) $p->montant_rembourse / (float) $p->montant : 0;
                $commission = round($total * 0.10, 2);

                $p->update([
                    'montant'           => $total,
                    'commission'        => $commission,
                    'net_partenaire'    => round($total - $commission, 2),
                    'montant_rembourse' => round($total * $part, 2),
                ]);
            }

            $r->update(['prix_total' => $total]);
        }
    }

    /** Des conversations liées aux réservations existantes. */
    private function messagerie(): void
    {
        $dialogues = [
            [
                ['c', 'Bonjour, le matériel est-il disponible aux dates demandées ?'],
                ['p', 'Bonjour, oui il est disponible. Vous pouvez venir le récupérer le matin.'],
                ['c', 'Parfait. Est-ce que la caution est rendue après la location ?'],
                ['p', 'Oui, après le retour et l\'état des lieux, s\'il n\'y a pas de dégât.'],
            ],
            [
                ['c', 'Salam, quelle est la durée minimale de location ?'],
                ['p', 'Salam, elle est affichée sur la page de l\'annonce.'],
                ['c', 'D\'accord, merci. Je fais la demande aujourd\'hui.'],
            ],
            [
                ['c', 'Bonjour, proposez-vous la livraison ?'],
                ['p', 'Bonjour, cela dépend de l\'annonce. Le choix apparaît à la réservation.'],
                ['c', 'Très bien. Où se fait le retrait sinon ?'],
                ['p', 'L\'adresse exacte est communiquée après confirmation.'],
            ],
            [
                ['c', 'Bonsoir, le matériel est-il facile à monter ? C\'est ma première fois.'],
                ['p', 'Bonsoir, oui. Je vous montre le montage au moment de la remise.'],
                ['c', 'Merci beaucoup, à bientôt !'],
                ['p', 'Avec plaisir, bon séjour !'],
                ['c', 'Petite question : à quelle heure pour le retour ?'],
            ],
        ];

        // Les comptes de démonstration d'abord, puis les autres clients
        $couples = Reservation::with('annonce', 'client')->latest('id')->get()
            ->unique(fn ($r) => $r->annonce_id . '-' . $r->client_id)
            ->sortByDesc(fn ($r) => str_starts_with($r->client->email, 'client') ? 1 : 0)
            ->take(14)
            ->values();

        foreach ($couples as $i => $r) {
            $lignes = $dialogues[$i % count($dialogues)];
            $date   = now()->subDays(($i % 6) + 1)->setTime(10, 0);

            foreach ($lignes as $n => [$qui, $contenu]) {
                Message::create([
                    'annonce_id'    => $r->annonce_id,
                    'client_id'     => $r->client_id,
                    'expediteur_id' => $qui === 'c' ? $r->client_id : $r->annonce->partenaire_id,
                    'contenu'       => $contenu,
                    'date_envoi'    => $date->copy()->addMinutes($n * 17),
                    'lu'            => $n < count($lignes) - 1,   // le dernier reste non lu
                ]);
            }
        }
    }

    private function favorisSuivisAlertes(Utilisateur $client, Utilisateur $client2, Utilisateur $demo): void
    {
        $dates = ['created_at' => now(), 'updated_at' => now()];
        $annonces = Annonce::actives()->orderBy('id')->take(6)->get();

        foreach ($annonces as $i => $annonce) {
            DB::table('favoris')->insertOrIgnore([
                'utilisateur_id' => $i % 2 ? $client2->id : $client->id,
                'annonce_id'     => $annonce->id,
            ] + $dates);
        }

        foreach ([$client, $client2] as $c) {
            DB::table('suivis_partenaires')->insertOrIgnore([
                'client_id' => $c->id, 'partenaire_id' => $demo->id,
            ] + $dates);
        }

        DB::table('abonnements')->insert([
            ['client_id' => $client->id, 'ville' => 'Tétouan'] + $dates,
            ['client_id' => $client->id, 'ville' => 'Chefchaouen'] + $dates,
        ]);

        Notification::envoyer($demo->id, 'Nouvelle demande de réservation à traiter.');
        Notification::envoyer($demo->id, 'Vous avez un nouveau message.');
        Notification::envoyer($client->id, 'Un état des lieux attend votre validation.');
        Notification::envoyer($client->id, 'Votre réservation a été confirmée.');
    }
}