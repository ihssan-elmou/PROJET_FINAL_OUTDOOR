<?php

namespace Database\Seeders;

use App\Models\Categorie;
use Illuminate\Database\Seeder;

class CategorieSeeder extends Seeder
{
    public function run(): void
    {
        $parent = Categorie::firstOrCreate(['nom' => 'Camping, Bivouac & Caravaning']);

        $sousCategories = [
            'Tentes',
            'Couchage',
            'Cuisine',
            'Éclairage et énergie',
            'Mobilier',
            'Caravaning',
            'Randonnée et bivouac',
        ];

        foreach ($sousCategories as $nom) {
            Categorie::firstOrCreate(['nom' => $nom], ['parent_id' => $parent->id]);
        }
    }
}