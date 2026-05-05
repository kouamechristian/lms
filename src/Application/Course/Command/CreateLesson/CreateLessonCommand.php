<?php

declare(strict_types=1);

namespace App\Application\Course\Command\CreateLesson;

final readonly class CreateLessonCommand
{
    public function __construct(
        public string $moduleId,
        public string $requestingUserId,
        public string $title,
        public string $type,
        public ?string $content = null,
        public ?string $videoUrl = null,
        public ?string $videoProvider = null,
        public int $durationMinutes = 0,
        public bool $isFree = false,
        public ?string $attachmentUrl = null,
        public ?string $attachmentName = null,
    ) {}
}
