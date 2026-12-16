<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RappelReservation extends Notification
{
    use Queueable;

    public function __construct(public Reservation $reservation, public bool $pourPartenaire = false)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $r = $this->reservation;
        $titre = $r->annonce->titre;

        return (new MailMessage)
            ->subject('Rappel : votre location commence bientôt')
            ->greeting('Bonjour ' . ($notifiable->prenom ?? '') . ',')
            ->line($this->pourPartenaire
                ? "La location de « {$titre} » commence le " . $r->date_debut->format('d/m/Y') . '. Préparez votre objet.'
                : "Votre location « {$titre} » commence le " . $r->date_debut->format('d/m/Y') . '.')
            ->action('Voir mes réservations', route('reservations.index'));
    }

    public function toArray(object $notifiable): array
    {
        return ['reservation_id' => $this->reservation->id];
    }
}