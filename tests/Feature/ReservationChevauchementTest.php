<?php
namespace Tests\Feature;

use App\Models\Objet;
use App\Exceptions\ChevauchementException;
use App\Models\Annonce;
use App\Models\Utilisateur;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Disponibilite;
use App\Enums\StatutReservation;
use Carbon\Carbon;

class ReservationChevauchementTest extends TestCase
{
    use RefreshDatabase;

    private function annonce(Utilisateur $partenaire): Annonce
{
    $objet = Objet::factory()->create(['proprietaire_id' => $partenaire->id]);

    return Annonce::factory()->create([
        'objet_id'       => $objet->id,
        'date_dispo'     => today(),
        'date_fin_dispo' => null,
        'prix_jour'      => 100,
    ]);
}

    private function dates(int $d, int $f): array
{
    return [
        'date_debut' => now()->addDays($d)->toDateString(),
        'date_fin' => now()->addDays($f)->toDateString(),

        'conditions' => '1',
        'conditions_version' => config('conditions_location.version'),
    ];
  }

    public function test_chevauchement_refuse(): void
    {
        $partenaire = Utilisateur::factory()->create();
        $annonce = $this->annonce($partenaire);
        $service = new ReservationService();

        $service->creerDemande(Utilisateur::factory()->create(), $annonce, $this->dates(10, 15));

        $this->expectException(ChevauchementException::class);
        $service->creerDemande(Utilisateur::factory()->create(), $annonce, $this->dates(14, 18));
    }

    public function test_dates_passees_refusees(): void
    {
        $annonce = $this->annonce(Utilisateur::factory()->create());

        $this->expectException(\DomainException::class);
        (new ReservationService())->creerDemande(
            Utilisateur::factory()->create(), $annonce, $this->dates(-3, -1)
        );
    }

    public function test_auto_reservation_refusee(): void
    {
        $partenaire = Utilisateur::factory()->create();
        $annonce = $this->annonce($partenaire);

        $this->expectException(\DomainException::class);
        (new ReservationService())->creerDemande($partenaire, $annonce, $this->dates(10, 12));
    }

        public function test_annonce_archivee_non_reservable(): void
    {
        $annonce = $this->annonce(Utilisateur::factory()->create());
        $annonce->update(['statut' => 'indisponible']);

        $this->expectException(\DomainException::class);
        (new ReservationService())->creerDemande(
            Utilisateur::factory()->create(), $annonce->fresh(), $this->dates(10, 12)
        );
    }

        public function test_creneaux_recurrents_refusent_un_jour_non_ouvert(): void
    {
        $annonce = Annonce::factory()->create();
        Disponibilite::factory()->create(['annonce_id' => $annonce->id, 'jour_semaine' => 1]); // lundi seulement
        $client = Utilisateur::factory()->create();
        $lundi = today()->next(Carbon::MONDAY);
        $service = app(ReservationService::class);

        // Un lundi : accepté
        $r = $service->creerDemande($client, $annonce, [
    'date_debut' => $lundi->toDateString(),
    'date_fin' => $lundi->toDateString(),

    'conditions' => '1',
    'conditions_version' => config('conditions_location.version'),
]);
        $this->assertSame(StatutReservation::EnAttente, $r->statut);

        // Lundi + mardi : refusé
        $lundiSuivant = $lundi->copy()->addWeek();
        $this->expectException(\DomainException::class);
        $service->creerDemande($client, $annonce->fresh(), [
    'date_debut' => $lundiSuivant->toDateString(),
    'date_fin' => $lundiSuivant->copy()->addDay()->toDateString(),

    'conditions' => '1',
    'conditions_version' => config('conditions_location.version'),
]);
    }
}
