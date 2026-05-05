<?php

declare(strict_types=1);

namespace App\Domain\Quiz\Repository;

use App\Domain\Quiz\Entity\Quiz;

interface QuizRepositoryInterface
{
    public function findById(string $id): ?Quiz;

    public function findByLessonId(string $lessonId): ?Quiz;

    /** @return Quiz[] */
    public function findByCourseId(string $courseId): array;

    public function save(Quiz $quiz): void;

    public function remove(Quiz $quiz): void;
}
