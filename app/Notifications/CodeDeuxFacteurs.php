<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Services\DeuxFacteursService;

class CodeDeuxFacteurs extends Notification
{
    use Queueable;

       public function __construct(public string $code){}
    

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    
      public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Votre code de vérification Outdoor')
            ->greeting('Bonjour ' . $notifiable->prenom . ',')
            ->line('Votre code de vérification est : ' . $this->code)
            ->line('Il expire dans ' . DeuxFacteursService::DUREE_MINUTES . ' minutes.')
            ->line("Si vous n'êtes pas à l'origine de cette demande, ignorez cet email.")
            ->salutation("Cordialement,\nL'équipe OutDoor");
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
