<?php

namespace App\Repository;

use App\Entity\EarlyAccessSignup;
use App\Enum\Platform;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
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
     * Newest first, filtered by a text found in the first name or the email, and by platform.
     *
     * @return Paginator<EarlyAccessSignup>
     */
    public function search(?string $text, ?Platform $platform, ?bool $invited, int $page, int $perPage): Paginator
    {
        $qb = $this->filtered($text, $platform, $invited)
            ->leftJoin('s.invitedBy', 'a')
            ->addSelect('a')
            ->orderBy('s.createdAt', 'DESC')
            ->addOrderBy('s.id', 'DESC')
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);

        return new Paginator($qb);
    }

    /**
     * @return list<EarlyAccessSignup>
     */
    public function findForExport(?string $text, ?Platform $platform, ?bool $invited): array
    {
        return $this->filtered($text, $platform, $invited)
            ->leftJoin('s.invitedBy', 'a')
            ->addSelect('a')
            ->orderBy('s.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countInvited(): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->where('s.invitedAt IS NOT NULL')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return array<string, int> signup count indexed by platform value
     */
    public function countByPlatform(): array
    {
        $rows = $this->createQueryBuilder('s')
            ->select('s.platform AS platform, COUNT(s.id) AS total')
            ->groupBy('s.platform')
            ->getQuery()
            ->getArrayResult();

        $counts = array_fill_keys(array_map(static fn (Platform $p) => $p->value, Platform::cases()), 0);
        foreach ($rows as $row) {
            $key = $row['platform'] instanceof Platform ? $row['platform']->value : $row['platform'];
            $counts[$key] = (int) $row['total'];
        }

        return $counts;
    }

    public function countSince(\DateTimeImmutable $since): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->where('s.createdAt >= :since')
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();
    }

    private function filtered(?string $text, ?Platform $platform, ?bool $invited): QueryBuilder
    {
        $qb = $this->createQueryBuilder('s');

        if (null !== $text && '' !== trim($text)) {
            $qb->andWhere('LOWER(s.firstName) LIKE :text OR s.email LIKE :text')
                ->setParameter('text', '%'.addcslashes(mb_strtolower(trim($text)), '%_\\').'%');
        }
        if (null !== $platform) {
            $qb->andWhere('s.platform = :platform')->setParameter('platform', $platform);
        }
        if (null !== $invited) {
            $qb->andWhere($invited ? 's.invitedAt IS NOT NULL' : 's.invitedAt IS NULL');
        }

        return $qb;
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
