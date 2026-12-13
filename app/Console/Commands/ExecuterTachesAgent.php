<?php

namespace App\Console\Commands;

use App\Services\AgentService;
use Illuminate\Console\Command;

class ExecuterTachesAgent extends Command
{
    protected $signature = 'agent:executer';
    protected $description = "Agent : planifie puis exécute les rappels, relances et publications d'avis (R10, R11, R20)";

    public function handle(AgentService $agent): int
    {
        $creees = $agent->planifier();
        $stats  = $agent->executer();
        $publies = $agent->publierAvis();
        $reclamations = app(\App\Services\AgentReclamationService::class)->traiter();

        $this->info("{$creees} tâche(s) planifiée(s), "
            . "{$stats['executees']} exécutée(s), {$stats['annulees']} annulée(s), "
            . "{$stats['erreurs']} erreur(s), {$publies} avis publié(s), {$reclamations} réclamation(s) traitée(s).");

        return $stats['erreurs'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}