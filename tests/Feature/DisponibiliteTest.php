<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Objet;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisponibiliteTest extends TestCase
{
    use RefreshDatabase;

    private function partenaireAvecAnnonce(): array
    {
        $partenaire = Utilisateur::factory()->partenaire()->create();
        $objet = Objet::factory()->create(['proprietaire_id' => $partenaire->id]);

        return [$partenaire, Annonce::factory()->create(['objet_id' => $objet->id])];
    }

    private function agir(Utilisateur $u)
    {
        return $this->actingAs($u)->withSession(['2fa_verifie' => true]);
    }

    public function test_le_partenaire_enregistre_ses_jours_et_les_remplace(): void
    {
        [$p, $annonce] = $this->partenaireAvecAnnonce();

        $this->agir($p)->put(route('disponibilites.update', $annonce), ['jours' => [1, 3, 6]])
            ->assertRedirect(route('disponibilites.edit', $annonce));
        $this->assertSame([1, 3, 6], $annonce->disponibilites()->orderBy('jour_semaine')->pluck('jour_semaine')->all());

        $this->agir($p)->put(route('disponibilites.update', $annonce), ['jours' => [2]]);
        $this->assertSame([2], $annonce->disponibilites()->pluck('jour_semaine')->all());
    }

    public function test_aucun_jour_coche_signifie_disponible_tous_les_jours(): void
    {
        [$p, $annonce] = $this->partenaireAvecAnnonce();
        $this->agir($p)->put(route('disponibilites.update', $annonce), ['jours' => [1]]);
        $this->agir($p)->put(route('disponibilites.update', $annonce), []);

        $this->assertSame(0, $annonce->disponibilites()->count());
        $this->assertTrue($annonce->fresh()->couvre('2026-12-14', '2026-12-20'));
    }

    public function test_couvre_refuse_une_periode_avec_un_jour_non_disponible(): void
    {
        [$p, $annonce] = $this->partenaireAvecAnnonce();
        $this->agir($p)->put(route('disponibilites.update', $annonce), ['jours' => [6, 7]]); // week-end

        $annonce = $annonce->fresh();
        $this->assertTrue($annonce->couvre('2026-12-12', '2026-12-13'));   // samedi-dimanche
        $this->assertFalse($annonce->couvre('2026-12-11', '2026-12-13'));  // vendredi inclus
    }

    public function test_jour_invalide_refuse(): void
    {
        [$p, $annonce] = $this->partenaireAvecAnnonce();

        $this->agir($p)->put(route('disponibilites.update', $annonce), ['jours' => [9]])
            ->assertSessionHasErrors('jours.0');
    }

    public function test_un_autre_partenaire_ne_peut_pas_modifier(): void
    {
        [, $annonce] = $this->partenaireAvecAnnonce();
        $autre = Utilisateur::factory()->partenaire()->create();

        $this->agir($autre)->put(route('disponibilites.update', $annonce), ['jours' => [1]])->assertForbidden();
        $this->assertSame(0, $annonce->disponibilites()->count());
    }
}