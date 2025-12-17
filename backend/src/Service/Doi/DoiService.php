<?php

namespace App\Service\Doi;

use App\Entity\Article;
use App\Entity\Issue;
use App\Entity\Journal;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Main DOI service that manages DOI registration across different agencies
 */
class DoiService
{
    private EntityManagerInterface $entityManager;
    private ?DoiRegistrationAgencyInterface $agency = null;
    private LoggerInterface $logger;

    public function __construct(
        EntityManagerInterface $entityManager,
        LoggerInterface $logger
    ) {
        $this->entityManager = $entityManager;
        $this->logger = $logger;
    }

    /**
     * Set the DOI registration agency to use
     */
    public function setAgency(DoiRegistrationAgencyInterface $agency): void
    {
        $this->agency = $agency;
    }

    /**
     * Register DOI for an article
     */
    public function registerArticleDoi(Article $article, bool $autoSave = true): array
    {
        if (!$this->agency) {
            return [
                'success' => false,
                'doi' => null,
                'message' => 'No DOI registration agency configured'
            ];
        }

        $result = $this->agency->registerArticle($article);

        if ($result['success'] && $result['doi']) {
            $article->setDoi($result['doi']);
            $article->setDoiStatus('registered');

            if ($autoSave) {
                $this->entityManager->persist($article);
                $this->entityManager->flush();
            }

            $this->logger->info('DOI registered for article', [
                'article_id' => $article->getId(),
                'doi' => $result['doi']
            ]);
        } else {
            $article->setDoiStatus('failed');
            if ($autoSave) {
                $this->entityManager->persist($article);
                $this->entityManager->flush();
            }
        }

        return $result;
    }

    /**
     * Register DOI for an issue
     */
    public function registerIssueDoi(Issue $issue, bool $autoSave = true): array
    {
        if (!$this->agency) {
            return [
                'success' => false,
                'doi' => null,
                'message' => 'No DOI registration agency configured'
            ];
        }

        $result = $this->agency->registerIssue($issue);

        if ($result['success'] && $result['doi']) {
            $issue->setDoi($result['doi']);
            $issue->setDoiStatus('registered');

            if ($autoSave) {
                $this->entityManager->persist($issue);
                $this->entityManager->flush();
            }

            $this->logger->info('DOI registered for issue', [
                'issue_id' => $issue->getId(),
                'doi' => $result['doi']
            ]);
        } else {
            $issue->setDoiStatus('failed');
            if ($autoSave) {
                $this->entityManager->persist($issue);
                $this->entityManager->flush();
            }
        }

        return $result;
    }

    /**
     * Update metadata for an existing DOI
     */
    public function updateDoiMetadata(Article|Issue $entity): array
    {
        if (!$this->agency) {
            return [
                'success' => false,
                'message' => 'No DOI registration agency configured'
            ];
        }

        $doi = $entity instanceof Article ? $entity->getDoi() : $entity->getDoi();
        
        if (!$doi) {
            return [
                'success' => false,
                'message' => 'Entity does not have a DOI'
            ];
        }

        return $this->agency->updateMetadata($doi, $entity);
    }

    /**
     * Check DOI status
     */
    public function checkDoiStatus(string $doi): array
    {
        if (!$this->agency) {
            return [
                'status' => 'unknown',
                'message' => 'No DOI registration agency configured'
            ];
        }

        return $this->agency->checkStatus($doi);
    }

    /**
     * Get configured agency name
     */
    public function getAgencyName(): ?string
    {
        return $this->agency?->getDisplayName();
    }
}

