<?php

declare(strict_types=1);

namespace App\Application\Enrollment\Command\EnrollStudent;

use App\Domain\Course\Repository\CourseRepositoryInterface;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\Enrollment\Entity\Enrollment;
use App\Domain\Enrollment\Event\StudentEnrolledEvent;
use App\Domain\Enrollment\Repository\EnrollmentRepositoryInterface;
use App\Domain\User\ValueObject\UserId;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsMessageHandler]
final class EnrollStudentHandler
{
    public function __construct(
        private readonly EnrollmentRepositoryInterface $enrollmentRepository,
        private readonly CourseRepositoryInterface $courseRepository,
        private readonly MessageBusInterface $eventBus,
    ) {}

    public function __invoke(EnrollStudentCommand $command): string
    {
        $studentId = UserId::fromString($command->studentId);
        $courseId = CourseId::fromString($command->courseId);

        $course = $this->courseRepository->findById($courseId);
        if ($course === null) {
            throw new \DomainException("Course not found: {$command->courseId}");
        }

        if (!$course->isPublished()) {
            throw new \DomainException('Cannot enroll in an unpublished course.');
        }

        if ($this->enrollmentRepository->isStudentEnrolled($studentId, $courseId)) {
            throw new \DomainException('Student is already enrolled in this course.');
        }

        $enrollment = Enrollment::create(
            studentId: $studentId,
            course:    $course,
            pricePaid: $command->pricePaid,
            expiresAt: $command->expiresAt,
        );

        $this->enrollmentRepository->save($enrollment);

        $this->eventBus->dispatch(new StudentEnrolledEvent(
            enrollmentId: $enrollment->getId(),
            studentId: $studentId,
            courseId: $courseId,
        ));

        return $enrollment->getId();
    }
}
