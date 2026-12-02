<?php

namespace App\Enums;

enum ModeRecuperation: string
{
    case Retrait   = 'retrait';
    case Livraison = 'livraison';
}