<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Categorie;
use App\Models\Objet;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AnnonceTest extends TestCase
{
    use RefreshDatabase;

    private function donnees(array $en_plus = []): array
    {
        return array_merge([
            'categorie_id' => Categorie::factory()->create()->id,
            'titre'        => 'Tente 4 places',
            'description'  => 'Tente en bon état',
            'prix_jour'    => 50,
            'ville'        => 'Casablanca',
            'date_dispo'   => now()->addDay()->toDateString(),
            'saison'       => 'toutes_saisons',
            'photos'       => [UploadedFile::fake()->image('tente.jpg')],
        ], $en_plus);
    }

    private function donneesObjetExistant(Objet $objet): array
    {
        return [
            'objet_id'   => $objet->id,
            'titre'      => 'Location tente',
            'prix_jour'  => 40,
            'ville'      => 'Tétouan',
            'date_dispo' => now()->addDay()->toDateString(),
        ];
    }

    public function test_visiteur_est_redirige_vers_connexion(): void
    {
        $this->get(route('annonces.create'))
            ->assertRedirect(route('connexion'));
    }

    public function test_client_recoit_403(): void
    {
        $client = Utilisateur::factory()->create();

        $this->actingAs($client)
            ->withSession(['2fa_verifie' => true])
            ->get(route('annonces.create'))
            ->assertForbidden();
    }

    public function test_partenaire_sans_2fa_est_renvoye_vers_connexion(): void
    {
        $partenaire = Utilisateur::factory()->partenaire()->create();

        $this->actingAs($partenaire)
            ->get(route('annonces.create'))
            ->assertRedirect(route('connexion'));

        $this->assertGuest();
    }

    public function test_partenaire_cree_une_annonce_avec_photo(): void
    {
        Storage::fake('public');
        $partenaire = Utilisateur::factory()->partenaire()->create();

        $this->actingAs($partenaire)
            ->withSession(['2fa_verifie' => true])
            ->post(route('annonces.store'), $this->donnees())
            ->assertRedirect(route('partenaire.tableau'));

        $this->assertDatabaseHas('annonces', ['titre' => 'Tente 4 places']);
        $this->assertDatabaseHas('objets', [
            'libelle'         => 'Tente 4 places',
            'proprietaire_id' => $partenaire->id,
        ]);
        $this->assertDatabaseCount('photos', 1);
        $this->assertCount(1, Storage::disk('public')->allFiles('annonces'));
    }

    public function test_partenaire_cree_une_annonce_avec_objet_existant(): void
    {
        $partenaire = Utilisateur::factory()->partenaire()->create();
        $objet = Objet::factory()->create(['proprietaire_id' => $partenaire->id]);

        $this->actingAs($partenaire)
            ->withSession(['2fa_verifie' => true])
            ->post(route('annonces.store'), $this->donneesObjetExistant($objet))
            ->assertRedirect(route('partenaire.tableau'));

        $this->assertDatabaseCount('objets', 1);
        $this->assertDatabaseHas('annonces', ['objet_id' => $objet->id]);
    }

    public function test_objet_d_un_autre_partenaire_est_refuse(): void
    {
        $partenaire = Utilisateur::factory()->partenaire()->create();
        $objetAutre = Objet::factory()->create();

        $this->actingAs($partenaire)
            ->withSession(['2fa_verifie' => true])
            ->post(route('annonces.store'), $this->donneesObjetExistant($objetAutre))
            ->assertSessionHasErrors('objet_id');

        $this->assertDatabaseCount('annonces', 0);
    }

    public function test_photo_trop_lourde_est_refusee(): void
    {
        Storage::fake('public');
        $partenaire = Utilisateur::factory()->partenaire()->create();

        $this->actingAs($partenaire)
            ->withSession(['2fa_verifie' => true])
            ->post(route('annonces.store'), $this->donnees([
                'photos' => [UploadedFile::fake()->image('grosse.jpg')->size(3000)],
            ]))
            ->assertSessionHasErrors('photos.0');

        $this->assertDatabaseCount('annonces', 0);
    }

    public function test_partenaire_archive_son_annonce(): void
    {
        $partenaire = Utilisateur::factory()->partenaire()->create();
        $objet = Objet::factory()->create(['proprietaire_id' => $partenaire->id]);
        $annonce = Annonce::factory()->create(['objet_id' => $objet->id]);

        $this->actingAs($partenaire)
            ->withSession(['2fa_verifie' => true])
            ->delete(route('annonces.destroy', $annonce))
            ->assertRedirect(route('partenaire.tableau'));

        $this->assertDatabaseHas('annonces', ['id' => $annonce->id, 'statut' => 'indisponible']);
    }

    public function test_un_autre_partenaire_ne_peut_pas_archiver(): void
    {
        $annonce = Annonce::factory()->create();
        $intrus = Utilisateur::factory()->partenaire()->create();

        $this->actingAs($intrus)
            ->withSession(['2fa_verifie' => true])
            ->delete(route('annonces.destroy', $annonce))
            ->assertForbidden();
    }
}