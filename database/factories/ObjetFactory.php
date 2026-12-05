<?php

namespace Database\Factories;

use App\Models\Categorie;
use App\Models\Objet;
use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Factories\Factory;

class ObjetFactory extends Factory
{
    protected $model = Objet::class;

    public function definition(): array
    {
        return [
            'proprietaire_id' => Utilisateur::factory()->partenaire(),
            'categorie_id'    => Categorie::inRandomOrder()->value('id') ?? Categorie::factory(),
            'libelle'         => $this->faker->words(3, true),
            'marque'          => $this->faker->randomElement(['Quechua', 'Decathlon', 'Coleman', 'Wanderfull']),
            'modele'          => strtoupper($this->faker->bothify('??-###')),
            'description'     => $this->faker->paragraph(),
            'etat'            => $this->faker->randomElement(['neuf', 'bon', 'usé']),
            'capacite'        => $this->faker->numberBetween(1, 6),
            'saison'          => $this->faker->randomElement(['toutes_saisons', 'ete', 'hiver']),
            'poids_kg'        => $this->faker->randomFloat(2, 0.5, 30),
            'archive'         => false,
        ];
    }
}