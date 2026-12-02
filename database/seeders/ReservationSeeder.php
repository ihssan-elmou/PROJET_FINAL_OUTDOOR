<?php

namespace Database\Seeders;

use App\Enums\ModeRecuperation;
use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\ReservationService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ReservationSeeder extends Seeder
{
    public function run(): void
    {
        $client  = Utilisateur::where('est_partenaire', false)->where('est_admin', false)->first();
        $annonces = Annonce::where('archivee', false)->take(2)->get();

        if (! $client || $annonces->isEmpty()) {
            $this->command->warn('ReservationSeeder ignoré : utilisateurs ou annonces manquants.');
            return;
        }

        $service = new ReservationService();

        // [annonce, début (jours), fin (jours), statut]
        $cas = [
            [$annonces[0], 10, 14, StatutReservation::Confirmee],
            [$annonces[0], 20, 22, StatutReservation::EnAttente],
            [$annonces[0], 30, 32, StatutReservation::Refusee],
            [$annonces[$annonces->count() - 1], -10, -7, StatutReservation::Terminee],
        ];

        foreach ($cas as [$annonce, $d, $f, $statut]) {
            $debut = Carbon::today()->addDays($d);
            $fin   = Carbon::today()->addDays($f);
            [$frais, $total] = $service->calculerPrix($annonce, $debut, $fin, ModeRecuperation::Retrait);

            Reservation::create([
                'client_id'         => $client->id,
                'annonce_id'        => $annonce->id,
                'date_debut'        => $debut,
                'date_fin'          => $fin,
                'statut'            => $statut,
                'mode_recuperation' => ModeRecuperation::Retrait,
                'frais_livraison'   => $frais,
                'prix_total'        => $total,
                'date_expiration'   => $statut === StatutReservation::EnAttente
                    ? now()->addHours(config('outdoor.expiration_demande_heures', 48))
                    : null,
            ]);
        }
    }
}