<?php

namespace App\Notifications;

use App\Models\Annonce;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RappelFinPremium extends Notification
{
    use Queueable;

    public function __construct(public Annonce $annonce)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Votre mise en avant se termine bientôt')
            ->greeting('Bonjour ' . ($notifiable->prenom ?? '') . ',')
            ->line("Le premium de votre annonce « {$this->annonce->titre} » se termine le "
                . $this->annonce->premium_fin->format('d/m/Y') . '.')
            ->line('Vous pourrez le renouveler après cette date.')
            ->action('Mes annonces premium', route('premium.index'));
    }

    public function toArray(object $notifiable): array
    {
        return ['annonce_id' => $this->annonce->id];
    }
}