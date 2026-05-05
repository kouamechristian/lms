<?php

declare(strict_types=1);

namespace App\Application\Course\Command\DeleteLesson;

use App\Domain\Course\Repository\LessonRepositoryInterface;
use App\Domain\User\ValueObject\UserId;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class DeleteLessonHandler
{
    public function __construct(
        private readonly LessonRepositoryInterface $lessonRepository,
    ) {}

    public function __invoke(DeleteLessonCommand $command): void
    {
        $lesson = $this->lessonRepository->findById($command->lessonId);
        if ($lesson === null) {
            throw new \DomainException('Leçon introuvable.');
        }

        if (!$lesson->getModule()->getCourse()->isOwnedBy(UserId::fromString($command->requestingUserId))) {
            throw new \DomainException('Accès refusé.');
        }

        $this->lessonRepository->remove($lesson);
    }
}
