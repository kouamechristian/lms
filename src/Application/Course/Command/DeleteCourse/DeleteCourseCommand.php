<?php

declare(strict_types=1);

namespace App\Application\Course\Command\DeleteCourse;

final readonly class DeleteCourseCommand
{
    public function __construct(
        public string $courseId,
        public string $requestingUserId,
    ) {}
}
