<?php

namespace App\Doctrine;

use App\Entity\Company;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;

class CompanyFilter extends SQLFilter
{
    public function addFilterConstraint(ClassMetadata $targetEntity, $targetTableAlias): string
    {
        if (!$targetEntity->hasAssociation('company')) {
            return '';
        }

        $companyId = $this->getParameter('company_id');
        if (!$companyId) {
            return '';
        }

        return sprintf('%s.company_id = %s', $targetTableAlias, $companyId);
    }
}

