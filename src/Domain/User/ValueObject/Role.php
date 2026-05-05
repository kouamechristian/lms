<?php

declare(strict_types=1);

namespace App\Domain\User\ValueObject;

enum Role: string
{
    case Admin   = 'ROLE_ADMIN';
    case Teacher = 'ROLE_TEACHER';
    case Student = 'ROLE_STUDENT';

    public function label(): string
    {
        return match($this) {
            self::Admin   => 'Administrateur',
            self::Teacher => 'Formateur',
            self::Student => 'Étudiant',
        };
    }

    public function isAtLeast(self $minimum): bool
    {
        $hierarchy = [self::Student->value => 0, self::Teacher->value => 1, self::Admin->value => 2];
        return ($hierarchy[$this->value] ?? 0) >= ($hierarchy[$minimum->value] ?? 0);
    }
}
