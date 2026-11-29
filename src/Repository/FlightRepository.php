<?php

namespace App\Repository;

use App\Entity\Flight;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Flight>
 */
class FlightRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Flight::class);
    }

    /**
     * Tìm chuyến bay còn chưa cất cánh, lọc theo điểm đi, điểm đến, ngày.
     *
     * @return Flight[]
     */
    public function search(?string $from, ?string $to, ?\DateTimeImmutable $day, int $limit = 30): array
    {
        $qb = $this->createQueryBuilder('f')
            ->andWhere('f.departureAt > :now')->setParameter('now', new \DateTimeImmutable())
            ->orderBy('f.departureAt', 'ASC')
            ->setMaxResults($limit);

        if ($from) {
            $qb->andWhere('f.origin = :from')->setParameter('from', $from);
        }
        if ($to) {
            $qb->andWhere('f.destination = :to')->setParameter('to', $to);
        }
        if ($day) {
            $qb->andWhere('f.departureAt >= :d0 AND f.departureAt < :d1')
                ->setParameter('d0', $day->setTime(0, 0))
                ->setParameter('d1', $day->setTime(0, 0)->modify('+1 day'));
        }

        return $qb->getQuery()->getResult();
    }
}
