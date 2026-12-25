<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ConditionsLocationTest extends TestCase
{
    use RefreshDatabase;

    private function donnees(): array
    {
        return [
            'date_debut' => today()->addDays(3)->toDateString(),
            'date_fin' => today()->addDays(5)->toDateString(),
            'mode_recuperation' => 'retrait',
            'conditions' => '1',
            'conditions_version' => config('conditions_location.version'),
        ];
    }

    // Test 1 : conditions non acceptées

    public function test_conditions_non_acceptees(): void
    {
        $client = Utilisateur::factory()->create();
        $annonce = Annonce::factory()->create();

        $donnees = $this->donnees();

        unset($donnees['conditions']);

        $this->actingAs($client)
            ->withSession(['2fa_verifie' => true])
            ->post(route('reservations.store', $annonce), $donnees)
            ->assertSessionHasErrors([
                'conditions' =>
                    'Vous devez lire et accepter les conditions de location',
            ]);

        $this->assertDatabaseCount('reservations', 0);
    }

    // Test 2 : conditions explicitement refusées

    public function test_conditions_refusees(): void
    {
        $client = Utilisateur::factory()->create();
        $annonce = Annonce::factory()->create();

        $donnees = $this->donnees();
        $donnees['conditions'] = '0';

        $this->actingAs($client)
            ->withSession(['2fa_verifie' => true])
            ->post(route('reservations.store', $annonce), $donnees)
            ->assertSessionHasErrors('conditions');

        $this->assertDatabaseCount('reservations', 0);
    }

    // Test 3 : ancienne version des conditions

    public function test_ancienne_version_refusee(): void
    {
        $client = Utilisateur::factory()->create();
        $annonce = Annonce::factory()->create();

        $donnees = $this->donnees();
        $donnees['conditions_version'] = 'ancienne-version';

        $this->actingAs($client)
            ->withSession(['2fa_verifie' => true])
            ->post(route('reservations.store', $annonce), $donnees)
            ->assertSessionHasErrors('conditions_version');

        $this->assertDatabaseCount('reservations', 0);
    }

    // Test 4 : acceptation enregistrée en base

    public function test_acceptation_enregistree_en_base(): void
    {
        Notification::fake();

        $this->travelTo(now()->startOfSecond());

        $client = Utilisateur::factory()->create();
        $annonce = Annonce::factory()->create();

        $this->actingAs($client)
            ->withSession(['2fa_verifie' => true])
            ->post(
                route('reservations.store', $annonce),
                $this->donnees()
            )
            ->assertRedirect(route('reservations.index'));

        $this->assertDatabaseCount('reservations', 1);

        $this->assertDatabaseHas('reservations', [
            'client_id' => $client->id,
            'annonce_id' => $annonce->id,
            'conditions_version' => config('conditions_location.version'),
            'conditions_acceptees_le' => now()->toDateTimeString(),
        ]);
    }

    // Test 5 : protection du service

    public function test_service_refuse_sans_acceptation(): void
    {
        $client = Utilisateur::factory()->create();
        $annonce = Annonce::factory()->create();

        $donnees = $this->donnees();

        unset($donnees['conditions']);

        $this->expectException(\DomainException::class);

        $this->expectExceptionMessage(
            'Vous devez lire et accepter les conditions de location'
        );

        app(ReservationService::class)->creerDemande(
            $client,
            $annonce,
            $donnees
        );
    }
}