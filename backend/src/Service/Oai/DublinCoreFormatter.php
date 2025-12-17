<?php

namespace App\Service\Oai;

use App\Entity\Article;

/**
 * Dublin Core metadata formatter (oai_dc)
 */
class DublinCoreFormatter implements OaiMetadataFormatterInterface
{
    public function format(object $entity): array
    {
        if (!$entity instanceof Article) {
            return [];
        }

        $journal = $entity->getIssue()?->getJournal();
        $submission = $entity->getSubmission();
        $author = $submission?->getAuthor();

        $metadata = [
            'dc' => [
                'xmlns:dc' => 'http://purl.org/dc/elements/1.1/',
                'xmlns:oai_dc' => 'http://www.openarchives.org/OAI/2.0/oai_dc/',
                'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
                'xsi:schemaLocation' => 'http://www.openarchives.org/OAI/2.0/oai_dc/ http://www.openarchives.org/OAI/2.0/oai_dc.xsd',
            ],
            'dc:title' => $entity->getTitle(),
            'dc:creator' => $author ? trim(($author->getFirstName() ?? '') . ' ' . ($author->getLastName() ?? '')) : '',
            'dc:subject' => $entity->getKeywords() ? explode(',', $entity->getKeywords()) : [],
            'dc:description' => $entity->getAbstract() ?? '',
            'dc:publisher' => $journal?->getCompany()?->getName() ?? '',
            'dc:contributor' => [],
            'dc:date' => $entity->getIssue()?->getPublishedAt()?->format('Y-m-d') ?? '',
            'dc:type' => 'text',
            'dc:format' => 'application/pdf',
            'dc:identifier' => [],
            'dc:source' => $journal?->getTitle() ?? '',
            'dc:language' => 'en',
            'dc:relation' => [],
            'dc:coverage' => [],
            'dc:rights' => [],
        ];

        // Add identifiers
        if ($entity->getDoi()) {
            $metadata['dc:identifier'][] = 'https://doi.org/' . $entity->getDoi();
        }
        $metadata['dc:identifier'][] = $entity->getId();

        // Add ISSN
        if ($journal?->getIssn()) {
            $metadata['dc:identifier'][] = 'ISSN: ' . $journal->getIssn();
        }

        return $metadata;
    }

    public function getMetadataPrefix(): string
    {
        return 'oai_dc';
    }
}

