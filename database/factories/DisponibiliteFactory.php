<?php

namespace Database\Factories;

use App\Models\Annonce;
use App\Models\Disponibilite;
use Illuminate\Database\Eloquent\Factories\Factory;

class DisponibiliteFactory extends Factory
{
    protected $model = Disponibilite::class;

    public function definition(): array
    {
        return [
            'annonce_id'   => Annonce::factory(),
            'jour_semaine' => $this->faker->numberBetween(1, 7),
            'heure_debut'  => '08:00:00',
            'heure_fin'    => '20:00:00',
        ];
    }
}