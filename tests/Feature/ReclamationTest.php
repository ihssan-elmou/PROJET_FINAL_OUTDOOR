<?php

namespace Tests\Feature;

use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\Reclamation;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReclamationTest extends TestCase
{
    use RefreshDatabase;

    private function reservation(
        StatutReservation $statut = StatutReservation::Terminee,
        int $joursFin = -1
    ): Reservation {
        $annonce = Annonce::factory()->create();
        $client = Utilisateur::factory()->create();

        return Reservation::create([
            'client_id'       => $client->id,
            'annonce_id'      => $annonce->id,
            'date_debut'      => today()->addDays($joursFin - 2),
            'date_fin'        => today()->addDays($joursFin),
            'statut'          => $statut,
            'prix_total'      => 100,
            'date_expiration' => now()->addHours(48),
        ]);
    }

    private function partenaire(Reservation $r): Utilisateur
    {
        return Utilisateur::find($r->annonce->partenaire_id);
    }

    private function donnees(array $surcharge = []): array
    {
        return array_merge([
            'motif' => 'materiel_endommage',
            'description' => 'La tente est arrivée avec une déchirure.',
        ], $surcharge);
    }

       private function poster(Utilisateur $user, Reservation $r, array $donnees, string $espace = 'client')
    {
        return $this->actingAs($user)
            ->withSession(['2fa_verifie' => true])
            ->post(route('reclamations.store', ['reservation' => $r, 'espace' => $espace]), $donnees);
    }

    public function test_client_depose_une_reclamation(): void
    {
        $r = $this->reservation();

        $this->poster($r->client, $r, $this->donnees())
            ->assertRedirect(route('reclamations.index', ['espace' => 'client']));

        $this->assertDatabaseHas('reclamations', [
            'reservation_id' => $r->id,
            'auteur_id' => $r->client_id,
            'statut' => 'ouverte',
        ]);
    }

    public function test_partenaire_depose_une_reclamation(): void
    {
        $r = $this->reservation();
        $partenaire = $this->partenaire($r);

        $this->poster($partenaire, $r, $this->donnees(['motif' => 'materiel_manquant']), 'partenaire')
                ->assertRedirect(route('reclamations.index', ['espace' => 'partenaire']));
        $this->assertDatabaseHas('reclamations', [
            'reservation_id' => $r->id,
            'auteur_id' => $partenaire->id,
        ]);
    }

    public function test_utilisateur_etranger_recoit_403(): void
    {
        $r = $this->reservation();
        $intrus = Utilisateur::factory()->create();

        $this->poster($intrus, $r, $this->donnees())->assertForbidden();

        $this->assertDatabaseCount('reclamations', 0);
    }

    public function test_delai_de_48h_depasse_refuse(): void
    {
        $r = $this->reservation(StatutReservation::Terminee, -5);

        $this->poster($r->client, $r, $this->donnees())
            ->assertSessionHasErrors('reclamation');

        $this->assertDatabaseCount('reclamations', 0);
    }

    public function test_reservation_pas_encore_commencee_refusee(): void
    {
        $r = $this->reservation(StatutReservation::Confirmee, 5);

        $this->poster($r->client, $r, $this->donnees())
            ->assertSessionHasErrors('reclamation');

        $this->assertDatabaseCount('reclamations', 0);
    }

    public function test_double_reclamation_refusee(): void
    {
        $r = $this->reservation();

        $this->poster($r->client, $r, $this->donnees());
        $this->poster($r->client, $r, $this->donnees())
            ->assertSessionHasErrors('reclamation');

        $this->assertSame(1, Reclamation::count());
    }

    public function test_description_trop_courte_refusee(): void
    {
        $r = $this->reservation();

        $this->poster($r->client, $r, $this->donnees(['description' => 'court']))
            ->assertSessionHasErrors('description');

        $this->assertDatabaseCount('reclamations', 0);
    }
}