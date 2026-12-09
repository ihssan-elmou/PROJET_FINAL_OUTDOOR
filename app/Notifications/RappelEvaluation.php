<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RappelEvaluation extends Notification
{
    use Queueable;

    public function __construct(public Reservation $reservation, public bool $relance = false)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $titre = $this->reservation->annonce->titre;

        return (new MailMessage)
            ->subject($this->relance ? 'Rappel : votre avis nous intéresse' : 'Donnez votre avis sur votre location')
            ->greeting('Bonjour ' . ($notifiable->prenom ?? '') . ',')
            ->line($this->relance
                ? "Vous n'avez pas encore donné votre avis sur la location « {$titre} »."
                : "Votre location « {$titre} » est terminée.")
            ->line('Votre avis aide les autres membres et sera publié dès que les deux parties auront évalué, ou au bout de quelques jours.')
            ->action('Donner mon avis', route('evaluations.create', $this->reservation));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'reservation_id' => $this->reservation->id,
            'relance'        => $this->relance,
        ];
    }
}