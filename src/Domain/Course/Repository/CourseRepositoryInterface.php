<?php

declare(strict_types=1);

namespace App\Domain\Course\Repository;

use App\Domain\Course\Entity\Course;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\Course\ValueObject\CourseStatus;
use App\Domain\User\ValueObject\UserId;

interface CourseRepositoryInterface
{
    public function findById(CourseId $id): ?Course;

    public function findBySlug(string $slug): ?Course;

    /** @return Course[] */
    public function findByInstructor(UserId $instructorId): array;

    /** @return Course[] */
    public function findByStatus(CourseStatus $status): array;

    /** @return Course[] */
    public function findPublished(int $limit = 20, int $offset = 0): array;

    /** @return Course[] */
    public function search(string $query, ?string $category = null, int $limit = 20): array;

    public function countByStatus(CourseStatus $status): int;

    public function countAll(): int;

    /** @return Course[] */
    public function findAll(int $limit = 30, int $offset = 0): array;

    public function save(Course $course): void;

    public function remove(Course $course): void;
}
