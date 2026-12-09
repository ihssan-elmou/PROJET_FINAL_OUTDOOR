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

    private function donneesValides(array $surcharge = []): array
    {
        return array_merge([
            'expiration_demande_heures' => 72,
            'annulation_tardive_jours' => 2,
            'remboursement_total_jours' => 7,
            'remboursement_partiel_jours' => 2,
            'remboursement_partiel_pct' => 50,
            'avis_delai_jours' => 7,
        ], $surcharge);
    }
}