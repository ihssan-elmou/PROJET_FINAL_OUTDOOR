<?php

namespace Tests\Feature;

use App\Models\Utilisateur;
use App\Notifications\CodeDeuxFacteurs;
use App\Services\AppareilConfianceService;
use App\Services\DeuxFacteursService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_inscription_valide_cree_utilisateur_et_redirige_vers_2fa(): void
    {
        Notification::fake();

        $response = $this->post('/inscription', [
            'nom' => 'Alaoui',
            'prenom' => 'Sara',
            'surnom' => 'sara_a',
            'email' => 'sara@example.com',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
            'type_compte' => 'client',
            'conditions' => '1',
        ]);

        $response->assertRedirect(route('2fa.afficher'));
        $this->assertDatabaseHas('utilisateurs', ['email' => 'sara@example.com']);
    }
    
    public function test_inscription_refuse_un_email_deja_utilise(): void
    {
        Notification::fake();
        Utilisateur::factory()->create(['email' => 'sara@example.com']);

        $response = $this->post('/inscription', [
            'nom' => 'Alaoui',
            'prenom' => 'Sara',
            'surnom' => 'sara_b',
            'email' => 'sara@example.com',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
            'type_compte' => 'client',
            'conditions' => '1',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('utilisateurs', 1);
        Notification::assertNothingSent();
    }
    
    public function test_inscription_refuse_sans_accepter_les_conditions(): void
    {
        Notification::fake();

        $response = $this->post('/inscription', [
            'nom' => 'Alaoui',
            'prenom' => 'Sara',
            'surnom' => 'sara_a',
            'email' => 'sara@example.com',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
            'type_compte' => 'client',
        ]);

        $response->assertSessionHasErrors('conditions');
        $this->assertDatabaseCount('utilisateurs', 0);
        Notification::assertNothingSent();
    }
    
    public function test_connexion_bon_mot_de_passe_envoie_un_code_sans_connecter(): void
    {
        Notification::fake();
        $utilisateur = Utilisateur::factory()->create();

        $response = $this->post('/connexion', [
            'email' => $utilisateur->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('2fa.afficher'));
        $response->assertSessionHas('2fa_utilisateur_id', $utilisateur->id);
        Notification::assertSentTo($utilisateur, CodeDeuxFacteurs::class);
        $this->assertGuest();
    }
    
    public function test_connexion_mauvais_mot_de_passe_est_refusee(): void
    {
        Notification::fake();
        $utilisateur = Utilisateur::factory()->create();

        $response = $this->post('/connexion', [
            'email' => $utilisateur->email,
            'password' => 'mauvais-mot-de-passe',
        ]);

        $response->assertSessionHasErrors('email');
        $response->assertSessionMissing('2fa_utilisateur_id');
        Notification::assertNothingSent();
        $this->assertGuest();
    }
    
    public function test_inscription_partenaire_cree_un_compte_partenaire(): void
    {
        Notification::fake();

        $this->post('/inscription', [
            'nom' => 'Alaoui',
            'prenom' => 'Karim',
            'surnom' => 'karim_a',
            'email' => 'karim@example.com',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
            'type_compte' => 'partenaire',
            'conditions' => '1',
        ]);

        $this->assertDatabaseHas('utilisateurs', [
            'email' => 'karim@example.com',
            'est_partenaire' => true,
        ]);
    }

    public function test_2fa_mauvais_code_ne_connecte_pas(): void
    {
        Notification::fake();
        $utilisateur = Utilisateur::factory()->create();
        app(DeuxFacteursService::class)->envoyer($utilisateur);

        $response = $this->withSession(['2fa_utilisateur_id' => $utilisateur->id])
            ->post(route('2fa.verifier'), ['code' => '000000']);

        $response->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_2fa_renvoi_envoie_un_code(): void
    {
        Notification::fake();
        $utilisateur = Utilisateur::factory()->create();

        $this->withSession(['2fa_utilisateur_id' => $utilisateur->id])
            ->post(route('2fa.renvoyer'));

        Notification::assertSentTo($utilisateur, CodeDeuxFacteurs::class);
    }

    public function test_deconnexion_deconnecte_l_utilisateur(): void
    {
        $utilisateur = Utilisateur::factory()->create();

        $this->actingAs($utilisateur)->post('/deconnexion');

        $this->assertGuest();
    }
    
    public function test_2fa_bon_code_connecte_l_utilisateur(): void
    {
        $utilisateur = Utilisateur::factory()->create();
        $code = app(DeuxFacteursService::class)->generer($utilisateur);

        $response = $this->withSession(['2fa_utilisateur_id' => $utilisateur->id])
            ->post(route('2fa.verifier'), ['code' => $code]);

        $response->assertRedirect('/');
        $response->assertSessionHas('2fa_verifie', true);
        $this->assertAuthenticatedAs($utilisateur);
    }

    public function test_2fa_code_expire_est_refuse(): void
    {
        $utilisateur = Utilisateur::factory()->create();
        $code = app(DeuxFacteursService::class)->generer($utilisateur);

        $this->travel(11)->minutes();

        $response = $this->withSession(['2fa_utilisateur_id' => $utilisateur->id])
            ->post(route('2fa.verifier'), ['code' => $code]);

        $response->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_2fa_bloque_apres_5_essais(): void
    {
        $utilisateur = Utilisateur::factory()->create();
        $code = app(DeuxFacteursService::class)->generer($utilisateur);
        $this->withSession(['2fa_utilisateur_id' => $utilisateur->id]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('2fa.verifier'), ['code' => '000000']);
        }

        $response = $this->post(route('2fa.verifier'), ['code' => $code]);

        $response->assertSessionHasErrors('code');
        $this->assertGuest();
    }
    
    public function test_inscription_enregistre_un_code_de_type_inscription(): void
    {
        Notification::fake();

        $response = $this->post('/inscription', [
            'nom' => 'Alaoui',
            'prenom' => 'Sara',
            'surnom' => 'sara_a',
            'email' => 'sara@example.com',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
            'type_compte' => 'client',
            'conditions' => '1',
        ]);

        $response->assertSessionHas('2fa_type', 'inscription');
        $this->assertDatabaseHas('codes_2fa', ['type' => 'inscription']);
    }
    
    public function test_2fa_inscription_remplit_email_verifie_le(): void
    {
        $utilisateur = Utilisateur::factory()->create();
        $utilisateur->forceFill(['email_verifie_le' => null])->save();
        $code = app(DeuxFacteursService::class)->generer($utilisateur, 'inscription');

        $this->withSession([
            '2fa_utilisateur_id' => $utilisateur->id,
            '2fa_type' => 'inscription',
        ])->post(route('2fa.verifier'), ['code' => $code]);

        $this->assertNotNull($utilisateur->fresh()->email_verifie_le);
    }
    
    public function test_connexion_appareil_reconnu_entre_directement(): void
    {
        Notification::fake();
        $utilisateur = Utilisateur::factory()->create();
        $jeton = app(AppareilConfianceService::class)->creer($utilisateur);

        $response = $this->withCookie(AppareilConfianceService::NOM_COOKIE, $jeton)
            ->post('/connexion', [
                'email' => $utilisateur->email,
                'password' => 'password',
            ]);

        $response->assertRedirect('/');
        $response->assertSessionHas('2fa_verifie', true);
        $this->assertAuthenticatedAs($utilisateur);
        Notification::assertNothingSent();
    }
    
    public function test_connexion_appareil_inconnu_demande_un_code(): void
    {
        Notification::fake();
        $utilisateur = Utilisateur::factory()->create();
        app(AppareilConfianceService::class)->creer($utilisateur);

        $response = $this->withCookie(AppareilConfianceService::NOM_COOKIE, 'mauvais-jeton')
            ->post('/connexion', [
                'email' => $utilisateur->email,
                'password' => 'password',
            ]);

        $response->assertRedirect(route('2fa.afficher'));
        Notification::assertSentTo($utilisateur, CodeDeuxFacteurs::class);
        $this->assertGuest();
    }
    
    public function test_activation_partenaire_avec_bon_code(): void
    {
        $utilisateur = Utilisateur::factory()->create();
        $utilisateur->forceFill(['est_partenaire' => false])->save();
        $code = app(DeuxFacteursService::class)->generer($utilisateur, 'partenaire');

        $response = $this->actingAs($utilisateur)
            ->withSession(['2fa_verifie' => true])
            ->post(route('loueur.valider'), ['code' => $code]);

        $response->assertRedirect(route('loueur.succes'));
        $this->assertTrue((bool) $utilisateur->fresh()->est_partenaire);
    }
    
    public function test_activation_partenaire_avec_mauvais_code(): void
    {
        $utilisateur = Utilisateur::factory()->create();
        $utilisateur->forceFill(['est_partenaire' => false])->save();
        $code = app(DeuxFacteursService::class)->generer($utilisateur, 'partenaire');
        $mauvaisCode = $code === '000000' ? '111111' : '000000';

        $response = $this->actingAs($utilisateur)
            ->withSession(['2fa_verifie' => true])
            ->post(route('loueur.valider'), ['code' => $mauvaisCode]);

        $response->assertSessionHasErrors('code');
        $this->assertFalse((bool) $utilisateur->fresh()->est_partenaire);
    }
    
    public function test_2fa_case_cochee_enregistre_l_appareil(): void
    {
        $utilisateur = Utilisateur::factory()->create();
        $code = app(DeuxFacteursService::class)->generer($utilisateur);

        $response = $this->withSession(['2fa_utilisateur_id' => $utilisateur->id])
            ->post(route('2fa.verifier'), [
                'code' => $code,
                'appareil_confiance' => '1',
            ]);

        $response->assertCookie(AppareilConfianceService::NOM_COOKIE);
        $this->assertDatabaseHas('appareils_confiance', ['utilisateur_id' => $utilisateur->id]);
    }
    
    public function test_connexion_appareil_expire_demande_un_code(): void
    {
        Notification::fake();
        $utilisateur = Utilisateur::factory()->create();
        $jeton = app(AppareilConfianceService::class)->creer($utilisateur);

        $this->travel(31)->days();

        $response = $this->withCookie(AppareilConfianceService::NOM_COOKIE, $jeton)
            ->post('/connexion', [
                'email' => $utilisateur->email,
                'password' => 'password',
            ]);

        $response->assertRedirect(route('2fa.afficher'));
        Notification::assertSentTo($utilisateur, CodeDeuxFacteurs::class);
        $this->assertGuest();
    }
     public function test_activation_partenaire_avec_code_d_un_autre_type_est_refusee(): void
    {
        $utilisateur = Utilisateur::factory()->create();
        $utilisateur->forceFill(['est_partenaire' => false])->save();
        $code = app(DeuxFacteursService::class)->generer($utilisateur, 'connexion');

        $response = $this->actingAs($utilisateur)
            ->withSession(['2fa_verifie' => true])
            ->post(route('loueur.valider'), ['code' => $code]);

        $response->assertSessionHasErrors('code');
        $this->assertFalse((bool) $utilisateur->fresh()->est_partenaire);
    }
    public function test_2fa_case_decochee_n_enregistre_pas_l_appareil(): void
    {
        $utilisateur = Utilisateur::factory()->create();
        $code = app(DeuxFacteursService::class)->generer($utilisateur);

        $response = $this->withSession(['2fa_utilisateur_id' => $utilisateur->id])
            ->post(route('2fa.verifier'), ['code' => $code]);

        $response->assertCookieMissing(AppareilConfianceService::NOM_COOKIE);
        $this->assertDatabaseMissing('appareils_confiance', ['utilisateur_id' => $utilisateur->id]);
        $this->assertAuthenticatedAs($utilisateur);
    }
    public function test_compte_suspendu_ne_peut_pas_se_connecter(): void
{
    Notification::fake();
    $utilisateur = Utilisateur::factory()->create(['statut' => 'suspendu']);

    $response = $this->post('/connexion', [
        'email' => $utilisateur->email,
        'password' => 'password',
    ]);

    $response->assertSessionHasErrors('email');
    Notification::assertNothingSent();
    $this->assertGuest();
}

public function test_admin_est_redirige_vers_l_administration(): void
{
    $admin = Utilisateur::factory()->create(['est_admin' => true]);
    $code = app(DeuxFacteursService::class)->generer($admin);

    $this->withSession(['2fa_utilisateur_id' => $admin->id])
        ->post(route('2fa.verifier'), ['code' => $code])
        ->assertRedirect(route('admin.tableau'));
}

    public function test_compte_suspendu_ne_passe_pas_la_2fa(): void
    {
        $utilisateur = Utilisateur::factory()->create(['statut' => 'suspendu']);
        $code = app(DeuxFacteursService::class)->generer($utilisateur);

        $this->withSession(['2fa_utilisateur_id' => $utilisateur->id])
            ->post(route('2fa.verifier'), ['code' => $code]);

        $this->assertGuest();
    }
}

