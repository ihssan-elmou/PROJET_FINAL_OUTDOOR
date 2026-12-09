<?php

namespace App\Notifications;

use App\Models\Paiement;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PremiumActive extends Notification
{
    use Queueable;

    public function __construct(public Paiement $paiement)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $annonce = $this->paiement->annonce;

        return (new MailMessage)
            ->subject('Votre annonce est premium')
            ->line("Votre annonce « {$annonce->titre} » est mise en avant du "
                . $annonce->premium_debut->format('d/m/Y') . ' au ' . $annonce->premium_fin->format('d/m/Y') . '.')
            ->line("Paiement : {$this->paiement->montant} MAD, référence {$this->paiement->reference}.")
            ->action('Mes annonces premium', route('premium.index'));
    }
}