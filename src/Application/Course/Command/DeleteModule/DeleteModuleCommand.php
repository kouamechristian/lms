<?php

declare(strict_types=1);

namespace App\Application\Course\Command\DeleteModule;

final readonly class DeleteModuleCommand
{
    public function __construct(
        public string $moduleId,
        public string $requestingUserId,
    ) {}
}
