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

        return view('disponibilites.edit', [
            'annonce' => $annonce,
            'jours'   => Disponibilite::JOURS,
            'choisis' => $annonce->disponibilites->pluck('jour_semaine')->all(),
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

        return back()->with('succes', 'Disponibilités enregistrées.');
    }
}