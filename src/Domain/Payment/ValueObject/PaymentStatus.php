<?php

declare(strict_types=1);

namespace App\Domain\Payment\ValueObject;

enum PaymentStatus: string
{
    case Pending   = 'pending';
    case Completed = 'completed';
    case Failed    = 'failed';
    case Refunded  = 'refunded';
    case Cancelled = 'cancelled';

    public function isTerminal(): bool
    {
        return match($this) {
            self::Completed, self::Failed, self::Refunded, self::Cancelled => true,
            self::Pending => false,
        };
    }

    public function isSucessful(): bool
    {
        return $this === self::Completed;
    }

    public function canBeRefunded(): bool
    {
        return $this === self::Completed;
    }

    public function label(): string
    {
        return match($this) {
            self::Pending   => 'En attente',
            self::Completed => 'Complété',
            self::Failed    => 'Échoué',
            self::Refunded  => 'Remboursé',
            self::Cancelled => 'Annulé',
        };
    }
}
