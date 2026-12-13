<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMessageRequest;
use App\Models\Annonce;
use App\Models\Message;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use App\Enums\StatutReservation;
use App\Models\Reservation;

class MessageController extends Controller
{
    /**
     * Afficher les conversations du client ou du partenaire.
     */
    public function index()
    {
        $utilisateur = auth()->user();

        $estEspacePartenaire = request()->routeIs('partenaire.messages');

        $requete = Message::query();

        if ($estEspacePartenaire) {
            // Messages concernant les annonces du partenaire.
            $requete->whereHas('annonce.objet', function ($query) use ($utilisateur) {
                $query->where('proprietaire_id', $utilisateur->id);
            });
        } else {
            // Conversations du client.
            $requete->where('client_id', $utilisateur->id);
        }

        $messages = $requete
            ->with([
                'annonce.objet',
                'annonce.partenaire',
                'client',
                'expediteur',
            ])
            ->orderByDesc('date_envoi')
            ->get();

        // Regrouper les messages par annonce et par client.
        $conversations = $messages
            ->groupBy(function ($message) {
                return $message->annonce_id . '-' . $message->client_id;
            })
            ->map(function ($groupe) use ($utilisateur) {

                $dernierMessage = $groupe->first();

                return (object) [
                    'annonce' => $dernierMessage->annonce,
                    'client' => $dernierMessage->client,
                    'dernier_message' => $dernierMessage,

                    'non_lus' => $groupe
                        ->where('lu', false)
                        ->where('expediteur_id', '!=', $utilisateur->id)
                        ->count(),

                    'nombre_messages' => $groupe->count(),
                ];
            });

        // Initialiser la conversation sélectionnée.
        $annonce = null;
        $client = null;
        $messagesSelectionnes = collect();

        if (request()->filled('annonce') && request()->filled('client')) {

            $annonce = Annonce::with(['objet', 'partenaire'])
                ->findOrFail(request('annonce'));

            $client = Utilisateur::findOrFail(request('client'));

            $proprietaireId = $annonce->objet?->proprietaire_id;

            abort_if(!$proprietaireId, 404);

            $estClient = (int) $utilisateur->id === (int) $client->id;
            $estProprietaire = (int) $utilisateur->id === (int) $proprietaireId;

            abort_if(
                (int) $client->id === (int) $proprietaireId,
                404
            );

            // Vérifier l'espace utilisé.
            if ($estEspacePartenaire) {
                abort_unless($estProprietaire, 403);
            } else {
                abort_unless($estClient, 403);
            }

            $conversationExiste = Message::where('annonce_id', $annonce->id)
                ->where('client_id', $client->id)
                ->exists();

            if ($estEspacePartenaire) {
                abort_unless($conversationExiste || $this->peutContacterClient($annonce, $client), 404);
            }

            // Marquer les messages reçus comme lus.
            Message::where('annonce_id', $annonce->id)
                ->where('client_id', $client->id)
                ->where('expediteur_id', '!=', $utilisateur->id)
                ->where('lu', false)
                ->update(['lu' => true]);

            $messagesSelectionnes = Message::where('annonce_id', $annonce->id)
                ->where('client_id', $client->id)
                ->with('expediteur')
                ->orderBy('date_envoi')
                ->get();
        }

        return view('messages.index', compact(
            'conversations',
            'annonce',
            'client',
            'messagesSelectionnes'
        ));
    }

    /**
     * Démarrer une conversation depuis une annonce.
     */
    public function demarrer(Annonce $annonce)
    {
        $utilisateur = auth()->user();

        $annonce->load('objet');

        $proprietaireId = $annonce->objet?->proprietaire_id;

        abort_if(
            !$proprietaireId ||
            (int) $proprietaireId === (int) $utilisateur->id,
            403
        );

        return redirect()->route('messages.index', [
            'annonce' => $annonce->id,
            'client' => $utilisateur->id,
        ]);
    }

    /**
     * Afficher une conversation.
     */
    public function show(Annonce $annonce, Utilisateur $client)
    {
        return redirect()->route('messages.index', [
            'annonce' => $annonce->id,
            'client' => $client->id,
        ]);
    }

