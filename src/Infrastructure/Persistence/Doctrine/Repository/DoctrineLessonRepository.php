<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Course\Entity\Lesson;
use App\Domain\Course\Repository\LessonRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class DoctrineLessonRepository extends ServiceEntityRepository implements LessonRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Lesson::class);
    }

    public function findById(string $id): ?Lesson
    {
        return $this->find($id);
    }

    public function save(Lesson $lesson): void
    {
        $this->getEntityManager()->persist($lesson);
        $this->getEntityManager()->flush();
    }

    public function remove(Lesson $lesson): void
    {
        $this->getEntityManager()->remove($lesson);
        $this->getEntityManager()->flush();
    }
}
