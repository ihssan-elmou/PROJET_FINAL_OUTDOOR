<?php

namespace App\Notifications;

use App\Models\ContestationAvis;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContestationAvisTraitee extends Notification
{
    public function __construct(public ContestationAvis $contestation)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $acceptee = $this->contestation->statut === 'acceptee';

        return (new MailMessage)
            ->subject('Décision sur votre contestation d\'avis')
            ->greeting('Bonjour '.$notifiable->prenom.',')
            ->line($acceptee
                ? 'Votre contestation a été acceptée : l\'avis a été masqué.'
                : 'Votre contestation a été examinée : l\'avis est conservé.')
            ->line('Motif de la décision : '.$this->contestation->reponse_admin);
    }
}