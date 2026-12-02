<?php

namespace Database\Factories;

use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Utilisateur>
 */
class UtilisateurFactory extends Factory
{
    protected $model = Utilisateur::class;

    public function definition(): array
    {
        return [
            'nom'            => fake()->lastName(),
            'prenom'         => fake()->firstName(),
            'surnom'         => fake()->unique()->userName(),
            'email'          => fake()->unique()->safeEmail(),
            'password'       => 'password',   // haché automatiquement par le cast 'hashed'
                        'telephone'      => fake()->numerify('06########'),
            'ville'          => fake()->city(),
            'est_partenaire' => false,
            'est_admin'      => false,
        ];
    }

    public function partenaire(): static
    {
        return $this->state(fn () => ['est_partenaire' => true]);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['est_admin' => true]);
    }
}