<?php

declare(strict_types=1);

namespace App\Domain\Course\Event;

use App\Domain\Course\ValueObject\CourseId;
use App\Domain\User\ValueObject\UserId;

final readonly class CoursePublishedEvent
{
    public function __construct(
        public CourseId $courseId,
        public UserId $instructorId,
        public string $courseTitle,
        public \DateTimeImmutable $occurredAt = new \DateTimeImmutable(),
    ) {}
}
