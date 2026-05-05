<?php

declare(strict_types=1);

namespace App\Domain\Course\Repository;

use App\Domain\Course\Entity\Lesson;

interface LessonRepositoryInterface
{
    public function findById(string $id): ?Lesson;

    public function save(Lesson $lesson): void;

    public function remove(Lesson $lesson): void;
}
