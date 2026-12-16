<?php

namespace Tests\Feature;

use App\Enums\StatutCaution;
use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\Paiement;
use App\Models\Parametre;
use App\Models\Reclamation;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\AgentReclamationService;
use App\Services\PaiementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Dépôt d'une réclamation (client ou partenaire), réponse de l'autre partie
 * et remboursement du client par l'agent.
 */
class ReclamationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    /**
     * Réservation de 300 MAD avec une caution de 500 MAD.
     * $decalage : 0 = location qui se termine aujourd'hui ;
     * -5 = terminée il y a 5 jours ; +5 = commence dans 5 jours.
     */
    private function reservation(
        StatutReservation $statut = StatutReservation::Terminee,
        int $decalage = 0,
        float $caution = 500
    ): Reservation {
        $annonce = Annonce::factory()->create(['caution' => $caution]);
        $client  = Utilisateur::factory()->create();

        return Reservation::create([
            'client_id'       => $client->id,
            'annonce_id'      => $annonce->id,
            'date_debut'      => today()->addDays($decalage - 1),
            'date_fin'        => today()->addDays($decalage),
            'statut'          => $statut,
            'prix_total'      => 300,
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
            'motif'           => 'materiel_endommage',
            'description'     => 'La tente est déchirée sur un côté.',
            'montant_demande' => 10,
            'photos'          => [UploadedFile::fake()->image('preuve.jpg')],
        ], $surcharge);
    }

    private function poster(Utilisateur $u, Reservation $r, array $donnees, string $espace = 'client')
    {
        return $this->actingAs($u)
            ->withSession(['2fa_verifie' => true])
            ->post(route('reclamations.store', ['reservation' => $r->id, 'espace' => $espace]), $donnees);
    }

    /** Réclamation du client contre le partenaire, créée directement. */
    private function reclamationClient(Reservation $r, array $surcharge = []): Reclamation
    {
        return Reclamation::create(array_merge([
            'reservation_id'      => $r->id,
            'auteur_id'           => $r->client_id,
            'espace_auteur'       => 'client',
            'motif'               => 'materiel_endommage',
            'description'         => 'La tente est déchirée sur un côté.',
            'statut'              => 'ouverte',
            'date_creation'       => now(),
            'montant_demande'     => 100,
            'date_limite_reponse' => now()->addHours(48),
        ], $surcharge));
    }

    private function repondre(Utilisateur $u, Reclamation $rec, array $donnees)
    {
        return $this->actingAs($u)
            ->withSession(['2fa_verifie' => true])
            ->post(route('reclamations.repondre', $rec), $donnees);
    }

    // ------------------------------------------------------------------ Dépôt

    public function test_client_depose_une_reclamation(): void
    {
        $r = $this->reservation();

        $this->poster($r->client, $r, $this->donnees())
            ->assertRedirect(route('reclamations.index', ['espace' => 'client']));

        $rec = Reclamation::first();
        $this->assertNotNull($rec);
        $this->assertSame($r->id, $rec->reservation_id);
        $this->assertSame($r->client_id, $rec->auteur_id);
        $this->assertSame('client', $rec->espace_auteur);
        $this->assertSame('ouverte', $rec->statut);
        $this->assertEquals(10.0, (float) $rec->montant_demande);
        $this->assertNotNull($rec->date_limite_reponse);

        // La photo est enregistrée comme preuve
        $this->assertDatabaseCount('photos_reclamation', 1);
        $this->assertCount(1, Storage::disk('public')->allFiles('reclamations'));
        // L'autre partie (le partenaire) est prévenue
        $this->assertDatabaseHas('notifications', ['utilisateur_id' => $r->annonce->partenaire_id]);
    }

    public function test_partenaire_depose_une_reclamation(): void
    {
        $r = $this->reservation();
        $partenaire = $this->partenaire($r);

        $this->poster($partenaire, $r, $this->donnees(['motif' => 'materiel_manquant']), 'partenaire')
            ->assertRedirect(route('reclamations.index', ['espace' => 'partenaire']));

        $rec = Reclamation::first();
        $this->assertNotNull($rec);
        $this->assertSame($partenaire->id, $rec->auteur_id);
        $this->assertSame('partenaire', $rec->espace_auteur);
        // Le client est prévenu
        $this->assertDatabaseHas('notifications', ['utilisateur_id' => $r->client_id]);
    }

    public function test_utilisateur_etranger_recoit_403(): void
    {
        $r = $this->reservation();
        $intrus = Utilisateur::factory()->create();

        $this->poster($intrus, $r, $this->donnees())->assertForbidden();

        $this->assertDatabaseCount('reclamations', 0);
    }

    public function test_le_client_ne_peut_pas_deposer_dans_l_espace_partenaire(): void
    {
        $r = $this->reservation();

        $this->poster($r->client, $r, $this->donnees(), 'partenaire')->assertForbidden();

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

    public function test_reservation_annulee_refusee(): void
    {
        $r = $this->reservation(StatutReservation::Annulee);

        $this->poster($r->client, $r, $this->donnees())
            ->assertSessionHasErrors('reclamation');
    }

    public function test_double_reclamation_refusee(): void
    {
        $r = $this->reservation();

        $this->poster($r->client, $r, $this->donnees());
        $this->poster($r->client, $r, $this->donnees())
            ->assertSessionHasErrors('reclamation');

        $this->assertSame(1, Reclamation::count());
    }

    public function test_partenaire_sans_caution_ne_peut_pas_reclamer(): void
    {
        $r = $this->reservation(StatutReservation::Terminee, 0, 0);

        $this->poster($this->partenaire($r), $r, $this->donnees(), 'partenaire')
            ->assertSessionHasErrors('reclamation');

        $this->assertDatabaseCount('reclamations', 0);
    }

    // ------------------------------------------------------------- Validation

    public function test_description_trop_courte_refusee(): void
    {
        $r = $this->reservation();

        $this->poster($r->client, $r, $this->donnees(['description' => 'court']))
            ->assertSessionHasErrors('description');

        $this->assertDatabaseCount('reclamations', 0);
    }

    public function test_photo_obligatoire(): void
    {
        $r = $this->reservation();

        $this->poster($r->client, $r, $this->donnees(['photos' => []]))
            ->assertSessionHasErrors('photos');

        $this->assertDatabaseCount('reclamations', 0);
    }

    public function test_montant_obligatoire_et_positif(): void
    {
        $r = $this->reservation();

        $this->poster($r->client, $r, $this->donnees(['montant_demande' => 0]))
            ->assertSessionHasErrors('montant_demande');

        $this->assertDatabaseCount('reclamations', 0);
    }

    public function test_client_ne_peut_pas_depasser_le_plafond_du_motif(): void
    {
        $r = $this->reservation(); // prix 300 MAD, « endommagé » = 50 % par défaut → max 150

        $this->poster($r->client, $r, $this->donnees(['montant_demande' => 151]))
            ->assertSessionHasErrors('montant_demande');

        $this->assertDatabaseCount('reclamations', 0);

        $this->poster($r->client, $r, $this->donnees(['montant_demande' => 150]));

        $this->assertDatabaseCount('reclamations', 1);
    }

    public function test_le_plafond_client_suit_le_parametre_admin(): void
    {
        Parametre::definir('reclamation_non_conforme_pct', 60); // 60 % de 300 = 180
        $r = $this->reservation();

        $this->poster($r->client, $r, $this->donnees(['motif' => 'non_conforme', 'montant_demande' => 181]))
            ->assertSessionHasErrors('montant_demande');

        $this->poster($r->client, $r, $this->donnees(['motif' => 'non_conforme', 'montant_demande' => 180]));

        $this->assertDatabaseCount('reclamations', 1);
    }

    public function test_partenaire_ne_peut_pas_depasser_la_caution(): void
    {
        $r = $this->reservation(); // caution 500 MAD

        $this->poster($this->partenaire($r), $r, $this->donnees(['montant_demande' => 501]), 'partenaire')
            ->assertSessionHasErrors('montant_demande');

        $this->assertDatabaseCount('reclamations', 0);
    }

    // ----------------------------------------------- Réponse de l'autre partie

    public function test_le_destinataire_accepte_la_reclamation(): void
    {
        $r = $this->reservation();
        $rec = $this->reclamationClient($r);

        $this->repondre($this->partenaire($r), $rec, ['reponse' => 'acceptee'])
            ->assertSessionHasNoErrors();

        $this->assertSame('acceptee', $rec->fresh()->reponse);
    }

    public function test_le_destinataire_conteste_avec_texte_et_photo(): void
    {
        $r = $this->reservation();
        $rec = $this->reclamationClient($r);

        $this->repondre($this->partenaire($r), $rec, [
            'reponse'       => 'contestee',
            'reponse_texte' => 'La tente était déjà usée au départ.',
            'photos'        => [UploadedFile::fake()->image('depart.jpg')],
        ])->assertSessionHasNoErrors();

        $rec = $rec->fresh();
        $this->assertSame('contestee', $rec->reponse);
        $this->assertSame('La tente était déjà usée au départ.', $rec->reponse_texte);
        $this->assertDatabaseCount('photos_reclamation', 1);
    }

    public function test_contester_exige_une_explication(): void
    {
        $r = $this->reservation();
        $rec = $this->reclamationClient($r);

        $this->repondre($this->partenaire($r), $rec, ['reponse' => 'contestee'])
            ->assertSessionHasErrors('reponse_texte');

        $this->assertNull($rec->fresh()->reponse);
    }

    public function test_l_auteur_ne_peut_pas_repondre_a_sa_propre_reclamation(): void
    {
        $r = $this->reservation();
        $rec = $this->reclamationClient($r);

        $this->repondre($r->client, $rec, ['reponse' => 'acceptee'])->assertForbidden();

        $this->assertNull($rec->fresh()->reponse);
    }

    public function test_un_tiers_ne_peut_pas_repondre(): void
    {
        $r = $this->reservation();
        $rec = $this->reclamationClient($r);

        $this->repondre(Utilisateur::factory()->create(), $rec, ['reponse' => 'acceptee'])->assertForbidden();
    }

    public function test_reponse_refusee_apres_le_delai(): void
    {
        $r = $this->reservation();
        $rec = $this->reclamationClient($r, ['date_limite_reponse' => now()->subMinute()]);

        $this->repondre($this->partenaire($r), $rec, ['reponse' => 'acceptee'])
            ->assertSessionHasErrors('reclamation');

        $this->assertNull($rec->fresh()->reponse);
    }

    public function test_on_ne_peut_repondre_qu_une_fois(): void
    {
        $r = $this->reservation();
        $rec = $this->reclamationClient($r);
        $partenaire = $this->partenaire($r);

        $this->repondre($partenaire, $rec, ['reponse' => 'acceptee']);
        $this->repondre($partenaire, $rec, ['reponse' => 'contestee', 'reponse_texte' => 'Finalement non.'])
            ->assertSessionHasErrors('reclamation');

        $this->assertSame('acceptee', $rec->fresh()->reponse);
    }

    // --------------------------------------------- Remboursement par l'agent

    public function test_l_agent_rembourse_le_client_quand_la_reclamation_est_acceptee(): void
    {
        $r = $this->reservation();
        app(PaiementService::class)->debiter($r); // le client a payé 300 MAD
        $rec = $this->reclamationClient($r, ['reponse' => 'acceptee', 'montant_demande' => 150]);

        $this->assertSame(1, app(AgentReclamationService::class)->traiter());

        $paiement = Paiement::where('reservation_id', $r->id)->first();
        $this->assertEquals(150.0, (float) $paiement->montant_rembourse);
        $this->assertSame('rembourse_partiel', $paiement->statut);

        $rec = $rec->fresh();
        $this->assertSame('cloturee', $rec->statut);
        $this->assertEquals(150.0, (float) $rec->montant_accorde);

        // La réclamation du client ne touche pas à la caution du partenaire.
        $this->assertSame(StatutCaution::NonDebitee, $r->fresh()->caution_statut);
        $this->assertDatabaseHas('notifications', ['utilisateur_id' => $r->client_id]);
        $this->assertDatabaseHas('notifications', ['utilisateur_id' => $r->annonce->partenaire_id]);
    }

    public function test_l_agent_ne_rembourse_rien_si_la_reclamation_est_rejetee(): void
    {
        $r = $this->reservation();
        app(PaiementService::class)->debiter($r);
        $rec = $this->reclamationClient($r, [
            'reponse'             => 'contestee',
            'date_limite_reponse' => now()->subMinute(),
        ]);

        app(AgentReclamationService::class)->traiter();

        $paiement = Paiement::where('reservation_id', $r->id)->first();
        $this->assertEquals(0.0, (float) $paiement->montant_rembourse);
        $this->assertSame('paye', $paiement->statut);
        $this->assertSame('cloturee', $rec->fresh()->statut);
        $this->assertEquals(0.0, (float) $rec->fresh()->montant_accorde);
    }
}