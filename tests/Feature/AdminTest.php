<?php

namespace Tests\Feature;

use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\Categorie;
use App\Models\Paiement;
use App\Models\Parametre;
use App\Models\Reservation;
use App\Models\TarifPremium;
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

    private function donneesValides(array $surcharge = []): array
    {
        $defauts = collect(Parametre::DEFINITIONS)->map(fn ($d) => $d['defaut'])->all();

        return array_merge($defauts, [
            'expiration_demande_heures' => 72,
            'remboursement_total_jours' => 7,
            'remboursement_partiel_jours' => 2,
        ], $surcharge);
    }

    public function test_filtre_bloques_liste_seulement_les_clients_bloques(): void
    {
        $admin = Utilisateur::factory()->create(['est_admin' => true]);
        Utilisateur::factory()->create(['nom' => 'Zbloque', 'reservations_bloquees_jusqua' => now()->addDays(5)]);
        Utilisateur::factory()->create(['nom' => 'Zlibre']);

        $this->actingAs($admin)->withSession(['2fa_verifie' => true])
            ->get(route('admin.utilisateurs.index', ['statut' => 'bloque']))
            ->assertSee('Zbloque')
            ->assertDontSee('Zlibre');
    }

    public function test_l_admin_ne_peut_ni_suspendre_ni_reactiver_ni_debloquer(): void
    {
        $admin = Utilisateur::factory()->create(['est_admin' => true]);
        $client = Utilisateur::factory()->create(['reservations_bloquees_jusqua' => now()->addDays(10)]);

        foreach (['suspendre', 'reactiver', 'debloquer'] as $action) {
            $this->actingAs($admin)->withSession(['2fa_verifie' => true])
                ->patch('/admin/utilisateurs/'.$client->id.'/'.$action)
                ->assertNotFound();
        }

        $client->refresh();
        $this->assertSame('actif', $client->statut);
        $this->assertNotNull($client->reservations_bloquees_jusqua);
    }

    public function test_la_page_utilisateurs_est_en_lecture_seule(): void
    {
        $admin = Utilisateur::factory()->create(['est_admin' => true]);
        Utilisateur::factory()->create(['email' => 'lecture@example.com']);

        $this->actingAs($admin)->withSession(['2fa_verifie' => true])
            ->get(route('admin.utilisateurs.index'))
            ->assertOk()
            ->assertSee('lecture@example.com')
            ->assertDontSee('Suspendre')
            ->assertDontSee('Réactiver');
    }

    public function test_admin_enregistre_un_tarif_par_categorie(): void
    {
        $admin = Utilisateur::factory()->create(['est_admin' => true]);
        $categorie = Categorie::create(['nom' => 'Caravaning test']);

        $this->actingAs($admin)->withSession(['2fa_verifie' => true])
            ->put(route('admin.parametres.tarifs.update', $categorie), ['prix' => [7 => 100, 15 => 150, 30 => 200]])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tarifs_premium', ['categorie_id' => $categorie->id, 'jours' => 7, 'prix' => 100]);
    }

    public function test_case_vide_supprime_le_tarif(): void
    {
        $admin = Utilisateur::factory()->create(['est_admin' => true]);
        $categorie = Categorie::create(['nom' => 'Tentes test']);
        TarifPremium::create(['categorie_id' => $categorie->id, 'jours' => 7, 'prix' => 50]);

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
            ->assertDontSee('libre@example.com')
            ->assertDontSee('Débloquer');

        $client = Utilisateur::factory()->create();

        $this->actingAs($client)->withSession(['2fa_verifie' => true])
            ->get(route('admin.comptes-bloques.index'))
            ->assertForbidden();
    }

    public function test_tableau_de_bord_affiche_les_indicateurs_du_mois(): void
    {
        $admin = Utilisateur::factory()->create(['est_admin' => true]);
        $client = Utilisateur::factory()->create();
        $annonce = Annonce::factory()->create();

        $payee = Reservation::create([
            'client_id'       => $client->id,
            'annonce_id'      => $annonce->id,
            'date_debut'      => today()->subDays(3),
            'date_fin'        => today()->subDay(),
            'statut'          => StatutReservation::Terminee,
            'prix_total'      => 370,
            'date_expiration' => now()->addHours(48),
        ]);

        Reservation::create([
            'client_id'       => $client->id,
            'annonce_id'      => $annonce->id,
            'date_debut'      => today()->addDays(3),
            'date_fin'        => today()->addDays(5),
            'statut'          => StatutReservation::Confirmee,
            'prix_total'      => 100,
            'date_expiration' => now()->addHours(48),
        ]);

        Paiement::create([
            'reservation_id'    => $payee->id,
            'annonce_id'        => $annonce->id,
            'type'              => 'location',
            'montant'           => 370,
            'commission'        => 37,
            'net_partenaire'    => 333,
            'montant_rembourse' => 0,
            'statut'            => 'paye',
            'reference'         => 'PAY-TEST-DASH',
            'date_paiement'     => now(),
        ]);

        $this->actingAs($admin)->withSession(['2fa_verifie' => true])
            ->get(route('admin.tableau'))
            ->assertOk()
            ->assertSee('Commissions du mois')
            ->assertSee('37 MAD')
            ->assertSee('370 MAD')
            ->assertViewHas('nbAPayer', 1)
            ->assertViewHas('nbTerminees', 1);
    }

    public function test_non_admin_ne_peut_pas_voir_le_tableau_de_bord(): void
    {
        $client = Utilisateur::factory()->create();

        $this->actingAs($client)->withSession(['2fa_verifie' => true])
            ->get(route('admin.tableau'))
            ->assertForbidden();
    }
}