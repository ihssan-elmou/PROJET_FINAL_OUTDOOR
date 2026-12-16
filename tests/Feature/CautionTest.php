<?php

namespace Tests\Feature;

use App\Enums\StatutCaution;
use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\EtatDesLieux;
use App\Models\Paiement;
use App\Models\Parametre;
use App\Models\Reclamation;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\AgentReclamationService;
use App\Services\CautionService;
use App\Services\PaiementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La caution est gérée par l'agent (aucun admin) :
 *  - libération automatique quand il n'y a pas de réclamation ;
 *  - blocage de la libération tant qu'une réclamation du partenaire est ouverte ;
 *  - retenue décidée par l'agent quand la réclamation du partenaire est acceptée.
 */
class CautionTest extends TestCase
{
    use RefreshDatabase;

    /** Réservation confirmée dont la location s'est terminée il y a $finIlYaJours jours. */
    private function reservation(
        int $finIlYaJours,
        StatutReservation $statut = StatutReservation::Confirmee,
        float $caution = 500
    ): Reservation {
        $annonce = Annonce::factory()->create(['caution' => $caution]);
        $client  = Utilisateur::factory()->create();

        return Reservation::create([
            'client_id'       => $client->id,
            'annonce_id'      => $annonce->id,
            'date_debut'      => today()->subDays($finIlYaJours + 1),
            'date_fin'        => today()->subDays($finIlYaJours),
            'statut'          => $statut,
            'prix_total'      => 300,
            'date_expiration' => now()->addHours(48),
            // caution_montant : copiée depuis l'annonce par le modèle
        ]);
    }

    private function reclamationPartenaire(Reservation $r, array $surcharge = []): Reclamation
    {
        return Reclamation::create(array_merge([
            'reservation_id'      => $r->id,
            'auteur_id'           => $r->annonce->partenaire_id,
            'espace_auteur'       => 'partenaire',
            'motif'               => 'materiel_endommage',
            'description'         => 'Tente déchirée au retour.',
            'statut'              => 'ouverte',
            'date_creation'       => now(),
            'montant_demande'     => 120,
            'date_limite_reponse' => now()->addHours(48),
        ], $surcharge));
    }

    private function etat(Reservation $r, string $moment, array $cases = []): EtatDesLieux
    {
        return EtatDesLieux::create(array_merge([
            'reservation_id' => $r->id,
            'moment'         => $moment,
            'auteur_id'      => $r->client_id,
            'endommage'      => false,
            'manquant'       => false,
            'non_conforme'   => false,
            'reponse'        => 'valide',
        ], $cases));
    }

    private function liberer(): int
    {
        return app(CautionService::class)->libererAutomatiquement();
    }

    // ---------------------------------------------------------------- Montant

    public function test_la_caution_de_l_annonce_est_copiee_dans_la_reservation(): void
    {
        $r = $this->reservation(0, StatutReservation::Confirmee, 150);

        $this->assertEquals(150.0, (float) $r->fresh()->caution_montant);
        $this->assertSame(StatutCaution::NonDebitee, $r->fresh()->caution_statut);
    }

    public function test_modifier_l_annonce_ne_change_pas_la_caution_deja_copiee(): void
    {
        $r = $this->reservation(0, StatutReservation::Confirmee, 150);

        $r->annonce->update(['caution' => 900]);

        $this->assertEquals(150.0, (float) $r->fresh()->caution_montant);
    }

    public function test_aucun_paiement_n_est_cree_par_la_caution(): void
    {
        $r = $this->reservation(0);

        app(PaiementService::class)->debiter($r);

        // Seul le paiement de la location existe : la caution n'est pas débitée.
        $this->assertSame(1, Paiement::count());
        $this->assertSame(0, Paiement::where('type', '!=', 'location')->count());
    }

    // ------------------------------------------------- Libération automatique

    public function test_liberation_automatique_apres_le_delai(): void
    {
        $r = $this->reservation(3); // fin il y a 3 jours : le délai de 48 h est passé

        $this->assertSame(1, $this->liberer());

        $r = $r->fresh();
        $this->assertSame(StatutCaution::Liberee, $r->caution_statut);
        $this->assertNotNull($r->caution_traitee_le);
        $this->assertDatabaseHas('notifications', ['utilisateur_id' => $r->client_id]);
        $this->assertDatabaseHas('notifications', ['utilisateur_id' => $r->annonce->partenaire_id]);
    }

