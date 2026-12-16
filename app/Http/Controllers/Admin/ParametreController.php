<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateParametresRequest;
use App\Models\Categorie;
use App\Models\Parametre;
use App\Models\TarifPremium;
use Illuminate\Http\Request;

class ParametreController extends Controller
{
    public function edit()
    {
        $valeurs = [];
        foreach (Parametre::DEFINITIONS as $cle => $def) {
            $valeurs[$cle] = Parametre::valeur($cle);
        }

        return view('admin.parametres', [
            'definitions' => Parametre::DEFINITIONS,
            'valeurs' => $valeurs,
            'categories' => Categorie::orderByRaw('COALESCE(parent_id, id)')
                ->orderByRaw('parent_id IS NOT NULL')
                ->orderBy('nom')
                ->get(),
            'tarifs' => TarifPremium::all()->keyBy(fn ($t) => $t->categorie_id.'-'.$t->jours),
        ]);
    }

    public function update(UpdateParametresRequest $request)
    {
        foreach ($request->validated() as $cle => $valeur) {
            Parametre::definir($cle, (int) $valeur);
        }

        return redirect()->route('admin.parametres.edit')
            ->with('succes', 'Paramètres enregistrés. Ils s’appliquent aux nouvelles réservations.');
    }

    public function updateTarif(Request $request, Categorie $categorie)
    {
        $request->validateWithBag(
            'tarif_'.$categorie->id,
            [
                'prix' => ['required', 'array'],
                'prix.*' => ['nullable', 'integer', 'min:1', 'max:10000'],
            ],
            ['prix.*' => 'Entre 1 et 10000.']
        );

        $prix = $request->input('prix');

        foreach ([7, 15, 30] as $jours) {
            if (! array_key_exists($jours, $prix)) {
                continue;
            }

            $cles = ['categorie_id' => $categorie->id, 'jours' => $jours];

            if ($prix[$jours] === null || $prix[$jours] === '') {
                TarifPremium::where($cles)->delete();
            } else {
                TarifPremium::updateOrCreate($cles, ['prix' => (int) $prix[$jours]]);
            }
        }

        return redirect()->to(route('admin.parametres.edit').'#tarifs')
            ->with('succes', 'Tarifs enregistrés pour '.$categorie->nom.'.');
    }
}