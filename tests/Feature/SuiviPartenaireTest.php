<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Categorie;
use App\Models\Notification;
use App\Models\Objet;
use App\Models\SuiviPartenaire;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SuiviPartenaireTest extends TestCase
{
    use RefreshDatabase;

    private function agir(Utilisateur $u)
    {
        return $this->actingAs($u)->withSession(['2fa_verifie' => true]);
    }

    /** [partenaire, annonce] : annonce à 50 MAD, Casablanca, sans livraison (frais à 0 : la colonne n'accepte pas null). */
    private function partenaireAvecAnnonce(): array
    {
        $partenaire = Utilisateur::factory()->partenaire()->create(['surnom' => 'KarimTente']);
        $objet = Objet::factory()->create(['proprietaire_id' => $partenaire->id]);
        $annonce = Annonce::factory()->create([
            'objet_id'           => $objet->id,
            'titre'              => 'Tente 4 places',
            'prix_jour'          => 50,
            'ville'              => 'Casablanca',
            'date_dispo'         => today()->addDay()->toDateString(),
            'livraison_possible' => false,
            'frais_livraison'    => 0,
        ]);

        return [$partenaire, $annonce];
    }

    private function suivre(Utilisateur $client, Utilisateur $partenaire): void
    {
        SuiviPartenaire::create(['client_id' => $client->id, 'partenaire_id' => $partenaire->id]);
    }

    /** Données du formulaire de modification (mêmes valeurs que l'annonce, sauf ce qu'on change). */
    private function donneesModification(Annonce $annonce, array $en_plus = []): array
    {
        return array_merge([
            'categorie_id' => $annonce->objet->categorie_id,
            'saison'       => 'toutes_saisons',
            'titre'        => $annonce->titre,
            'prix_jour'    => 50,
            'ville'        => 'Casablanca',
            'date_dispo'   => $annonce->date_dispo->toDateString(),
        ], $en_plus);
    }

    // ---------- Suivre / ne plus suivre ----------

    public function test_un_client_suit_puis_ne_suit_plus_un_partenaire(): void
    {
        [$partenaire] = $this->partenaireAvecAnnonce();
        $client = Utilisateur::factory()->create();

        $this->agir($client)->post(route('suivis.basculer', $partenaire))->assertSessionHas('succes');
        $this->assertDatabaseHas('suivis_partenaires', ['client_id' => $client->id, 'partenaire_id' => $partenaire->id]);

        $this->agir($client)->post(route('suivis.basculer', $partenaire))->assertSessionHas('succes');
        $this->assertDatabaseMissing('suivis_partenaires', ['client_id' => $client->id, 'partenaire_id' => $partenaire->id]);
    }

    public function test_on_ne_peut_pas_se_suivre_soi_meme(): void
    {
        [$partenaire] = $this->partenaireAvecAnnonce();

        $this->agir($partenaire)->post(route('suivis.basculer', $partenaire))->assertSessionHas('erreur');

        $this->assertSame(0, SuiviPartenaire::count());
    }

    public function test_on_ne_peut_pas_suivre_quelqu_un_qui_n_est_pas_partenaire(): void
    {
        $client = Utilisateur::factory()->create();
        $autreClient = Utilisateur::factory()->create();

        $this->agir($client)->post(route('suivis.basculer', $autreClient))->assertNotFound();
    }

    public function test_un_visiteur_est_redirige_vers_la_connexion(): void
    {
        [$partenaire] = $this->partenaireAvecAnnonce();

        $this->post(route('suivis.basculer', $partenaire))->assertRedirect(route('connexion'));
    }

    // ---------- Nouvelle annonce ----------

    public function test_une_nouvelle_annonce_previent_les_abonnes_seulement(): void
    {
        Storage::fake('public');
        $partenaire = Utilisateur::factory()->partenaire()->create(['surnom' => 'KarimTente']);
        $abonne = Utilisateur::factory()->create();
        $autre = Utilisateur::factory()->create();
        $this->suivre($abonne, $partenaire);

        $this->agir($partenaire)->post(route('annonces.store'), [
            'categorie_id' => Categorie::factory()->create()->id,
            'titre'        => 'Tente 4 places',
            'prix_jour'    => 50,
            'ville'        => 'Casablanca',
            'date_dispo'   => now()->addDay()->toDateString(),
            'saison'       => 'toutes_saisons',
            'photos'       => [UploadedFile::fake()->image('tente.jpg')],
        ])->assertRedirect(route('partenaire.tableau'));

        $message = Notification::where('utilisateur_id', $abonne->id)->value('message');
        $this->assertNotNull($message);
        $this->assertStringContainsString('KarimTente', $message);
        $this->assertStringContainsString('Tente 4 places', $message);

        $this->assertSame(0, Notification::where('utilisateur_id', $autre->id)->count());
        $this->assertSame(0, Notification::where('utilisateur_id', $partenaire->id)->count());
    }

    // ---------- Modification ----------

    public function test_une_modification_importante_previent_les_abonnes(): void
    {
        [$partenaire, $annonce] = $this->partenaireAvecAnnonce();
        $abonne = Utilisateur::factory()->create();
        $autre = Utilisateur::factory()->create();
        $this->suivre($abonne, $partenaire);

        $this->agir($partenaire)
            ->put(route('annonces.update', $annonce), $this->donneesModification($annonce, ['prix_jour' => 80]))
            ->assertRedirect(route('partenaire.tableau'));

        $message = Notification::where('utilisateur_id', $abonne->id)->value('message');
        $this->assertNotNull($message);
        $this->assertStringContainsString('le prix', $message);
        $this->assertStringNotContainsString('la caution', $message);
        $this->assertSame(0, Notification::where('utilisateur_id', $autre->id)->count());
    }

    public function test_une_modification_secondaire_ne_previent_personne(): void
    {
        [$partenaire, $annonce] = $this->partenaireAvecAnnonce();
        $abonne = Utilisateur::factory()->create();
        $this->suivre($abonne, $partenaire);

        // Seul le titre change : prix, ville, dates, caution et livraison restent identiques
        $this->agir($partenaire)
            ->put(route('annonces.update', $annonce), $this->donneesModification($annonce, ['titre' => 'Tente 4 places (neuve)']))
            ->assertRedirect(route('partenaire.tableau'));

        $this->assertSame('Tente 4 places (neuve)', $annonce->fresh()->titre);
        $this->assertSame(0, Notification::where('utilisateur_id', $abonne->id)->count());
    }

    public function test_plusieurs_changements_donnent_un_seul_message(): void
    {
        [$partenaire, $annonce] = $this->partenaireAvecAnnonce();
        $abonne = Utilisateur::factory()->create();
        $this->suivre($abonne, $partenaire);

        $this->agir($partenaire)->put(route('annonces.update', $annonce), $this->donneesModification($annonce, [
            'prix_jour' => 70,
            'ville'     => 'Rabat',
            'caution'   => 300,
        ]));

        $this->assertSame(1, Notification::where('utilisateur_id', $abonne->id)->count());
        $message = Notification::where('utilisateur_id', $abonne->id)->value('message');
        $this->assertStringContainsString('le prix', $message);
        $this->assertStringContainsString('la localisation', $message);
        $this->assertStringContainsString('la caution', $message);
    }
}