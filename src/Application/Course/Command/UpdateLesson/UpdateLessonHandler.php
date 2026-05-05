<?php

declare(strict_types=1);

namespace App\Application\Course\Command\UpdateLesson;

use App\Domain\Course\Repository\LessonRepositoryInterface;
use App\Domain\User\ValueObject\UserId;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class UpdateLessonHandler
{
    public function __construct(
        private readonly LessonRepositoryInterface $lessonRepository,
    ) {}

    public function __invoke(UpdateLessonCommand $command): void
    {
        $lesson = $this->lessonRepository->findById($command->lessonId);
        if ($lesson === null) {
            throw new \DomainException('Leçon introuvable.');
        }

        if (!$lesson->getModule()->getCourse()->isOwnedBy(UserId::fromString($command->requestingUserId))) {
            throw new \DomainException('Accès refusé.');
        }

        $lesson->update(
            title: $command->title,
            content: $command->content,
            videoUrl: $command->videoUrl,
            durationMinutes: $command->durationMinutes,
            videoProvider: $command->videoProvider,
        );

        $command->isFree ? $lesson->makePreview() : $lesson->lockAccess();
        $command->isPublished ? $lesson->publish() : $lesson->unpublish();

        if ($command->attachmentUrl !== null && $command->attachmentName !== null) {
            $lesson->addAttachment($command->attachmentName, $command->attachmentUrl, 'application/pdf');
        }

        $this->lessonRepository->save($lesson);
    }
}