    public function test_la_commande_cautions_liberer_libere_la_caution(): void
    {
        $r = $this->reservation(3);

        $this->artisan('cautions:liberer')->assertSuccessful();

        $this->assertSame(StatutCaution::Liberee, $r->fresh()->caution_statut);
    }

    public function test_pas_de_liberation_pendant_le_delai(): void
    {
        $hier        = $this->reservation(1); // fin hier : il reste du temps pour réclamer
        $aujourdhui  = $this->reservation(0);

        $this->assertSame(0, $this->liberer());

        $this->assertSame(StatutCaution::NonDebitee, $hier->fresh()->caution_statut);
        $this->assertSame(StatutCaution::NonDebitee, $aujourdhui->fresh()->caution_statut);
    }

    public function test_pas_de_liberation_sans_caution(): void
    {
        $this->reservation(3, StatutReservation::Confirmee, 0);

        $this->assertSame(0, $this->liberer());
    }

    public function test_pas_de_liberation_pour_une_reservation_annulee(): void
    {
        $r = $this->reservation(3, StatutReservation::Annulee);

        $this->assertSame(0, $this->liberer());
        $this->assertSame(StatutCaution::NonDebitee, $r->fresh()->caution_statut);
    }

    public function test_le_delai_de_liberation_suit_le_parametre_admin(): void
    {
        $r = $this->reservation(2); // fin il y a 2 jours

        // Délai par défaut (48 h) : pas encore libérée.
        $this->assertSame(0, $this->liberer());

        Parametre::definir('caution_delai_heures', 1);

        $this->assertSame(1, $this->liberer());
        $this->assertSame(StatutCaution::Liberee, $r->fresh()->caution_statut);
    }

    // ------------------------------------- Réclamation ouverte : pas de libération

    public function test_une_reclamation_ouverte_du_partenaire_bloque_la_liberation(): void
    {
        $r = $this->reservation(3);
        $this->reclamationPartenaire($r);

        $this->assertSame(0, $this->liberer());
        $this->assertSame(StatutCaution::NonDebitee, $r->fresh()->caution_statut);
    }

    public function test_une_reclamation_cloturee_ne_bloque_plus_la_liberation(): void
    {
        $r = $this->reservation(3);
        $this->reclamationPartenaire($r, ['statut' => 'cloturee']);

        $this->assertSame(1, $this->liberer());
        $this->assertSame(StatutCaution::Liberee, $r->fresh()->caution_statut);
    }

    public function test_une_reclamation_du_client_ne_bloque_pas_la_liberation(): void
    {
        $r = $this->reservation(3);
        $this->reclamationPartenaire($r, [
            'auteur_id'     => $r->client_id,
            'espace_auteur' => 'client',
        ]);

        $this->assertSame(1, $this->liberer());
    }

    // ----------------------------------------- Décision de l'agent sur la caution

    public function test_reclamation_acceptee_par_le_client_retient_la_caution(): void
    {
        $r = $this->reservation(0);
        $rec = $this->reclamationPartenaire($r, ['reponse' => 'acceptee', 'montant_demande' => 120]);

        $this->assertSame(1, app(AgentReclamationService::class)->traiter());

        $r = $r->fresh();
        $this->assertSame(StatutCaution::Retenue, $r->caution_statut);
        $this->assertEquals(120.0, (float) $r->caution_montant_retenu);
        $this->assertNotNull($r->caution_traitee_le);

        $rec = $rec->fresh();
        $this->assertSame('cloturee', $rec->statut);
        $this->assertEquals(120.0, (float) $rec->montant_accorde);

        $this->assertDatabaseHas('notifications', ['utilisateur_id' => $r->client_id]);
        $this->assertDatabaseHas('notifications', ['utilisateur_id' => $r->annonce->partenaire_id]);
    }

    public function test_le_montant_retenu_ne_depasse_jamais_la_caution(): void
    {
        $r = $this->reservation(0, StatutReservation::Confirmee, 500);
        $this->reclamationPartenaire($r, ['reponse' => 'acceptee', 'montant_demande' => 900]);

        app(AgentReclamationService::class)->traiter();

        $this->assertEquals(500.0, (float) $r->fresh()->caution_montant_retenu);
    }

    public function test_sans_reponse_apres_48h_la_reclamation_est_acceptee(): void
    {
        $r = $this->reservation(0);
        $rec = $this->reclamationPartenaire($r, ['date_limite_reponse' => now()->subMinute()]);

        $this->assertSame(1, app(AgentReclamationService::class)->traiter());

        $this->assertSame(StatutCaution::Retenue, $r->fresh()->caution_statut);
        $this->assertSame('cloturee', $rec->fresh()->statut);
    }

