<?php

namespace Tests\Feature;

use App\Models\Parametre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParametreTest extends TestCase
{
    use RefreshDatabase;

    public function test_valeur_par_defaut_sans_enregistrement(): void
    {
        $this->assertSame(48, Parametre::valeur('expiration_demande_heures'));
    }

    public function test_valeur_modifiee_par_l_admin(): void
    {
        Parametre::definir('expiration_demande_heures', 24);

        $this->assertSame(24, Parametre::valeur('expiration_demande_heures'));
    }

    public function test_definir_deux_fois_met_a_jour(): void
    {
        Parametre::definir('avis_delai_jours', 10);
        Parametre::definir('avis_delai_jours', 5);

        $this->assertSame(5, Parametre::valeur('avis_delai_jours'));
        $this->assertSame(1, Parametre::where('cle', 'avis_delai_jours')->count());
    }
}