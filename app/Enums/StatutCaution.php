<?php

namespace App\Enums;

enum StatutCaution: string
{
    case NonDebitee = 'non_debitee';
    case EnLitige = 'en_litige';
    case Liberee = 'liberee';
    case Retenue = 'retenue';

    public function libelle(): string
    {
        return match ($this) {
            self::NonDebitee => 'Non débitée',
            self::EnLitige   => 'En litige',
            self::Liberee    => 'Libérée',
            self::Retenue    => 'Retenue',
        };
    }


    public function badge(): string
    {
        return match ($this) {
            self::NonDebitee => 'badge-attente',
            self::EnLitige => 'badge-ko',
            self::Liberee => 'badge-ok',
            self::Retenue => 'badge-ko',
        };
    }
}