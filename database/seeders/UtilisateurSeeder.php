<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Utilisateur;

class UtilisateurSeeder extends Seeder
{
    public function run(): void
    {
        Utilisateur::factory()->create([
            'nom'     => 'Client',
            'prenom'  => 'Test',
            'surnom'  => 'client_test',
            'email'   => 'client@example.com',
        ]);

        Utilisateur::factory()->partenaire()->create([
            'nom'     => 'Partenaire',
            'prenom'  => 'Test',
            'surnom'  => 'partenaire_test',
            'email'   => 'partenaire@example.com',
        ]);

        Utilisateur::factory()->admin()->create([
            'nom'     => 'Admin',
            'prenom'  => 'Test',
            'surnom'  => 'admin_test',
            'email'   => 'admin@example.com',
        ]);
    }
}
