<?php

declare(strict_types=1);

namespace App\Domain\Progress\Repository;

use App\Domain\Course\ValueObject\CourseId;
use App\Domain\Progress\Entity\LessonProgress;
use App\Domain\User\ValueObject\UserId;

interface LessonProgressRepositoryInterface
{
    public function findByStudentAndLesson(UserId $studentId, string $lessonId): ?LessonProgress;

    /** @return LessonProgress[] */
    public function findByStudentAndCourse(UserId $studentId, CourseId $courseId): array;

    public function countCompletedByStudentAndCourse(UserId $studentId, CourseId $courseId): int;

    public function save(LessonProgress $progress): void;
}
