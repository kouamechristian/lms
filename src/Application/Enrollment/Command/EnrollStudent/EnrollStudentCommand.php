<?php

declare(strict_types=1);

namespace App\Application\Enrollment\Command\EnrollStudent;

final readonly class EnrollStudentCommand
{
    public function __construct(
        public string $studentId,
        public string $courseId,
        public float $pricePaid = 0.0,
        public ?\DateTimeImmutable $expiresAt = null,
    ) {}
}
