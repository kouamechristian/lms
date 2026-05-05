<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Domain\User\ValueObject\Email;
use App\Domain\User\ValueObject\Role;
use App\Domain\User\ValueObject\UserId;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class DoctrineUserRepository extends ServiceEntityRepository implements UserRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function findById(UserId $id): ?User
    {
        return $this->find((string) $id);
    }

    public function findByEmail(Email $email): ?User
    {
        return $this->findOneBy(['email' => (string) $email]);
    }

    public function findByPasswordResetToken(string $token): ?User
    {
        return $this->createQueryBuilder('u')
            ->where('u.passwordResetToken = :token')
            ->andWhere('u.passwordResetExpiresAt > :now')
            ->setParameter('token', $token)
            ->setParameter('now', new \DateTimeImmutable())
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAll(int $limit = 50, int $offset = 0): array
    {
        return $this->createQueryBuilder('u')
            ->orderBy('u.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    public function findByRole(Role $role, bool $activeOnly = true): array
    {
        $conn  = $this->getEntityManager()->getConnection();
        $table = $this->getClassMetadata()->getTableName();

        $sql = "SELECT id FROM {$table} WHERE JSON_CONTAINS(roles, :role) = 1"
             . ($activeOnly ? " AND is_active = 1" : "")
             . " ORDER BY last_name ASC";

        $ids = $conn->executeQuery($sql, ['role' => json_encode($role->value)])
                    ->fetchFirstColumn();

        if (empty($ids)) {
            return [];
        }

        return $this->createQueryBuilder('u')
            ->where('u.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->orderBy('u.lastName', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function search(string $query, int $limit = 20): array
    {
        return $this->createQueryBuilder('u')
            ->where('u.email LIKE :q OR u.firstName LIKE :q OR u.lastName LIKE :q')
            ->setParameter('q', "%{$query}%")
            ->orderBy('u.lastName', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countAll(): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countByRole(Role $role): int
    {
        $conn  = $this->getEntityManager()->getConnection();
        $table = $this->getClassMetadata()->getTableName();

        return (int) $conn->executeQuery(
            "SELECT COUNT(id) FROM {$table} WHERE JSON_CONTAINS(roles, :role) = 1",
            ['role' => json_encode($role->value)]
        )->fetchOne();
    }

    public function countActive(): int
    {
        return $this->count(['isActive' => true]);
    }

    public function save(User $user): void
    {
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    public function remove(User $user): void
    {
        $this->getEntityManager()->remove($user);
        $this->getEntityManager()->flush();
    }

    public function existsByEmail(Email $email): bool
    {
        return $this->count(['email' => (string) $email]) > 0;
    }
}
