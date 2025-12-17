<?php

namespace App\Service\Oai;

use App\Repository\ArticleRepository;
use App\Repository\IssueRepository;
use App\Repository\JournalRepository;
use Symfony\Component\HttpFoundation\Response;

/**
 * OAI-PMH Service
 * 
 * Handles OAI-PMH 2.0 protocol implementation
 */
class OaiService
{
    private string $repositoryName;
    private string $baseUrl;
    private string $adminEmail;
    private string $repositoryId;
    private int $maxRecordsPerPage;

    public function __construct(
        private JournalRepository $journalRepository,
        private IssueRepository $issueRepository,
        private ArticleRepository $articleRepository,
        private OaiMetadataFormatterFactory $formatterFactory,
        string $repositoryName = 'Teckiz OJS Repository',
        string $baseUrl = 'http://localhost:8000/oai',
        string $adminEmail = 'admin@example.com',
        string $repositoryId = 'oai:example.com',
        int $maxRecordsPerPage = 100
    ) {
        $this->repositoryName = $repositoryName;
        $this->baseUrl = $baseUrl;
        $this->adminEmail = $adminEmail;
        $this->repositoryId = $repositoryId;
        $this->maxRecordsPerPage = $maxRecordsPerPage;
    }

    public function identify(): string
    {
        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><OAI-PMH></OAI-PMH>');
        $xml->addAttribute('xmlns', 'http://www.openarchives.org/OAI/2.0/');
        $xml->addAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $xml->addAttribute('xsi:schemaLocation', 'http://www.openarchives.org/OAI/2.0/ http://www.openarchives.org/OAI/2.0/OAI-PMH.xsd');

        $responseDate = $xml->addChild('responseDate', gmdate('Y-m-d\TH:i:s\Z'));
        $request = $xml->addChild('request', $this->baseUrl);
        $request->addAttribute('verb', 'Identify');

        $identify = $xml->addChild('Identify');
        $identify->addChild('repositoryName', $this->repositoryName);
        $identify->addChild('baseURL', $this->baseUrl);
        $identify->addChild('protocolVersion', '2.0');
        $identify->addChild('adminEmail', $this->adminEmail);
        $identify->addChild('earliestDatestamp', '1970-01-01T00:00:00Z');
        $identify->addChild('deletedRecord', 'no');
        $identify->addChild('granularity', 'YYYY-MM-DDThh:mm:ssZ');

        $description = $identify->addChild('description');
        $oaiIdentifier = $description->addChild('oai-identifier', '', 'http://www.openarchives.org/OAI/2.0/oai-identifier');
        $oaiIdentifier->addAttribute('xmlns', 'http://www.openarchives.org/OAI/2.0/oai-identifier');
        $oaiIdentifier->addAttribute('xsi:schemaLocation', 'http://www.openarchives.org/OAI/2.0/oai-identifier http://www.openarchives.org/OAI/2.0/oai-identifier.xsd');
        $oaiIdentifier->addChild('scheme', 'oai');
        $oaiIdentifier->addChild('repositoryIdentifier', $this->repositoryId);
        $oaiIdentifier->addChild('delimiter', ':');
        $oaiIdentifier->addChild('sampleIdentifier', $this->repositoryId . ':article/1');

        return $xml->asXML();
    }

    public function listMetadataFormats(?string $identifier = null): array
    {
        // If identifier is provided, check if it exists
        if ($identifier) {
            $entity = $this->parseIdentifier($identifier);
            if (!$entity) {
                return ['error' => 'idDoesNotExist'];
            }
        }

        return [
            'metadataFormat' => [
                [
                    'metadataPrefix' => 'oai_dc',
                    'schema' => 'http://www.openarchives.org/OAI/2.0/oai_dc.xsd',
                    'metadataNamespace' => 'http://www.openarchives.org/OAI/2.0/oai_dc/'
                ],
                [
                    'metadataPrefix' => 'marc',
                    'schema' => 'http://www.loc.gov/standards/marcxml/schema/MARC21slim.xsd',
                    'metadataNamespace' => 'http://www.loc.gov/MARC21/slim'
                ],
                [
                    'metadataPrefix' => 'marcxml',
                    'schema' => 'http://www.loc.gov/standards/marcxml/schema/MARC21slim.xsd',
                    'metadataNamespace' => 'http://www.loc.gov/MARC21/slim'
                ],
            ]
        ];
    }

