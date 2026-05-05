<?php

declare(strict_types=1);

namespace App\Application\Course\Command\CreateCourse;

use App\Domain\Course\Entity\Course;
use App\Domain\Course\Repository\CategoryRepositoryInterface;
use App\Domain\Course\Repository\CourseRepositoryInterface;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\User\ValueObject\UserId;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class CreateCourseHandler
{
    public function __construct(
        private readonly CourseRepositoryInterface $courseRepository,
        private readonly CategoryRepositoryInterface $categoryRepository,
    ) {}

    public function __invoke(CreateCourseCommand $command): CourseId
    {
        $courseId = CourseId::generate();

        $course = Course::create(
            id: $courseId,
            instructorId: UserId::fromString($command->instructorId),
            title: $command->title,
            description: $command->description,
            level: $command->level,
        );

        // Apply all optional fields in one update call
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

        if ($command->price > 0) {
            $course->setPrice($command->price);
        }

        if ($command->category !== null) {
            $category = $this->categoryRepository->findById($command->category);
            $course->setCategory($category);
        }

        if ($command->thumbnailUrl !== null) {
            $course->setThumbnailUrl($command->thumbnailUrl);
        }

        $this->courseRepository->save($course);

        return $courseId;
    }
}
