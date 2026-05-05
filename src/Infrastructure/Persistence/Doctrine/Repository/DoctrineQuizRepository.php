<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Quiz\Entity\Quiz;
use App\Domain\Quiz\Repository\QuizRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class DoctrineQuizRepository extends ServiceEntityRepository implements QuizRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Quiz::class);
    }

    public function findById(string $id): ?Quiz
    {
        return $this->createQueryBuilder('q')
            ->select('q', 'questions', 'answers')
            ->leftJoin('q.questions', 'questions')
            ->leftJoin('questions.answers', 'answers')
            ->where('q.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findByLessonId(string $lessonId): ?Quiz
    {
        return $this->createQueryBuilder('q')
            ->select('q', 'questions', 'answers')
            ->leftJoin('q.questions', 'questions')
            ->leftJoin('questions.answers', 'answers')
            ->join('q.lesson', 'l')
            ->where('l.id = :lessonId')
            ->setParameter('lessonId', $lessonId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findByCourseId(string $courseId): array
    {
        return $this->createQueryBuilder('q')
            ->join('q.lesson', 'l')
            ->join('l.module', 'm')
            ->join('m.course', 'c')
            ->where('c.id = :courseId')
            ->setParameter('courseId', $courseId)
            ->getQuery()
            ->getResult();
    }

    public function save(Quiz $quiz): void
    {
        $this->getEntityManager()->persist($quiz);
        $this->getEntityManager()->flush();
    }

    public function remove(Quiz $quiz): void
    {
        $this->getEntityManager()->remove($quiz);
        $this->getEntityManager()->flush();
    }
}
