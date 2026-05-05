<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Quiz\Entity\QuizAttempt;
use App\Domain\Quiz\Repository\QuizAttemptRepositoryInterface;
use App\Domain\User\ValueObject\UserId;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class DoctrineQuizAttemptRepository extends ServiceEntityRepository implements QuizAttemptRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, QuizAttempt::class);
    }

    public function findById(string $id): ?QuizAttempt
    {
        return $this->find($id);
    }

    public function findByStudentAndQuiz(UserId $studentId, string $quizId): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.studentId = :studentId')
            ->andWhere('a.quiz = :quizId')
            ->setParameter('studentId', (string) $studentId)
            ->setParameter('quizId', $quizId)
            ->orderBy('a.startedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findBestAttempt(UserId $studentId, string $quizId): ?QuizAttempt
    {
        return $this->createQueryBuilder('a')
            ->where('a.studentId = :studentId')
            ->andWhere('a.quiz = :quizId')
            ->andWhere('a.completedAt IS NOT NULL')
            ->setParameter('studentId', (string) $studentId)
            ->setParameter('quizId', $quizId)
            ->orderBy('a.score', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findLastAttempt(UserId $studentId, string $quizId): ?QuizAttempt
    {
        return $this->createQueryBuilder('a')
            ->where('a.studentId = :studentId')
            ->andWhere('a.quiz = :quizId')
            ->setParameter('studentId', (string) $studentId)
            ->setParameter('quizId', $quizId)
            ->orderBy('a.startedAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function countByStudentAndQuiz(UserId $studentId, string $quizId): int
    {
        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.studentId = :studentId')
            ->andWhere('a.quiz = :quizId')
            ->setParameter('studentId', (string) $studentId)
            ->setParameter('quizId', $quizId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function hasPassedQuiz(UserId $studentId, string $quizId): bool
    {
        $count = (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.studentId = :studentId')
            ->andWhere('a.quiz = :quizId')
            ->andWhere('a.isPassed = true')
            ->andWhere('a.completedAt IS NOT NULL')
            ->setParameter('studentId', (string) $studentId)
            ->setParameter('quizId', $quizId)
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }

    public function findByQuiz(string $quizId): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.quiz = :quizId')
            ->setParameter('quizId', $quizId)
            ->orderBy('a.startedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function save(QuizAttempt $attempt): void
    {
        $this->getEntityManager()->persist($attempt);
        $this->getEntityManager()->flush();
    }
}
