<?php

declare(strict_types=1);

namespace App\Application\Course\Command\DeleteCourse;

use App\Domain\Course\Repository\CourseRepositoryInterface;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\User\ValueObject\UserId;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class DeleteCourseHandler
{
    public function __construct(
        private readonly CourseRepositoryInterface $courseRepository,
    ) {}

    public function __invoke(DeleteCourseCommand $command): void
    {
        $course = $this->courseRepository->findById(CourseId::fromString($command->courseId));
        if ($course === null) {
            throw new \DomainException('Cours introuvable.');
        }

        if (!$course->isOwnedBy(UserId::fromString($command->requestingUserId))) {
            throw new \DomainException('Accès refusé : vous n\'êtes pas le propriétaire de ce cours.');
        }

        if ($course->getEnrollmentsCount() > 0) {
            throw new \DomainException('Impossible de supprimer un cours avec des inscriptions actives.');
        }

        $this->courseRepository->remove($course);
    }
}
