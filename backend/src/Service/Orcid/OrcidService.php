<?php

namespace App\Service\Orcid;

use App\Entity\Article;
use App\Entity\Review;
use App\Entity\User;
use League\OAuth2\Client\Provider\GenericProvider;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * ORCID integration service
 * 
 * Handles OAuth authentication and API interactions with ORCID
 * @see https://pub.orcid.org/v3.0/
 */
class OrcidService
{
    private HttpClientInterface $httpClient;
    private ?string $clientId;
    private ?string $clientSecret;
    private ?string $redirectUri;
    private ?string $apiUrl;
    private ?GenericProvider $oauthProvider = null;
    private LoggerInterface $logger;

    public function __construct(
        ?string $clientId,
        ?string $clientSecret,
        ?string $redirectUri,
        ?string $apiUrl,
        LoggerInterface $logger
    ) {
        $this->httpClient = HttpClient::create();
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
        $this->redirectUri = $redirectUri;
        $this->apiUrl = $apiUrl ?? 'https://pub.orcid.org/v3.0';
        $this->logger = $logger;

        if ($this->isConfigured()) {
            $this->oauthProvider = new GenericProvider([
                'clientId' => $this->clientId,
                'clientSecret' => $this->clientSecret,
                'redirectUri' => $this->redirectUri,
                'urlAuthorize' => 'https://orcid.org/oauth/authorize',
                'urlAccessToken' => 'https://orcid.org/oauth/token',
                'urlResourceOwnerDetails' => 'https://pub.orcid.org/v3.0/{orcid}/person',
            ]);
        }
    }

    /**
     * Get OAuth authorization URL
     */
    public function getAuthorizationUrl(string $state = null): ?string
    {
        if (!$this->oauthProvider) {
            return null;
        }

        $options = ['scope' => '/authenticate /activities/update'];
        if ($state) {
            $options['state'] = $state;
        }

        return $this->oauthProvider->getAuthorizationUrl($options);
    }

