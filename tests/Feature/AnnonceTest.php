<?php

namespace Tests\Feature;

use App\Models\Categorie;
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

        $this->assertDatabaseHas('annonces', [
            'titre'         => 'Tente 4 places',
            'partenaire_id' => $partenaire->id,
        ]);
        $this->assertDatabaseCount('photos', 1);
        $this->assertCount(1, Storage::disk('public')->allFiles('annonces'));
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
}