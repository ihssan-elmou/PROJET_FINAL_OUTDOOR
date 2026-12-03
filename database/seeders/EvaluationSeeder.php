<?php

namespace Database\Seeders;

use App\Enums\ModeRecuperation;
use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\Evaluation;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\ReservationService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class EvaluationSeeder extends Seeder
{
    public function run(): void
    {
        // ---------- Quelques clients marocains ----------
        $profils = [
            ['Chraibi', 'Mehdi',  'mehdi.chraibi'],
            ['Fassi',   'Nadia',  'nadia.fassi'],
            ['Lahlou',  'Anas',   'anas.lahlou'],
            ['Bennani', 'Sara',   'sara.bennani'],
        ];

        $clients = [];
        foreach ($profils as [$nom, $prenom, $surnom]) {
            $clients[] = Utilisateur::factory()->create([
                'nom'       => $nom,
                'prenom'    => $prenom,
                'surnom'    => $surnom,
                'email'     => $surnom . '@example.com',
                'telephone' => '+212 6' . rand(10, 99) . ' ' . rand(10, 99) . ' ' . rand(10, 99) . ' ' . rand(10, 99),
            ]);
        }

        // ---------- Commentaires simples ----------
        $commentairesObjet = [
            5 => ["Matériel propre et conforme à l'annonce.", "Très bon état, je recommande.", "Parfait pour notre week-end, rien à redire."],
            4 => ["Bon matériel, quelques traces d'usure sans gravité.", "Conforme à la description, bon rapport qualité/prix."],
            3 => ["Correct, mais un peu usé par endroits."],
        ];
        $commentairesPartenaire = [
            5 => ["Propriétaire très sympathique et ponctuel.", "Remise du matériel rapide, merci !"],
            4 => ["Bonne communication, tout s'est bien passé."],
            3 => ["Un peu en retard au rendez-vous, mais correct."],
        ];
        $commentairesClient = [
            5 => ["Client sérieux, matériel rendu propre.", "Très agréable, je le recommande."],
            4 => ["Client ponctuel, matériel rendu en bon état."],
            3 => ["Matériel rendu un peu sale, sinon rien à signaler."],
        ];

        $notes   = [5, 5, 5, 4, 4, 3];
        $service = new ReservationService();

        // On évalue les 15 premières annonces (la dernière annonce garde la
        // réservation terminée de ReservationSeeder, volontairement sans avis,
        // pour pouvoir tester le formulaire d'évaluation).
        $annonces = Annonce::where('archivee', false)->orderBy('id')->take(15)->get();

        foreach ($annonces as $i => $annonce) {
            $client = $clients[$i % count($clients)];

            // Location terminée dans le passé (périodes différentes de celles de ReservationSeeder)
            $debut = Carbon::today()->subDays(60 - $i);
            $fin   = $debut->copy()->addDays(rand(2, 4));

            [$frais, $total] = $service->calculerPrix($annonce, $debut, $fin, ModeRecuperation::Retrait);

            $reservation = Reservation::create([
                'client_id'         => $client->id,
                'annonce_id'        => $annonce->id,
                'date_debut'        => $debut,
                'date_fin'          => $fin,
                'statut'            => StatutReservation::Terminee,
                'mode_recuperation' => ModeRecuperation::Retrait,
                'frais_livraison'   => $frais,
                'prix_total'        => $total,
                'date_expiration'   => null,
            ]);

            $reponse = $fin->copy()->addDay();

            // Le client note l'objet, puis le partenaire ; le partenaire note le client.
            // Les deux côtés sont reçus, donc les avis sont visibles (R9).
            $lignes = [
                [$client->id,           'objet',      $commentairesObjet],
                [$client->id,           'partenaire', $commentairesPartenaire],
                [$annonce->partenaire_id, 'client',   $commentairesClient],
            ];

            foreach ($lignes as [$auteurId, $cible, $pool]) {
                $note = $notes[array_rand($notes)];

                Evaluation::forceCreate([
                    'reservation_id' => $reservation->id,
                    'auteur_id'      => $auteurId,
                    'cible'          => $cible,
                    'note'           => $note,
                    'commentaire'    => $pool[$note][array_rand($pool[$note])],
                    'visible'        => true,
                    'date_reponse'   => $reponse,
                ]);
            }
        }
    }
}