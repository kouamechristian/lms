<?php

declare(strict_types=1);

namespace App\Domain\Enrollment\ValueObject;

enum EnrollmentStatus: string
{
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function isTerminal(): bool
    {
        return match($this) {
            self::Completed, self::Cancelled, self::Expired => true,
            self::Active => false,
        };
    }

    public function label(): string
    {
        return match($this) {
            self::Active => 'En cours',
            self::Completed => 'Terminé',
            self::Cancelled => 'Annulé',
            self::Expired => 'Expiré',
        };
    }
}
