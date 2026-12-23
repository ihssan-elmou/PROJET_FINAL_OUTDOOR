<?php

namespace Tests\Feature;

use App\Models\Parametre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Annonce;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\PaiementService;
use App\Services\ReservationService;

class ParametreTest extends TestCase
{
    use RefreshDatabase;

    public function test_valeur_par_defaut_sans_enregistrement(): void
    {
        $this->assertSame(24, Parametre::valeur('expiration_demande_heures'));
    }

    public function test_valeur_modifiee_par_l_admin(): void
    {
        Parametre::definir('expiration_demande_heures', 24);

        $this->assertSame(24, Parametre::valeur('expiration_demande_heures'));
    }

    public function test_definir_deux_fois_met_a_jour(): void
    {
        Parametre::definir('avis_delai_jours', 10);
        Parametre::definir('avis_delai_jours', 5);

        $this->assertSame(5, Parametre::valeur('avis_delai_jours'));
        $this->assertSame(1, Parametre::where('cle', 'avis_delai_jours')->count());
    }

        public function test_bareme_utilise_les_parametres(): void
    {
        $service = app(PaiementService::class);
        $r = new Reservation(['date_debut' => today()->addDays(3)]);

        $this->assertSame(50, $service->pourcentageClient($r));

        Parametre::definir('remboursement_partiel_pct', 30);
        $this->assertSame(30, $service->pourcentageClient($r));

        Parametre::definir('remboursement_total_jours', 3);
        $this->assertSame(100, $service->pourcentageClient($r));
    }

    public function test_expiration_utilise_le_parametre(): void
    {
        Parametre::definir('expiration_demande_heures', 24);
        $annonce = Annonce::factory()->create();
        $client = Utilisateur::factory()->create();

        $r = app(ReservationService::class)->creerDemande($client, $annonce, [
    'date_debut' => today()->addDays(3)->toDateString(),
    'date_fin' => today()->addDays(3)->toDateString(),

    'conditions' => '1',
    'conditions_version' => config('conditions_location.version'),
       ]);

        $this->assertTrue($r->date_expiration->between(now()->addHours(23), now()->addHours(25)));
    }
}