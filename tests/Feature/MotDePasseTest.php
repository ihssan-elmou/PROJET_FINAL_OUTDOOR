<?php

namespace Tests\Feature;

use App\Models\Utilisateur;
use App\Notifications\ReinitialisationMotDePasse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MotDePasseTest extends TestCase
{
    use RefreshDatabase;

    private function demanderCode(Utilisateur $u): string
    {
        Notification::fake();
        $this->post(route('password.email'), ['email' => $u->email])
            ->assertRedirect(route('password.reset'));

        $code = '';
        Notification::assertSentTo($u, ReinitialisationMotDePasse::class, function ($n) use (&$code) {
            $code = $n->code;
            return true;
        });

        return $code;
    }

    private function envoyer(Utilisateur $u, string $code, string $mdp = 'nouveaumdp1')
    {
        return $this->post(route('password.update'), [
            'email' => $u->email,
            'code' => $code,
            'password' => $mdp,
            'password_confirmation' => $mdp,
        ]);
    }

    public function test_demande_envoie_un_code(): void
    {
        $code = $this->demanderCode(Utilisateur::factory()->create());

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->get(route('password.reset'))->assertOk()->assertSee('name="code"', false);
    }

    public function test_email_inconnu_refuse(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'inconnu@example.com'])
            ->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }

    public function test_bon_code_change_le_mot_de_passe(): void
    {
        $u = Utilisateur::factory()->create();
        $code = $this->demanderCode($u);

        $this->envoyer($u, $code)->assertRedirect(route('connexion'));

        $this->assertTrue(Hash::check('nouveaumdp1', $u->fresh()->password));
    }

    public function test_mauvais_code_refuse(): void
    {
        $u = Utilisateur::factory()->create();
        $code = $this->demanderCode($u);
        $faux = $code === '111111' ? '222222' : '111111';

        $this->envoyer($u, $faux)->assertSessionHasErrors('code');

        $this->assertTrue(Hash::check('password', $u->fresh()->password));
    }

    public function test_code_annule_apres_cinq_essais(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $u = Utilisateur::factory()->create();
        $code = $this->demanderCode($u);
        $faux = $code === '111111' ? '222222' : '111111';

        for ($i = 0; $i < 5; $i++) {
            $this->envoyer($u, $faux);
        }

        $this->envoyer($u, $code)->assertSessionHasErrors('code');
    }

    public function test_mot_de_passe_trop_court_refuse(): void
    {
        $u = Utilisateur::factory()->create();
        $code = $this->demanderCode($u);

        $this->envoyer($u, $code, 'court')->assertSessionHasErrors('password');
    }
        public function test_confirmation_differente_message_en_francais(): void
    {
        $u = Utilisateur::factory()->create();

        $this->post(route('password.update'), [
            'email' => $u->email,
            'code' => '123456',
            'password' => 'nouveaumdp1',
            'password_confirmation' => 'autremdp123',
        ])->assertSessionHasErrors(['password' => 'Les deux mots de passe ne sont pas identiques.']);
    }
}