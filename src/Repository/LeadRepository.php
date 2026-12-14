<?php

namespace App\Repository;

use App\Entity\Lead;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Lead>
 */
class LeadRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Lead::class);
    }

    public function filtered(?string $q, ?string $status): QueryBuilder
    {
        $qb = $this->createQueryBuilder('l')->orderBy('l.createdAt', 'DESC');

        if ($q !== null && trim($q) !== '') {
            $qb->andWhere('l.name LIKE :q OR l.email LIKE :q OR l.company LIKE :q OR l.message LIKE :q OR l.notes LIKE :q')
               ->setParameter('q', '%'.addcslashes(trim($q), '%_\\').'%');
        }
        if ($status !== null && isset(Lead::STATUSES[$status])) {
            $qb->andWhere('l.status = :s')->setParameter('s', $status);
        }

        return $qb;
    }

    /** @return array{items: Lead[], total: int, pages: int, page: int} */
    public function page(?string $q, ?string $status, int $page, int $perPage = 25): array
    {
        $qb = $this->filtered($q, $status);
        $total = (int) (clone $qb)->select('COUNT(l.id)')->resetDQLPart('orderBy')->getQuery()->getSingleScalarResult();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $items = $qb->setFirstResult(($page - 1) * $perPage)->setMaxResults($perPage)->getQuery()->getResult();

        return ['items' => $items, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    /** @return array<string, int> */
    public function countByStatus(): array
    {
        $rows = $this->createQueryBuilder('l')->select('l.status AS s, COUNT(l.id) AS n')->groupBy('l.status')->getQuery()->getArrayResult();
        $out = array_fill_keys(array_keys(Lead::STATUSES), 0);
        foreach ($rows as $r) { $out[$r['s']] = (int) $r['n']; }

        return $out;
    }
}