    /**
     * Exchange authorization code for access token
     */
    public function getAccessToken(string $code): ?string
    {
        if (!$this->oauthProvider) {
            return null;
        }

        try {
            $token = $this->oauthProvider->getAccessToken('authorization_code', [
                'code' => $code
            ]);

            return $token->getToken();
        } catch (\Exception $e) {
            $this->logger->error('Failed to get ORCID access token', [
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Get ORCID profile information
     */
    public function getProfile(string $orcidId, ?string $accessToken = null): ?array
    {
        try {
            $headers = [
                'Accept' => 'application/json',
            ];

            if ($accessToken) {
                $headers['Authorization'] = "Bearer {$accessToken}";
            }

            $response = $this->httpClient->request('GET', "{$this->apiUrl}/{$orcidId}/person", [
                'headers' => $headers,
            ]);

            if ($response->getStatusCode() === 200) {
                return $response->toArray();
            }
        } catch (\Exception $e) {
            $this->logger->error('Failed to get ORCID profile', [
                'orcid_id' => $orcidId,
                'error' => $e->getMessage()
            ]);
        }

        return null;
    }

    /**
     * Send work (publication) to ORCID
     */
    public function sendWorkToOrcid(User $user, Article $article, ?string $accessToken = null): array
    {
        if (!$user->getOrcid()) {
            return [
                'success' => false,
                'message' => 'User does not have an ORCID ID'
            ];
        }

        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'message' => 'ORCID service is not configured'
            ];
        }

        try {
            $work = $this->buildWorkMetadata($article);
            $orcidId = $this->normalizeOrcidId($user->getOrcid());

            $headers = [
                'Content-Type' => 'application/vnd.orcid+json',
                'Accept' => 'application/json',
            ];

            if ($accessToken) {
                $headers['Authorization'] = "Bearer {$accessToken}";
            }

            $response = $this->httpClient->request('POST', "{$this->apiUrl}/{$orcidId}/work", [
                'headers' => $headers,
                'json' => $work,
            ]);

            if ($response->getStatusCode() === 201 || $response->getStatusCode() === 200) {
                $this->logger->info('Work sent to ORCID', [
                    'orcid_id' => $orcidId,
                    'article_id' => $article->getId()
                ]);

                return [
                    'success' => true,
                    'message' => 'Work sent to ORCID successfully'
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to send work to ORCID: ' . $response->getContent(false)
            ];
        } catch (\Exception $e) {
            $this->logger->error('Failed to send work to ORCID', [
                'orcid_id' => $user->getOrcid(),
                'article_id' => $article->getId(),
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Failed to send work to ORCID: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Send review to ORCID
     */
    public function sendReviewToOrcid(User $user, Review $review, ?string $accessToken = null): array
    {
        if (!$user->getOrcid()) {
            return [
                'success' => false,
                'message' => 'User does not have an ORCID ID'
            ];
        }

        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'message' => 'ORCID service is not configured'
            ];
        }

        // ORCID peer review activities are sent as peer-review items
        // This is a simplified implementation
        try {
            $orcidId = $this->normalizeOrcidId($user->getOrcid());
            $submission = $review->getSubmission();

            $peerReview = [
                'reviewer-role' => 'reviewer',
                'review-group-id' => $submission?->getJournal()?->getId(),
                'review-url' => null, // URL to review if available
                'review-type' => 'review',
                'review-completion-date' => [
                    'year' => $review->getCreatedAt()?->format('Y'),
                    'month' => $review->getCreatedAt()?->format('m'),
                    'day' => $review->getCreatedAt()?->format('d'),
                ],
            ];

            $headers = [
                'Content-Type' => 'application/vnd.orcid+json',
                'Accept' => 'application/json',
            ];

            if ($accessToken) {
                $headers['Authorization'] = "Bearer {$accessToken}";
            }

            $response = $this->httpClient->request('POST', "{$this->apiUrl}/{$orcidId}/peer-review", [
                'headers' => $headers,
                'json' => $peerReview,
            ]);

            if ($response->getStatusCode() === 201 || $response->getStatusCode() === 200) {
                return [
                    'success' => true,
                    'message' => 'Review sent to ORCID successfully'
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to send review to ORCID'
            ];
        } catch (\Exception $e) {
            $this->logger->error('Failed to send review to ORCID', [
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Failed to send review to ORCID: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Normalize ORCID ID format (remove hyphens, ensure proper format)
     */
    public function normalizeOrcidId(string $orcidId): string
    {
        // Remove hyphens and ensure format: XXXX-XXXX-XXXX-XXXX
        $cleaned = preg_replace('/[^0-9X]/', '', $orcidId);
        
        if (strlen($cleaned) === 16) {
            return substr($cleaned, 0, 4) . '-' . 
                   substr($cleaned, 4, 4) . '-' . 
                   substr($cleaned, 8, 4) . '-' . 
                   substr($cleaned, 12, 4);
        }

        return $orcidId;
    }

    /**
     * Validate ORCID ID format
     */
    public function validateOrcidId(string $orcidId): bool
    {
        $normalized = $this->normalizeOrcidId($orcidId);
        return (bool) preg_match('/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/', $normalized);
    }

    public function isConfigured(): bool
    {
        return !empty($this->clientId) && !empty($this->clientSecret) && !empty($this->redirectUri);
    }

    private function buildWorkMetadata(Article $article): array
    {
        $journal = $article->getIssue()?->getJournal();
        $submission = $article->getSubmission();
        $author = $submission?->getAuthor();

        $work = [
            'title' => [
                'title' => [
                    'value' => $article->getTitle()
                ]
            ],
            'journal-title' => [
                'value' => $journal?->getTitle() ?? ''
            ],
            'short-description' => $article->getAbstract() ?? '',
            'type' => 'journal-article',
            'publication-date' => [
                'year' => [
                    'value' => $article->getIssue()?->getPublishedAt()?->format('Y') ?? date('Y')
                ],
                'month' => [
                    'value' => $article->getIssue()?->getPublishedAt()?->format('m') ?? null
                ],
                'day' => [
                    'value' => $article->getIssue()?->getPublishedAt()?->format('d') ?? null
                ],
            ],
        ];

        if ($article->getDoi()) {
            $work['external-ids'] = [
                'external-id' => [
                    [
                        'external-id-type' => 'doi',
                        'external-id-value' => $article->getDoi(),
                        'external-id-url' => [
                            'value' => 'https://doi.org/' . $article->getDoi()
                        ],
                        'external-id-relationship' => 'self'
                    ]
                ]
            ];
        }

        if ($journal?->getIssn()) {
            $work['external-ids']['external-id'][] = [
                'external-id-type' => 'issn',
                'external-id-value' => $journal->getIssn(),
                'external-id-relationship' => 'part-of'
            ];
        }

        return $work;
    }
}

