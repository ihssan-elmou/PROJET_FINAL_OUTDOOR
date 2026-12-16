<?php

namespace Tests\Feature;

use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\Evaluation;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FicheAvisTest extends TestCase
{
    use RefreshDatabase;

    private function avis(Annonce $annonce, string $commentaire, bool $visible, int $decalage): void
    {
        $client = Utilisateur::factory()->create();
        $r = Reservation::create([
            'client_id'       => $client->id,
            'annonce_id'      => $annonce->id,
            'date_debut'      => today()->subDays(20 + $decalage * 5),
            'date_fin'        => today()->subDays(18 + $decalage * 5),
            'statut'          => StatutReservation::Terminee,
            'prix_total'      => 100,
            'date_expiration' => now()->addHours(48),
        ]);

        Evaluation::create([
            'reservation_id' => $r->id,
            'auteur_id'      => $client->id,
            'cible'          => 'objet',
            'note'           => 4,
            'commentaire'    => $commentaire,
            'visible'        => $visible,
            'date_reponse'   => now(),
        ]);
    }

    public function test_la_fiche_affiche_seulement_les_avis_publies(): void
    {
        $annonce = Annonce::factory()->create();
        $this->avis($annonce, 'Materiel tres propre', true, 0);
        $this->avis($annonce, 'Avis encore cache', false, 1);

        $this->get(route('annonces.show', $annonce))
            ->assertOk()
            ->assertSee('Materiel tres propre')
            ->assertDontSee('Avis encore cache');
    }

    public function test_la_fiche_sans_avis_affiche_pas_encore_d_avis(): void
    {
        $annonce = Annonce::factory()->create();

        $this->get(route('annonces.show', $annonce))
            ->assertOk()
            ->assertSee("Pas encore d'avis", false);
    }
}