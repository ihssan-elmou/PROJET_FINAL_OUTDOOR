<?php

namespace App\Notifications;

use App\Services\DeuxFacteursService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CodeDeuxFacteurs extends Notification
{
    use Queueable;

    public function __construct(public string $code, public string $type = 'connexion') {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $intro = match ($this->type) {
            'inscription' => 'Bienvenue ! Confirmez votre inscription avec ce code.',
            'partenaire' => 'Confirmez l\'activation de votre espace loueur avec ce code.',
            default => 'Confirmez votre connexion avec ce code.',
        };

        return (new MailMessage)
            ->subject('Votre code de vérification Outdoor')
            ->greeting('Bonjour ' . $notifiable->prenom . ',')
            ->line($intro)
            ->line('Votre code de vérification est : ' . $this->code)
            ->line('Il expire dans ' . DeuxFacteursService::DUREE_MINUTES . ' minutes.')
            ->line("Si vous n'êtes pas à l'origine de cette demande, ignorez cet email.")
            ->salutation("Cordialement,\nL'équipe OutDoor");
    }
}