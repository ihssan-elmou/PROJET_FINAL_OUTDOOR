<?php

namespace App\Exceptions;

use DomainException;


class CautionPaiementException extends DomainException
{
    public const REFUSEE            = 'refusee';
    public const EXPIREE            = 'expiree';
    public const CAPTURE_PARTIELLE  = 'capture_partielle';

    private function __construct(string $message, public readonly string $motif)
    {
        parent::__construct($message);
    }

    public static function refusee(float $montant): self
    {
        return new self(
            "Votre banque a refusé le blocage de la caution ({$montant} MAD). Utilisez une autre carte ou réessayez.",
            self::REFUSEE
        );
    }

    public static function expiree(): self
    {
        return new self('Le blocage de la caution a expiré.', self::EXPIREE);
    }

    public static function capturePartielleImpossible(): self
    {
        return new self('Cette passerelle ne permet pas de capturer une partie seulement du montant bloqué.', self::CAPTURE_PARTIELLE);
    }

    public function estExpiration(): bool
    {
        return $this->motif === self::EXPIREE;
    }
}