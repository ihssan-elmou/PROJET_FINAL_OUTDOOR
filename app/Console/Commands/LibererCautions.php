<?php

namespace App\Console\Commands;

use App\Services\CautionService;
use Illuminate\Console\Command;

class LibererCautions extends Command
{
    protected $signature = 'cautions:liberer';
    protected $description = 'Libère les cautions pour lesquelles aucune retenue n\'a été demandée dans le délai';

    public function handle(CautionService $cautions): int
    {
        $nb = $cautions->libererAutomatiquement();
        $this->info("$nb caution(s) libérée(s).");

        return self::SUCCESS;
    }
}