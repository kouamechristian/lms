<?php

declare(strict_types=1);

namespace App\Domain\Course\ValueObject;

enum CourseStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';

    public function canTransitionTo(self $next): bool
    {
        return match($this) {
            self::Draft => $next === self::Published,
            self::Published => $next === self::Archived,
            self::Archived => false,
        };
    }

    public function label(): string
    {
        return match($this) {
            self::Draft => 'Brouillon',
            self::Published => 'Publié',
            self::Archived => 'Archivé',
        };
    }
}
