<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Utilisateur;

class DemandeReservation extends Notification
{
    public function __construct(public Reservation $reservation) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $r = $this->reservation;

        // R8 : aucune coordonnée du client avant la confirmation
        return (new MailMessage)
            ->subject('Nouvelle demande de réservation')
            ->greeting('Bonjour ' . $notifiable->surnom . ',')
            ->line("Demande pour « {$r->annonce->titre} » du {$r->date_debut->format('d/m/Y')} au {$r->date_fin->format('d/m/Y')}.")
            ->line('Montant : ' . number_format($r->prix_total, 2) . ' MAD')
            ->line('Vous avez ' . \App\Models\Parametre::valeur('expiration_demande_heures') . ' h pour répondre.')
            ->action('Voir mes demandes', route('partenaire.tableau'));
    }
}