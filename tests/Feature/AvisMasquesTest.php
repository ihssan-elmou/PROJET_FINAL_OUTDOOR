<?php

namespace Tests\Feature;

use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\Evaluation;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\EvaluationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvisMasquesTest extends TestCase
{
    use RefreshDatabase;

    private function reservationTerminee(int $joursDepuisFin = 3): Reservation
    {
        return Reservation::create([
            'client_id'       => Utilisateur::factory()->create()->id,
            'annonce_id'      => Annonce::factory()->create()->id,
            'date_debut'      => today()->subDays($joursDepuisFin + 2),
            'date_fin'        => today()->subDays($joursDepuisFin),
            'statut'          => StatutReservation::Terminee,
            'prix_total'      => 100,
            'date_expiration' => now()->addHours(48),
        ]);
    }

    private function avis(Reservation $r, string $cible, bool $masque): Evaluation
    {
        return Evaluation::create([
            'reservation_id' => $r->id,
            'auteur_id'      => $r->client_id,
            'cible'          => $cible,
            'note'           => 2,
            'visible'        => false,
            'masque'         => $masque,
            'date_reponse'   => now(),
        ]);
    }

    public function test_un_avis_masque_reste_cache_quand_les_deux_ont_evalue(): void
    {
        $r = $this->reservationTerminee();
        $masque = $this->avis($r, 'objet', true);
        $autre = $this->avis($r, 'client', false);

        app(EvaluationService::class)->publierSiComplet($r);

        $this->assertFalse($masque->fresh()->visible);
        $this->assertTrue($autre->fresh()->visible);
    }

    public function test_un_avis_masque_reste_cache_apres_le_delai_d_une_semaine(): void
    {
        $r = $this->reservationTerminee(30);
        $masque = $this->avis($r, 'objet', true);

        $publies = app(EvaluationService::class)->publierEnRetard();

        $this->assertFalse($masque->fresh()->visible);
        $this->assertSame(0, $publies);
    }

    public function test_un_avis_non_masque_est_publie_apres_le_delai(): void
    {
        $r = $this->reservationTerminee(30);
        $avis = $this->avis($r, 'objet', false);

        app(EvaluationService::class)->publierEnRetard();

        $this->assertTrue($avis->fresh()->visible);
    }
}