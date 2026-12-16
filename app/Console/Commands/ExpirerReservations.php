<?php

namespace App\Console\Commands;

use App\Enums\StatutReservation;
use App\Models\Reservation;
use Illuminate\Console\Command;

class ExpirerReservations extends Command
{
    protected $signature = 'reservations:expirer';
    protected $description = 'Expire les demandes en attente (R15) et termine les réservations confirmées passées';

    public function handle(): int
    {
        $nb = Reservation::where('statut', StatutReservation::EnAttente)
            ->where('date_expiration', '<=', now())
            ->update(['statut' => StatutReservation::Expiree]);

        $nbTerminees = Reservation::where('statut', StatutReservation::Confirmee)
            ->whereDate('date_fin', '<', today())
            ->update(['statut' => StatutReservation::Terminee]);

        $this->info("$nb demande(s) expirée(s), $nbTerminees réservation(s) terminée(s).");
        return self::SUCCESS;
    }
}