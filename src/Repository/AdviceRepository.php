<?php

namespace App\Repository;

use App\Entity\Advice;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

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
        
        $totalItems = $this->count([]);
        $totalPages = (int) ceil($totalItems / $limit);

        if ($totalItems > 0 && $page > $totalPages) {
            throw new NotFoundHttpException('Cette page n’existe pas.');
        }

        return $this->createQueryBuilder('b')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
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
