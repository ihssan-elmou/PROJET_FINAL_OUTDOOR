<?php

namespace Tests\Feature;

use App\Services\Paiement\YouCanPayPasserelle;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class YouCanPayPasserelleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.youcanpay.private_key' => 'pri_test', 'services.youcanpay.sandbox' => true]);
    }

    public function test_le_remboursement_appelle_l_api_avec_le_bon_montant(): void
    {
        Http::fake(['youcanpay.com/*' => Http::response(['id' => 'ref_1', 'status' => 'pending'], 200)]);

        (new YouCanPayPasserelle())->rembourser('tr_123', 50.0);

        Http::assertSent(fn ($req) => $req->url() === 'https://youcanpay.com/sandbox/api/v2/refunds'
            && $req['transaction_id'] === 'tr_123'
            && $req['amount'] === 5000
            && $req['reason'] === 'requested-by-customer');
    }

    public function test_un_remboursement_refuse_leve_une_erreur(): void
    {
        Http::fake(['youcanpay.com/*' => Http::response(['message' => 'refus'], 422)]);

        $this->expectException(RuntimeException::class);

        (new YouCanPayPasserelle())->rembourser('tr_123', 50.0);
    }
}