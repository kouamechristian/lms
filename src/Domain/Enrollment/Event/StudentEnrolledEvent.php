<?php

declare(strict_types=1);

namespace App\Domain\Enrollment\Event;

use App\Domain\Course\ValueObject\CourseId;
use App\Domain\User\ValueObject\UserId;

final readonly class StudentEnrolledEvent
{
    public function __construct(
        public string $enrollmentId,
        public UserId $studentId,
        public CourseId $courseId,
        public \DateTimeImmutable $occurredAt = new \DateTimeImmutable(),
    ) {}
}
