<?php

namespace App\Repository;

use App\Entity\Advice;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Advice>
 */
class AdviceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Advice::class);
    }

    public function findAllWithPagination(int $page, int $limit) {
        $qb = $this->createQueryBuilder('b')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);
        return $qb->getQuery()->getResult();
    }

    /**
    * @return Advice[] Returns an array of Advice objects
    */   
    public function findByMonth(string $month): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('JSON_CONTAINS(a.months, :month) = 1')
            ->setParameter('month', json_encode($month))
            ->getQuery()
            ->getResult();
    }
}
