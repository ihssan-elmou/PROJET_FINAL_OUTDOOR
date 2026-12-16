<?php

namespace Tests\Feature;

use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\Objet;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FicheClientTest extends TestCase
{
    use RefreshDatabase;

    private function agir(Utilisateur $u)
    {
        return $this->actingAs($u)->withSession(['2fa_verifie' => true]);
    }

    private function annoncePour(Utilisateur $partenaire): Annonce
    {
        $objet = Objet::factory()->create(['proprietaire_id' => $partenaire->id]);

        return Annonce::factory()->create(['objet_id' => $objet->id]);
    }

    private function reservation(Annonce $annonce, Utilisateur $client, StatutReservation $statut, int $prix = 100): Reservation
    {
        return Reservation::create([
            'client_id'       => $client->id,
            'annonce_id'      => $annonce->id,
            'date_debut'      => today()->addDays(10),
            'date_fin'        => today()->addDays(11),
            'statut'          => $statut,
            'prix_total'      => $prix,
            'date_expiration' => now()->addHours(48),
        ]);
    }

    public function test_la_liste_ne_montre_que_mes_clients_confirmes_ou_termines(): void
    {
        $p = Utilisateur::factory()->partenaire()->create();
        $moi = $this->annoncePour($p);
        $autre = $this->annoncePour(Utilisateur::factory()->partenaire()->create());

                $client = Utilisateur::factory()->create(['surnom' => 'karim.test']);
        $enAttente = Utilisateur::factory()->create(['surnom' => 'sofia.test']);
        $chezAutre = Utilisateur::factory()->create(['surnom' => 'youssef.test']);

        $this->reservation($moi, $client, StatutReservation::Confirmee);
        $this->reservation($moi, $enAttente, StatutReservation::EnAttente);
        $this->reservation($autre, $chezAutre, StatutReservation::Confirmee);

        $this->agir($p)->get(route('partenaire.fiches-clients'))
            ->assertOk()
             ->assertSee('karim.test')
            ->assertDontSee('sofia.test')
            ->assertDontSee('youssef.test');
    }

    public function test_la_fiche_detaillee_est_visible_pour_mon_client(): void
    {
        $p = Utilisateur::factory()->partenaire()->create();
        $client = Utilisateur::factory()->create();
        $this->reservation($this->annoncePour($p), $client, StatutReservation::Terminee, 250);

        $this->agir($p)->get(route('partenaire.fiches-clients.show', $client->id))
            ->assertOk()
            ->assertViewHas('nbReservations', 1)
            ->assertViewHas('totalDepense', 250);
    }

    public function test_les_statistiques_ignorent_les_reservations_chez_d_autres_partenaires(): void
    {
        $p = Utilisateur::factory()->partenaire()->create();
        $client = Utilisateur::factory()->create();
        $autre = $this->annoncePour(Utilisateur::factory()->partenaire()->create());

        $this->reservation($this->annoncePour($p), $client, StatutReservation::Confirmee, 100);
        $this->reservation($autre, $client, StatutReservation::Confirmee, 999);

        $this->agir($p)->get(route('partenaire.fiches-clients.show', $client->id))
            ->assertViewHas('nbReservations', 1)
            ->assertViewHas('totalDepense', 100);
    }

    public function test_fiche_introuvable_sans_reservation_confirmee_chez_moi(): void
    {
        $p = Utilisateur::factory()->partenaire()->create();
        $client = Utilisateur::factory()->create();
        $moi = $this->annoncePour($p);

        // Demande seulement en attente : pas de coordonnées partagées
        $this->reservation($moi, $client, StatutReservation::EnAttente);

        $this->agir($p)->get(route('partenaire.fiches-clients.show', $client->id))->assertNotFound();
    }

    public function test_un_client_n_a_pas_acces_aux_fiches(): void
    {
        $client = Utilisateur::factory()->create();

        $this->agir($client)->get(route('partenaire.fiches-clients'))->assertForbidden();
    }
}