    public function listSets(?string $resumptionToken = null): array
    {
        // Sets represent journals
        $journals = $this->journalRepository->findAll();
        
        $sets = [];
        foreach ($journals as $journal) {
            $sets[] = [
                'setSpec' => 'journal:' . $journal->getId(),
                'setName' => $journal->getTitle(),
            ];
        }

        return [
            'set' => $sets
        ];
    }

    public function listIdentifiers(string $metadataPrefix, ?string $from = null, ?string $until = null, ?string $set = null, ?string $resumptionToken = null): array
    {
        $formatter = $this->formatterFactory->create($metadataPrefix);
        if (!$formatter) {
            return ['error' => 'cannotDisseminateFormat'];
        }

        // Parse filters
        $journalId = null;
        if ($set && preg_match('/^journal:(.+)$/', $set, $matches)) {
            $journalId = $matches[1];
        }

        $fromDate = $from ? new \DateTimeImmutable($from) : null;
        $untilDate = $until ? new \DateTimeImmutable($until) : null;

        // Get articles
        $articles = $this->articleRepository->findByFilters($journalId, $fromDate, $untilDate);

        $identifiers = [];
        foreach ($articles as $article) {
            $identifier = $this->buildIdentifier($article->getId(), 'article');
            $datestamp = $article->getUpdatedAt()?->format('Y-m-d\TH:i:s\Z') ?? $article->getCreatedAt()?->format('Y-m-d\TH:i:s\Z');
            
            $identifiers[] = [
                'identifier' => $identifier,
                'datestamp' => $datestamp,
                'setSpec' => 'journal:' . $article->getIssue()?->getJournal()?->getId(),
            ];
        }

        return [
            'header' => $identifiers
        ];
    }

    public function listRecords(string $metadataPrefix, ?string $from = null, ?string $until = null, ?string $set = null, ?string $resumptionToken = null): array
    {
        $formatter = $this->formatterFactory->create($metadataPrefix);
        if (!$formatter) {
            return ['error' => 'cannotDisseminateFormat'];
        }

        // Parse filters
        $journalId = null;
        if ($set && preg_match('/^journal:(.+)$/', $set, $matches)) {
            $journalId = $matches[1];
        }

        $fromDate = $from ? new \DateTimeImmutable($from) : null;
        $untilDate = $until ? new \DateTimeImmutable($until) : null;

        // Get articles
        $articles = $this->articleRepository->findByFilters($journalId, $fromDate, $untilDate);

        $records = [];
        foreach ($articles as $article) {
            $identifier = $this->buildIdentifier($article->getId(), 'article');
            $datestamp = $article->getUpdatedAt()?->format('Y-m-d\TH:i:s\Z') ?? $article->getCreatedAt()?->format('Y-m-d\TH:i:s\Z');
            
            $metadata = $formatter->format($article);

            $records[] = [
                'header' => [
                    'identifier' => $identifier,
                    'datestamp' => $datestamp,
                    'setSpec' => 'journal:' . $article->getIssue()?->getJournal()?->getId(),
                ],
                'metadata' => $metadata,
            ];
        }

        return [
            'record' => $records
        ];
    }

