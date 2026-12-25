<?php

namespace Tests\Feature;

use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\Notification;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaliersAnnulationTest extends TestCase
{
    use RefreshDatabase;

    private function service(): ReservationService
    {
        return app(ReservationService::class);
    }

    /** Crée une réservation confirmée du client, puis l'annule via le service. */
    private function annulerUneConfirmee(Utilisateur $client): void
    {
        $r = Reservation::create([
            'client_id'       => $client->id,
            'annonce_id'      => Annonce::factory()->create()->id,
            'date_debut'      => today()->addDays(10),
            'date_fin'        => today()->addDays(11),
            'statut'          => StatutReservation::Confirmee,
            'etait_confirmee' => true,
            'prix_total'      => 100,
            'date_expiration' => now()->addHours(48),
        ]);

        $this->service()->annuler($r, $client);
    }

    private function demande(Utilisateur $client, Annonce $annonce, int $jours = 30): Reservation
{
    return $this->service()->creerDemande($client, $annonce, [
        'date_debut' => today()->addDays($jours)->toDateString(),
        'date_fin' => today()->addDays($jours)->toDateString(),

        'conditions' => '1',
        'conditions_version' => config('conditions_location.version'),
    ]);
}

    public function test_une_annulation_ne_declenche_rien(): void
    {
        $client = Utilisateur::factory()->create();

        $this->annulerUneConfirmee($client);

        $this->assertSame(1, $this->service()->annulationsRecentes($client));
        $this->assertSame(0, Notification::where('utilisateur_id', $client->id)->count());
    }

    public function test_deux_annulations_envoient_un_avertissement(): void
    {
        $client = Utilisateur::factory()->create();

        $this->annulerUneConfirmee($client);
        $this->annulerUneConfirmee($client);

        $this->assertTrue(
            Notification::where('utilisateur_id', $client->id)->where('message', 'like', 'Avertissement%')->exists()
        );
    }

    public function test_trois_annulations_limitent_a_une_demande_en_attente(): void
    {
        $client = Utilisateur::factory()->create();
        foreach (range(1, 3) as $i) {
            $this->annulerUneConfirmee($client);
        }

        $this->demande($client, Annonce::factory()->create()); // la première passe

        $this->expectException(\DomainException::class);
        $this->demande($client, Annonce::factory()->create(), 40); // la seconde est refusée
    }

    public function test_quatre_annulations_bloquent_14_jours(): void
    {
        $client = Utilisateur::factory()->create();
        foreach (range(1, 4) as $i) {
            $this->annulerUneConfirmee($client);
        }

        $client = $client->fresh();
        $this->assertTrue($client->reservations_bloquees_jusqua->isFuture());

        $this->expectException(\DomainException::class);
        $this->demande($client, Annonce::factory()->create());
    }

    public function test_annuler_une_demande_en_attente_ne_compte_pas(): void
    {
        $client = Utilisateur::factory()->create();
        $r = Reservation::create([
            'client_id'       => $client->id,
            'annonce_id'      => Annonce::factory()->create()->id,
            'date_debut'      => today()->addDays(10),
            'date_fin'        => today()->addDays(11),
            'statut'          => StatutReservation::EnAttente,
            'prix_total'      => 100,
            'date_expiration' => now()->addHours(48),
        ]);

        $this->service()->annuler($r, $client);

        $this->assertSame(0, $this->service()->annulationsRecentes($client));
    }

    public function test_annulations_de_plus_de_90_jours_ne_comptent_pas(): void
    {
        $client = Utilisateur::factory()->create();
        $this->annulerUneConfirmee($client);
        Reservation::where('client_id', $client->id)->update(['date_annulation' => now()->subDays(100)]);

        $this->assertSame(0, $this->service()->annulationsRecentes($client));
    }

    public function test_annulation_par_le_partenaire_ne_compte_pas_pour_le_client(): void
    {
        $client = Utilisateur::factory()->create();
        $annonce = Annonce::factory()->create();
        $r = Reservation::create([
            'client_id'       => $client->id,
            'annonce_id'      => $annonce->id,
            'date_debut'      => today()->addDays(10),
            'date_fin'        => today()->addDays(11),
            'statut'          => StatutReservation::Confirmee,
            'etait_confirmee' => true,
            'prix_total'      => 100,
            'date_expiration' => now()->addHours(48),
        ]);

        $this->service()->annulerParPartenaire($r, Utilisateur::find($annonce->partenaire_id));

        $this->assertSame(0, $this->service()->annulationsRecentes($client));
    }

    
    public function test_un_blocage_incremente_le_compteur_de_blocages(): void
    {
        $client = Utilisateur::factory()->create();
        foreach (range(1, 4) as $i) {
            $this->annulerUneConfirmee($client);
        }

        $client = $client->fresh();
        $this->assertSame(1, (int) $client->nb_blocages_reservation);
        $this->assertNotSame('suspendu', $client->statut);
    }

    public function test_une_annulation_pendant_un_blocage_n_est_pas_recomptee(): void
    {
        $client = Utilisateur::factory()->create();
        foreach (range(1, 5) as $i) {
            $this->annulerUneConfirmee($client);
        }

        $this->assertSame(1, (int) $client->fresh()->nb_blocages_reservation);
    }

    public function test_le_3e_blocage_suspend_le_compte_et_envoie_le_mail(): void
    {
        \Illuminate\Support\Facades\Notification::fake();

        $client = Utilisateur::factory()->create();
        $client->forceFill([
            'nb_blocages_reservation'      => 2,
            'reservations_bloquees_jusqua' => now()->subDay(),
        ])->save();

        foreach (range(1, 4) as $i) {
            $this->annulerUneConfirmee($client);
        }

        $this->assertSame('suspendu', $client->fresh()->statut);
        \Illuminate\Support\Facades\Notification::assertSentTo($client, \App\Notifications\CompteSuspendu::class);
    }
}