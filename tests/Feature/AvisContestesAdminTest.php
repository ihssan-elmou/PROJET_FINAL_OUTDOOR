<?php

namespace Tests\Feature;

use App\Enums\StatutReservation;
use App\Models\Annonce;
use App\Models\ContestationAvis;
use App\Models\Evaluation;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Notifications\AvisMasque;
use App\Notifications\ContestationAvisTraitee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;
use App\Models\EtatDesLieux;
use App\Models\Reclamation;

class AvisContestesAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Utilisateur
    {
        return Utilisateur::factory()->create(['est_admin' => true]);
    }

    private function contestation(string $commentaire = 'Avis injuste de test'): ContestationAvis
    {
        $client = Utilisateur::factory()->create();
        $annonce = Annonce::factory()->create();

        $reservation = Reservation::create([
            'client_id'       => $client->id,
            'annonce_id'      => $annonce->id,
            'date_debut'      => today()->subDays(3),
            'date_fin'        => today()->subDay(),
            'statut'          => StatutReservation::Terminee,
            'prix_total'      => 100,
            'date_expiration' => now()->addHours(48),
        ]);

        $evaluation = Evaluation::create([
            'reservation_id' => $reservation->id,
            'auteur_id'      => $client->id,
            'cible'          => 'partenaire',
            'note'           => 1,
            'commentaire'    => $commentaire,
            'visible'        => true,
        ]);

        return ContestationAvis::create([
            'evaluation_id' => $evaluation->id,
            'auteur_id'     => $annonce->partenaire_id,
            'motif'         => 'reponses_inexactes',
            'details'       => 'Le matériel était neuf.',
            'statut'        => 'ouverte',
        ]);
    }

    public function test_admin_voit_seulement_les_contestations_ouvertes(): void
    {
        $this->contestation('Avis a examiner');
        $traitee = $this->contestation('Avis deja traite');
        $traitee->update(['statut' => 'refusee']);

        $this->actingAs($this->admin())->withSession(['2fa_verifie' => true])
            ->get(route('admin.avis-contestes.index'))
            ->assertOk()
            ->assertSee('Avis a examiner')
            ->assertDontSee('Avis deja traite');
    }

    public function test_masquer_cache_l_avis_et_previent_les_deux_personnes(): void
    {
        Notification::fake();
        $contestation = $this->contestation();

        $this->actingAs($this->admin())->withSession(['2fa_verifie' => true])
            ->patch(route('admin.avis-contestes.decider', $contestation), [
                'decision' => 'masquer',
                'reponse_admin' => 'Avis hors sujet.',
            ])
            ->assertRedirect(route('admin.avis-contestes.index'));

        $evaluation = $contestation->evaluation->fresh();
        $this->assertTrue($evaluation->masque);
        $this->assertFalse($evaluation->visible);
        $this->assertSame('Avis hors sujet.', $evaluation->motif_masquage);
        $this->assertSame('acceptee', $contestation->fresh()->statut);

        Notification::assertSentTo(Utilisateur::find($contestation->auteur_id), ContestationAvisTraitee::class);
        Notification::assertSentTo(Utilisateur::find($evaluation->auteur_id), AvisMasque::class);
    }

    public function test_conserver_laisse_l_avis_visible(): void
    {
        Notification::fake();
        $contestation = $this->contestation();

        $this->actingAs($this->admin())->withSession(['2fa_verifie' => true])
            ->patch(route('admin.avis-contestes.decider', $contestation), [
                'decision' => 'conserver',
                'reponse_admin' => 'Les faits ne la confirment pas.',
            ])
            ->assertRedirect();

        $evaluation = $contestation->evaluation->fresh();
        $this->assertFalse($evaluation->masque);
        $this->assertTrue($evaluation->visible);
        $this->assertSame('refusee', $contestation->fresh()->statut);

        Notification::assertSentTo(Utilisateur::find($contestation->auteur_id), ContestationAvisTraitee::class);
        Notification::assertNotSentTo(Utilisateur::find($evaluation->auteur_id), AvisMasque::class);
    }

    public function test_le_motif_de_la_decision_est_obligatoire(): void
    {
        $contestation = $this->contestation();

        $this->actingAs($this->admin())->withSession(['2fa_verifie' => true])
            ->patch(route('admin.avis-contestes.decider', $contestation), ['decision' => 'masquer'])
            ->assertSessionHasErrorsIn('contestation_'.$contestation->id, 'reponse_admin');

        $this->assertSame('ouverte', $contestation->fresh()->statut);
        $this->assertFalse($contestation->evaluation->fresh()->masque);
    }

    public function test_la_decision_est_definitive(): void
    {
        $contestation = $this->contestation();
        $contestation->update(['statut' => 'refusee']);

        $this->actingAs($this->admin())->withSession(['2fa_verifie' => true])
            ->patch(route('admin.avis-contestes.decider', $contestation), [
                'decision' => 'masquer',
                'reponse_admin' => 'Je change d avis.',
            ]);

        $this->assertSame('refusee', $contestation->fresh()->statut);
        $this->assertFalse($contestation->evaluation->fresh()->masque);
    }

    public function test_non_admin_refuse(): void
    {
        $contestation = $this->contestation();
        $client = Utilisateur::factory()->create();

        $this->actingAs($client)->withSession(['2fa_verifie' => true])
            ->get(route('admin.avis-contestes.index'))
            ->assertForbidden();

        $this->actingAs($client)->withSession(['2fa_verifie' => true])
            ->patch(route('admin.avis-contestes.decider', $contestation), [
                'decision' => 'masquer',
                'reponse_admin' => 'Tentative.',
            ])
            ->assertForbidden();
    }
        public function test_la_page_montre_les_elements_pour_decider(): void
    {
        $contestation = $this->contestation();
        $evaluation = $contestation->evaluation;

        Evaluation::create([
            'reservation_id' => $evaluation->reservation_id,
            'auteur_id'      => $contestation->auteur_id,
            'cible'          => 'client',
            'note'           => 4,
            'commentaire'    => 'Client serieux test',
            'visible'        => true,
        ]);

        EtatDesLieux::create([
            'reservation_id' => $evaluation->reservation_id,
            'moment'         => 'retour',
            'auteur_id'      => $contestation->auteur_id,
            'endommage'      => true,
            'commentaire'    => 'Sangle cassee test',
            'reponse'        => 'desaccord',
        ]);

        Reclamation::create([
            'reservation_id'  => $evaluation->reservation_id,
            'auteur_id'       => $contestation->auteur_id,
            'espace_auteur'   => 'partenaire',
            'motif'           => 'materiel_endommage',
            'description'     => 'Description de test suffisamment longue.',
            'statut'          => 'ouverte',
            'date_creation'   => now(),
            'montant_demande' => 80,
        ]);

        $this->actingAs($this->admin())->withSession(['2fa_verifie' => true])
            ->get(route('admin.avis-contestes.index'))
            ->assertOk()
            ->assertSee('Client serieux test')
            ->assertSee('Sangle cassee test')
            ->assertSee('80 MAD demandés');
    }
}
