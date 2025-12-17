<?php

namespace App\Service\Oai;

use App\Entity\Article;

/**
 * MARCXML metadata formatter
 */
class MarcXmlFormatter implements OaiMetadataFormatterInterface
{
    public function format(object $entity): array
    {
        if (!$entity instanceof Article) {
            return [];
        }

        // MARCXML is similar to MARC but in XML format
        $marcFormatter = new MarcFormatter();
        $marcData = $marcFormatter->format($entity);

        // Wrap in collection element
        return [
            'collection' => [
                'xmlns' => 'http://www.loc.gov/MARC21/slim',
                'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
                'xsi:schemaLocation' => 'http://www.loc.gov/MARC21/slim http://www.loc.gov/standards/marcxml/schema/MARC21slim.xsd',
                'record' => $marcData['record'] ?? [],
            ],
        ];
    }

    public function getMetadataPrefix(): string
    {
        return 'marcxml';
    }
}

