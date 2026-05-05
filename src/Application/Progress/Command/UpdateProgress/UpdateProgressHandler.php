<?php

declare(strict_types=1);

namespace App\Application\Progress\Command\UpdateProgress;

use App\Domain\Course\Repository\CourseRepositoryInterface;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\Enrollment\Repository\EnrollmentRepositoryInterface;
use App\Domain\Progress\Entity\LessonProgress;
use App\Domain\Progress\Repository\LessonProgressRepositoryInterface;
use App\Domain\User\ValueObject\UserId;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class UpdateProgressHandler
{
    public function __construct(
        private readonly LessonProgressRepositoryInterface $progressRepository,
        private readonly EnrollmentRepositoryInterface $enrollmentRepository,
        private readonly CourseRepositoryInterface $courseRepository,
    ) {}

    public function __invoke(UpdateProgressCommand $command): void
    {
        $studentId = UserId::fromString($command->studentId);
        $courseId = CourseId::fromString($command->courseId);

        $enrollment = $this->enrollmentRepository->findByStudentAndCourse($studentId, $courseId);
        if ($enrollment === null) {
            throw new \DomainException('Student is not enrolled in this course.');
        }

        $progress = $this->progressRepository->findByStudentAndLesson($studentId, $command->lessonId)
            ?? new LessonProgress($studentId, $command->lessonId, $command->courseId);

        $progress->updateProgress($command->watchedSeconds, $command->markCompleted);
        $this->progressRepository->save($progress);

        $course = $this->courseRepository->findById($courseId);
        if ($course === null) {
            return;
        }

        $totalLessons = 0;
        foreach ($course->getModules() as $module) {
            $totalLessons += $module->getLessons()->count();
        }

        if ($totalLessons > 0) {
            $completedLessons = $this->progressRepository->countCompletedByStudentAndCourse($studentId, $courseId);
            $percent = (int) round(($completedLessons / $totalLessons) * 100);
            $enrollment->updateProgress($percent);
            $this->enrollmentRepository->save($enrollment);
        }
    }
}
