<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Course\Entity\Module;
use App\Domain\Course\Repository\ModuleRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class DoctrineModuleRepository extends ServiceEntityRepository implements ModuleRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Module::class);
    }

    public function findById(string $id): ?Module
    {
        return $this->find($id);
    }

    public function save(Module $module): void
    {
        $this->getEntityManager()->persist($module);
        $this->getEntityManager()->flush();
    }

    public function remove(Module $module): void
    {
        $this->getEntityManager()->remove($module);
        $this->getEntityManager()->flush();
    }
}
