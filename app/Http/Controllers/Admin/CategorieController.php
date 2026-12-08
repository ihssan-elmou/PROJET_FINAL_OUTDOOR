<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categorie;
use App\Models\Objet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategorieController extends Controller
{
    public function index(): View
    {
        $categories = Categorie::whereNotNull('parent_id')
            ->withCount('annonces')
            ->orderBy('nom')
            ->get();

        return view('admin.categories', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'nom' => ['required', 'string', 'max:60', 'unique:categories,nom'],
        ]);

        $donnees['parent_id'] = Categorie::whereNull('parent_id')->value('id');
        Categorie::create($donnees);

        return back()->with('succes', 'Catégorie ajoutée.');
    }

    public function update(Request $request, Categorie $categorie): RedirectResponse
    {
        $donnees = $request->validate([
            'nom' => ['required', 'string', 'max:60', Rule::unique('categories', 'nom')->ignore($categorie->id)],
        ]);

        $categorie->update($donnees);

        return back()->with('succes', 'Catégorie modifiée.');
    }

    public function destroy(Categorie $categorie): RedirectResponse
    {
        if (Objet::where('categorie_id', $categorie->id)->exists() || $categorie->enfants()->exists()) {
            return back()->withErrors(['nom' => 'Suppression impossible : cette catégorie est utilisée.']);
        }

        $categorie->delete();

        return back()->with('succes', 'Catégorie supprimée.');
    }
}