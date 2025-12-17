<?php

namespace App\Service\Doi;

use App\Entity\Article;
use App\Entity\Issue;

/**
 * Interface for DOI registration agencies (CrossRef, DataCite, etc.)
 */
interface DoiRegistrationAgencyInterface
{
    /**
     * Register a DOI for an article
     *
     * @param Article $article
     * @return array ['success' => bool, 'doi' => string|null, 'message' => string]
     */
    public function registerArticle(Article $article): array;

    /**
     * Register a DOI for an issue
     *
     * @param Issue $issue
     * @return array ['success' => bool, 'doi' => string|null, 'message' => string]
     */
    public function registerIssue(Issue $issue): array;

    /**
     * Update metadata for an existing DOI
     *
     * @param string $doi
     * @param Article|Issue $entity
     * @return array ['success' => bool, 'message' => string]
     */
    public function updateMetadata(string $doi, Article|Issue $entity): array;

    /**
     * Check the status of a DOI registration
     *
     * @param string $doi
     * @return array ['status' => string, 'message' => string]
     */
    public function checkStatus(string $doi): array;

    /**
     * Get the display name of the agency
     */
    public function getDisplayName(): string;

    /**
     * Check if the service is properly configured
     */
    public function isConfigured(): bool;
}

