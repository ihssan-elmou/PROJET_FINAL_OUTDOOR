<?php

namespace App\Http\Controllers;

use App\Enums\StatutReservation;
use App\Models\Reservation;
use App\Models\Utilisateur;

/** Pages partenaire : reservations reçues, fiches clients, historique. */
class PartenaireReservationController extends Controller
{
    /** Reservations des annonces du partenaire connecte. */
    private function reservationsDeMoi()
    {
        $id = auth()->id();

        return Reservation::whereHas('annonce.objet', fn ($q) => $q->where('proprietaire_id', $id));
    }

    /** « Reservations reçues » : demandes à traiter et reservations confirmees à venir. */
    public function index()
    {
        $filtre = request('statut', 'actives');
        if (! in_array($filtre, ['actives', 'en_attente', 'confirmee'], true)) {
            $filtre = 'actives';
        }

        $requete = $this->reservationsDeMoi()->with(['annonce', 'client'])->whereDate('date_fin', '>=', today());

        match ($filtre) {
            'en_attente' => $requete->enAttente(),
            'confirmee'  => $requete->where('statut', StatutReservation::Confirmee),
            default      => $requete->where(fn ($q) => $q
                ->where('statut', StatutReservation::Confirmee)
                ->orWhere(fn ($q) => $q->enAttente())),
        };

        $reservations = $requete->orderBy('date_debut')->paginate(10)->withQueryString();

        $nbEnAttente = $this->reservationsDeMoi()->enAttente()->count();
        $nbConfirmees = $this->reservationsDeMoi()
            ->where('statut', StatutReservation::Confirmee)
            ->whereDate('date_fin', '>=', today())
            ->count();

        return view('partenaire.reservations', compact('reservations', 'filtre', 'nbEnAttente', 'nbConfirmees'));
    }

    /**
     * « Fiches clients » : clients ayant une reservation confirmee ou terminee chez moi
     * (les coordonnees ne sont partagees qu'à partir de la confirmation).
     */
    public function fichesClients()
    {
        $fiches = $this->reservationsDeMoi()
            ->whereIn('statut', [StatutReservation::Confirmee, StatutReservation::Terminee])
            ->selectRaw('client_id, COUNT(*) as nb_reservations, SUM(prix_total) as total_depense, MAX(date_fin) as derniere_date')
            ->groupBy('client_id')
            ->orderByDesc('derniere_date')
            ->paginate(12);

        $clients = Utilisateur::whereIn('id', $fiches->pluck('client_id'))->get()->keyBy('id');

        // Chaque fiche : ->client, ->nb_reservations, ->total_depense, ->derniere_date
        $fiches->getCollection()->each(fn ($f) => $f->setRelation('client', $clients->get($f->client_id)));

        return view('partenaire.fiches-clients', compact('fiches'));
    }

    /** Historique : reservations terminees, refusees, annulees ou expirees. */
    public function historique()
    {
        $filtre = request('statut', 'toutes');
        $statuts = ['terminee', 'refusee', 'annulee', 'expiree'];
        if (! in_array($filtre, [...$statuts, 'toutes'], true)) {
            $filtre = 'toutes';
        }

        $requete = $this->reservationsDeMoi()->with(['annonce', 'client'])
            ->whereIn('statut', $filtre === 'toutes' ? $statuts : [$filtre]);

        $reservations = $requete->latest('date_fin')->paginate(15)->withQueryString();

        $revenuTotal = $this->reservationsDeMoi()->where('statut', StatutReservation::Terminee)->sum('prix_total');

        return view('partenaire.historique', compact('reservations', 'filtre', 'revenuTotal'));
    }
}