    public function test_reclamation_en_attente_de_reponse_n_est_pas_traitee(): void
    {
        $r = $this->reservation(0);
        $rec = $this->reclamationPartenaire($r); // délai de 48 h encore ouvert, pas de réponse

        $this->assertSame(0, app(AgentReclamationService::class)->traiter());

        $this->assertSame('ouverte', $rec->fresh()->statut);
        $this->assertSame(StatutCaution::NonDebitee, $r->fresh()->caution_statut);
    }

    public function test_contestation_sans_preuve_rejette_et_la_caution_sera_liberee(): void
    {
        $r = $this->reservation(3);
        $rec = $this->reclamationPartenaire($r, [
            'reponse'             => 'contestee',
            'date_limite_reponse' => now()->subMinute(),
        ]);

        // Pas d'état des lieux validé : c'est à celui qui réclame de prouver.
        $this->assertSame(1, app(AgentReclamationService::class)->traiter());

        $rec = $rec->fresh();
        $this->assertSame('cloturee', $rec->statut);
        $this->assertEquals(0.0, (float) $rec->montant_accorde);
        $this->assertSame(StatutCaution::NonDebitee, $r->fresh()->caution_statut);

        // La réclamation étant clôturée, la caution n'est plus bloquée.
        $this->assertSame(1, $this->liberer());
        $this->assertSame(StatutCaution::Liberee, $r->fresh()->caution_statut);
    }

    public function test_etats_des_lieux_valides_donnent_raison_au_partenaire_meme_si_conteste(): void
    {
        $r = $this->reservation(0);
        $this->etat($r, 'depart');                                // départ sans problème
        $this->etat($r, 'retour', ['endommage' => true]);         // dégât au retour

        $rec = $this->reclamationPartenaire($r, [
            'reponse'             => 'contestee',
            'date_limite_reponse' => now()->subMinute(),
        ]);

        app(AgentReclamationService::class)->traiter();

        $this->assertSame(StatutCaution::Retenue, $r->fresh()->caution_statut);
        $this->assertEquals(120.0, (float) $rec->fresh()->montant_accorde);
    }

    public function test_defaut_deja_note_au_depart_donne_tort_au_partenaire(): void
    {
        $r = $this->reservation(0);
        $this->etat($r, 'depart', ['endommage' => true]);
        $this->etat($r, 'retour', ['endommage' => true]);

        $rec = $this->reclamationPartenaire($r, [
            'reponse'             => 'contestee',
            'date_limite_reponse' => now()->subMinute(),
        ]);

        app(AgentReclamationService::class)->traiter();

        $this->assertSame(StatutCaution::NonDebitee, $r->fresh()->caution_statut);
        $this->assertEquals(0.0, (float) $rec->fresh()->montant_accorde);
    }

    public function test_un_etat_des_lieux_en_desaccord_n_est_pas_une_preuve(): void
    {
        $r = $this->reservation(0);
        $this->etat($r, 'depart');
        $this->etat($r, 'retour', ['endommage' => true, 'reponse' => 'desaccord']);

        $this->reclamationPartenaire($r, [
            'reponse'             => 'contestee',
            'date_limite_reponse' => now()->subMinute(),
        ]);

        app(AgentReclamationService::class)->traiter();

        $this->assertSame(StatutCaution::NonDebitee, $r->fresh()->caution_statut);
    }

    public function test_une_reclamation_deja_cloturee_n_est_pas_retraitee(): void
    {
        $r = $this->reservation(0);
        $this->reclamationPartenaire($r, ['statut' => 'cloturee', 'reponse' => 'acceptee']);

        $this->assertSame(0, app(AgentReclamationService::class)->traiter());
        $this->assertSame(StatutCaution::NonDebitee, $r->fresh()->caution_statut);
    }

    public function test_la_commande_agent_executer_traite_les_reclamations(): void
    {
        $r = $this->reservation(0);
        $rec = $this->reclamationPartenaire($r, ['reponse' => 'acceptee']);

        // On ne teste pas le code de retour (il dépend des autres tâches de l'agent),
        // seulement que la commande traite bien la réclamation.
        $this->artisan('agent:executer')->run();

        $this->assertSame('cloturee', $rec->fresh()->statut);
        $this->assertSame(StatutCaution::Retenue, $r->fresh()->caution_statut);
    }
}