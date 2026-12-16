<?php

namespace Database\Seeders;

use App\Enums\ModeRecuperation;
use App\Enums\StatutCaution;
use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\ContestationAvis;
use App\Models\Evaluation;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Models\Reclamation;
use App\Models\Objet;
use Illuminate\Database\Seeder;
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
    }

    
}