    /**
     * Envoyer un message.
     * AJAX : retourne du JSON sans recharger la page.
     * Classique : conserve la redirection.
     */
    public function store(
        StoreMessageRequest $request,
        Annonce $annonce,
        Utilisateur $client
    ) {
        $utilisateur = auth()->user();

        $annonce->load('objet');

        $proprietaireId = $annonce->objet?->proprietaire_id;

        abort_if(!$proprietaireId, 404);

        $estClient = (int) $utilisateur->id === (int) $client->id;
        $estProprietaire = (int) $utilisateur->id === (int) $proprietaireId;

        abort_unless($estClient || $estProprietaire, 403);

        abort_if(
            (int) $client->id === (int) $proprietaireId,
            404
        );

        $estEspacePartenaire = request()->routeIs('partenaire.messages.store');

        if ($estEspacePartenaire) {
            abort_unless($estProprietaire, 403);
        } else {
            abort_unless($estClient, 403);
        }

        // Le partenaire ne peut répondre qu'à une conversation existante.
        if ($estProprietaire) {
            $conversationExiste = Message::where('annonce_id', $annonce->id)
                ->where('client_id', $client->id)
                ->exists();

            abort_unless($conversationExiste || $this->peutContacterClient($annonce, $client), 404);
        }

        // Enregistrer le message.
        $message = Message::create([
            'annonce_id' => $annonce->id,
            'client_id' => $client->id,
            'expediteur_id' => $utilisateur->id,
            'contenu' => $request->validated('contenu'),
            'date_envoi' => now(),
            'lu' => false,
        ]);

        // Réponse AJAX.
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => [
                    'id' => $message->id,
                    'contenu' => $message->contenu,
                    'heure' => $message->date_envoi->format('H:i'),
                    'expediteur_id' => $message->expediteur_id,
                ],
            ]);
        }

        // Redirection classique.
        if ($estEspacePartenaire) {
            return redirect()->route('partenaire.messages', [
                'annonce' => $annonce->id,
                'client' => $client->id,
            ])->with('success', 'Votre message a été envoyé.');
        }

        return redirect()->route('messages.index', [
            'annonce' => $annonce->id,
            'client' => $client->id,
        ])->with('success', 'Votre message a été envoyé.');
    }


    private function peutContacterClient(Annonce $annonce, Utilisateur $client): bool
{
    return Reservation::where('annonce_id', $annonce->id)
        ->where('client_id', $client->id)
        ->whereIn('statut', [StatutReservation::Confirmee, StatutReservation::Terminee])
        ->exists();
}

    /**
     * Compteur AJAX des messages non lus côté client.
     */
    /**
 * Compteur AJAX des messages non lus côté client.
 */
public function compteur()
{
    $utilisateurId = auth()->id();

    $nbMessagesNonLus = Message::where('client_id', $utilisateurId)
        ->where('expediteur_id', '!=', $utilisateurId)
        ->where('lu', false)
        ->count();

    return response()->json([
        'nombre' => $nbMessagesNonLus,
    ]);
}

    /**
 * Compter les messages non lus reçus par le partenaire.
 */
public function compteurPartenaire()
{
    $utilisateurId = auth()->id();

    $nbMessagesNonLus = Message::where('lu', false)
        ->where('expediteur_id', '!=', $utilisateurId)
        ->whereHas('annonce.objet', function ($query) use ($utilisateurId) {
            $query->where('proprietaire_id', $utilisateurId);
        })
        ->count();

    return response()->json([
        'nombre' => $nbMessagesNonLus,
    ]);
}
    /**
     * Récupérer les nouveaux messages d'une conversation.
     */
    public function nouveauxMessages(
        Request $request,
        Annonce $annonce,
        Utilisateur $client
    ) {
        $utilisateur = auth()->user();

        $annonce->load('objet');

        $proprietaireId = $annonce->objet?->proprietaire_id;

        abort_if(!$proprietaireId, 404);

        $estClient = (int) $utilisateur->id === (int) $client->id;
        $estProprietaire = (int) $utilisateur->id === (int) $proprietaireId;

        abort_unless($estClient || $estProprietaire, 403);

        // Vérifier que la conversation existe.
        $conversationExiste = Message::where('annonce_id', $annonce->id)
        ->where('client_id', $client->id)
        ->exists();
        abort_unless(
        $conversationExiste || ($estProprietaire && $this->peutContacterClient($annonce, $client)),
        404
        );

        $dernierId = (int) $request->query('dernier_id', 0);

        $messages = Message::where('annonce_id', $annonce->id)
            ->where('client_id', $client->id)
            ->where('id', '>', $dernierId)
            ->with('expediteur')
            ->orderBy('id')
            ->get();

        // Marquer comme lus uniquement les messages reçus.
        Message::where('annonce_id', $annonce->id)
            ->where('client_id', $client->id)
            ->where('expediteur_id', '!=', $utilisateur->id)
            ->where('lu', false)
            ->update(['lu' => true]);

        return response()->json([
            'messages' => $messages->map(function ($message) {
                return [
                    'id' => $message->id,
                    'contenu' => $message->contenu,
                    'heure' => $message->date_envoi?->format('H:i'),
                    'expediteur_id' => $message->expediteur_id,
                ];
            }),
        ]);
    }
}
