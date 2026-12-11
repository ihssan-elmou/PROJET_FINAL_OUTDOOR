<?php

namespace Tests\Feature;

use App\Models\Parametre;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_enregistre_les_parametres(): void
    {
        $admin = Utilisateur::factory()->create(['est_admin' => true]);

        $this->actingAs($admin)->withSession(['2fa_verifie' => true])->put(route('admin.parametres.update'), $this->donneesValides())
            ->assertRedirect(route('admin.parametres.edit'));

        $this->assertSame(72, Parametre::valeur('expiration_demande_heures'));
    }

    public function test_valeur_hors_bornes_refusee(): void
    {
        $admin = Utilisateur::factory()->create(['est_admin' => true]);

        $this->actingAs($admin)->withSession(['2fa_verifie' => true])
            ->put(route('admin.parametres.update'), $this->donneesValides(['expiration_demande_heures' => 999]))
            ->assertSessionHasErrors('expiration_demande_heures');
    }

    public function test_partiel_doit_etre_inferieur_au_total(): void
    {
        $admin = Utilisateur::factory()->create(['est_admin' => true]);

        $this->actingAs($admin)->withSession(['2fa_verifie' => true])
            ->put(route('admin.parametres.update'), $this->donneesValides([
                'remboursement_total_jours' => 5,
                'remboursement_partiel_jours' => 5,
            ]))
            ->assertSessionHasErrors('remboursement_partiel_jours');
    }

    private function donneesValides(array $surcharge = []): array{
    $defauts = collect(Parametre::DEFINITIONS)->map(fn ($d) => $d['defaut'])->all();

    return array_merge($defauts, [
        'expiration_demande_heures' => 72,
        'remboursement_total_jours' => 7,
        'remboursement_partiel_jours' => 2,
    ], $surcharge);
}
public function test_admin_debloque_un_client(): void
{
    $admin = Utilisateur::factory()->create(['est_admin' => true]);
    $client = Utilisateur::factory()->create(['reservations_bloquees_jusqua' => now()->addDays(10)]);

    $this->actingAs($admin)->withSession(['2fa_verifie' => true])
        ->patch(route('admin.utilisateurs.debloquer', $client))
        ->assertRedirect();

    $this->assertNull($client->fresh()->reservations_bloquees_jusqua);
}

public function test_filtre_bloques_liste_seulement_les_clients_bloques(): void
{
    $admin = Utilisateur::factory()->create(['est_admin' => true]);
    $bloque = Utilisateur::factory()->create(['nom' => 'Zbloque', 'reservations_bloquees_jusqua' => now()->addDays(5)]);
    $libre = Utilisateur::factory()->create(['nom' => 'Zlibre']);

    $this->actingAs($admin)->withSession(['2fa_verifie' => true])
        ->get(route('admin.utilisateurs.index', ['statut' => 'bloque']))
        ->assertSee('Zbloque')
        ->assertDontSee('Zlibre');
}

    public function test_suspension_envoie_un_mail_au_client(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $admin = Utilisateur::factory()->create(['est_admin' => true]);
        $client = Utilisateur::factory()->create();

        $this->actingAs($admin)->withSession(['2fa_verifie' => true])
            ->patch(route('admin.utilisateurs.suspendre', $client))
            ->assertRedirect();

        $this->assertSame('suspendu', $client->fresh()->statut);
        \Illuminate\Support\Facades\Notification::assertSentTo($client, \App\Notifications\CompteSuspendu::class);
    }
}