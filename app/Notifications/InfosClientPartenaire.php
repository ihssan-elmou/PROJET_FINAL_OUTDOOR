<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InfosClientPartenaire extends Notification
{
    public function __construct(public Reservation $reservation) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $r = $this->reservation;
        $c = $r->client;

        return (new MailMessage)
            ->subject('Réservation confirmée : coordonnées du client')
            ->greeting('Bonjour ' . $notifiable->surnom . ',')
            ->line("Vous avez confirmé la réservation de « {$r->annonce->titre} ».")
            ->line('Période : du ' . $r->date_debut->format('d/m/Y') . ' au ' . $r->date_fin->format('d/m/Y') . '.')
            ->line('Client : ' . $c->prenom . ' ' . $c->nom)
            ->line('Téléphone : ' . ($c->telephone ?? 'non renseigné'))
            ->line('Adresse : ' . ($c->adresse ?? 'non renseignée'))
            ->line('Mode de récupération : ' . $r->mode_recuperation->value
                . ($r->adresse_livraison ? ' (' . $r->adresse_livraison . ')' : ''));
    }
}