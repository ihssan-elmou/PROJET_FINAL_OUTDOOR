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

                // Comptes supplémentaires pour la démonstration
        Utilisateur::factory()->create([
            'nom' => 'Client', 'prenom' => 'Bloque', 'surnom' => 'client_bloque',
            'email' => 'client.bloque@example.com',
            'reservations_bloquees_jusqua' => now()->addDays(10),
        ]);

        $suspendu = Utilisateur::factory()->create([
            'nom' => 'Client', 'prenom' => 'Suspendu', 'surnom' => 'client_suspendu',
            'email' => 'client.suspendu@example.com',
        ]);
        $suspendu->statut = 'suspendu';
        $suspendu->save();

        Utilisateur::factory()->partenaire()->create([
            'nom' => 'Partenaire', 'prenom' => 'Deux', 'surnom' => 'partenaire_deux',
            'email' => 'partenaire2@example.com',
        ]);

        Utilisateur::factory()->create([
            'nom' => 'Client', 'prenom' => 'Deux', 'surnom' => 'client_deux',
            'email' => 'client2@example.com',
        ]);
    }


}
