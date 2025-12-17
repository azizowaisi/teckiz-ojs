<?php

namespace App\Service\Payment;

use App\Entity\Payment;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * PayPal payment processing service
 * 
 * Simplified implementation - in production, use PayPal SDK or Omnipay
 */
class PayPalService
{
    private HttpClientInterface $httpClient;
    private ?string $clientId;
    private ?string $clientSecret;
    private ?string $apiUrl;
    private bool $testMode;
    private LoggerInterface $logger;

    public function __construct(
        ?string $clientId,
        ?string $clientSecret,
        ?string $apiUrl,
        bool $testMode,
        LoggerInterface $logger
    ) {
        $this->httpClient = HttpClient::create();
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
        $this->apiUrl = $apiUrl ?? ($testMode ? 'https://api.sandbox.paypal.com' : 'https://api.paypal.com');
        $this->testMode = $testMode;
        $this->logger = $logger;
    }

    /**
     * Create a PayPal payment
     */
    public function createPayment(Payment $payment): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'message' => 'PayPal service is not configured'
            ];
        }

        try {
            $accessToken = $this->getAccessToken();
            if (!$accessToken) {
                return [
                    'success' => false,
                    'message' => 'Failed to obtain PayPal access token'
                ];
            }

            $paymentData = [
                'intent' => 'sale',
                'payer' => [
                    'payment_method' => 'paypal'
                ],
                'transactions' => [
                    [
                        'amount' => [
                            'total' => $payment->getAmount(),
                            'currency' => $payment->getCurrency()
                        ],
                        'description' => $this->getPaymentDescription($payment)
                    ]
                ],
                'redirect_urls' => [
                    'return_url' => '', // Should be configured
                    'cancel_url' => ''  // Should be configured
                ]
            ];

            $response = $this->httpClient->request('POST', "{$this->apiUrl}/v1/payments/payment", [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Authorization' => "Bearer {$accessToken}",
                ],
                'json' => $paymentData,
            ]);

            if ($response->getStatusCode() === 201) {
                $result = $response->toArray();
                $approvalUrl = null;
                
                foreach ($result['links'] ?? [] as $link) {
                    if ($link['rel'] === 'approval_url') {
                        $approvalUrl = $link['href'];
                        break;
                    }
                }

                return [
                    'success' => true,
                    'payment_id' => $result['id'] ?? null,
                    'approval_url' => $approvalUrl,
                    'message' => 'Payment created successfully'
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to create payment: ' . $response->getContent(false)
            ];
        } catch (\Exception $e) {
            $this->logger->error('PayPal payment creation failed', [
                'error' => $e->getMessage(),
                'payment_id' => $payment->getId()
            ]);

            return [
                'success' => false,
                'message' => 'Payment creation failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Execute a PayPal payment
     */
    public function executePayment(string $paymentId, string $payerId): array
    {
        try {
            $accessToken = $this->getAccessToken();
            if (!$accessToken) {
                return [
                    'success' => false,
                    'message' => 'Failed to obtain PayPal access token'
                ];
            }

            $response = $this->httpClient->request('POST', "{$this->apiUrl}/v1/payments/payment/{$paymentId}/execute", [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Authorization' => "Bearer {$accessToken}",
                ],
                'json' => [
                    'payer_id' => $payerId
                ],
            ]);

            if ($response->getStatusCode() === 200) {
                $result = $response->toArray();
                $transactionId = $result['transactions'][0]['related_resources'][0]['sale']['id'] ?? null;

                return [
                    'success' => true,
                    'transaction_id' => $transactionId,
                    'message' => 'Payment executed successfully'
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to execute payment'
            ];
        } catch (\Exception $e) {
            $this->logger->error('PayPal payment execution failed', [
                'error' => $e->getMessage(),
                'payment_id' => $paymentId
            ]);

            return [
                'success' => false,
                'message' => 'Payment execution failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get payment details
     */
    public function getPaymentDetails(string $paymentId): ?array
    {
        try {
            $accessToken = $this->getAccessToken();
            if (!$accessToken) {
                return null;
            }

            $response = $this->httpClient->request('GET', "{$this->apiUrl}/v1/payments/payment/{$paymentId}", [
                'headers' => [
                    'Authorization' => "Bearer {$accessToken}",
                ],
            ]);

            if ($response->getStatusCode() === 200) {
                return $response->toArray();
            }
        } catch (\Exception $e) {
            $this->logger->error('Failed to get PayPal payment details', [
                'error' => $e->getMessage()
            ]);
        }

        return null;
    }

    /**
     * Refund a payment
     */
    public function refundPayment(string $transactionId, ?string $amount = null): array
    {
        try {
            $accessToken = $this->getAccessToken();
            if (!$accessToken) {
                return [
                    'success' => false,
                    'message' => 'Failed to obtain PayPal access token'
                ];
            }

            $refundData = [];
            if ($amount) {
                $refundData['amount'] = [
                    'total' => $amount,
                    'currency' => 'USD'
                ];
            }

            $response = $this->httpClient->request('POST', "{$this->apiUrl}/v1/payments/sale/{$transactionId}/refund", [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Authorization' => "Bearer {$accessToken}",
                ],
                'json' => $refundData,
            ]);

            if ($response->getStatusCode() === 201) {
                return [
                    'success' => true,
                    'message' => 'Refund processed successfully'
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to process refund'
            ];
        } catch (\Exception $e) {
            $this->logger->error('PayPal refund failed', [
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Refund failed: ' . $e->getMessage()
            ];
        }
    }

    public function isConfigured(): bool
    {
        return !empty($this->clientId) && !empty($this->clientSecret);
    }

    public function isTestMode(): bool
    {
        return $this->testMode;
    }

    private function getAccessToken(): ?string
    {
        try {
            $response = $this->httpClient->request('POST', "{$this->apiUrl}/v1/oauth2/token", [
                'auth_basic' => [$this->clientId, $this->clientSecret],
                'headers' => [
                    'Accept' => 'application/json',
                    'Accept-Language' => 'en_US',
                ],
                'body' => 'grant_type=client_credentials',
            ]);

            if ($response->getStatusCode() === 200) {
                $data = $response->toArray();
                return $data['access_token'] ?? null;
            }
        } catch (\Exception $e) {
            $this->logger->error('Failed to get PayPal access token', [
                'error' => $e->getMessage()
            ]);
        }

        return null;
    }

    private function getPaymentDescription(Payment $payment): string
    {
        return match ($payment->getPaymentType()) {
            'subscription' => 'Journal Subscription',
            'article_processing_fee' => 'Article Processing Fee',
            default => 'Payment',
        };
    }
}

