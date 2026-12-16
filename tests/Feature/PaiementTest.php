<?php

namespace Tests\Feature;

use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\PaiementService;
use App\Services\ReservationService;
use App\Models\Parametre;
use App\Services\Paiement\PasserellePaiement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaiementTest extends TestCase
{
    use RefreshDatabase;

    private function reservation(
        int $joursAvantDebut,
        StatutReservation $statut = StatutReservation::EnAttente,
        ?int $expirationHeures = 48
    ): Reservation {
        $annonce = Annonce::factory()->create();
        $client  = Utilisateur::factory()->create();

        return Reservation::create([
            'client_id'       => $client->id,
            'annonce_id'      => $annonce->id,
            'date_debut'      => today()->addDays($joursAvantDebut),
            'date_fin'        => today()->addDays($joursAvantDebut + 1),
            'statut'          => $statut,
            'prix_total'      => 100,
            'date_expiration' => now()->addHours($expirationHeures),
        ]);
    }

    /** Réservation confirmée et déjà payée (comme après confirmer()). */
    private function reservationPayee(int $joursAvantDebut): Reservation
    {
        $r = $this->reservation($joursAvantDebut, StatutReservation::Confirmee);
        app(PaiementService::class)->debiter($r);

        return $r;
    }

        private function paiement(Reservation $r): ?Paiement
    {
        return Paiement::where('reservation_id', $r->id)->where('type', 'location')->first();
    }

    public function test_confirmation_debite_le_client(): void
    {
        $r = $this->reservation(10);

        app(ReservationService::class)->confirmer($r);

        $p = $this->paiement($r);
        $this->assertNotNull($p);
        $this->assertSame('paye', $p->statut);
        $this->assertEquals(100.0, (float) $p->montant);
    }

    public function test_double_debit_impossible(): void
    {
        $r = $this->reservation(10, StatutReservation::Confirmee);
        $service = app(PaiementService::class);

        $service->debiter($r);
        $service->debiter($r);

        $this->assertSame(1, Paiement::where('reservation_id', $r->id)->count());
    }

    public function test_refus_ne_debite_pas(): void
    {
        $r = $this->reservation(10);

        app(ReservationService::class)->refuser($r);

        $this->assertNull($this->paiement($r));
    }

    public function test_expiration_ne_debite_pas(): void
    {
        $r = $this->reservation(10, StatutReservation::EnAttente, -1);

        $this->artisan('reservations:expirer')->assertSuccessful();

        $this->assertSame(StatutReservation::Expiree, $r->fresh()->statut);
        $this->assertNull($this->paiement($r));
    }

    public function test_annuler_une_demande_en_attente_ne_rembourse_rien(): void
    {
        $r = $this->reservation(10);

        app(ReservationService::class)->annuler($r, $r->client);

        $this->assertNull($this->paiement($r));
    }

    public function test_bareme_de_remboursement_client(): void
    {
        // [jours avant le début, montant remboursé attendu, statut attendu]
        $cas = [
            [10, 100.0, 'rembourse'],
            [7,  100.0, 'rembourse'],
            [6,  50.0,  'rembourse_partiel'],
            [2,  50.0,  'rembourse_partiel'],
        ];

        foreach ($cas as [$jours, $montant, $statut]) {
            $r = $this->reservationPayee($jours);

            app(ReservationService::class)->annuler($r, $r->client);

            $p = $this->paiement($r);
            $this->assertEquals($montant, (float) $p->montant_rembourse, "J-$jours : montant");
            $this->assertSame($statut, $p->statut, "J-$jours : statut");
            $this->assertFalse($r->fresh()->tardive, "J-$jours : pas tardive");
        }
    }

    public function test_annulation_tardive_ne_rembourse_rien(): void
    {
        $r = $this->reservationPayee(1);

        app(ReservationService::class)->annuler($r, $r->client);

        $p = $this->paiement($r);
        $this->assertSame('paye', $p->statut);
        $this->assertEquals(0.0, (float) $p->montant_rembourse);
        $this->assertTrue($r->fresh()->tardive);
        $this->assertTrue($r->fresh()->etait_confirmee);
    }

    public function test_partenaire_annule_et_client_rembourse_a_100(): void
    {
        $r = $this->reservationPayee(1); // même tardivement : 100 %
        $partenaire = Utilisateur::find($r->annonce->partenaire_id);

        app(ReservationService::class)->annulerParPartenaire($r, $partenaire);

        $r = $r->fresh();
        $p = $this->paiement($r);
        $this->assertSame(StatutReservation::Annulee, $r->statut);
        $this->assertSame('partenaire', $r->annulee_par);
        $this->assertFalse($r->tardive);
        $this->assertSame('rembourse', $p->statut);
        $this->assertEquals(100.0, (float) $p->montant_rembourse);
    }

    public function test_un_autre_partenaire_ne_peut_pas_annuler(): void
    {
        $r = $this->reservationPayee(10);
        $autre = Utilisateur::factory()->create();

        $this->expectException(\DomainException::class);
        app(ReservationService::class)->annulerParPartenaire($r, $autre);
    }

    public function test_partenaire_ne_peut_pas_annuler_une_demande_en_attente(): void
    {
        $r = $this->reservation(10);
        $partenaire = Utilisateur::find($r->annonce->partenaire_id);

        $this->expectException(\DomainException::class);
        app(ReservationService::class)->annulerParPartenaire($r, $partenaire);
    }
    
        public function test_la_commission_par_defaut_est_retenue(): void
    {
        $r = $this->reservation(10);   // prix_total = 100

        app(PaiementService::class)->debiter($r);

        $p = $this->paiement($r);
        $this->assertEquals(10, $p->commission);        // 10 % par défaut
        $this->assertEquals(90, $p->net_partenaire);
    }

    public function test_la_commission_suit_le_parametre_de_l_admin(): void
    {
        Parametre::definir('commission_pct', 20);
        $r = $this->reservation(10);

        app(PaiementService::class)->debiter($r);

        $p = $this->paiement($r);
        $this->assertEquals(20, $p->commission);
        $this->assertEquals(80, $p->net_partenaire);
    }

        public function test_la_passerelle_est_appelee_au_debit_et_au_remboursement(): void
    {
        $fausse = new class implements PasserellePaiement {
            public array $appels = [];

            public function encaisser(Reservation $reservation, float $montant): string
            {
                $this->appels[] = ['encaisser', $montant];
                return 'FAKE-1';
            }

            public function rembourser(string $reference, float $montant): void
            {
                $this->appels[] = ['rembourser', $reference, $montant];
            }
        };
        $this->app->instance(PasserellePaiement::class, $fausse);

        $r = $this->reservationPayee(10);   // prix_total = 100
        $this->assertSame('FAKE-1', $this->paiement($r)->reference);

        app(PaiementService::class)->rembourser($r, 50);

        $this->assertSame(['rembourser', 'FAKE-1', 50.0], $fausse->appels[1]);
    }

        public function test_preparer_cree_un_paiement_en_attente(): void
    {
        $r = $this->reservation(10, StatutReservation::Confirmee);   // prix_total = 100

        $p = app(PaiementService::class)->preparer($r);

        $this->assertSame('en_attente', $p->statut);
        $this->assertEquals(100, $p->montant);
        $this->assertEquals(10, $p->commission);
        $this->assertSame($p->id, app(PaiementService::class)->preparer($r)->id);   // pas de doublon
    }

    public function test_marquer_paye_enregistre_la_transaction(): void
    {
        $r = $this->reservation(10, StatutReservation::Confirmee);
        $service = app(PaiementService::class);

        $p = $service->marquerPaye($service->preparer($r), 'tr_123');

        $this->assertSame('paye', $p->statut);
        $this->assertSame('tr_123', $p->transaction_id);
    }

    public function test_avec_la_passerelle_simulee_la_confirmation_paye_tout_de_suite(): void
    {
        $r = $this->reservation(10, StatutReservation::Confirmee);

        $p = app(PaiementService::class)->declencher($r);

        $this->assertSame('paye', $p->statut);
    }

        public function test_remboursement_total_annule_la_commission(): void
    {
        $r = $this->reservation(10, StatutReservation::Confirmee);   // 100 MAD
        $service = app(PaiementService::class);
        $service->debiter($r);

        $service->rembourser($r, 100);

        $p = \App\Models\Paiement::where('reservation_id', $r->id)->first();
        $this->assertSame('rembourse', $p->statut);
        $this->assertEquals(0, $p->commission);
        $this->assertEquals(0, $p->net_partenaire);
    }

    public function test_remboursement_partiel_reduit_la_commission(): void
    {
        $r = $this->reservation(10, StatutReservation::Confirmee);   // 100 MAD, commission 10
        $service = app(PaiementService::class);
        $service->debiter($r);

        $service->rembourser($r, 50);

        $p = \App\Models\Paiement::where('reservation_id', $r->id)->first();
        $this->assertSame('rembourse_partiel', $p->statut);
        $this->assertEquals(5, $p->commission);
        $this->assertEquals(45, $p->net_partenaire);
    }

        public function test_remboursement_refuse_n_annule_pas_la_reservation(): void
    {
        $passerelle = new class implements \App\Services\Paiement\PasserellePaiement {
            public function encaisser(\App\Models\Reservation $reservation, float $montant): string
            {
                return 'PAY-FAKE';
            }

            public function rembourser(string $reference, float $montant): void
            {
                throw new \RuntimeException('refus');
            }
        };

        $r = $this->reservation(10, StatutReservation::Confirmee);
        $service = new PaiementService($passerelle);
        $service->debiter($r);
        $this->app->instance(PaiementService::class, $service);

        try {
            app(\App\Services\ReservationService::class)->annuler($r, $r->client);
            $this->fail('Une exception était attendue');
        } catch (\RuntimeException $e) {
            $this->assertSame('refus', $e->getMessage());
        }

        $this->assertSame(StatutReservation::Confirmee, $r->fresh()->statut);
        $this->assertSame('paye', \App\Models\Paiement::where('reservation_id', $r->id)->first()->statut);
    }

        public function test_reservation_non_payee_dans_le_delai_est_annulee(): void
    {
        $r = $this->reservation(10, StatutReservation::Confirmee);
        $p = app(PaiementService::class)->preparer($r);
        \App\Models\Paiement::where('id', $p->id)->update(['created_at' => now()->subHours(25)]);

        $this->artisan('paiements:expirer')->assertSuccessful();

        $this->assertSame(StatutReservation::Annulee, $r->fresh()->statut);
        $this->assertSame('echoue', $p->fresh()->statut);
    }

    public function test_reservation_recente_ou_deja_payee_n_est_pas_annulee(): void
    {
        $recente = $this->reservation(10, StatutReservation::Confirmee);
        $pRecent = app(PaiementService::class)->preparer($recente);

        $this->artisan('paiements:expirer')->assertSuccessful();

        $this->assertSame(StatutReservation::Confirmee, $recente->fresh()->statut);
        $this->assertSame('en_attente', $pRecent->fresh()->statut);
    }

        private function webhook(array $payload, ?string $signature = null)
    {
        config(['services.youcanpay.private_key' => 'pri_test']);
        $corps = json_encode($payload);
        $signature ??= hash_hmac('sha256', $corps, 'pri_test');

        return $this->call('POST', route('webhooks.youcanpay'), [], [], [], [
            'CONTENT_TYPE'             => 'application/json',
            'HTTP_X_YOUCANPAY_SIGNATURE' => $signature,
        ], $corps);
    }

    private function evenementPaye(\App\Models\Paiement $p): array
    {
        return [
            'id' => 'wh_1',
            'event_name' => 'transaction.paid',
            'payload' => ['transaction' => [
                'id' => 'tr_777', 'amount' => 10000, 'currency' => 'MAD', 'order_id' => $p->reference,
            ]],
        ];
    }

    public function test_webhook_signe_marque_le_paiement_paye(): void
    {
        $r = $this->reservation(10, StatutReservation::Confirmee);   // 100 MAD
        $p = app(PaiementService::class)->preparer($r);

        $this->webhook($this->evenementPaye($p))->assertOk();

        $this->assertSame('paye', $p->fresh()->statut);
        $this->assertSame('tr_777', $p->fresh()->transaction_id);
    }

    public function test_webhook_mal_signe_est_refuse(): void
    {
        $r = $this->reservation(10, StatutReservation::Confirmee);
        $p = app(PaiementService::class)->preparer($r);

        $this->webhook($this->evenementPaye($p), 'fausse-signature')->assertStatus(401);

        $this->assertSame('en_attente', $p->fresh()->statut);
    }

    public function test_webhook_en_double_ne_traite_qu_une_fois(): void
    {
        $r = $this->reservation(10, StatutReservation::Confirmee);
        $p = app(PaiementService::class)->preparer($r);

        $this->webhook($this->evenementPaye($p))->assertOk();
        $this->webhook($this->evenementPaye($p))->assertOk();

        $this->assertSame('paye', $p->fresh()->statut);
    }

    public function test_paiement_apres_annulation_est_rembourse(): void
    {
        $r = $this->reservation(10, StatutReservation::Confirmee);
        $p = app(PaiementService::class)->preparer($r);
        $r->update(['statut' => StatutReservation::Annulee]);

        $this->webhook($this->evenementPaye($p))->assertOk();

        $this->assertSame('rembourse', $p->fresh()->statut);
        $this->assertEquals(0, $p->fresh()->commission);
    }
}