<?php

namespace App\Enums;

enum StatutAnnonce: string
{
    case Disponible   = 'disponible';
    case EnLocation   = 'en_location';
    case Indisponible = 'indisponible';
}