<?php

namespace App\Repository;

use App\Entity\BoardColumn;
use App\Entity\Task;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Task>
 */
class TaskRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Task::class);
    }

    public function findMaxPosition(BoardColumn $column): int
    {
        $result = $this->createQueryBuilder('t')
            ->select('MAX(t.position)')
            ->andWhere('t.column = :column')
            ->setParameter('column', $column)
            ->getQuery()
            ->getSingleScalarResult();

        return $result ? (int) $result : -1;
    }
}
