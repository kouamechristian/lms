<?php

declare(strict_types=1);

namespace App\Application\Course\Command\CreateCourse;

use App\Domain\Course\ValueObject\CourseLevel;

final readonly class CreateCourseCommand
{
    public function __construct(
        public string $instructorId,
        public string $title,
        public string $description,
        public CourseLevel $level = CourseLevel::Beginner,
        public ?string $shortDescription = null,
        public ?string $category = null,
        public float $price = 0.0,
        public array $tags = [],
        public ?string $thumbnailUrl = null,
        public string $language = 'fr',
        public array $requirements = [],
        public array $objectives = [],
    ) {}
}
