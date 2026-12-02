<?php

namespace Database\Factories;

use App\Models\Annonce;
use App\Models\Categorie;
use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Factories\Factory;

class AnnonceFactory extends Factory
{
    protected $model = Annonce::class;

    public function definition(): array
    {
        $villes = [
            'Tétouan'     => [35.5785, -5.3684],
            'Tanger'      => [35.7595, -5.8340],
            'Chefchaouen' => [35.1688, -5.2636],
            'Martil'      => [35.6167, -5.2750],
        ];
        $ville = $this->faker->randomElement(array_keys($villes));
        [$lat, $lng] = $villes[$ville];

        return [
            'partenaire_id'      => Utilisateur::factory(),
            'categorie_id'       => Categorie::inRandomOrder()->value('id') ?? Categorie::factory(),
            'titre'              => $this->faker->sentence(3),
            'description'        => $this->faker->paragraph(),
            'prix_jour'          => $this->faker->randomFloat(2, 20, 400),
            'ville'              => $ville,
            'latitude'           => round($lat + $this->faker->randomFloat(4, -0.02, 0.02), 6),
            'longitude'          => round($lng + $this->faker->randomFloat(4, -0.02, 0.02), 6),
            'date_dispo'         => now()->toDateString(),
            'date_fin_dispo'     => now()->addMonths(6)->toDateString(),
            'capacite'           => $this->faker->numberBetween(1, 6),
            'saison'             => $this->faker->randomElement(['toutes_saisons', 'ete', 'hiver']),
            'poids_kg'           => $this->faker->randomFloat(2, 0.5, 30),
            'caution'            => $this->faker->randomElement([0, 50, 100, 200]),
            'livraison_possible' => $this->faker->boolean(),
            'frais_livraison'    => $this->faker->randomElement([0, 20, 40]),
            'premium_debut'      => null,
            'premium_fin'        => null,
            'archivee'           => false,
        ];
    }

    public function premium(): static
    {
        return $this->state(fn () => [
            'premium_debut' => now()->toDateString(),
            'premium_fin'   => now()->addDays(15)->toDateString(),
        ]);
    }
}