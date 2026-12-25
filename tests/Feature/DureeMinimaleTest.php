<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Utilisateur;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DureeMinimaleTest extends TestCase
{
    use RefreshDatabase;

    private function reserver(int $jours)
{
    $annonce = Annonce::factory()->create(['duree_min' => 3]);

    return app(ReservationService::class)->creerDemande(
        Utilisateur::factory()->create(),
        $annonce,
        [
            'date_debut' => today()->addDay()->toDateString(),
            'date_fin' => today()->addDays($jours)->toDateString(),

            'conditions' => '1',
            'conditions_version' => config('conditions_location.version'),
        ]
    );
}

    public function test_une_reservation_trop_courte_est_refusee(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('durée minimale');

        $this->reserver(2);
    }

    public function test_la_duree_minimale_est_acceptee(): void
    {
        $this->assertNotNull($this->reserver(3)->id);
    }
}