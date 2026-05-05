<?php

declare(strict_types=1);

namespace App\Application\Course\Command\UpdateCourse;

use App\Domain\Course\ValueObject\CourseLevel;

final readonly class UpdateCourseCommand
{
    public function __construct(
        public string $courseId,
        public string $requestingUserId,
        public string $title,
        public string $description,
        public CourseLevel $level,
        public float $price = 0.0,
        public ?string $shortDescription = null,
        public ?string $categoryId = null,
        public ?string $thumbnailUrl = null,
        public string $language = 'fr',
        public array $requirements = [],
        public array $objectives = [],
        public array $tags = [],
    ) {}
}
