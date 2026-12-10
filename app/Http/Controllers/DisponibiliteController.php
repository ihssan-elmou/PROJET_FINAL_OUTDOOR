<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\Disponibilite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DisponibiliteController extends Controller
{
   
    public function edit(Annonce $annonce)
    {
        Gate::authorize('update', $annonce);

        $annonce->load('disponibilites');

        return view('partenaire.disponibilites', [
            'annonce' => $annonce,
            'jours'   => Disponibilite::JOURS,                                   // [1 => 'Lundi', ... 7 => 'Dimanche']
            'choisis' => $annonce->disponibilites->pluck('jour_semaine')->all(), // jours cochés
        ]);
    }

    public function update(Request $request, Annonce $annonce)
    {
        Gate::authorize('update', $annonce);

        $v = $request->validate([
            'jours'   => ['nullable', 'array'],
            'jours.*' => ['integer', 'between:1,7', 'distinct'],
        ]);

        DB::transaction(function () use ($annonce, $v) {
            $annonce->disponibilites()->delete();
            $annonce->disponibilites()->createMany(
                array_map(fn ($j) => ['jour_semaine' => (int) $j], $v['jours'] ?? [])
            );
        });

        return redirect()
            ->route('disponibilites.edit', $annonce)
            ->with('succes', empty($v['jours'])
                ? 'Aucun jour coché : l\'annonce est disponible tous les jours.'
                : 'Disponibilités enregistrées.');
    }
}