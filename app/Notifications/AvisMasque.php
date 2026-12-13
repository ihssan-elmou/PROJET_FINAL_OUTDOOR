<?php

namespace App\Notifications;

use App\Models\Evaluation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AvisMasque extends Notification
{
    public function __construct(public Evaluation $evaluation)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Votre avis a été masqué')
            ->greeting('Bonjour '.$notifiable->prenom.',')
            ->line('Votre avis a été masqué à la suite d\'une contestation.')
            ->line('Motif : '.$this->evaluation->motif_masquage);
    }
}