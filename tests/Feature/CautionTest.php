<?php

namespace Tests\Feature;

use App\Enums\StatutCaution;
use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\Objet;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CautionTest extends TestCase
{
    use RefreshDatabase;

    private function agir(Utilisateur $u)
    {
        return $this->actingAs($u)->withSession(['2fa_verifie' => true]);
    }

    private function contexte(array $reservation = [], float $caution = 500): array
    {
        $partenaire = Utilisateur::factory()->partenaire()->create();
        $client = Utilisateur::factory()->create();
        $objet = Objet::factory()->create(['proprietaire_id' => $partenaire->id]);
        $annonce = Annonce::factory()->create(['objet_id' => $objet->id, 'caution' => $caution]);

        $r = Reservation::create(array_merge([
            'client_id'       => $client->id,
            'annonce_id'      => $annonce->id,
            'date_debut'      => today()->subDays(3),
            'date_fin'        => today()->subDay(),
            'statut'          => StatutReservation::Terminee,
            'prix_total'      => 100,
            'date_expiration' => now()->subDays(4),
        ], $reservation));

        return [$partenaire, $client, $r];
    }

    private function enLitige(): array
    {
        return $this->contexte([
            'caution_statut'          => StatutCaution::EnLitige,
            'caution_montant_demande' => 300,
            'caution_motif'           => 'Tente déchirée au retour.',
            'caution_demandee_le'     => now(),
        ]);
    }

    private function demande(Utilisateur $p, Reservation $r, float $montant = 200)
    {
        return $this->agir($p)->post(route('partenaire.caution.demander', $r), [
            'montant' => $montant,
            'motif'   => 'La tente est déchirée sur un côté.',
        ]);
    }


    public function test_la_caution_de_l_annonce_est_copiee_a_la_reservation(): void
    {
        [, , $r] = $this->contexte();

        $r->annonce->update(['caution' => 900]);

        $r->refresh();
        $this->assertEquals(500, (float) $r->caution_montant);   // copie figée à la réservation
        $this->assertSame(StatutCaution::NonDebitee, $r->caution_statut);
    }

    public function test_aucun_paiement_n_est_cree_par_la_caution(): void
    {
        [$p, , $r] = $this->contexte();
        $this->demande($p, $r);

        $this->assertSame(0, Paiement::count());
    }

    // ---------- Libération automatique ----------

    public function test_liberation_automatique_apres_le_delai(): void
    {
        [, , $r] = $this->contexte(['date_fin' => today()->subDays(3)]);

        $this->artisan('cautions:liberer')->assertSuccessful();

        $this->assertSame(StatutCaution::Liberee, $r->fresh()->caution_statut);
    }

    public function test_pas_de_liberation_pendant_le_delai(): void
    {
        [, , $r] = $this->contexte(); // fin hier : le délai court encore

        $this->artisan('cautions:liberer')->assertSuccessful();

        $this->assertSame(StatutCaution::NonDebitee, $r->fresh()->caution_statut);
    }

    public function test_un_litige_en_cours_n_est_pas_libere_automatiquement(): void
    {
        [, , $r] = $this->contexte([
            'date_fin'                => today()->subDays(3),
            'caution_statut'          => StatutCaution::EnLitige,
            'caution_montant_demande' => 100,
        ]);

        $this->artisan('cautions:liberer')->assertSuccessful();

        $this->assertSame(StatutCaution::EnLitige, $r->fresh()->caution_statut);
    }

    // ---------- Demande du partenaire ----------

    public function test_le_partenaire_demande_une_retenue(): void
    {
        [$p, , $r] = $this->contexte();

        $this->demande($p, $r, 200)->assertSessionHas('succes');

        $r->refresh();
        $this->assertSame(StatutCaution::EnLitige, $r->caution_statut);
        $this->assertEquals(200, (float) $r->caution_montant_demande);
    }

    public function test_montant_superieur_a_la_caution_refuse(): void
    {
        [$p, , $r] = $this->contexte();

        $this->demande($p, $r, 600)->assertSessionHasErrors('montant');

        $this->assertSame(StatutCaution::NonDebitee, $r->fresh()->caution_statut);
    }

    public function test_demande_refusee_apres_le_delai(): void
    {
        [$p, , $r] = $this->contexte(['date_fin' => today()->subDays(3)]);

        $this->demande($p, $r)->assertSessionHasErrors('montant');

        $this->assertSame(StatutCaution::NonDebitee, $r->fresh()->caution_statut);
    }

    public function test_demande_refusee_avant_la_fin_de_la_location(): void
    {
        [$p, , $r] = $this->contexte([
            'date_debut' => today(),
            'date_fin'   => today()->addDays(3),
            'statut'     => StatutReservation::Confirmee,
        ]);

        $this->demande($p, $r)->assertSessionHasErrors('montant');
    }

    public function test_double_demande_refusee(): void
    {
        [$p, , $r] = $this->contexte();
        $this->demande($p, $r);

        $this->demande($p, $r)->assertSessionHasErrors('montant');
    }

    public function test_un_autre_partenaire_ne_peut_pas_demander(): void
    {
        [, , $r] = $this->contexte();
        $autre = Utilisateur::factory()->partenaire()->create();

        $this->demande($autre, $r)->assertForbidden();
        $this->assertSame(StatutCaution::NonDebitee, $r->fresh()->caution_statut);
    }

    // ---------- Décision de l'admin ----------

    public function test_l_admin_accorde_une_retenue_partielle(): void
    {
        [, , $r] = $this->enLitige();
        $admin = Utilisateur::factory()->admin()->create();

        $this->agir($admin)->patch(route('admin.cautions.decider', $r), [
            'decision' => 'accorder', 'montant' => 150, 'motif' => 'Réparation de la déchirure.',
        ])->assertRedirect(route('admin.cautions.index'));

        $r->refresh();
        $this->assertSame(StatutCaution::Retenue, $r->caution_statut);
        $this->assertEquals(150, (float) $r->caution_montant_retenu);
    }

    public function test_l_admin_accorde_tout_le_montant_demande(): void
    {
        [, , $r] = $this->enLitige();
        $admin = Utilisateur::factory()->admin()->create();

        $this->agir($admin)->patch(route('admin.cautions.decider', $r), [
            'decision' => 'accorder', 'montant' => 300, 'motif' => 'Tente inutilisable.',
        ]);

        $this->assertEquals(300, (float) $r->fresh()->caution_montant_retenu);
    }

    public function test_l_admin_ne_peut_pas_depasser_le_montant_demande(): void
    {
        [, , $r] = $this->enLitige();
        $admin = Utilisateur::factory()->admin()->create();

        $this->agir($admin)->patch(route('admin.cautions.decider', $r), [
            'decision' => 'accorder', 'montant' => 400, 'motif' => 'Trop élevé.',
        ])->assertSessionHas('erreur');

        $this->assertSame(StatutCaution::EnLitige, $r->fresh()->caution_statut);
    }

    public function test_l_admin_refuse_et_la_caution_est_liberee(): void
    {
        [, , $r] = $this->enLitige();
        $admin = Utilisateur::factory()->admin()->create();

        $this->agir($admin)->patch(route('admin.cautions.decider', $r), [
            'decision' => 'refuser', 'motif' => 'Aucune preuve fournie.',
        ]);

        $r->refresh();
        $this->assertSame(StatutCaution::Liberee, $r->caution_statut);
        $this->assertEquals(0, (float) $r->caution_montant_retenu);
    }

    public function test_une_decision_ne_peut_pas_etre_prise_deux_fois(): void
    {
        [, , $r] = $this->enLitige();
        $admin = Utilisateur::factory()->admin()->create();
        $donnees = ['decision' => 'refuser', 'motif' => 'Aucune preuve.'];

        $this->agir($admin)->patch(route('admin.cautions.decider', $r), $donnees);
        $this->agir($admin)->patch(route('admin.cautions.decider', $r), ['decision' => 'accorder', 'montant' => 100, 'motif' => 'Ah si.'])
            ->assertSessionHas('erreur');

        $this->assertSame(StatutCaution::Liberee, $r->fresh()->caution_statut);
    }

    public function test_un_partenaire_ne_peut_pas_decider(): void
    {
        [$p, , $r] = $this->enLitige();

        $this->agir($p)->patch(route('admin.cautions.decider', $r), [
            'decision' => 'accorder', 'montant' => 100, 'motif' => 'Je décide seul.',
        ])->assertForbidden();

        $this->assertSame(StatutCaution::EnLitige, $r->fresh()->caution_statut);
    }
}