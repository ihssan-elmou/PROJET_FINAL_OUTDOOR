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
    
       public function test_admin_enregistre_un_tarif_par_categorie(): void
    {
        $admin = Utilisateur::factory()->create(['est_admin' => true]);
        $categorie = \App\Models\Categorie::create(['nom' => 'Caravaning test']);

        $this->actingAs($admin)->withSession(['2fa_verifie' => true])
            ->put(route('admin.parametres.tarifs.update', $categorie), ['prix' => [7 => 100, 15 => 150, 30 => 200]])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tarifs_premium', ['categorie_id' => $categorie->id, 'jours' => 7, 'prix' => 100]);
    }

    public function test_case_vide_supprime_le_tarif(): void
    {
        $admin = Utilisateur::factory()->create(['est_admin' => true]);
        $categorie = \App\Models\Categorie::create(['nom' => 'Tentes test']);
        \App\Models\TarifPremium::create(['categorie_id' => $categorie->id, 'jours' => 7, 'prix' => 50]);

        $this->actingAs($admin)->withSession(['2fa_verifie' => true])
            ->put(route('admin.parametres.tarifs.update', $categorie), ['prix' => [7 => '']])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('tarifs_premium', ['categorie_id' => $categorie->id, 'jours' => 7]);
    }

    public function test_non_admin_ne_peut_pas_acceder_aux_parametres(): void
    {
        $client = Utilisateur::factory()->create(['est_admin' => false]);

        $this->actingAs($client)->withSession(['2fa_verifie' => true])
            ->get(route('admin.parametres.edit'))
            ->assertForbidden();
    }
    
    public function test_page_comptes_bloques_liste_email_et_refuse_un_non_admin(): void
    {
        $admin = Utilisateur::factory()->create(['est_admin' => true]);
        Utilisateur::factory()->create(['email' => 'bloque@example.com', 'reservations_bloquees_jusqua' => now()->addDays(5)]);
        Utilisateur::factory()->create(['email' => 'libre@example.com']);

        $this->actingAs($admin)->withSession(['2fa_verifie' => true])
            ->get(route('admin.comptes-bloques.index'))
            ->assertSee('bloque@example.com')
            ->assertDontSee('libre@example.com');

        $client = Utilisateur::factory()->create();

        $this->actingAs($client)->withSession(['2fa_verifie' => true])
            ->get(route('admin.comptes-bloques.index'))
            ->assertForbidden();
    }
    
    public function test_admin_voit_et_change_le_statut_d_une_reclamation(): void
    {
        $admin = Utilisateur::factory()->create(['est_admin' => true]);
        $client = Utilisateur::factory()->create();
        $annonce = \App\Models\Annonce::factory()->create();

        $reservation = \App\Models\Reservation::create([
            'client_id'       => $client->id,
            'annonce_id'      => $annonce->id,
            'date_debut'      => today()->subDays(3),
            'date_fin'        => today()->subDay(),
            'statut'          => \App\Enums\StatutReservation::Terminee,
            'prix_total'      => 100,
            'date_expiration' => now()->addHours(48),
        ]);

        $reclamation = \App\Models\Reclamation::create([
            'reservation_id' => $reservation->id,
            'auteur_id'      => $client->id,
            'espace_auteur'  => 'client',
            'motif'          => 'autre',
            'description'    => 'Description de test suffisamment longue.',
            'statut'         => 'ouverte',
            'date_creation'  => now(),
        ]);

        $this->actingAs($admin)->withSession(['2fa_verifie' => true])
            ->get(route('admin.reclamations.index'))
            ->assertOk()
            ->assertSee($client->email);

        $this->actingAs($admin)->withSession(['2fa_verifie' => true])
            ->patch(route('admin.reclamations.statut', $reclamation), ['statut' => 'cloturee'])
            ->assertRedirect();

        $this->assertSame('cloturee', $reclamation->fresh()->statut);
    }

    public function test_non_admin_ne_peut_pas_voir_les_reclamations(): void
    {
        $client = Utilisateur::factory()->create();

        $this->actingAs($client)->withSession(['2fa_verifie' => true])
            ->get(route('admin.reclamations.index'))
            ->assertForbidden();
    }
}