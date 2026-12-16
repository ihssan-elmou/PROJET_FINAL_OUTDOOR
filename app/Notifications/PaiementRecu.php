<?php

namespace App\Notifications;

use App\Models\Paiement;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaiementRecu extends Notification
{
    use Queueable;

    public function __construct(public Paiement $paiement) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

        public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Paiement reçu')
            ->greeting('Bonjour ' . $notifiable->surnom . ',')
            ->line('Votre paiement de ' . number_format($this->paiement->montant, 2, ',', ' ') . ' MAD a bien été reçu.')
            ->line("Référence : {$this->paiement->reference}")
            ->action('Mes réservations', route('reservations.index'))
            ->salutation(new \Illuminate\Support\HtmlString("Cordialement,<br>L'équipe Outdoor"));
    }
}