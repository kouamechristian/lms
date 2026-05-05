<?php

declare(strict_types=1);

namespace App\Application\Course\Command\UpdateModule;

final readonly class UpdateModuleCommand
{
    public function __construct(
        public string $moduleId,
        public string $requestingUserId,
        public string $title,
        public ?string $description = null,
    ) {}
}
