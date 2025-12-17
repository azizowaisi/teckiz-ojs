<?php

namespace App\Service\Oai;

/**
 * Factory for creating OAI metadata formatters
 */
class OaiMetadataFormatterFactory
{
    public function create(string $metadataPrefix): ?OaiMetadataFormatterInterface
    {
        return match ($metadataPrefix) {
            'oai_dc' => new DublinCoreFormatter(),
            'marc' => new MarcFormatter(),
            'marcxml' => new MarcXmlFormatter(),
            default => null,
        };
    }
}

