<?php

namespace App\Repository;

use App\Entity\UsageEvent;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UsageEvent>
 */
class UsageEventRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UsageEvent::class);
    }

    /**
     * Get usage events for COUNTER reports
     *
     * @param string|null $companyId
     * @param string|null $entityType
     * @param string|null $entityId
     * @param \DateTimeImmutable|null $from
     * @param \DateTimeImmutable|null $until
     * @return UsageEvent[]
     */
    public function findForCounterReport(
        ?string $companyId = null,
        ?string $entityType = null,
        ?string $entityId = null,
        ?\DateTimeImmutable $from = null,
        ?\DateTimeImmutable $until = null
    ): array {
        $qb = $this->createQueryBuilder('ue')
            ->where('ue.id IS NOT NULL');

        if ($companyId) {
            $qb->andWhere('ue.company = :companyId')
                ->setParameter('companyId', $companyId);
        }

        if ($entityType) {
            $qb->andWhere('ue.entityType = :entityType')
                ->setParameter('entityType', $entityType);
        }

        if ($entityId) {
            $qb->andWhere('ue.entityId = :entityId')
                ->setParameter('entityId', $entityId);
        }

        if ($from) {
            $qb->andWhere('ue.createdAt >= :from')
                ->setParameter('from', $from);
        }

        if ($until) {
            $qb->andWhere('ue.createdAt <= :until')
                ->setParameter('until', $until);
        }

        return $qb->orderBy('ue.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Count unique requests (COUNTER metric)
     */
    public function countUniqueRequests(
        ?string $companyId = null,
        ?string $entityType = null,
        ?string $entityId = null,
        ?\DateTimeImmutable $from = null,
        ?\DateTimeImmutable $until = null
    ): int {
        $events = $this->findForCounterReport($companyId, $entityType, $entityId, $from, $until);
        
        // Count unique IP addresses per entity
        $uniqueRequests = [];
        foreach ($events as $event) {
            if ($event->getEventType() === 'request') {
                $key = $event->getEntityId() . '_' . $event->getIpAddress();
                if (!isset($uniqueRequests[$key])) {
                    $uniqueRequests[$key] = true;
                }
            }
        }

        return count($uniqueRequests);
    }
}

