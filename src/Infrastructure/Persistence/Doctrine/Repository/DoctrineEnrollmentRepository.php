<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Course\ValueObject\CourseId;
use App\Domain\Enrollment\Entity\Enrollment;
use App\Domain\Enrollment\Repository\EnrollmentRepositoryInterface;
use App\Domain\User\ValueObject\UserId;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class DoctrineEnrollmentRepository extends ServiceEntityRepository implements EnrollmentRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Enrollment::class);
    }

    public function findById(string $id): ?Enrollment
    {
        return $this->find($id);
    }

    public function findByStudentAndCourse(UserId $studentId, CourseId $courseId): ?Enrollment
    {
        return $this->createQueryBuilder('e')
            ->where('e.studentId = :studentId')
            ->andWhere('e.course = :courseId')
            ->setParameter('studentId', (string) $studentId)
            ->setParameter('courseId', (string) $courseId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findByStudent(UserId $studentId): array
    {
        return $this->createQueryBuilder('e')
            ->where('e.studentId = :studentId')
            ->setParameter('studentId', (string) $studentId)
            ->orderBy('e.enrolledAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByCourse(CourseId $courseId): array
    {
        return $this->createQueryBuilder('e')
            ->where('e.course = :courseId')
            ->setParameter('courseId', (string) $courseId)
            ->orderBy('e.enrolledAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function countAll(): int
    {
        return $this->count([]);
    }

    public function countByCourse(CourseId $courseId): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.course = :courseId')
            ->setParameter('courseId', (string) $courseId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function isStudentEnrolled(UserId $studentId, CourseId $courseId): bool
    {
        $count = (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.studentId = :studentId')
            ->andWhere('e.course = :courseId')
            ->setParameter('studentId', (string) $studentId)
            ->setParameter('courseId', (string) $courseId)
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }

    public function save(Enrollment $enrollment): void
    {
        $this->getEntityManager()->persist($enrollment);
        $this->getEntityManager()->flush();
    }

    public function remove(Enrollment $enrollment): void
    {
        $this->getEntityManager()->remove($enrollment);
        $this->getEntityManager()->flush();
    }
}
