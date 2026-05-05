<?php

declare(strict_types=1);

namespace App\Application\Course\Command\PublishCourse;

final readonly class PublishCourseCommand
{
    public function __construct(
        public string $courseId,
        public string $requestingUserId,
    ) {}
}
