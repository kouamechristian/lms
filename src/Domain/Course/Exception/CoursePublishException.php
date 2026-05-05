<?php

declare(strict_types=1);

namespace App\Domain\Course\Exception;

use App\Domain\Course\ValueObject\CourseStatus;

final class CoursePublishException extends \DomainException
{
    public static function invalidTransition(CourseStatus $from, CourseStatus $to): self
    {
        return new self("Cannot transition course from '{$from->label()}' to '{$to->label()}'.");
    }

    public static function noModules(): self
    {
        return new self('A course must have at least one module before publishing.');
    }
}
