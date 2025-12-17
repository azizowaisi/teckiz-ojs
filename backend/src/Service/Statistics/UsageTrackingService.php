<?php

namespace App\Service\Statistics;

use App\Entity\Company;
use App\Entity\UsageEvent;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service for tracking usage events
 */
class UsageTrackingService
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Track a usage event
     */
    public function trackEvent(
        string $eventType,
        string $entityType,
        string $entityId,
        Company $company,
        ?string $ipAddress = null,
        ?string $userAgent = null,
        ?string $countryCode = null,
        ?string $institutionId = null
    ): UsageEvent {
        $event = new UsageEvent();
        $event->setEventType($eventType);
        $event->setEntityType($entityType);
        $event->setEntityId($entityId);
        $event->setCompany($company);
        $event->setIpAddress($ipAddress);
        $event->setUserAgent($userAgent);
        $event->setCountryCode($countryCode);
        $event->setInstitutionId($institutionId);

        $this->entityManager->persist($event);
        $this->entityManager->flush();

        return $event;
    }

    /**
     * Track an article request
     */
    public function trackArticleRequest(
        string $articleId,
        Company $company,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): UsageEvent {
        return $this->trackEvent(
            'request',
            'article',
            $articleId,
            $company,
            $ipAddress,
            $userAgent
        );
    }

    /**
     * Track an article investigation (view, download)
     */
    public function trackArticleInvestigation(
        string $articleId,
        Company $company,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): UsageEvent {
        return $this->trackEvent(
            'investigation',
            'article',
            $articleId,
            $company,
            $ipAddress,
            $userAgent
        );
    }
}

