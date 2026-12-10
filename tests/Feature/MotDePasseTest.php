<?php

namespace Tests\Feature;

use App\Models\Utilisateur;
use App\Notifications\ReinitialisationMotDePasse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class MotDePasseTest extends TestCase
{
    use RefreshDatabase;

    public function test_demande_envoie_un_email(): void
    {
        Notification::fake();
        $u = Utilisateur::factory()->create();

        $this->post(route('password.email'), ['email' => $u->email])
            ->assertSessionHas('status');

        Notification::assertSentTo($u, ReinitialisationMotDePasse::class);
    }

    public function test_email_inconnu_meme_reponse_sans_envoi(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'inconnu@example.com'])
            ->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    public function test_reinitialisation_avec_bon_jeton(): void
    {
        $u = Utilisateur::factory()->create();
        $token = Password::createToken($u);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $u->email,
            'password' => 'nouveaumdp1',
            'password_confirmation' => 'nouveaumdp1',
        ])->assertRedirect(route('connexion'));

        $this->assertTrue(Hash::check('nouveaumdp1', $u->fresh()->password));
    }

    public function test_reinitialisation_avec_mauvais_jeton_refusee(): void
    {
        $u = Utilisateur::factory()->create();

        $this->post(route('password.update'), [
            'token' => 'mauvais-jeton',
            'email' => $u->email,
            'password' => 'nouveaumdp1',
            'password_confirmation' => 'nouveaumdp1',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $u->fresh()->password));
    }

    public function test_mot_de_passe_trop_court_refuse(): void
    {
        $u = Utilisateur::factory()->create();
        $token = Password::createToken($u);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $u->email,
            'password' => 'court',
            'password_confirmation' => 'court',
        ])->assertSessionHasErrors('password');
    }
}