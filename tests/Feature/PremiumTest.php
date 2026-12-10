<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Objet;
use App\Models\Parametre;
use App\Models\Paiement;
use App\Models\TacheAgent;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Services\PremiumService;
use App\Models\TarifPremium;

class PremiumTest extends TestCase
{
    use RefreshDatabase;

    private function partenaireAvecAnnonce(): array
    {
        $partenaire = Utilisateur::factory()->partenaire()->create();
        $objet = Objet::factory()->create(['proprietaire_id' => $partenaire->id]);
        $annonce = Annonce::factory()->create(['objet_id' => $objet->id]);

        return [$partenaire, $annonce];
    }

    private function agir(Utilisateur $u)
    {
        return $this->actingAs($u)->withSession(['2fa_verifie' => true]);
    }

    public function test_le_partenaire_active_le_premium_et_paie(): void
    {
        [$p, $annonce] = $this->partenaireAvecAnnonce();
        Parametre::definir('premium_prix_7j', 90);

        $this->agir($p)->post(route('premium.store'), [
            'annonce_id' => $annonce->id, 'formule' => 7,
        ])->assertRedirect(route('premium.index'));

        $annonce->refresh();
        $this->assertTrue($annonce->est_premium);
        $this->assertEquals(today()->addDays(6)->toDateString(), $annonce->premium_fin->toDateString());

        $this->assertDatabaseHas('paiements', [
            'annonce_id' => $annonce->id, 'type' => 'premium', 'montant' => 90, 'statut' => 'paye',
        ]);
        $this->assertSame(1, TacheAgent::where('type', 'fin_premium')->count());
    }

    public function test_le_prix_choisi_par_l_admin_est_applique(): void
    {
        [$p, $annonce] = $this->partenaireAvecAnnonce();
        Parametre::definir('premium_prix_15j', 120);

        $this->agir($p)->post(route('premium.store'), ['annonce_id' => $annonce->id, 'formule' => 15]);

        $this->assertEquals(120, Paiement::where('type', 'premium')->value('montant'));
    }

    public function test_formule_invalide_refusee(): void
    {
        [$p, $annonce] = $this->partenaireAvecAnnonce();

        $this->agir($p)->post(route('premium.store'), ['annonce_id' => $annonce->id, 'formule' => 10])
            ->assertSessionHasErrors('formule');
        $this->assertDatabaseCount('paiements', 0);
    }

    public function test_on_ne_peut_pas_payer_pour_l_annonce_d_un_autre(): void
    {
        [, $annonce] = $this->partenaireAvecAnnonce();
        $autre = Utilisateur::factory()->partenaire()->create();

        $this->agir($autre)->post(route('premium.store'), [
            'annonce_id' => $annonce->id, 'formule' => 7,
        ])->assertForbidden();

        $this->assertDatabaseCount('paiements', 0);
    }

    public function test_pas_de_double_paiement_sur_une_annonce_deja_premium(): void
    {
        [$p, $annonce] = $this->partenaireAvecAnnonce();
        $annonce->update(['premium_debut' => today(), 'premium_fin' => today()->addDays(5)]);

        $this->agir($p)->post(route('premium.store'), [
            'annonce_id' => $annonce->id, 'formule' => 7,
        ])->assertSessionHasErrors('annonce_id');

        $this->assertDatabaseCount('paiements', 0);
    }

    public function test_limite_d_annonces_premium_par_partenaire(): void
    {
        [$p, $annonce] = $this->partenaireAvecAnnonce();
        for ($i = 0; $i < \App\Services\PremiumService::MAX_PAR_PARTENAIRE; $i++) {
            $objet = Objet::factory()->create(['proprietaire_id' => $p->id]);
            Annonce::factory()->premium()->create(['objet_id' => $objet->id]);
        }

        $this->agir($p)->post(route('premium.store'), [
            'annonce_id' => $annonce->id, 'formule' => 7,
        ])->assertSessionHasErrors('annonce_id');
    }

    public function test_un_client_ne_peut_pas_acceder_a_la_page(): void
    {
        $client = Utilisateur::factory()->create();

        $this->agir($client)->get(route('premium.index'))->assertStatus(403);
    }

        public function test_le_tarif_de_la_categorie_est_applique(): void
    {
        [$p, $annonce] = $this->partenaireAvecAnnonce();
        Parametre::definir('premium_prix_7j', 90);
        TarifPremium::create([
            'categorie_id' => $annonce->categorie_id, 'jours' => 7, 'prix' => 200,
        ]);

        $this->agir($p)->post(route('premium.store'), ['annonce_id' => $annonce->id, 'formule' => 7]);

        $this->assertEquals(200, Paiement::where('type', 'premium')->value('montant'));
    }

    public function test_sans_tarif_de_categorie_le_prix_global_s_applique(): void
    {
        [$p, $annonce] = $this->partenaireAvecAnnonce();
        Parametre::definir('premium_prix_7j', 90);

        $this->agir($p)->post(route('premium.store'), ['annonce_id' => $annonce->id, 'formule' => 7]);

        $this->assertEquals(90, Paiement::where('type', 'premium')->value('montant'));
    }

    public function test_les_formules_suivent_la_categorie(): void
    {
        [, $annonce] = $this->partenaireAvecAnnonce();
        Parametre::definir('premium_prix_7j', 90);
        TarifPremium::create([
            'categorie_id' => $annonce->categorie_id, 'jours' => 15, 'prix' => 300,
        ]);

        $formules = app(PremiumService::class)->formules($annonce->categorie_id);

        $this->assertEquals(300, $formules[15]);   // tarif de la catégorie
        $this->assertEquals(90, $formules[7]);     // pas de tarif : prix global
    }
}