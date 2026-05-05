<?php

declare(strict_types=1);

namespace App\Application\Progress\Command\UpdateProgress;

final readonly class UpdateProgressCommand
{
    public function __construct(
        public string $studentId,
        public string $lessonId,
        public string $courseId,
        public int $watchedSeconds,
        public bool $markCompleted = false,
    ) {}
}
