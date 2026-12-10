<?php

namespace App\Http\Controllers;

use App\Models\Notification;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = Notification::where('utilisateur_id', auth()->id())
            ->orderByDesc('date_envoi')
            ->orderByDesc('id')
            ->paginate(15);

        $nbNonLues = Notification::where('utilisateur_id', auth()->id())
            ->where('lue', false)
            ->count();

        return view('notifications.index', compact('notifications', 'nbNonLues'));
    }
        /** Nombre de notifications non lues, pour la mise à jour automatique de la cloche (AJAX). */
    public function compteur()
    {
        $nombre = Notification::where('utilisateur_id', auth()->id())
            ->where('lue', false)
            ->count();

        return response()->json(['nombre' => $nombre]);
    }

    public function lire(Notification $notification)
    {
        // Chacun ne marque que SES notifications, même s'il devine un identifiant dans l'URL
        abort_unless((int) $notification->utilisateur_id === (int) auth()->id(), 403);

        $notification->update(['lue' => true]);

        return back();
    }

    public function toutLire()
    {
        Notification::where('utilisateur_id', auth()->id())
            ->where('lue', false)
            ->update(['lue' => true]);

        return back();
    }
}