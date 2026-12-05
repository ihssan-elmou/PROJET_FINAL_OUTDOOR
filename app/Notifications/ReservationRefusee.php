<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;


class ReservationRefusee extends Notification
{
    public function __construct(public Reservation $reservation) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $r = $this->reservation;

        return (new MailMessage)
            ->subject('Votre demande de réservation a été refusée')
            ->greeting('Bonjour ' . $notifiable->surnom . ',')
            ->line("Le partenaire n'a pas pu accepter votre demande pour « {$r->annonce->titre} ».")
            ->line('Période : du ' . $r->date_debut->format('d/m/Y') . ' au ' . $r->date_fin->format('d/m/Y') . '.')
            ->line("Vous n'avez pas été débité. Vous pouvez chercher un autre objet.")
            ->action('Explorer les annonces', route('annonces.index'));
    }
}