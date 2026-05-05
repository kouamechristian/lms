<?php

declare(strict_types=1);

namespace App\Domain\Course\Repository;

use App\Domain\Course\Entity\Category;

interface CategoryRepositoryInterface
{
    public function findById(string $id): ?Category;

    public function findBySlug(string $slug): ?Category;

    /** @return Category[] */
    public function findAll(): array;

    /** @return Category[] Only root-level (no parent) active categories */
    public function findRoots(bool $activeOnly = true): array;

    /** @return Category[] Direct children of the given parent */
    public function findChildren(Category $parent, bool $activeOnly = true): array;

    /** @return Category[] Flat list with course counts */
    public function findWithCourseCounts(): array;

    public function save(Category $category): void;

    public function remove(Category $category): void;

    public function existsBySlug(string $slug): bool;
}
