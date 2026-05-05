<?php

declare(strict_types=1);

namespace App\Application\Course\Command\CreateLesson;

use App\Domain\Course\Repository\ModuleRepositoryInterface;
use App\Domain\User\ValueObject\UserId;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class CreateLessonHandler
{
    public function __construct(
        private readonly ModuleRepositoryInterface $moduleRepository,
    ) {}

    public function __invoke(CreateLessonCommand $command): string
    {
        $module = $this->moduleRepository->findById($command->moduleId);
        if ($module === null) {
            throw new \DomainException('Module introuvable.');
        }

        if (!$module->getCourse()->isOwnedBy(UserId::fromString($command->requestingUserId))) {
            throw new \DomainException('Accès refusé.');
        }

        $lesson = $module->addLesson(
            title: $command->title,
            type: $command->type,
            content: $command->content,
            videoUrl: $command->videoUrl,
            durationMinutes: $command->durationMinutes,
        );

        if ($command->videoProvider !== null) {
            $lesson->update(
                title: $command->title,
                content: $command->content,
                videoUrl: $command->videoUrl,
                durationMinutes: $command->durationMinutes,
                videoProvider: $command->videoProvider,
            );
        }

        if ($command->isFree) {
            $lesson->makePreview();
        }

        if ($command->attachmentUrl !== null && $command->attachmentName !== null) {
            $lesson->addAttachment($command->attachmentName, $command->attachmentUrl, 'application/pdf');
        }

        $this->moduleRepository->save($module);

        return $lesson->getId();
    }
}
