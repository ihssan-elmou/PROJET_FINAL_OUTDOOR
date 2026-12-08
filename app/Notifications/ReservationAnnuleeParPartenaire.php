<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationAnnuleeParPartenaire extends Notification
{
    use Queueable;

    public function __construct(public Reservation $reservation) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Votre réservation a été annulée')
            ->line("Le partenaire a annulé votre réservation du {$this->reservation->date_debut->format('d/m/Y')} au {$this->reservation->date_fin->format('d/m/Y')}.")
            ->line('Vous êtes remboursé à 100 %.')
            ->action('Mes réservations', route('reservations.index'));
    }
}