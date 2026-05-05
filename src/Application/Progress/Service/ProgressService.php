<?php

declare(strict_types=1);

namespace App\Application\Progress\Service;

use App\Domain\Course\Entity\Course;
use App\Domain\Course\Entity\Lesson;
use App\Domain\Course\Repository\CourseRepositoryInterface;
use App\Domain\Enrollment\Entity\Enrollment;
use App\Domain\Enrollment\Repository\EnrollmentRepositoryInterface;
use App\Domain\Enrollment\ValueObject\EnrollmentStatus;
use App\Domain\Progress\Entity\LessonProgress;
use App\Domain\Progress\Repository\LessonProgressRepositoryInterface;
use App\Domain\User\ValueObject\UserId;

final class ProgressService
{
    public function __construct(
        private readonly LessonProgressRepositoryInterface $progressRepository,
        private readonly EnrollmentRepositoryInterface     $enrollmentRepository,
        private readonly CourseRepositoryInterface         $courseRepository,
    ) {}

    /**
     * Mark a lesson as completed and recalculate the enrollment progress percentage.
     *
     * @throws \DomainException when the student has no active enrollment
     */
    public function completeLesson(UserId $studentId, Lesson $lesson, Course $course): void
    {
        $enrollment = $this->requireActiveEnrollment($studentId, $course);

        $progress = $this->progressRepository->findByStudentAndLesson($studentId, $lesson->getId())
            ?? new LessonProgress($studentId, $lesson->getId(), (string) $course->getId());

        $progress->updateProgress(0, true);
        $this->progressRepository->save($progress);

        $this->recalculateEnrollmentPercent($studentId, $course, $enrollment);
    }

    /**
     * Returns the IDs of all completed lessons for this student in this course.
     *
     * @return string[]
     */
    public function getCompletedLessonIds(UserId $studentId, Course $course): array
    {
        $records = $this->progressRepository->findByStudentAndCourse($studentId, $course->getId());

        return array_values(array_map(
            fn(LessonProgress $p) => $p->getLessonId(),
            array_filter($records, fn(LessonProgress $p) => $p->isCompleted()),
        ));
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function requireActiveEnrollment(UserId $studentId, Course $course): Enrollment
    {
        $enrollment = $this->enrollmentRepository->findByStudentAndCourse($studentId, $course->getId());

        if ($enrollment === null) {
            throw new \DomainException('Vous n\'êtes pas inscrit à ce cours.');
        }

        if ($enrollment->getStatus() === EnrollmentStatus::Cancelled
            || $enrollment->getStatus() === EnrollmentStatus::Expired) {
            throw new \DomainException('Votre inscription à ce cours est inactive.');
        }

        return $enrollment;
    }

    private function recalculateEnrollmentPercent(
        UserId $studentId,
        Course $course,
        Enrollment $enrollment,
    ): void {
        $totalLessons = 0;
        foreach ($course->getModules() as $module) {
            $totalLessons += $module->getLessons()->count();
        }

        if ($totalLessons === 0) {
            return;
        }

        $completed = $this->progressRepository->countCompletedByStudentAndCourse(
            $studentId,
            $course->getId(),
        );

        $percent = (int) round(($completed / $totalLessons) * 100);
        $enrollment->updateProgress($percent);
        $this->enrollmentRepository->save($enrollment);
    }
}
