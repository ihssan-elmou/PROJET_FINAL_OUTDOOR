<?php

namespace Tests\Feature;

use App\Enums\StatutCaution;
use App\Enums\StatutReservation;
use App\Exceptions\CautionPaiementException;
use App\Models\Annonce;
use App\Models\Notification;
use App\Models\Paiement;
use App\Models\Reclamation;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\AgentReclamationService;
use App\Services\CautionService;
use App\Services\Paiement\SimuleCautionPasserelle;
use App\Services\PaiementService;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CautionPreautorisationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Passerelle de caution simulée : capture partielle possible, blocage valable 30 jours
        $this->passerelle(new SimuleCautionPasserelle(true, 30, []));
    }

    /** Donne cette passerelle de caution à tous les services créés ensuite. */
    private function passerelle(SimuleCautionPasserelle $passerelle): SimuleCautionPasserelle
    {
        $this->app->instance(PaiementService::class, new PaiementService(null, $passerelle));

        return $passerelle;
    }

    /** Réservation confirmée (dates relatives à aujourd'hui) sur une annonce avec caution. */
    private function reservation(
        int $debut,
        int $fin,
        StatutReservation $statut = StatutReservation::Confirmee,
        float $caution = 200
    ): Reservation {
        $annonce = Annonce::factory()->create(['caution' => $caution]);

        return Reservation::create([
            'client_id'       => Utilisateur::factory()->create()->id,
            'annonce_id'      => $annonce->id,
            'date_debut'      => today()->addDays($debut),
            'date_fin'        => today()->addDays($fin),
            'statut'          => $statut,
            'etait_confirmee' => $statut === StatutReservation::Confirmee,
            'prix_total'      => 100,
            'date_expiration' => now()->addHours(48),
        ]);
    }

    /** Réservation confirmée, payée, dont la caution est déjà bloquée. */
    private function reservationAvecBlocage(int $debut, int $fin, float $caution = 200): Reservation
    {
        $r = $this->reservation($debut, $fin, StatutReservation::Confirmee, $caution);

        $paiements = app(PaiementService::class);
        $paiements->debiter($r);
        $paiements->autoriserCaution($r);

        return $r->fresh();
    }

    private function blocage(Reservation $r): ?Paiement
    {
        return Paiement::where('reservation_id', $r->id)->where('type', 'caution')->first();
    }

    /** Réclamation du partenaire, déjà acceptée ou contestée par le client. */
    private function reclamationPartenaire(Reservation $r, float $montant, string $reponse): Reclamation
    {
        return Reclamation::create([
            'reservation_id'      => $r->id,
            'auteur_id'           => $r->annonce->partenaire_id,
            'espace_auteur'       => 'partenaire',
            'motif'               => 'materiel_endommage',
            'description'         => 'Dégât constaté au retour.',
            'statut'              => 'ouverte',
            'date_creation'       => now(),
            'montant_demande'     => $montant,
            'reponse'             => $reponse,
            'date_limite_reponse' => now()->addHours(48),
        ]);
    }

    // ---------------------------------------------------------------- blocage

    public function test_la_confirmation_bloque_la_caution_sans_la_debiter(): void
    {
        $r = $this->reservation(10, 11, StatutReservation::EnAttente);

        app(ReservationService::class)->confirmer($r);

        $blocage = $this->blocage($r);
        $this->assertNotNull($blocage);
        $this->assertSame('autorise', $blocage->statut);
        $this->assertEquals(200.0, (float) $blocage->montant);
        $this->assertEquals(0.0, (float) $blocage->commission);
        $this->assertEquals(0.0, (float) $blocage->montant_capture);
        $this->assertNotNull($blocage->autorisation_expire_le);
        $this->assertSame(StatutCaution::NonDebitee, $r->fresh()->caution_statut);

        // Le paiement de la location reste unique et inchangé
        $this->assertSame(1, Paiement::where('reservation_id', $r->id)->where('type', 'location')->count());
    }

    public function test_sans_caution_aucun_blocage(): void
    {
        $r = $this->reservation(10, 11, StatutReservation::EnAttente, 0);

        app(ReservationService::class)->confirmer($r);

        $this->assertNull($this->blocage($r));
    }

    public function test_un_blocage_refuse_par_la_banque_annule_la_confirmation(): void
    {
        $this->passerelle(new SimuleCautionPasserelle(true, 30, [200.0]));
        $r = $this->reservation(10, 11, StatutReservation::EnAttente);

        $leve = false;
        try {
            app(ReservationService::class)->confirmer($r);
        } catch (CautionPaiementException) {
            $leve = true;
        }

        $this->assertTrue($leve);
        $this->assertSame(StatutReservation::EnAttente, $r->fresh()->statut);
        $this->assertSame(0, Paiement::where('reservation_id', $r->id)->count());
    }

    public function test_le_blocage_n_est_pas_cree_deux_fois(): void
    {
        $r = $this->reservationAvecBlocage(-7, -5);

        app(PaiementService::class)->autoriserCaution($r);

        $this->assertSame(1, Paiement::where('reservation_id', $r->id)->where('type', 'caution')->count());
    }

    // ------------------------------------------------------------- libération

    public function test_la_caution_est_liberee_apres_le_delai_de_reclamation(): void
    {
        $r = $this->reservationAvecBlocage(-7, -5);

        $nb = app(CautionService::class)->libererAutomatiquement();

        $this->assertSame(1, $nb);
        $this->assertSame('annule', $this->blocage($r)->statut);
        $this->assertSame(StatutCaution::Liberee, $r->fresh()->caution_statut);
        $this->assertTrue(
            Notification::where('utilisateur_id', $r->client_id)->where('message', 'like', '%caution%')->exists()
        );
    }

    public function test_pas_de_liberation_avant_la_fin_du_delai(): void
    {
        $r = $this->reservationAvecBlocage(-2, 0);   // se termine aujourd'hui : délai encore ouvert

        $this->assertSame(0, app(CautionService::class)->libererAutomatiquement());
        $this->assertSame('autorise', $this->blocage($r)->statut);
        $this->assertSame(StatutCaution::NonDebitee, $r->fresh()->caution_statut);
    }

    public function test_une_ancienne_reservation_sans_blocage_se_libere_comme_avant(): void
    {
        $r = $this->reservation(-7, -5);   // aucune ligne de paiement caution

        $this->assertSame(1, app(CautionService::class)->libererAutomatiquement());
        $this->assertSame(StatutCaution::Liberee, $r->fresh()->caution_statut);
    }

    public function test_un_blocage_deja_expire_est_marque_expire_a_la_liberation(): void
    {
        $r = $this->reservationAvecBlocage(-7, -5);
        $this->blocage($r)->update(['autorisation_expire_le' => now()->subDay()]);

        $this->assertSame(1, app(CautionService::class)->libererAutomatiquement());
        $this->assertSame('expire', $this->blocage($r)->statut);
        $this->assertSame(StatutCaution::Liberee, $r->fresh()->caution_statut);
    }

    // ----------------------------------------------------------------- litige

    public function test_une_reclamation_du_partenaire_fige_la_caution(): void
    {
        $r = $this->reservationAvecBlocage(-7, -5);
        $cautions = app(CautionService::class);

        $this->assertTrue($cautions->bloquerPourLitige($r));
        $this->assertSame(StatutCaution::EnLitige, $r->fresh()->caution_statut);

        // La libération automatique n'y touche plus
        $this->assertSame(0, $cautions->libererAutomatiquement());
        $this->assertFalse($cautions->liberer($r));
        $this->assertSame('autorise', $this->blocage($r)->statut);
    }

    public function test_une_caution_deja_liberee_ne_peut_plus_etre_reclamee(): void
    {
        $r = $this->reservationAvecBlocage(-7, -5);
        $cautions = app(CautionService::class);

        $this->assertTrue($cautions->liberer($r));

        $this->assertFalse($cautions->bloquerPourLitige($r));
    }

    // ----------------------------------------------------------------- retenue

    public function test_retenue_partielle_capture_seulement_le_montant_accorde(): void
    {
        $r = $this->reservationAvecBlocage(-7, -5, 200);
        app(CautionService::class)->bloquerPourLitige($r);
        $reclamation = $this->reclamationPartenaire($r, 80, 'acceptee');

        $this->assertTrue(app(AgentReclamationService::class)->decider($reclamation->id));

        $blocage = $this->blocage($r);
        $this->assertSame('capture', $blocage->statut);
        $this->assertEquals(80.0, (float) $blocage->montant_capture);
        $this->assertEquals(120.0, (float) $blocage->montant_rembourse);   // rendu au client
        $this->assertEquals(80.0, (float) $blocage->net_partenaire);       // à reverser au partenaire

        $r = $r->fresh();
        $this->assertSame(StatutCaution::Retenue, $r->caution_statut);
        $this->assertEquals(80.0, (float) $r->caution_montant_retenu);

        $reclamation = $reclamation->fresh();
        $this->assertSame('cloturee', $reclamation->statut);
        $this->assertEquals(80.0, (float) $reclamation->montant_accorde);
    }

    public function test_sans_capture_partielle_on_capture_tout_puis_on_rend_la_difference(): void
    {
        $spy = new class (false, 30, []) extends SimuleCautionPasserelle {
            public array $appels = [];

            public function capturer(Paiement $blocage, float $montant): void
            {
                $this->appels[] = ['capturer', $montant];
                parent::capturer($blocage, $montant);
            }

            public function rembourser(Paiement $blocage, float $montant): void
            {
                $this->appels[] = ['rembourser', $montant];
                parent::rembourser($blocage, $montant);
            }
        };
        $this->passerelle($spy);

        $r = $this->reservationAvecBlocage(-7, -5, 200);
        app(CautionService::class)->bloquerPourLitige($r);
        $reclamation = $this->reclamationPartenaire($r, 80, 'acceptee');

        app(AgentReclamationService::class)->decider($reclamation->id);

        $this->assertSame([['capturer', 200.0], ['rembourser', 120.0]], $spy->appels);

        $blocage = $this->blocage($r);
        $this->assertSame('capture', $blocage->statut);
        $this->assertEquals(80.0, (float) $blocage->montant_capture);
        $this->assertSame(StatutCaution::Retenue, $r->fresh()->caution_statut);
    }

    public function test_un_blocage_expire_avant_la_decision_ne_retient_rien(): void
    {
        $r = $this->reservationAvecBlocage(-7, -5, 200);
        app(CautionService::class)->bloquerPourLitige($r);
        $this->blocage($r)->update(['autorisation_expire_le' => now()->subDay()]);
        $reclamation = $this->reclamationPartenaire($r, 80, 'acceptee');

        app(AgentReclamationService::class)->decider($reclamation->id);

        $this->assertSame('expire', $this->blocage($r)->statut);
        $this->assertSame(StatutCaution::Liberee, $r->fresh()->caution_statut);

        $reclamation = $reclamation->fresh();
        $this->assertSame('cloturee', $reclamation->statut);
        $this->assertEquals(0.0, (float) $reclamation->montant_accorde);
        $this->assertStringContainsString('expiré', $reclamation->reponse_admin);
    }

    public function test_une_reclamation_rejetee_rend_la_caution_liberable(): void
    {
        $r = $this->reservationAvecBlocage(-7, -5, 200);
        $cautions = app(CautionService::class);
        $cautions->bloquerPourLitige($r);
        $reclamation = $this->reclamationPartenaire($r, 80, 'contestee');   // contestée, sans états des lieux

        app(AgentReclamationService::class)->decider($reclamation->id);

        $this->assertSame(StatutCaution::NonDebitee, $r->fresh()->caution_statut);
        $this->assertSame('autorise', $this->blocage($r)->statut);

        // La commande horaire la libère ensuite
        $this->assertSame(1, $cautions->libererAutomatiquement());
        $this->assertSame('annule', $this->blocage($r)->statut);
        $this->assertSame(StatutCaution::Liberee, $r->fresh()->caution_statut);
    }

    // -------------------------------------------------------------- annulation

    public function test_l_annulation_par_le_client_leve_le_blocage(): void
    {
        $r = $this->reservation(10, 11, StatutReservation::EnAttente);
        $service = app(ReservationService::class);
        $service->confirmer($r);
        $this->assertSame('autorise', $this->blocage($r)->statut);

        $r = $r->fresh();
        $service->annuler($r, $r->client);

        $this->assertSame('annule', $this->blocage($r)->statut);
        $this->assertSame(StatutCaution::Liberee, $r->fresh()->caution_statut);
    }

    public function test_l_annulation_par_le_partenaire_leve_le_blocage(): void
    {
        $r = $this->reservation(10, 11, StatutReservation::EnAttente);
        $service = app(ReservationService::class);
        $service->confirmer($r);

        $r = $r->fresh();
        $service->annulerParPartenaire($r, Utilisateur::find($r->annonce->partenaire_id));

        $this->assertSame('annule', $this->blocage($r)->statut);
        $this->assertSame(StatutCaution::Liberee, $r->fresh()->caution_statut);
    }
}