<?php

declare(strict_types=1);

namespace App\Application\Course\Command\PublishCourse;

use App\Domain\Course\Event\CoursePublishedEvent;
use App\Domain\Course\Repository\CourseRepositoryInterface;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\User\ValueObject\UserId;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsMessageHandler]
final class PublishCourseHandler
{
    public function __construct(
        private readonly CourseRepositoryInterface $courseRepository,
        private readonly MessageBusInterface $eventBus,
    ) {}

    public function __invoke(PublishCourseCommand $command): void
    {
        $courseId = CourseId::fromString($command->courseId);
        $course = $this->courseRepository->findById($courseId);

        if ($course === null) {
            throw new \DomainException("Course not found: {$command->courseId}");
        }

        $requestingUser = UserId::fromString($command->requestingUserId);
        if (!$course->isOwnedBy($requestingUser)) {
            throw new \DomainException('You are not authorized to publish this course.');
        }

        $course->publish();
        $this->courseRepository->save($course);

        $this->eventBus->dispatch(new CoursePublishedEvent(
            courseId: $courseId,
            instructorId: $course->getInstructorId(),
            courseTitle: $course->getTitle(),
        ));
    }
}
