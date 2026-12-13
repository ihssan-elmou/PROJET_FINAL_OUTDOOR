<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CompteSuspendu extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Votre compte Outdoor est suspendu')
            ->greeting('Bonjour ' . $notifiable->prenom . ',')
            ->line('Votre compte a été suspendu automatiquement après plusieurs blocages de réservations dus à des annulations répétées.')
            ->line("Vous ne pouvez plus vous connecter. Pour toute réclamation, contactez l'équipe Outdoor.")
            ->salutation('Cordialement, l\'équipe Outdoor');
    }
}