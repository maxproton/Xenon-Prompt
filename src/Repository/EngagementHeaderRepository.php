<?php

namespace App\Repository;

use App\Entity\EngagementHeader;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EngagementHeader>
 */
class EngagementHeaderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EngagementHeader::class);
    }

        /**
         * @return EngagementHeader[] Returns an array of EngagementHeader objects
         */
        public function findInProgress(): array
        {
            return $this->createQueryBuilder('e')
                ->andWhere('e.status IN (:statuses)')
                ->setParameter('statuses', ['PRECOLLECTING', 'COLLECTING'])
                ->orderBy('e.id', 'ASC')
                ->getQuery()
                ->getResult()
                ;
        }

    //    public function findOneBySomeField($value): ?EngagementHeader
    //    {
    //        return $this->createQueryBuilder('e')
    //            ->andWhere('e.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
