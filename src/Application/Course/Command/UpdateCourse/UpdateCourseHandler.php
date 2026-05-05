<?php

declare(strict_types=1);

namespace App\Application\Course\Command\UpdateCourse;

use App\Domain\Course\Repository\CategoryRepositoryInterface;
use App\Domain\Course\Repository\CourseRepositoryInterface;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\User\ValueObject\UserId;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class UpdateCourseHandler
{
    public function __construct(
        private readonly CourseRepositoryInterface $courseRepository,
        private readonly CategoryRepositoryInterface $categoryRepository,
    ) {}

    public function __invoke(UpdateCourseCommand $command): void
    {
        $course = $this->courseRepository->findById(CourseId::fromString($command->courseId));
        if ($course === null) {
            throw new \DomainException('Cours introuvable.');
        }

        if (!$course->isOwnedBy(UserId::fromString($command->requestingUserId))) {
            throw new \DomainException('Accès refusé : vous n\'êtes pas le propriétaire de ce cours.');
        }

        $course->update(
            title: $command->title,
            description: $command->description,
            level: $command->level,
            shortDescription: $command->shortDescription,
            language: $command->language,
            requirements: $command->requirements,
            objectives: $command->objectives,
            tags: $command->tags,
        );

        $course->setPrice($command->price);

        $category = $command->categoryId !== null
            ? $this->categoryRepository->findById($command->categoryId)
            : null;
        $course->setCategory($category);

        if ($command->thumbnailUrl !== null) {
            $course->setThumbnailUrl($command->thumbnailUrl);
        }

        $this->courseRepository->save($course);
    }
}
