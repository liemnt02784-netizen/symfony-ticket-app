<?php

namespace App\Repository;

use App\Entity\Flight;
use App\Entity\Ticket;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Ticket>
 */
class TicketRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Ticket::class);
    }

    /**
     * Các ghế đã có người đặt trên một chuyến bay (bỏ qua vé đang sửa).
     *
     * @return string[]
     */
    public function takenSeats(Flight $flight, ?Ticket $except = null): array
    {
        $qb = $this->createQueryBuilder('t')->select('t.seat')->andWhere('t.flight = :f')->setParameter('f', $flight);
        if ($except && $except->getId()) {
            $qb->andWhere('t != :me')->setParameter('me', $except);
        }

        return array_column($qb->getQuery()->getArrayResult(), 'seat');
    }
}
