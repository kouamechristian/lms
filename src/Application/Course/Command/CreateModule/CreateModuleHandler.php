<?php

declare(strict_types=1);

namespace App\Application\Course\Command\CreateModule;

use App\Domain\Course\Repository\CourseRepositoryInterface;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\User\ValueObject\UserId;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class CreateModuleHandler
{
    public function __construct(
        private readonly CourseRepositoryInterface $courseRepository,
    ) {}

    public function __invoke(CreateModuleCommand $command): string
    {
        $course = $this->courseRepository->findById(CourseId::fromString($command->courseId));
        if ($course === null) {
            throw new \DomainException('Cours introuvable.');
        }

        if (!$course->isOwnedBy(UserId::fromString($command->requestingUserId))) {
            throw new \DomainException('Accès refusé.');
        }

        // addModule() handles position automatically and cascades via Course persistence
        $module = $course->addModule($command->title, $command->description);
        $this->courseRepository->save($course);

        return $module->getId();
    }
}
