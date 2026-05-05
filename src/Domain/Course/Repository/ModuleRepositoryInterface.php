<?php

declare(strict_types=1);

namespace App\Domain\Course\Repository;

use App\Domain\Course\Entity\Module;

interface ModuleRepositoryInterface
{
    public function findById(string $id): ?Module;

    public function save(Module $module): void;

    public function remove(Module $module): void;
}
