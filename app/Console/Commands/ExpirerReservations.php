<?php

namespace App\Console\Commands;

use App\Enums\StatutReservation;
use App\Models\Reservation;
use Illuminate\Console\Command;

class ExpirerReservations extends Command
{
    protected $signature = 'reservations:expirer';
    protected $description = 'Passe en expirée les demandes en attente de plus de 48 h (R15)';

    public function handle(): int
    {
        $nb = Reservation::where('statut', StatutReservation::EnAttente)
            ->where('date_expiration', '<=', now())
            ->update(['statut' => StatutReservation::Expiree]);

        $this->info("$nb demande(s) expirée(s).");
        return self::SUCCESS;
    }
}