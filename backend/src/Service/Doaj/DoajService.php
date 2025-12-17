<?php

namespace App\Service\Doaj;

use App\Entity\Article;
use App\Entity\Journal;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * DOAJ (Directory of Open Access Journals) integration service
 * 
 * @see https://doaj.org/api/v3/docs
 */
class DoajService
{
    private HttpClientInterface $httpClient;
    private ?string $apiUrl;
    private ?string $apiKey;
    private LoggerInterface $logger;

    public function __construct(
        ?string $apiUrl,
        ?string $apiKey,
        LoggerInterface $logger
    ) {
        $this->httpClient = HttpClient::create();
        $this->apiUrl = $apiUrl ?? 'https://doaj.org/api/v3';
        $this->apiKey = $apiKey;
        $this->logger = $logger;
    }

    /**
     * Register a journal with DOAJ
     */
    public function registerJournal(Journal $journal): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'message' => 'DOAJ service is not configured'
            ];
        }

        try {
            $metadata = $this->buildJournalMetadata($journal);
            
            $response = $this->httpClient->request('POST', "{$this->apiUrl}/applications", [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Api-Key' => $this->apiKey,
                ],
                'json' => $metadata,
            ]);

            if ($response->getStatusCode() === 201 || $response->getStatusCode() === 200) {
                $result = $response->toArray();
                $this->logger->info('Journal registered with DOAJ', [
                    'journal_id' => $journal->getId(),
                    'doaj_id' => $result['id'] ?? null
                ]);

                return [
                    'success' => true,
                    'doaj_id' => $result['id'] ?? null,
                    'message' => 'Journal registered with DOAJ successfully'
                ];
            }

            $errorContent = $response->getContent(false);
            return [
                'success' => false,
                'message' => 'Failed to register journal: ' . $errorContent
            ];
        } catch (\Exception $e) {
            $this->logger->error('DOAJ journal registration failed', [
                'error' => $e->getMessage(),
                'journal_id' => $journal->getId()
            ]);

            return [
                'success' => false,
                'message' => 'Journal registration failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Register an article with DOAJ
     */
    public function registerArticle(Article $article): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'message' => 'DOAJ service is not configured'
            ];
        }

        try {
            $metadata = $this->buildArticleMetadata($article);
            
            $response = $this->httpClient->request('POST', "{$this->apiUrl}/articles", [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Api-Key' => $this->apiKey,
                ],
                'json' => $metadata,
            ]);

            if ($response->getStatusCode() === 201 || $response->getStatusCode() === 200) {
                $result = $response->toArray();
                $this->logger->info('Article registered with DOAJ', [
                    'article_id' => $article->getId(),
                    'doaj_id' => $result['id'] ?? null
                ]);

                return [
                    'success' => true,
                    'doaj_id' => $result['id'] ?? null,
                    'message' => 'Article registered with DOAJ successfully'
                ];
            }

            $errorContent = $response->getContent(false);
            return [
                'success' => false,
                'message' => 'Failed to register article: ' . $errorContent
            ];
        } catch (\Exception $e) {
            $this->logger->error('DOAJ article registration failed', [
                'error' => $e->getMessage(),
                'article_id' => $article->getId()
            ]);

            return [
                'success' => false,
                'message' => 'Article registration failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Check article status in DOAJ
     */
    public function checkArticleStatus(string $doajId): array
    {
        try {
            $response = $this->httpClient->request('GET', "{$this->apiUrl}/articles/{$doajId}", [
                'headers' => [
                    'Api-Key' => $this->apiKey,
                ],
            ]);

            if ($response->getStatusCode() === 200) {
                $data = $response->toArray();
                return [
                    'success' => true,
                    'status' => $data['bibjson']['admin']['in_doaj'] ?? false,
                    'data' => $data
                ];
            }

            return [
                'success' => false,
                'message' => 'Article not found in DOAJ'
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to check status: ' . $e->getMessage()
            ];
        }
    }

    public function isConfigured(): bool
    {
        return !empty($this->apiKey);
    }

    private function buildJournalMetadata(Journal $journal): array
    {
        $company = $journal->getCompany();

        return [
            'bibjson' => [
                'title' => $journal->getTitle(),
                'alternative_title' => null,
                'identifier' => array_filter([
                    $journal->getIssn() ? ['type' => 'issn', 'id' => $journal->getIssn()] : null,
                    $journal->getEissn() ? ['type' => 'eissn', 'id' => $journal->getEissn()] : null,
                ]),
                'keywords' => [],
                'language' => ['EN'],
                'country' => 'US', // Should be configurable
                'publisher' => $company?->getName() ?? 'Publisher',
                'provider' => $company?->getName() ?? 'Provider',
                'institution' => $company?->getName() ?? 'Institution',
                'platform' => 'Teckiz OJS',
                'subject' => [],
                'oa_start' => [
                    'year' => $journal->getCreatedAt()?->format('Y') ?? date('Y')
                ],
                'apc' => [
                    'has_apc' => false
                ],
                'archiving_policy' => [
                    'policy' => 'None'
                ],
                'copyright' => [
                    'copyright' => 'Authors retain copyright'
                ],
                'plagiarism_detection' => false,
                'article_statistics' => false,
                'deposit_policy' => [],
                'author_retains_copyright' => true,
            ],
            'admin' => [
                'in_doaj' => false,
                'ticked' => false,
                'application_type' => 'new_application',
            ],
        ];
    }

    private function buildArticleMetadata(Article $article): array
    {
        $journal = $article->getIssue()?->getJournal();
        $submission = $article->getSubmission();
        $author = $submission?->getAuthor();
        $issue = $article->getIssue();

        $authors = [];
        if ($author) {
            $authors[] = [
                'name' => trim(($author->getFirstName() ?? '') . ' ' . ($author->getLastName() ?? '')),
                'affiliation' => null,
            ];
        }

        return [
            'bibjson' => [
                'title' => $article->getTitle(),
                'author' => $authors,
                'abstract' => $article->getAbstract() ?? '',
                'keywords' => $article->getKeywords() ? explode(',', $article->getKeywords()) : [],
                'identifier' => array_filter([
                    $article->getDoi() ? ['type' => 'doi', 'id' => $article->getDoi()] : null,
                ]),
                'link' => [], // Article URL
                'subject' => [],
                'year' => $issue?->getPublishedAt()?->format('Y') ?? date('Y'),
                'month' => $issue?->getPublishedAt()?->format('m') ?? null,
                'start_page' => (string) ($article->getPageStart() ?? ''),
                'end_page' => (string) ($article->getPageEnd() ?? ''),
                'journal' => [
                    'title' => $journal?->getTitle() ?? '',
                    'volume' => (string) ($issue?->getVolume() ?? ''),
                    'number' => (string) ($issue?->getNumber() ?? ''),
                    'language' => ['EN'],
                    'country' => 'US',
                    'issns' => array_filter([
                        $journal?->getIssn(),
                        $journal?->getEissn(),
                    ]),
                ],
            ],
        ];
    }
}

