<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReinitialisationMotDePasse extends Notification
{
    use Queueable;

    public function __construct(public string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Votre code de vérification OutDoor')
            ->greeting('Bonjour ' . $notifiable->prenom . ',')
            ->line('Votre code de vérification : **' . $this->code . '**')
            ->line('Ce code expire dans 10 minutes.')
            ->line("Si vous n'êtes pas à l'origine de cette demande, ignorez cet email.")
            ->salutation("Cordialement,\nL'équipe OutDoor");
    }
}