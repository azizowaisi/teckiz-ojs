<?php

namespace App\Service\Doi;

use App\Entity\Article;
use App\Entity\Issue;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * DataCite DOI registration service
 * 
 * @see https://support.datacite.org/docs/api
 */
class DataCiteService implements DoiRegistrationAgencyInterface
{
    private HttpClientInterface $httpClient;
    private ?string $apiUrl;
    private ?string $username;
    private ?string $password;
    private ?string $prefix;
    private LoggerInterface $logger;

    public function __construct(
        ?string $apiUrl,
        ?string $username,
        ?string $password,
        ?string $prefix,
        LoggerInterface $logger
    ) {
        $this->httpClient = HttpClient::create();
        $this->apiUrl = $apiUrl ?? 'https://api.datacite.org';
        $this->username = $username;
        $this->password = $password;
        $this->prefix = $prefix;
        $this->logger = $logger;
    }

    public function registerArticle(Article $article): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'doi' => null,
                'message' => 'DataCite service is not configured'
            ];
        }

        try {
            $metadata = $this->buildArticleMetadata($article);
            $doi = $article->getDoi() ?? $this->generateDoi($article->getId());
            
            $response = $this->httpClient->request('PUT', "{$this->apiUrl}/dois/{$doi}", [
                'auth_basic' => [$this->username, $this->password],
                'headers' => [
                    'Content-Type' => 'application/vnd.api+json',
                ],
                'json' => [
                    'data' => [
                        'type' => 'dois',
                        'id' => $doi,
                        'attributes' => $metadata,
                    ],
                ],
            ]);

            if ($response->getStatusCode() === 201 || $response->getStatusCode() === 200) {
                return [
                    'success' => true,
                    'doi' => $doi,
                    'message' => 'DOI registered successfully with DataCite'
                ];
            }

            $errorContent = $response->getContent(false);
            return [
                'success' => false,
                'doi' => null,
                'message' => 'Failed to register DOI: ' . $errorContent
            ];
        } catch (\Exception $e) {
            $this->logger->error('DataCite DOI registration failed', [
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
                'message' => 'DataCite service is not configured'
            ];
        }

        try {
            $metadata = $this->buildIssueMetadata($issue);
            $doi = $issue->getDoi() ?? $this->generateDoi($issue->getId());
            
            $response = $this->httpClient->request('PUT', "{$this->apiUrl}/dois/{$doi}", [
                'auth_basic' => [$this->username, $this->password],
                'headers' => [
                    'Content-Type' => 'application/vnd.api+json',
                ],
                'json' => [
                    'data' => [
                        'type' => 'dois',
                        'id' => $doi,
                        'attributes' => $metadata,
                    ],
                ],
            ]);

            if ($response->getStatusCode() === 201 || $response->getStatusCode() === 200) {
                return [
                    'success' => true,
                    'doi' => $doi,
                    'message' => 'DOI registered successfully with DataCite'
                ];
            }

            $errorContent = $response->getContent(false);
            return [
                'success' => false,
                'doi' => null,
                'message' => 'Failed to register DOI: ' . $errorContent
            ];
        } catch (\Exception $e) {
            $this->logger->error('DataCite DOI registration failed', [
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
        if ($entity instanceof Article) {
            return $this->registerArticle($entity);
        } else {
            return $this->registerIssue($entity);
        }
    }

    public function checkStatus(string $doi): array
    {
        try {
            $response = $this->httpClient->request('GET', "{$this->apiUrl}/dois/{$doi}", [
                'auth_basic' => [$this->username, $this->password],
            ]);

            if ($response->getStatusCode() === 200) {
                $data = $response->toArray();
                return [
                    'status' => $data['data']['attributes']['state'] ?? 'unknown',
                    'message' => 'DOI found in DataCite'
                ];
            }
        } catch (\Exception $e) {
            return [
                'status' => 'unknown',
                'message' => 'Could not check DOI status: ' . $e->getMessage()
            ];
        }

        return [
            'status' => 'not_found',
            'message' => 'DOI not found in DataCite'
        ];
    }

    public function getDisplayName(): string
    {
        return 'DataCite';
    }

    public function isConfigured(): bool
    {
        return !empty($this->username) && !empty($this->password) && !empty($this->prefix);
    }

    private function buildArticleMetadata(Article $article): array
    {
        $journal = $article->getIssue()?->getJournal();
        $submission = $article->getSubmission();
        $author = $submission?->getAuthor();

        $creators = [];
        if ($author) {
            $creators[] = [
                'name' => trim(($author->getFirstName() ?? '') . ' ' . ($author->getLastName() ?? '')),
                'nameType' => 'Personal',
            ];
        }

        return [
            'doi' => $article->getDoi() ?? $this->generateDoi($article->getId()),
            'event' => 'publish',
            'titles' => [
                ['title' => $article->getTitle()],
            ],
            'creators' => $creators,
            'publisher' => $journal?->getCompany()?->getName() ?? 'Publisher',
            'publicationYear' => $article->getIssue()?->getPublishedAt()?->format('Y') ?? date('Y'),
            'types' => [
                'resourceTypeGeneral' => 'Text',
                'resourceType' => 'Journal Article',
            ],
            'descriptions' => $article->getAbstract() ? [
                [
                    'description' => $article->getAbstract(),
                    'descriptionType' => 'Abstract',
                ]
            ] : [],
            'container' => [
                'title' => $journal?->getTitle(),
                'identifier' => $journal?->getIssn(),
                'identifierType' => 'ISSN',
            ],
        ];
    }

    private function buildIssueMetadata(Issue $issue): array
    {
        $journal = $issue->getJournal();

        return [
            'doi' => $issue->getDoi() ?? $this->generateDoi($issue->getId()),
            'event' => 'publish',
            'titles' => [
                ['title' => $issue->getTitle()],
            ],
            'publisher' => $journal?->getCompany()?->getName() ?? 'Publisher',
            'publicationYear' => $issue->getPublishedAt()?->format('Y') ?? date('Y'),
            'types' => [
                'resourceTypeGeneral' => 'Text',
                'resourceType' => 'Journal Issue',
            ],
            'container' => [
                'title' => $journal?->getTitle(),
                'identifier' => $journal?->getIssn(),
                'identifierType' => 'ISSN',
            ],
        ];
    }

    private function generateDoi(string $entityId): string
    {
        // Generate DOI using prefix and entity ID
        $suffix = substr(str_replace('-', '', $entityId), 0, 10);
        return "{$this->prefix}/{$suffix}";
    }
}

