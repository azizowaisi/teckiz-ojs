<?php

namespace App\Service\Oai;

/**
 * Interface for OAI metadata formatters
 */
interface OaiMetadataFormatterInterface
{
    /**
     * Format an entity (Article, Issue) as OAI metadata
     *
     * @param object $entity
     * @return array Metadata in format suitable for XML conversion
     */
    public function format(object $entity): array;

    /**
     * Get the metadata prefix (e.g., 'oai_dc', 'marc')
     */
    public function getMetadataPrefix(): string;
}

