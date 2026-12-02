<?php

namespace App\Enums;

enum StatutReservation: string
{
    case EnAttente = 'en_attente';
    case Confirmee = 'confirmee';
    case Refusee   = 'refusee';
    case Expiree   = 'expiree';
    case Annulee   = 'annulee';
    case Terminee  = 'terminee';
}