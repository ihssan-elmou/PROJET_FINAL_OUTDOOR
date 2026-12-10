<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateParametresRequest;
use App\Models\Parametre;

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
}