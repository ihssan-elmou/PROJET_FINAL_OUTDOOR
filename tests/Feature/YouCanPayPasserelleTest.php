<?php

namespace Tests\Feature;

use App\Services\Paiement\YouCanPayPasserelle;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class YouCanPayPasserelleTest extends TestCase
{
    public function test_le_remboursement_appelle_l_api_avec_le_bon_montant(): void
    {
        config(['services.youcanpay.sandbox' => false, 'services.youcanpay.private_key' => 'pri_test']);
        Http::fake(['https://youcanpay.com/api/v2/refunds' => Http::response(['id' => 'rf_1'], 200)]);

        (new YouCanPayPasserelle())->rembourser('tr_123', 50.0);

        Http::assertSent(fn ($r) => $r->url() === 'https://youcanpay.com/api/v2/refunds'
            && $r['transaction_id'] === 'tr_123'
            && $r['amount'] === 5000
            && $r['reason'] === 'requested-by-customer');
    }

    public function test_un_remboursement_refuse_leve_une_erreur(): void
    {
        config(['services.youcanpay.sandbox' => false, 'services.youcanpay.private_key' => 'pri_test']);
        Http::fake(['https://youcanpay.com/api/v2/refunds' => Http::response(['message' => 'refus'], 422)]);

        $this->expectException(RuntimeException::class);

        (new YouCanPayPasserelle())->rembourser('tr_123', 50.0);
    }

    public function test_en_sandbox_aucun_remboursement_n_est_envoye(): void
    {
        config(['services.youcanpay.sandbox' => true]);
        Http::fake();

        (new YouCanPayPasserelle())->rembourser('tr_123', 50.0);

        Http::assertNothingSent();
    }
}