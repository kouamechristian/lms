<?php

declare(strict_types=1);

namespace App\Application\Course\Command\UpdateModule;

use App\Domain\Course\Repository\ModuleRepositoryInterface;
use App\Domain\User\ValueObject\UserId;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class UpdateModuleHandler
{
    public function __construct(
        private readonly ModuleRepositoryInterface $moduleRepository,
    ) {}

    public function __invoke(UpdateModuleCommand $command): void
    {
        $module = $this->moduleRepository->findById($command->moduleId);
        if ($module === null) {
            throw new \DomainException('Module introuvable.');
        }

        if (!$module->getCourse()->isOwnedBy(UserId::fromString($command->requestingUserId))) {
            throw new \DomainException('Accès refusé.');
        }

        $module->update($command->title, $command->description);
        $this->moduleRepository->save($module);
    }
}
