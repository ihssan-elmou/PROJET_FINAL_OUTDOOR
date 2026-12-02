<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategorieSeeder::class,    // Yassmina
            UtilisateurSeeder::class,  // Fatimazahrae
            AnnonceSeeder::class,      // Afnan
            ReservationSeeder::class,  // Ihssan
        ]);
    }
}