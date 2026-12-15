<?php

namespace App\Services\Paiement;

use Carbon\CarbonInterface;


final class AutorisationCaution
{
    public function __construct(
        public readonly string $reference,
        public readonly CarbonInterface $expireLe,
    ) {
    }
}