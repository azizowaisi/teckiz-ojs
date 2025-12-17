<?php

namespace App\Service\Doi;

use App\Entity\Article;
use App\Entity\Issue;
use App\Entity\Journal;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * CrossRef DOI registration service
 * 
 * @see https://www.crossref.org/documentation/retrieve-metadata/rest-api/
 */
class CrossRefService implements DoiRegistrationAgencyInterface
{
    private HttpClientInterface $httpClient;
    private ?string $apiUrl;
    private ?string $depositorName;
    private ?string $depositorEmail;
    private ?string $username;
    private ?string $password;
    private LoggerInterface $logger;

    public function __construct(
        ?string $apiUrl,
        ?string $depositorName,
        ?string $depositorEmail,
        ?string $username,
        ?string $password,
        LoggerInterface $logger
    ) {
        $this->httpClient = HttpClient::create();
        $this->apiUrl = $apiUrl ?? 'https://api.crossref.org/v2/deposits';
        $this->depositorName = $depositorName;
        $this->depositorEmail = $depositorEmail;
        $this->username = $username;
        $this->password = $password;
        $this->logger = $logger;
    }

    public function registerArticle(Article $article): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'doi' => null,
                'message' => 'CrossRef service is not configured'
            ];
        }

        try {
            $metadata = $this->buildArticleMetadata($article);
            $response = $this->depositMetadata($metadata);

            if ($response['status'] === 200) {
                $doi = $this->extractDoiFromMetadata($metadata);
                return [
                    'success' => true,
                    'doi' => $doi,
                    'message' => 'DOI registered successfully'
                ];
            }

            return [
                'success' => false,
                'doi' => null,
                'message' => $response['message'] ?? 'Failed to register DOI'
            ];
        } catch (\Exception $e) {
            $this->logger->error('CrossRef DOI registration failed', [
                'error' => $e->getMessage(),
                'article_id' => $article->getId()
            ]);

            return [
                'success' => false,
                'doi' => null,
                'message' => 'DOI registration failed: ' . $e->getMessage()
            ];
        }
    }

    public function registerIssue(Issue $issue): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'doi' => null,
                'message' => 'CrossRef service is not configured'
            ];
        }

        try {
            $metadata = $this->buildIssueMetadata($issue);
            $response = $this->depositMetadata($metadata);

            if ($response['status'] === 200) {
                $doi = $this->extractDoiFromMetadata($metadata);
                return [
                    'success' => true,
                    'doi' => $doi,
                    'message' => 'DOI registered successfully'
                ];
            }

            return [
                'success' => false,
                'doi' => null,
                'message' => $response['message'] ?? 'Failed to register DOI'
            ];
        } catch (\Exception $e) {
            $this->logger->error('CrossRef DOI registration failed', [
                'error' => $e->getMessage(),
                'issue_id' => $issue->getId()
            ]);

            return [
                'success' => false,
                'doi' => null,
                'message' => 'DOI registration failed: ' . $e->getMessage()
            ];
        }
    }

    public function updateMetadata(string $doi, Article|Issue $entity): array
    {
        // CrossRef updates are done via re-deposit
        if ($entity instanceof Article) {
            return $this->registerArticle($entity);
        } else {
            return $this->registerIssue($entity);
        }
    }

    public function checkStatus(string $doi): array
    {
        // CrossRef doesn't provide a direct status check endpoint
        // We can query the metadata API to see if the DOI exists
        try {
            $response = $this->httpClient->request('GET', "https://api.crossref.org/v2/works/{$doi}");
            
            if ($response->getStatusCode() === 200) {
                return [
                    'status' => 'registered',
                    'message' => 'DOI is registered with CrossRef'
                ];
            }
        } catch (\Exception $e) {
            return [
                'status' => 'unknown',
                'message' => 'Could not check DOI status'
            ];
        }

        return [
            'status' => 'not_found',
            'message' => 'DOI not found in CrossRef'
        ];
    }

    public function getDisplayName(): string
    {
        return 'CrossRef';
    }

    public function isConfigured(): bool
    {
        return !empty($this->username) && !empty($this->password) && !empty($this->depositorEmail);
    }

    private function buildArticleMetadata(Article $article): array
    {
        $journal = $article->getIssue()?->getJournal();
        $submission = $article->getSubmission();
        $author = $submission?->getAuthor();

        $metadata = [
            'depositor' => [
                'name' => $this->depositorName,
                'emailAddress' => $this->depositorEmail,
            ],
            'registrant' => $journal?->getTitle() ?? 'Journal',
            'doi' => $article->getDoi(),
            'title' => $article->getTitle(),
            'publisher' => [
                'name' => $journal?->getCompany()?->getName() ?? 'Publisher'
            ],
            'type' => 'journal-article',
            'container-title' => $journal?->getTitle(),
            'ISSN' => [
                $journal?->getIssn(),
                $journal?->getEissn()
            ],
            'volume' => (string) $article->getIssue()?->getVolume(),
            'issue' => (string) $article->getIssue()?->getNumber(),
            'page' => $this->formatPages($article->getPageStart(), $article->getPageEnd()),
            'published-print' => [
                'date-parts' => $this->formatDate($article->getIssue()?->getPublishedAt())
            ],
        ];

        if ($author) {
            $metadata['author'] = [[
                'given' => $author->getFirstName(),
                'family' => $author->getLastName(),
            ]];
        }

        if ($article->getAbstract()) {
            $metadata['abstract'] = $article->getAbstract();
        }

        if ($article->getKeywords()) {
            $metadata['subject'] = explode(',', $article->getKeywords());
        }

        return $metadata;
    }

    private function buildIssueMetadata(Issue $issue): array
    {
        $journal = $issue->getJournal();

        return [
            'depositor' => [
                'name' => $this->depositorName,
                'emailAddress' => $this->depositorEmail,
            ],
            'registrant' => $journal?->getTitle() ?? 'Journal',
            'doi' => $issue->getDoi(),
            'title' => $issue->getTitle(),
            'publisher' => [
                'name' => $journal?->getCompany()?->getName() ?? 'Publisher'
            ],
            'type' => 'journal-issue',
            'container-title' => $journal?->getTitle(),
            'ISSN' => [
                $journal?->getIssn(),
                $journal?->getEissn()
            ],
            'volume' => (string) $issue->getVolume(),
            'issue' => (string) $issue->getNumber(),
            'published-print' => [
                'date-parts' => $this->formatDate($issue->getPublishedAt())
            ],
        ];
    }

    private function depositMetadata(array $metadata): array
    {
        $response = $this->httpClient->request('POST', $this->apiUrl, [
            'auth_basic' => [$this->username, $this->password],
            'headers' => [
                'Content-Type' => 'application/vnd.crossref.deposit+xml',
            ],
            'body' => $this->buildXml($metadata),
        ]);

        return [
            'status' => $response->getStatusCode(),
            'message' => $response->getContent(false),
        ];
    }

    private function buildXml(array $metadata): string
    {
        // Simplified XML builder - in production, use a proper XML library
        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><doi_batch></doi_batch>');
        $xml->addAttribute('version', '4.4.0');
        $xml->addAttribute('xmlns', 'http://www.crossref.org/schema/4.4.0');
        $xml->addAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $xml->addAttribute('xsi:schemaLocation', 'http://www.crossref.org/schema/4.4.0 http://www.crossref.org/schemas/crossref4.4.0.xsd');

        // Add head
        $head = $xml->addChild('head');
        $head->addChild('doi_batch_id', uniqid('batch_', true));
        $head->addChild('timestamp', time());
        $depositor = $head->addChild('depositor');
        $depositor->addChild('depositor_name', $metadata['depositor']['name']);
        $depositor->addChild('email_address', $metadata['depositor']['emailAddress']);

        // Add body
        $body = $xml->addChild('body');
        $journal = $body->addChild('journal');
        $journalMetadata = $journal->addChild('journal_metadata');
        $journalMetadata->addChild('full_title', $metadata['container-title'] ?? '');
        
        if (isset($metadata['ISSN'][0])) {
            $journalMetadata->addChild('issn', $metadata['ISSN'][0]);
        }

        $journalArticle = $journal->addChild('journal_article');
        $journalArticle->addAttribute('publication_type', 'full_text');
        
        $titles = $journalArticle->addChild('titles');
        $titles->addChild('title', $metadata['title']);

        $contributors = $journalArticle->addChild('contributors');
        if (isset($metadata['author'])) {
            foreach ($metadata['author'] as $author) {
                $person = $contributors->addChild('person_name');
                $person->addAttribute('contributor_role', 'author');
                $person->addChild('given_name', $author['given'] ?? '');
                $person->addChild('surname', $author['family'] ?? '');
            }
        }

        $publicationDate = $journalArticle->addChild('publication_date');
        if (isset($metadata['published-print']['date-parts'])) {
            $dateParts = $metadata['published-print']['date-parts'];
            $publicationDate->addAttribute('media_type', 'print');
            $publicationDate->addChild('year', $dateParts[0] ?? '');
            $publicationDate->addChild('month', $dateParts[1] ?? '');
            $publicationDate->addChild('day', $dateParts[2] ?? '');
        }

        $doiData = $journalArticle->addChild('doi_data');
        $doiData->addChild('doi', $metadata['doi']);
        $doiData->addChild('resource', ''); // URL to article

        return $xml->asXML();
    }

    private function extractDoiFromMetadata(array $metadata): ?string
    {
        return $metadata['doi'] ?? null;
    }

    private function formatPages(?int $start, ?int $end): ?string
    {
        if ($start === null) {
            return null;
        }
        if ($end === null) {
            return (string) $start;
        }
        return "{$start}-{$end}";
    }

    private function formatDate(?\DateTimeImmutable $date): ?array
    {
        if ($date === null) {
            return null;
        }
        return [
            (int) $date->format('Y'),
            (int) $date->format('m'),
            (int) $date->format('d'),
        ];
    }
}

