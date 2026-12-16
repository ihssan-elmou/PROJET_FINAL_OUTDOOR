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

class EvaluationTest extends TestCase
{
    use RefreshDatabase;

    private function reservation(
        StatutReservation $statut = StatutReservation::Terminee,
        int $joursFin = -3
    ): Reservation {
        $annonce = Annonce::factory()->create();
        $client  = Utilisateur::factory()->create();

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

    private function service(): EvaluationService
    {
        return app(EvaluationService::class);
    }

    public function test_client_evalue_objet_et_partenaire(): void
    {
        $r = $this->reservation();

        $this->service()->creer($r, $r->client, 'objet', 5, 'Très bien');
        $this->service()->creer($r, $r->client, 'partenaire', 4);

        $this->assertSame(2, Evaluation::where('reservation_id', $r->id)->count());
        $this->assertSame(0, Evaluation::where('visible', true)->count()); // cachés en attendant l'autre partie
    }

    public function test_avis_visibles_quand_les_deux_parties_ont_evalue(): void
    {
        $r = $this->reservation();

        $this->service()->creer($r, $r->client, 'objet', 5);
        $this->service()->creer($r, $r->client, 'partenaire', 4);
        $this->assertSame(0, Evaluation::where('visible', true)->count());

        $this->service()->creer($r, $this->partenaire($r), 'client', 5);

        $this->assertSame(3, Evaluation::where('visible', true)->count());
    }

    public function test_avis_seul_publie_une_semaine_apres_la_fin(): void
    {
        $ancien = $this->reservation(StatutReservation::Terminee, -8); // fin il y a 8 jours
        $recent = $this->reservation(StatutReservation::Terminee, -3); // fin il y a 3 jours

        $e1 = $this->service()->creer($ancien, $ancien->client, 'objet', 5);
        $e2 = $this->service()->creer($recent, $recent->client, 'objet', 4);

        $nb = $this->service()->publierEnRetard();

        $this->assertSame(1, $nb);
        $this->assertTrue($e1->fresh()->visible);
        $this->assertFalse($e2->fresh()->visible);
    }

    public function test_reservation_non_terminee_refusee(): void
    {
        $r = $this->reservation(StatutReservation::Confirmee);

        $this->expectException(\DomainException::class);
        $this->service()->creer($r, $r->client, 'objet', 5);
    }

    public function test_avis_en_double_refuse(): void
    {
        $r = $this->reservation();
        $this->service()->creer($r, $r->client, 'objet', 5);

        $this->expectException(\DomainException::class);
        $this->service()->creer($r, $r->client, 'objet', 3);
    }

    public function test_note_hors_limites_refusee(): void
    {
        $r = $this->reservation();

        $this->expectException(\DomainException::class);
        $this->service()->creer($r, $r->client, 'objet', 6);
    }

    public function test_utilisateur_etranger_refuse(): void
    {
        $r = $this->reservation();
        $autre = Utilisateur::factory()->create();

        $this->expectException(\DomainException::class);
        $this->service()->creer($r, $autre, 'objet', 5);
    }

    public function test_cible_invalide_pour_le_client(): void
    {
        $r = $this->reservation();

        $this->expectException(\DomainException::class);
        $this->service()->creer($r, $r->client, 'client', 5);
    }

    public function test_cible_invalide_pour_le_partenaire(): void
    {
        $r = $this->reservation();

        $this->expectException(\DomainException::class);
        $this->service()->creer($r, $this->partenaire($r), 'objet', 5);
    }

    public function test_commande_termine_les_reservations_passees(): void
    {
        $passee = $this->reservation(StatutReservation::Confirmee, -3);
        $future = $this->reservation(StatutReservation::Confirmee, 5);

        $this->artisan('reservations:expirer')->assertSuccessful();

        $this->assertSame(StatutReservation::Terminee, $passee->fresh()->statut);
        $this->assertSame(StatutReservation::Confirmee, $future->fresh()->statut);
    }

        public function test_la_page_evaluations_s_affiche_pour_un_partenaire(): void
    {
        $partenaire = Utilisateur::factory()->partenaire()->create();

        $this->actingAs($partenaire)->withSession(['2fa_verifie' => true])
            ->get(route('evaluations.index'))
            ->assertOk();
    }
}