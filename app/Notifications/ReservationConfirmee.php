<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Utilisateur;

class ReservationConfirmee extends Notification
{
    public function __construct(public Reservation $reservation) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $r = $this->reservation;

        return (new MailMessage)
            ->subject('Réservation confirmée')
            ->greeting('Bonjour ' . $notifiable->surnom . ',')
            ->line("Votre réservation de « {$r->annonce->titre} » est confirmée.")
            ->line("Du {$r->date_debut->format('d/m/Y')} au {$r->date_fin->format('d/m/Y')}.")
            ->action('Mes réservations', route('reservations.index'));
    }
}