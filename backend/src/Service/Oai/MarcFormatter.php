<?php

namespace App\Service\Oai;

use App\Entity\Article;

/**
 * MARC metadata formatter
 */
class MarcFormatter implements OaiMetadataFormatterInterface
{
    public function format(object $entity): array
    {
        if (!$entity instanceof Article) {
            return [];
        }

        $journal = $entity->getIssue()?->getJournal();
        $submission = $entity->getSubmission();
        $author = $submission?->getAuthor();

        // MARC format - simplified implementation
        return [
            'record' => [
                'xmlns' => 'http://www.loc.gov/MARC21/slim',
                'leader' => '     nam a22     a  4500',
                'controlfield' => [
                    ['tag' => '001', 'value' => $entity->getId()],
                    ['tag' => '005', 'value' => $entity->getUpdatedAt()?->format('YmdHis.v') ?? ''],
                ],
                'datafield' => [
                    ['tag' => '245', 'ind1' => '0', 'ind2' => '0', 'subfield' => [['code' => 'a', 'value' => $entity->getTitle()]]],
                    ['tag' => '100', 'ind1' => '1', 'ind2' => ' ', 'subfield' => [
                        ['code' => 'a', 'value' => $author ? trim(($author->getLastName() ?? '') . ', ' . ($author->getFirstName() ?? '')) : ''],
                    ]],
                    ['tag' => '260', 'ind1' => ' ', 'ind2' => ' ', 'subfield' => [
                        ['code' => 'a', 'value' => $journal?->getCompany()?->getName() ?? ''],
                        ['code' => 'c', 'value' => $entity->getIssue()?->getPublishedAt()?->format('Y') ?? ''],
                    ]],
                    ['tag' => '773', 'ind1' => '0', 'ind2' => ' ', 'subfield' => [
                        ['code' => 't', 'value' => $journal?->getTitle() ?? ''],
                        ['code' => 'x', 'value' => $journal?->getIssn() ?? ''],
                    ]],
                ],
            ],
        ];
    }

    public function getMetadataPrefix(): string
    {
        return 'marc';
    }
}

