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
    $filtre = request('statut', 'en_attente');

    $filtresAutorises = [
        'en_attente',
        'confirmee',
        'en_cours',
        'terminee',
    ];

    if (! in_array($filtre, $filtresAutorises, true)) {
        $filtre = 'en_attente';
    }

    $requete = $this->reservationsDeMoi()
       ->with([
    'annonce',
    'client',
    'reclamations' => function ($query) {
    $query->where('auteur_id', auth()->id())
          ->where('espace_auteur', 'partenaire');
},
]);

    switch ($filtre) {
        case 'en_attente':
            $requete->enAttente();
            break;

        case 'confirmee':
            $requete
                ->where('statut', StatutReservation::Confirmee)
                ->whereDate('date_debut', '>', today());
            break;

        case 'en_cours':
            $requete
                ->where('statut', StatutReservation::Confirmee)
                ->whereDate('date_debut', '<=', today())
                ->whereDate('date_fin', '>=', today());
            break;

        case 'terminee':
            $requete->where('statut', StatutReservation::Terminee);
            break;
    }

    $reservations = $requete
        ->orderBy('date_debut')
        ->paginate(10)
        ->withQueryString();

    $nbEnAttente = $this->reservationsDeMoi()
        ->enAttente()
        ->count();

    $nbConfirmees = $this->reservationsDeMoi()
        ->where('statut', StatutReservation::Confirmee)
        ->whereDate('date_debut', '>', today())
        ->count();

    $nbEnCours = $this->reservationsDeMoi()
        ->where('statut', StatutReservation::Confirmee)
        ->whereDate('date_debut', '<=', today())
        ->whereDate('date_fin', '>=', today())
        ->count();

    $nbTerminees = $this->reservationsDeMoi()
        ->where('statut', StatutReservation::Terminee)
        ->count();

    return view('partenaire.reservations', compact(
        'reservations',
        'filtre',
        'nbEnAttente',
        'nbConfirmees',
        'nbEnCours',
        'nbTerminees'
    ));
}

    /**
     * « Fiches clients » : clients ayant une reservation confirmee ou terminee chez moi
     * (les coordonnees ne sont partagees qu'à partir de la confirmation).
     */
    public function fichesClients()
{
    $fiches = $this->reservationsDeMoi()
        ->whereIn('statut', [
            StatutReservation::Confirmee,
            StatutReservation::Terminee,
        ])
        ->selectRaw('client_id, COUNT(*) as nb_reservations, SUM(prix_total) as total_depense, MAX(date_fin) as derniere_date')
        ->groupBy('client_id')
        ->orderByDesc('derniere_date')
        ->paginate(12);

    $idsClients = $fiches->pluck('client_id');

    $clients = Utilisateur::whereIn('id', $idsClients)
        ->get()
        ->keyBy('id');

    $evaluations = \App\Models\Evaluation::whereIn(
        'reservation_id',
        $this->reservationsDeMoi()
            ->whereIn('client_id', $idsClients)
            ->whereIn('statut', [
                StatutReservation::Confirmee,
                StatutReservation::Terminee,
            ])
            ->select('id')
    )
        ->where('auteur_id', auth()->id())
        ->where('cible', 'client')
        ->where('visible', true)
        ->with('reservation:id,client_id')
        ->latest('id')
        ->get()
        ->groupBy(function ($evaluation) {
            return $evaluation->reservation->client_id;
        });

    $fiches->getCollection()->each(function ($fiche) use ($clients, $evaluations) {
        $fiche->setRelation('client', $clients->get($fiche->client_id));

        $fiche->setAttribute(
            'evaluation',
            $evaluations->get($fiche->client_id)?->first()
        );
    });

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

        $requete = $this->reservationsDeMoi()
    ->with([
        'annonce',
        'client',
       'reclamations' => function ($query) {
    $query->where('auteur_id', auth()->id())
          ->where('espace_auteur', 'partenaire');
},
    ])
    ->whereIn('statut', $filtre === 'toutes' ? $statuts : [$filtre]);

        $reservations = $requete->latest('date_fin')->paginate(15)->withQueryString();

        $revenuTotal = $this->reservationsDeMoi()->where('statut', StatutReservation::Terminee)->sum('prix_total');

        return view('partenaire.historique', compact('reservations', 'filtre', 'revenuTotal'));
    }

    /**
 * Afficher la fiche détaillée d'un client.
 */
public function ficheClient(int $client)
{
    // Récupérer uniquement les réservations de ce partenaire
    // avec ce client, confirmées ou terminées.
    $requete = $this->reservationsDeMoi()
        ->where('client_id', $client)
        ->whereIn('statut', [
            StatutReservation::Confirmee,
            StatutReservation::Terminee,
        ]);

    // Récupérer les réservations et les annonces associées.
    $reservations = (clone $requete)
        ->with(['annonce.objet'])
        ->orderByDesc('date_debut')
        ->get();

    // Empêcher l'accès à une fiche qui ne concerne pas
    // un client ayant réservé auprès du partenaire connecté.
    if ($reservations->isEmpty()) {
        abort(404);
    }

    $utilisateur = Utilisateur::findOrFail($client);

    // Statistiques du client chez ce partenaire.
    $nbReservations = $reservations->count();
    $totalDepense = $reservations->sum('prix_total');

    // Évaluations globales reçues par ce client.
$evaluations = \App\Models\Evaluation::where('cible', 'client')
    ->where('visible', true)
    ->where('masque', false)
    ->whereHas('reservation', function ($query) use ($client) {
        $query->where('client_id', $client);
    })
    ->get();

// Note moyenne et nombre d'avis.
$noteMoyenne = $evaluations->avg('note');
$nbAvis = $evaluations->count();

// Dernière évaluation publiée.
$evaluation = $evaluations->sortByDesc('id')->first();

// Nombre d'objets distincts loués.
$nbObjetsLoues = Reservation::where('client_id', $client)
    ->whereIn('statut', [
        StatutReservation::Confirmee,
        StatutReservation::Terminee,
    ])
    ->with('annonce')
    ->get()
    ->pluck('annonce.objet_id')
    ->filter()
    ->unique()
    ->count();

return view('partenaire.client-show', compact(
    'utilisateur',
    'reservations',
    'nbReservations',
    'totalDepense',
    'evaluation',
    'noteMoyenne',
    'nbAvis',
    'nbObjetsLoues'
));
}}