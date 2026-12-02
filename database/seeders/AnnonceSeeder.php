<?php

namespace Database\Seeders;

use App\Models\Annonce;
use App\Models\Categorie;
use App\Models\Photo;
use App\Models\Utilisateur;
use Illuminate\Database\Seeder;

class AnnonceSeeder extends Seeder
{
    public function run(): void
    {
        // Catégories (liste simple)
        $noms = ['Tentes', 'Couchage', 'Cuisine', 'Éclairage et énergie',
                 'Mobilier', 'Caravaning', 'Randonnée et bivouac'];
        foreach ($noms as $nom) {
            Categorie::firstOrCreate(['nom' => $nom]);
        }

        // 4 partenaires de test
        $partenaires = Utilisateur::factory()
            ->count(4)
            ->create(['est_partenaire' => true]);

        // 20 annonces : 16 normales + 4 premium
        $annonces = collect();

        for ($i = 0; $i < 16; $i++) {
            $annonces->push(Annonce::factory()->create([
                'partenaire_id' => $partenaires->random()->id,
            ]));
        }
        for ($i = 0; $i < 4; $i++) {
            $annonces->push(Annonce::factory()->premium()->create([
                'partenaire_id' => $partenaires->random()->id,
            ]));
        }

        // 2 à 3 photos par annonce
        foreach ($annonces as $annonce) {
            $nbPhotos = rand(2, 3);
            for ($i = 1; $i <= $nbPhotos; $i++) {
                Photo::create([
                    'annonce_id' => $annonce->id,
                    'chemin'     => 'images/seed/camping' . rand(1, 6) . '.jpg',
                ]);
            }
        }
    }
}