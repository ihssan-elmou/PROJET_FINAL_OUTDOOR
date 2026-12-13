<?php

namespace Tests\Feature;

use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlocagesReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_compteur_de_blocages_commence_a_zero(): void
    {
        $client = Utilisateur::factory()->create();

        $this->assertSame(0, $client->fresh()->nb_blocages_reservation);
    }

    public function test_le_compteur_de_blocages_peut_etre_modifie(): void
    {
        $client = Utilisateur::factory()->create();
        $client->update(['nb_blocages_reservation' => 2]);

        $this->assertSame(2, $client->fresh()->nb_blocages_reservation);
    }
}