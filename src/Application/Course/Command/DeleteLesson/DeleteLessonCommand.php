<?php

declare(strict_types=1);

namespace App\Application\Course\Command\DeleteLesson;

final readonly class DeleteLessonCommand
{
    public function __construct(
        public string $lessonId,
        public string $requestingUserId,
    ) {}
}
