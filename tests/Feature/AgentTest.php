<?php

namespace Tests\Feature;

use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\Evaluation;
use App\Models\Reservation;
use App\Models\TacheAgent;
use App\Models\Utilisateur;
use App\Notifications\RappelEvaluation;
use App\Notifications\RappelFinPremium;
use App\Notifications\RappelReservation;
use App\Services\AgentService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use ReflectionMethod;
use Tests\TestCase;

class AgentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Date figée : à 12 h, l'envoi de 9 h du jour même est déjà passé
        $this->travelTo(Carbon::parse('2026-12-10 12:00:00'));
        NotificationFacade::fake();
    }

    /** Dates exprimées en jours par rapport à aujourd'hui (négatif = passé). */
    private function reservation(StatutReservation $statut, int $debut, int $fin): Reservation
    {
        $annonce = Annonce::factory()->create();
        $client  = Utilisateur::factory()->create();

        return Reservation::create([
            'client_id'       => $client->id,
            'annonce_id'      => $annonce->id,
            'date_debut'      => today()->addDays($debut),
            'date_fin'        => today()->addDays($fin),
            'statut'          => $statut,
            'prix_total'      => 100,
            'date_expiration' => now()->addHours(48),
        ]);
    }

    private function partenaire(Reservation $r): Utilisateur
    {
        return Utilisateur::find($r->annonce->partenaire_id);
    }

    private function tache(string $type, ?Reservation $r, Utilisateur $destinataire, $prevue = null, ?Annonce $annonce = null): TacheAgent
    {
        return TacheAgent::create([
            'type'            => $type,
            'reservation_id'  => $r?->id,
            'annonce_id'      => $annonce?->id,
            'destinataire_id' => $destinataire->id,
            'date_prevue'     => $prevue ?? now()->subMinute(),
            'statut'          => 'en_attente',
        ]);
    }

    private function agent(): AgentService
    {
        return app(AgentService::class);
    }

    // ---------- Planification ----------

    public function test_planifie_un_rappel_de_debut_pour_le_client_et_le_partenaire(): void
    {
        $r = $this->reservation(StatutReservation::Confirmee, 5, 7);

        $nb = $this->agent()->planifier();

        $this->assertSame(2, $nb);
        $this->assertSame(2, TacheAgent::where('type', 'rappel_debut')->where('reservation_id', $r->id)->count());
        $this->assertDatabaseHas('taches_agent', ['type' => 'rappel_debut', 'destinataire_id' => $r->client_id]);
        $this->assertDatabaseHas('taches_agent', ['type' => 'rappel_debut', 'destinataire_id' => $r->annonce->partenaire_id]);
    }

    public function test_aucune_tache_pour_une_demande_en_attente(): void
    {
        $this->reservation(StatutReservation::EnAttente, 5, 7);

        $this->assertSame(0, $this->agent()->planifier());
        $this->assertDatabaseCount('taches_agent', 0);
    }

    public function test_la_planification_ne_cree_pas_de_doublons(): void
    {
        $this->reservation(StatutReservation::Confirmee, 5, 7);

        $this->agent()->planifier();
        $deuxieme = $this->agent()->planifier();

        $this->assertSame(0, $deuxieme);
        $this->assertSame(2, TacheAgent::count());
    }

    public function test_planifie_un_rappel_et_une_relance_d_avis_apres_la_location(): void
    {
        $this->reservation(StatutReservation::Terminee, -3, -1);

        $this->agent()->planifier();

        // 2 destinataires x (rappel + relance)
        $this->assertSame(2, TacheAgent::where('type', 'rappel_fin')->count());
        $this->assertSame(2, TacheAgent::where('type', 'relance')->count());
    }

    public function test_pas_de_rappel_d_avis_pour_celui_qui_a_deja_evalue(): void
    {
        $r = $this->reservation(StatutReservation::Terminee, -3, -1);
        Evaluation::create([
            'reservation_id' => $r->id,
            'auteur_id'      => $r->client_id,
            'cible'          => 'objet',
            'note'           => 5,
            'visible'        => false,
        ]);

        $this->agent()->planifier();

        $this->assertDatabaseMissing('taches_agent', ['type' => 'rappel_fin', 'destinataire_id' => $r->client_id]);
        $this->assertDatabaseHas('taches_agent', ['type' => 'rappel_fin', 'destinataire_id' => $r->annonce->partenaire_id]);
    }

    // ---------- Exécution ----------

    public function test_execute_un_rappel_de_debut_et_previent_le_client(): void
    {
        $r = $this->reservation(StatutReservation::Confirmee, 1, 3);
        $t = $this->tache('rappel_debut', $r, $r->client);

        $stats = $this->agent()->executer();

        $this->assertSame(1, $stats['executees']);
        $this->assertSame('executee', $t->fresh()->statut);
        $this->assertNotNull($t->fresh()->date_execution);
        NotificationFacade::assertSentTo($r->client, RappelReservation::class);
        $this->assertDatabaseHas('notifications', ['utilisateur_id' => $r->client_id]);
    }

    public function test_une_tache_pas_encore_echue_n_est_pas_executee(): void
    {
        $r = $this->reservation(StatutReservation::Confirmee, 5, 7);
        $t = $this->tache('rappel_debut', $r, $r->client, now()->addHour());

        $stats = $this->agent()->executer();

        $this->assertSame(0, $stats['executees']);
        $this->assertSame('en_attente', $t->fresh()->statut);
        NotificationFacade::assertNothingSent();
    }

    public function test_rappel_de_debut_annule_si_la_reservation_est_annulee(): void
    {
        $r = $this->reservation(StatutReservation::Annulee, 1, 3);
        $t = $this->tache('rappel_debut', $r, $r->client);

        $stats = $this->agent()->executer();

        $this->assertSame(1, $stats['annulees']);
        $this->assertSame('annulee', $t->fresh()->statut);
        NotificationFacade::assertNothingSent();
    }

    public function test_execute_une_relance_d_evaluation(): void
    {
        $r = $this->reservation(StatutReservation::Terminee, -3, -1);
        $t = $this->tache('relance', $r, $r->client);

        $this->agent()->executer();

        $this->assertSame('executee', $t->fresh()->statut);
        NotificationFacade::assertSentTo(
            $r->client,
            RappelEvaluation::class,
            fn ($n) => $n->relance === true
        );
    }

    public function test_relance_annulee_si_l_avis_est_deja_donne(): void
    {
        $r = $this->reservation(StatutReservation::Terminee, -3, -1);
        Evaluation::create([
            'reservation_id' => $r->id,
            'auteur_id'      => $r->client_id,
            'cible'          => 'partenaire',
            'note'           => 4,
            'visible'        => false,
        ]);
        $t = $this->tache('relance', $r, $r->client);

        $this->agent()->executer();

        $this->assertSame('annulee', $t->fresh()->statut);
        NotificationFacade::assertNothingSent();
    }

    public function test_rappel_de_fin_de_premium(): void
    {
        $annonce = Annonce::factory()->create([
            'premium_debut' => today()->subDays(5),
            'premium_fin'   => today()->addDays(2),
        ]);
        $partenaire = Utilisateur::find($annonce->partenaire_id);
        $t = $this->tache('fin_premium', null, $partenaire, null, $annonce);

        $this->agent()->executer();

        $this->assertSame('executee', $t->fresh()->statut);
        NotificationFacade::assertSentTo($partenaire, RappelFinPremium::class);
    }

    public function test_rappel_de_fin_de_premium_annule_si_le_premium_est_termine(): void
    {
        $annonce = Annonce::factory()->create([
            'premium_debut' => today()->subDays(10),
            'premium_fin'   => today()->subDay(),
        ]);
        $partenaire = Utilisateur::find($annonce->partenaire_id);
        $t = $this->tache('fin_premium', null, $partenaire, null, $annonce);

        $this->agent()->executer();

        $this->assertSame('annulee', $t->fresh()->statut);
        NotificationFacade::assertNothingSent();
    }

    // ---------- Échecs et commande ----------

    public function test_une_tache_passe_en_echec_apres_le_maximum_de_tentatives(): void
    {
        $r = $this->reservation(StatutReservation::Confirmee, 5, 7);
        $t = $this->tache('rappel_debut', $r, $r->client);

        $methode = new ReflectionMethod(AgentService::class, 'enregistrerEchec');
        $methode->setAccessible(true);

        for ($i = 1; $i < AgentService::MAX_TENTATIVES; $i++) {
            $methode->invoke($this->agent(), $t->id);
            $this->assertSame('en_attente', $t->fresh()->statut);
        }

        $methode->invoke($this->agent(), $t->id);

        $this->assertSame('echec', $t->fresh()->statut);
        $this->assertSame(AgentService::MAX_TENTATIVES, $t->fresh()->nb_tentatives);
    }

    public function test_la_commande_agent_executer_planifie_les_taches(): void
    {
        $this->reservation(StatutReservation::Confirmee, 5, 7);

        $this->artisan('agent:executer')->assertExitCode(0);

        $this->assertSame(2, TacheAgent::where('type', 'rappel_debut')->count());
    }
}