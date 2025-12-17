<?php

namespace App\Repository;

use App\Entity\Article;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Article>
 */
class ArticleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Article::class);
    }

    /**
     * Find articles by filters for OAI-PMH
     *
     * @param string|null $journalId
     * @param \DateTimeImmutable|null $from
     * @param \DateTimeImmutable|null $until
     * @return Article[]
     */
    public function findByFilters(?string $journalId = null, ?\DateTimeImmutable $from = null, ?\DateTimeImmutable $until = null): array
    {
        $qb = $this->createQueryBuilder('a')
            ->join('a.issue', 'i')
            ->join('i.journal', 'j')
            ->where('a.id IS NOT NULL');

        if ($journalId) {
            $qb->andWhere('j.id = :journalId')
                ->setParameter('journalId', $journalId);
        }

        if ($from) {
            $qb->andWhere('a.updatedAt >= :from OR a.createdAt >= :from')
                ->setParameter('from', $from);
        }

        if ($until) {
            $qb->andWhere('a.updatedAt <= :until OR a.createdAt <= :until')
                ->setParameter('until', $until);
        }

        return $qb->getQuery()->getResult();
    }
}

