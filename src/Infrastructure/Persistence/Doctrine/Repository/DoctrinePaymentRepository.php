<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Payment\Entity\Payment;
use App\Domain\Payment\Repository\PaymentRepositoryInterface;
use App\Domain\Payment\ValueObject\PaymentStatus;
use App\Domain\User\ValueObject\UserId;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class DoctrinePaymentRepository extends ServiceEntityRepository implements PaymentRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Payment::class);
    }

    public function findById(string $id): ?Payment
    {
        return $this->find($id);
    }

    public function findByTransactionId(string $transactionId): ?Payment
    {
        return $this->findOneBy(['transactionId' => $transactionId]);
    }

    public function findByEnrollmentId(string $enrollmentId): ?Payment
    {
        return $this->findOneBy(['enrollmentId' => $enrollmentId]);
    }

    public function findByUser(UserId $userId, int $limit = 20, int $offset = 0): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.userId = :userId')
            ->setParameter('userId', (string) $userId)
            ->orderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    public function findByStatus(PaymentStatus $status): array
    {
        return $this->findBy(['status' => $status], ['createdAt' => 'DESC']);
    }

    public function findByCourse(string $courseId): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.courseId = :courseId')
            ->setParameter('courseId', $courseId)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function calculateRevenue(?\DateTimeImmutable $from = null, ?\DateTimeImmutable $to = null): float
    {
        $qb = $this->createQueryBuilder('p')
            ->select('SUM(p.amount) AS revenue')
            ->where('p.status = :status')
            ->setParameter('status', PaymentStatus::Completed);

        if ($from !== null) {
            $qb->andWhere('p.paidAt >= :from')->setParameter('from', $from);
        }
        if ($to !== null) {
            $qb->andWhere('p.paidAt <= :to')->setParameter('to', $to);
        }

        return (float) ($qb->getQuery()->getSingleScalarResult() ?? 0);
    }

    public function calculateRevenueByMonth(int $year): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $table = $this->getClassMetadata()->getTableName();

        $sql = "
            SELECT MONTH(paid_at) AS month, SUM(amount) AS revenue, COUNT(id) AS cnt
            FROM {$table}
            WHERE status = :status
              AND YEAR(paid_at) = :year
              AND paid_at IS NOT NULL
            GROUP BY MONTH(paid_at)
            ORDER BY MONTH(paid_at) ASC
        ";

        $rows = $conn->executeQuery($sql, [
            'status' => PaymentStatus::Completed->value,
            'year'   => $year,
        ])->fetchAllAssociative();

        $result = array_fill(1, 12, ['revenue' => 0.0, 'count' => 0]);
        foreach ($rows as $row) {
            $result[(int) $row['month']] = [
                'revenue' => (float) $row['revenue'],
                'count'   => (int) $row['cnt'],
            ];
        }
        return $result;
    }

    public function countByStatus(PaymentStatus $status): int
    {
        return $this->count(['status' => $status]);
    }

    public function countAll(): int
    {
        return $this->count([]);
    }

    public function findAll(int $limit = 20, int $offset = 0): array
    {
        return $this->createQueryBuilder('p')
            ->orderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    public function save(Payment $payment): void
    {
        $this->getEntityManager()->persist($payment);
        $this->getEntityManager()->flush();
    }
}
