<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Objet;
use App\Models\Paiement;
use App\Models\Parametre;
use App\Models\TacheAgent;
use App\Models\Utilisateur;
use App\Services\PaiementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Paiement en ligne (YouCan Pay) des annonces premium : le premium n'est activé qu'après le paiement. */
class PremiumPaiementEnLigneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.paiement.passerelle'    => 'youcanpay',
            'services.youcanpay.sandbox'      => true,
            'services.youcanpay.private_key'  => 'cle_privee_test',
            'services.youcanpay.public_key'   => 'cle_publique_test',
        ]);

        Parametre::definir('premium_prix_7j', 90);
    }

    private function partenaireAvecAnnonce(): array
    {
        $partenaire = Utilisateur::factory()->partenaire()->create();
        $objet   = Objet::factory()->create(['proprietaire_id' => $partenaire->id]);
        $annonce = Annonce::factory()->create(['objet_id' => $objet->id]);

        return [$partenaire, $annonce];
    }

    private function agir(Utilisateur $u)
    {
        return $this->actingAs($u)->withSession(['2fa_verifie' => true]);
    }

    /** Le partenaire demande un premium 7 jours : renvoie le paiement en attente créé. */
    private function demander(Utilisateur $p, Annonce $annonce): Paiement
    {
        $this->agir($p)->post(route('premium.store'), ['annonce_id' => $annonce->id, 'formule' => 7]);

        return Paiement::where('type', 'premium')->latest('id')->firstOrFail();
    }

    public function test_la_demande_cree_un_paiement_en_attente_sans_activer_le_premium(): void
    {
        [$p, $annonce] = $this->partenaireAvecAnnonce();

        $reponse = $this->agir($p)->post(route('premium.store'), ['annonce_id' => $annonce->id, 'formule' => 7]);

        $paiement = Paiement::where('type', 'premium')->first();
        $reponse->assertRedirect(route('premium.payer', $paiement));

        $this->assertSame('en_attente', $paiement->statut);
        $this->assertEquals(90.0, (float) $paiement->montant);
        $this->assertSame(7, (int) $paiement->duree_jours);
        $this->assertFalse($annonce->fresh()->est_premium);
        $this->assertSame(0, TacheAgent::where('type', 'fin_premium')->count());
    }

    public function test_le_paiement_recu_active_le_premium(): void
    {
        [$p, $annonce] = $this->partenaireAvecAnnonce();
        $paiement = $this->demander($p, $annonce);

        $resultat = app(PaiementService::class)->enregistrerPaiementRecu($paiement, 'TX-1');

        $this->assertSame('paye', $resultat);

        $annonce = $annonce->fresh();
        $this->assertTrue($annonce->est_premium);
        $this->assertEquals(today()->addDays(6)->toDateString(), $annonce->premium_fin->toDateString());

        $paiement = $paiement->fresh();
        $this->assertSame('paye', $paiement->statut);
        $this->assertSame('TX-1', $paiement->transaction_id);
        $this->assertSame(1, TacheAgent::where('type', 'fin_premium')->count());
        $this->assertDatabaseHas('notifications', ['utilisateur_id' => $p->id]);
    }

    public function test_un_paiement_recu_deux_fois_n_active_qu_une_fois(): void
    {
        [$p, $annonce] = $this->partenaireAvecAnnonce();
        $paiement = $this->demander($p, $annonce);
        $service = app(PaiementService::class);

        $this->assertSame('paye', $service->enregistrerPaiementRecu($paiement, 'TX-1'));
        $this->assertSame('deja', $service->enregistrerPaiementRecu($paiement->fresh(), 'TX-1'));

        $this->assertSame(1, TacheAgent::where('type', 'fin_premium')->count());
    }

    public function test_le_webhook_signe_active_le_premium(): void
    {
        [$p, $annonce] = $this->partenaireAvecAnnonce();
        $paiement = $this->demander($p, $annonce);

        $corps = json_encode([
            'event_name' => 'transaction.paid',
            'payload'    => ['transaction' => [
                'id'       => 'TX-WH',
                'order_id' => $paiement->reference,
                'amount'   => (int) round($paiement->montant * 100),
            ]],
        ]);

        $this->call('POST', route('webhooks.youcanpay'), [], [], [], [
            'CONTENT_TYPE'               => 'application/json',
            'HTTP_X_YOUCANPAY_SIGNATURE' => hash_hmac('sha256', $corps, 'cle_privee_test'),
        ], $corps)->assertOk();

        $this->assertTrue($annonce->fresh()->est_premium);
        $this->assertSame('paye', $paiement->fresh()->statut);
    }

    public function test_un_webhook_mal_signe_est_refuse(): void
    {
        [$p, $annonce] = $this->partenaireAvecAnnonce();
        $paiement = $this->demander($p, $annonce);

        $corps = json_encode([
            'event_name' => 'transaction.paid',
            'payload'    => ['transaction' => ['id' => 'TX-X', 'order_id' => $paiement->reference, 'amount' => 9000]],
        ]);

        $this->call('POST', route('webhooks.youcanpay'), [], [], [], [
            'CONTENT_TYPE'               => 'application/json',
            'HTTP_X_YOUCANPAY_SIGNATURE' => 'mauvaise-signature',
        ], $corps)->assertStatus(401);

        $this->assertFalse($annonce->fresh()->est_premium);
        $this->assertSame('en_attente', $paiement->fresh()->statut);
    }

    public function test_si_l_annonce_est_devenue_premium_pendant_le_paiement_le_partenaire_est_rembourse(): void
    {
        [$p, $annonce] = $this->partenaireAvecAnnonce();
        $paiement = $this->demander($p, $annonce);

        // Entre-temps, l'annonce est devenue premium (autre paiement).
        $annonce->update(['premium_debut' => today(), 'premium_fin' => today()->addDays(3)]);

        $resultat = app(PaiementService::class)->enregistrerPaiementRecu($paiement, 'TX-2');

        $this->assertSame('rembourse', $resultat);

        $paiement = $paiement->fresh();
        $this->assertSame('rembourse', $paiement->statut);
        $this->assertEquals(90.0, (float) $paiement->montant_rembourse);
        $this->assertEquals(today()->addDays(3)->toDateString(), $annonce->fresh()->premium_fin->toDateString());
        $this->assertSame(0, TacheAgent::where('type', 'fin_premium')->count());
    }

    public function test_une_nouvelle_demande_abandonne_l_ancien_paiement_en_attente(): void
    {
        [$p, $annonce] = $this->partenaireAvecAnnonce();

        $premier = $this->demander($p, $annonce);
        $second  = $this->demander($p, $annonce);

        $this->assertNotSame($premier->id, $second->id);
        $this->assertSame('echoue', $premier->fresh()->statut);
        $this->assertSame('en_attente', $second->fresh()->statut);
    }

    public function test_la_page_de_paiement_s_affiche_pour_le_proprietaire(): void
    {
        Http::fake(['*tokenize*' => Http::response(['token' => ['id' => 'tok_123']], 200)]);

        [$p, $annonce] = $this->partenaireAvecAnnonce();
        $paiement = $this->demander($p, $annonce);

        $this->agir($p)->get(route('premium.payer', $paiement))
            ->assertOk()
            ->assertSee('tok_123');
    }

    public function test_un_autre_partenaire_ne_peut_pas_payer_ce_premium(): void
    {
        [$p, $annonce] = $this->partenaireAvecAnnonce();
        $paiement = $this->demander($p, $annonce);
        $intrus = Utilisateur::factory()->partenaire()->create();

        $this->agir($intrus)->get(route('premium.payer', $paiement))->assertForbidden();
        $this->agir($intrus)->get(route('premium.retour', ['paiement' => $paiement->id, 'echec' => 1]))->assertForbidden();
    }

    public function test_un_echec_de_paiement_n_active_rien(): void
    {
        [$p, $annonce] = $this->partenaireAvecAnnonce();
        $paiement = $this->demander($p, $annonce);

        $this->agir($p)->get(route('premium.retour', ['paiement' => $paiement->id, 'echec' => 1]))
            ->assertRedirect(route('premium.index'))
            ->assertSessionHas('erreur');

        $this->assertFalse($annonce->fresh()->est_premium);
        $this->assertSame('en_attente', $paiement->fresh()->statut);
    }
}