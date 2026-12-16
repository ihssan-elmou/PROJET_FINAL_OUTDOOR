<?php

namespace Tests\Feature;

use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RechercheDisponibiliteTest extends TestCase
{
    use RefreshDatabase;

    private function reserver(Annonce $annonce, StatutReservation $statut): void
    {
        Reservation::create([
            'client_id'       => Utilisateur::factory()->create()->id,
            'annonce_id'      => $annonce->id,
            'date_debut'      => today()->addDays(10),
            'date_fin'        => today()->addDays(12),
            'statut'          => $statut,
            'prix_total'      => 100,
            'date_expiration' => now()->addHours(48),
        ]);
    }

    private function chercher()
    {
        return $this->get(route('annonces.index', [
            'date_debut' => today()->addDays(11)->toDateString(),
            'date_fin'   => today()->addDays(13)->toDateString(),
        ]));
    }

        public function test_annonce_en_attente_de_confirmation_n_apparait_pas(): void
    {
        $libre = Annonce::factory()->create(['titre' => 'Annonce libre test']);
        $attente = Annonce::factory()->create(['titre' => 'Annonce attente test']);
        $this->reserver($attente, StatutReservation::EnAttente);

        $this->chercher()
            ->assertOk()
            ->assertSee('Annonce libre test')
            ->assertDontSee('Annonce attente test');
    }

    public function test_annonce_confirmee_reste_affichee(): void
    {
        $annonce = Annonce::factory()->create(['titre' => 'Annonce confirmee test']);
        $this->reserver($annonce, StatutReservation::Confirmee);

        $this->chercher()->assertSee('Annonce confirmee test');
    }

    public function test_une_demande_expiree_ne_masque_plus_l_annonce(): void
    {
        $annonce = Annonce::factory()->create(['titre' => 'Annonce redevenue libre']);
        $this->reserver($annonce, StatutReservation::Expiree);

        $this->chercher()->assertSee('Annonce redevenue libre');
    }
}