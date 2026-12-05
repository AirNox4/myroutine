<?php

namespace App\Repository;

use App\Entity\EarlyAccessSignup;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EarlyAccessSignup>
 */
class EarlyAccessSignupRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EarlyAccessSignup::class);
    }

    /**
     * Rank of a signup in the waiting list (1 for the first one).
     */
    public function positionOf(int $id): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->where('s.id <= :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
