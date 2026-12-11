<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Utilisateur;
use Illuminate\View\View;

class CompteBloqueController extends Controller
{
    public function index(): View
    {
        $comptes = Utilisateur::query()
            ->where('reservations_bloquees_jusqua', '>', now())
            ->orderBy('reservations_bloquees_jusqua')
            ->paginate(10);

        return view('admin.comptes-bloques', compact('comptes'));
    }
}