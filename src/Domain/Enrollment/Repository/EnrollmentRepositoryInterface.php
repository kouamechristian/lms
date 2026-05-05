<?php

declare(strict_types=1);

namespace App\Domain\Enrollment\Repository;

use App\Domain\Course\ValueObject\CourseId;
use App\Domain\Enrollment\Entity\Enrollment;
use App\Domain\User\ValueObject\UserId;

interface EnrollmentRepositoryInterface
{
    public function findById(string $id): ?Enrollment;

    public function findByStudentAndCourse(UserId $studentId, CourseId $courseId): ?Enrollment;

    /** @return Enrollment[] */
    public function findByStudent(UserId $studentId): array;

    /** @return Enrollment[] */
    public function findByCourse(CourseId $courseId): array;

    public function countByCourse(CourseId $courseId): int;

    public function countAll(): int;

    public function isStudentEnrolled(UserId $studentId, CourseId $courseId): bool;

    public function save(Enrollment $enrollment): void;

    public function remove(Enrollment $enrollment): void;
}
