<?php

namespace Tests\Feature;

use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationAnnulationTest extends TestCase
{
    use RefreshDatabase;

    private function reservation(int $joursAvantDebut, StatutReservation $statut = StatutReservation::EnAttente): Reservation
    {
        $annonce = Annonce::factory()->create();
        $client  = Utilisateur::factory()->create();

        return Reservation::create([
            'client_id'       => $client->id,
            'annonce_id'      => $annonce->id,
            'date_debut'      => today()->addDays($joursAvantDebut),
            'date_fin'        => today()->addDays($joursAvantDebut + 1),
            'statut'          => $statut,
            'prix_total'      => 100,
            'date_expiration' => now()->addHours(48),
        ]);
    }

    public function test_client_annule_sa_reservation_a_venir(): void
    {
        $r = $this->reservation(10);

        app(ReservationService::class)->annuler($r, $r->client);

        $this->assertSame(StatutReservation::Annulee, $r->fresh()->statut);
        $this->assertSame('client', $r->fresh()->annulee_par);
    }

    public function test_un_autre_utilisateur_ne_peut_pas_annuler(): void
    {
        $r = $this->reservation(10);
        $autre = Utilisateur::factory()->create();

        $this->expectException(\DomainException::class);
        app(ReservationService::class)->annuler($r, $autre);
    }

    public function test_reservation_commencee_non_annulable(): void
    {
        $r = $this->reservation(0);

        $this->expectException(\DomainException::class);
        app(ReservationService::class)->annuler($r, $r->client);
    }

    public function test_annulation_tardive_marquee(): void
    {
        $r = $this->reservation(1, StatutReservation::Confirmee);

        app(ReservationService::class)->annuler($r, $r->client);

        $this->assertTrue($r->fresh()->tardive);
    }
}