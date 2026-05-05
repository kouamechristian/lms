<?php

declare(strict_types=1);

namespace App\Domain\User\Repository;

use App\Domain\User\Entity\User;
use App\Domain\User\ValueObject\Email;
use App\Domain\User\ValueObject\Role;
use App\Domain\User\ValueObject\UserId;

interface UserRepositoryInterface
{
    public function findById(UserId $id): ?User;

    public function findByEmail(Email $email): ?User;

    public function findByPasswordResetToken(string $token): ?User;

    /** @return User[] */
    public function findAll(int $limit = 50, int $offset = 0): array;

    /** @return User[] */
    public function findByRole(Role $role, bool $activeOnly = true): array;

    /** @return User[] */
    public function search(string $query, int $limit = 20): array;

    public function countAll(): int;

    public function countByRole(Role $role): int;

    public function countActive(): int;

    public function save(User $user): void;

    public function remove(User $user): void;

    public function existsByEmail(Email $email): bool;
}
