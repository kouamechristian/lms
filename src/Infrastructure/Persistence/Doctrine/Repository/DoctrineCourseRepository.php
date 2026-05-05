<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Course\Entity\Course;
use App\Domain\Course\Repository\CourseRepositoryInterface;
use App\Domain\Course\ValueObject\CourseId;
use App\Domain\Course\ValueObject\CourseStatus;
use App\Domain\User\ValueObject\UserId;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class DoctrineCourseRepository extends ServiceEntityRepository implements CourseRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Course::class);
    }

    public function findById(CourseId $id): ?Course
    {
        return $this->find((string) $id);
    }

    public function findBySlug(string $slug): ?Course
    {
        return $this->findOneBy(['slug' => $slug]);
    }

    public function findByInstructor(UserId $instructorId): array
    {
        return $this->findBy(['instructorId' => (string) $instructorId], ['createdAt' => 'DESC']);
    }

    public function findByStatus(CourseStatus $status): array
    {
        return $this->findBy(['status' => $status], ['createdAt' => 'DESC']);
    }

    public function findPublished(int $limit = 20, int $offset = 0): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.status = :status')
            ->setParameter('status', CourseStatus::Published)
            ->orderBy('c.publishedAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    public function search(string $query, ?string $category = null, int $limit = 20): array
    {
        $qb = $this->createQueryBuilder('c')
            ->where('c.status = :status')
            ->andWhere('(c.title LIKE :q OR c.description LIKE :q)')
            ->setParameter('status', CourseStatus::Published)
            ->setParameter('q', "%{$query}%")
            ->orderBy('c.publishedAt', 'DESC')
            ->setMaxResults($limit);

        if ($category !== null) {
            $qb->andWhere('c.category = :category')->setParameter('category', $category);
        }

        return $qb->getQuery()->getResult();
    }

    public function countByStatus(CourseStatus $status): int
    {
        return $this->count(['status' => $status]);
    }

    public function countAll(): int
    {
        return $this->count([]);
    }

    public function findAll(int $limit = 30, int $offset = 0): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    public function save(Course $course): void
    {
        $this->getEntityManager()->persist($course);
        $this->getEntityManager()->flush();
    }

    public function remove(Course $course): void
    {
        $this->getEntityManager()->remove($course);
        $this->getEntityManager()->flush();
    }
}
