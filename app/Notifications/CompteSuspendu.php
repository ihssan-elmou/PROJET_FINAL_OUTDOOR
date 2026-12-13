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
            ->subject('Votre compte OutDoor est suspendu')
            ->greeting('Bonjour,')
            ->line('Votre compte a été suspendu parce que vous n\'avez pas respecté les règles de l\'application.')
            ->line('Vous ne pouvez pas vous connecter.')
            ->salutation('L\'équipe OutDoor');
    }
}