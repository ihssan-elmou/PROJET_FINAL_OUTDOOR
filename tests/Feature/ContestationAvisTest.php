<?php

namespace Tests\Feature;

use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\ContestationAvis;
use App\Models\Evaluation;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContestationAvisTest extends TestCase
{
    use RefreshDatabase;

    private function avis(bool $visible = true): Evaluation
    {
        $annonce = Annonce::factory()->create();
        $client = Utilisateur::factory()->create();
        $r = Reservation::create([
            'client_id'       => $client->id,
            'annonce_id'      => $annonce->id,
            'date_debut'      => today()->subDays(5),
            'date_fin'        => today()->subDays(3),
            'statut'          => StatutReservation::Terminee,
            'prix_total'      => 100,
            'date_expiration' => now()->addHours(48),
        ]);

        return Evaluation::create([
            'reservation_id' => $r->id,
            'auteur_id'      => $client->id,
            'cible'          => 'objet',
            'note'           => 1,
            'visible'        => $visible,
            'date_reponse'   => now(),
        ]);
    }

        private function contester(Utilisateur $user, Evaluation $avis, ?string $motif = null)
    {
        $motif ??= array_key_first(ContestationAvis::MOTIFS);

        return $this->actingAs($user)
            ->withSession(['2fa_verifie' => true])
            ->post(route('evaluations.contester', $avis), ['motif' => $motif]);
    }

    private function partenaire(Evaluation $avis): Utilisateur
    {
        return Utilisateur::find($avis->reservation->annonce->partenaire_id);
    }

    public function test_le_partenaire_conteste_un_avis_publie(): void
    {
                $avis = $this->avis();

        $this->contester($this->partenaire($avis), $avis)->assertRedirect();

        $this->assertDatabaseHas('contestations_avis', [
            'evaluation_id' => $avis->id,
            'motif'         => array_key_first(ContestationAvis::MOTIFS),
            'statut'        => 'ouverte',
        ]);
    }

    public function test_un_utilisateur_non_concerne_recoit_403(): void
    {
        $avis = $this->avis();

        $this->contester(Utilisateur::factory()->create(), $avis)->assertForbidden();

        $this->assertSame(0, ContestationAvis::count());
    }

    public function test_une_seule_contestation_par_avis(): void
    {
        $avis = $this->avis();
        $partenaire = $this->partenaire($avis);

        $this->contester($partenaire, $avis);
        $this->contester($partenaire, $avis);

        $this->assertSame(1, ContestationAvis::count());
    }

    public function test_un_avis_non_publie_ne_peut_pas_etre_conteste(): void
    {
        $avis = $this->avis(false);

        $this->contester($this->partenaire($avis), $avis);

        $this->assertSame(0, ContestationAvis::count());
    }

    public function test_motif_hors_liste_refuse(): void
    {
        $avis = $this->avis();

        $this->contester($this->partenaire($avis), $avis, 'ecrit-libre')->assertSessionHasErrors('motif');

        $this->assertSame(0, ContestationAvis::count());
    }
}