    public function getRecord(string $identifier, string $metadataPrefix): ?array
    {
        $formatter = $this->formatterFactory->create($metadataPrefix);
        if (!$formatter) {
            return null;
        }

        $entity = $this->parseIdentifier($identifier);
        if (!$entity) {
            return null;
        }

        $datestamp = $entity->getUpdatedAt()?->format('Y-m-d\TH:i:s\Z') ?? $entity->getCreatedAt()?->format('Y-m-d\TH:i:s\Z');
        $metadata = $formatter->format($entity);

        return [
            'record' => [
                'header' => [
                    'identifier' => $identifier,
                    'datestamp' => $datestamp,
                    'setSpec' => 'journal:' . $entity->getIssue()?->getJournal()?->getId(),
                ],
                'metadata' => $metadata,
            ]
        ];
    }

    public function resumeListSets(string $resumptionToken): array
    {
        // Simple implementation - in production, decode token and resume
        return $this->listSets();
    }

    public function resumeListIdentifiers(string $resumptionToken): array
    {
        // Simple implementation - in production, decode token and resume
        return $this->listIdentifiers('oai_dc');
    }

    public function resumeListRecords(string $resumptionToken): array
    {
        // Simple implementation - in production, decode token and resume
        return $this->listRecords('oai_dc');
    }

    public function buildResponse(string $verb, array $data): string
    {
        if (isset($data['error'])) {
            return $this->errorResponse($data['error'], $data['message'] ?? '');
        }

        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><OAI-PMH></OAI-PMH>');
        $xml->addAttribute('xmlns', 'http://www.openarchives.org/OAI/2.0/');
        $xml->addAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $xml->addAttribute('xsi:schemaLocation', 'http://www.openarchives.org/OAI/2.0/ http://www.openarchives.org/OAI/2.0/OAI-PMH.xsd');

        $xml->addChild('responseDate', gmdate('Y-m-d\TH:i:s\Z'));
        $request = $xml->addChild('request', $this->baseUrl);
        $request->addAttribute('verb', $verb);

        $verbElement = $xml->addChild($verb);
        $this->addResponseData($verbElement, $data);

        return $xml->asXML();
    }

    public function errorResponse(string $code, string $message): Response
    {
        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><OAI-PMH></OAI-PMH>');
        $xml->addAttribute('xmlns', 'http://www.openarchives.org/OAI/2.0/');
        $xml->addAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $xml->addAttribute('xsi:schemaLocation', 'http://www.openarchives.org/OAI/2.0/ http://www.openarchives.org/OAI/2.0/OAI-PMH.xsd');

        $xml->addChild('responseDate', gmdate('Y-m-d\TH:i:s\Z'));
        $request = $xml->addChild('request', $this->baseUrl);
        
        $error = $xml->addChild('error', $message);
        $error->addAttribute('code', $code);

        return new Response($xml->asXML(), Response::HTTP_BAD_REQUEST, ['Content-Type' => 'text/xml; charset=UTF-8']);
    }

    private function buildIdentifier(string $id, string $type): string
    {
        return $this->repositoryId . ':' . $type . '/' . $id;
    }

    private function parseIdentifier(string $identifier): ?object
    {
        if (!preg_match('/^' . preg_quote($this->repositoryId, '/') . ':(article|issue)\/(.+)$/', $identifier, $matches)) {
            return null;
        }

        $type = $matches[1];
        $id = $matches[2];

        return match ($type) {
            'article' => $this->articleRepository->find($id),
            'issue' => $this->issueRepository->find($id),
            default => null,
        };
    }

    private function addResponseData(\SimpleXMLElement $parent, array $data): void
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                if (isset($value[0]) && is_array($value[0])) {
                    // Multiple elements with same name
                    foreach ($value as $item) {
                        $child = $parent->addChild($key);
                        $this->addResponseData($child, $item);
                    }
                } else {
                    $child = $parent->addChild($key);
                    $this->addResponseData($child, $value);
                }
            } else {
                $parent->addChild($key, htmlspecialchars((string) $value, ENT_XML1, 'UTF-8'));
            }
        }
    }
}

