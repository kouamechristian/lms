<?php

declare(strict_types=1);

namespace App\Application\Course\Command\CreateModule;

final readonly class CreateModuleCommand
{
    public function __construct(
        public string $courseId,
        public string $requestingUserId,
        public string $title,
        public ?string $description = null,
    ) {}
}
