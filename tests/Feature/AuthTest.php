<?php

namespace Tests\Feature;

use App\Models\Utilisateur;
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
}