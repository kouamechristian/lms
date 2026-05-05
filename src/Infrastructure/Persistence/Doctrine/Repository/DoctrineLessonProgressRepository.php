<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Course\ValueObject\CourseId;
use App\Domain\Progress\Entity\LessonProgress;
use App\Domain\Progress\Repository\LessonProgressRepositoryInterface;
use App\Domain\User\ValueObject\UserId;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class DoctrineLessonProgressRepository extends ServiceEntityRepository implements LessonProgressRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LessonProgress::class);
    }

    public function findByStudentAndLesson(UserId $studentId, string $lessonId): ?LessonProgress
    {
        return $this->findOneBy([
            'studentId' => (string) $studentId,
            'lessonId' => $lessonId,
        ]);
    }

    public function findByStudentAndCourse(UserId $studentId, CourseId $courseId): array
    {
        return $this->findBy([
            'studentId' => (string) $studentId,
            'courseId' => (string) $courseId,
        ]);
    }

    public function countCompletedByStudentAndCourse(UserId $studentId, CourseId $courseId): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.studentId = :studentId')
            ->andWhere('p.courseId = :courseId')
            ->andWhere('p.isCompleted = true')
            ->setParameter('studentId', (string) $studentId)
            ->setParameter('courseId', (string) $courseId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function save(LessonProgress $progress): void
    {
        $this->getEntityManager()->persist($progress);
        $this->getEntityManager()->flush();
    }
}
