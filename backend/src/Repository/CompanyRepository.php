<?php

namespace App\Repository;

use App\Entity\Company;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Company>
 */
class CompanyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Company::class);
    }

    public function findBySlug(string $slug): ?Company
    {
        return $this->createQueryBuilder('c')
            ->where('c.slug = :slug')
            ->andWhere('c.isActive = :active')
            ->setParameter('slug', $slug)
            ->setParameter('active', true)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findByDomain(string $domain): ?Company
    {
        return $this->createQueryBuilder('c')
            ->where('c.domain = :domain')
            ->andWhere('c.isActive = :active')
            ->setParameter('domain', $domain)
            ->setParameter('active', true)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
