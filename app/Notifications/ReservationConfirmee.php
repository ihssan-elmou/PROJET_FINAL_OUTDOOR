<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Utilisateur;

class ReservationConfirmee extends Notification
{
    public function __construct(public Reservation $reservation) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

        public function toMail($notifiable): MailMessage
    {
        $r = $this->reservation;

        $mail = (new MailMessage)
            ->subject('Réservation confirmée')
            ->greeting('Bonjour ' . $notifiable->surnom . ',')
            ->line("Votre réservation de « {$r->annonce->titre} » est confirmée.")
            ->line("Du {$r->date_debut->format('d/m/Y')} au {$r->date_fin->format('d/m/Y')}.");

        $paiement = \App\Models\Paiement::where('reservation_id', $r->id)
            ->where('type', 'location')
            ->first();

        // Paiement en ligne : le client doit encore payer
        if ($paiement && $paiement->statut === 'en_attente') {
            $heures = \App\Models\Parametre::valeur('paiement_delai_heures');

            $mail->line("Pour finaliser votre réservation, payez {$r->prix_total} MAD dans les {$heures} heures, sinon elle sera annulée et les dates libérées.")
                ->action('Payer maintenant', route('paiement.payer', $r));
        } else {
            $mail->action('Mes réservations', route('reservations.index'));
        }

        return $mail->salutation(new \Illuminate\Support\HtmlString("Cordialement,<br>L'équipe Outdoor"));
    }
}