<?php

declare(strict_types=1);

namespace App\Application\Course\Command\UpdateLesson;

final readonly class UpdateLessonCommand
{
    public function __construct(
        public string $lessonId,
        public string $requestingUserId,
        public string $title,
        public ?string $content = null,
        public ?string $videoUrl = null,
        public ?string $videoProvider = null,
        public int $durationMinutes = 0,
        public bool $isFree = false,
        public bool $isPublished = false,
        public ?string $attachmentUrl = null,
        public ?string $attachmentName = null,
    ) {}
}
