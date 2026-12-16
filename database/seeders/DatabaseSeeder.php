<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategorieSeeder::class,
            UtilisateurSeeder::class,
            AnnonceSeeder::class,
            ReservationSeeder::class,
            EvaluationSeeder::class,
            DemoSeeder::class,
        ]);
    }
}