<?php

namespace App\Service\Statistics;

use App\Repository\UsageEventRepository;
use Psr\Log\LoggerInterface;

/**
 * COUNTER 5 statistics service
 * 
 * Generates COUNTER 5 compliant reports
 * @see https://www.projectcounter.org/code-of-practice-sections/usage-reports/
 */
class CounterService
{
    public function __construct(
        private UsageEventRepository $usageEventRepository,
        private LoggerInterface $logger
    ) {
    }

    /**
     * Generate TR (Title Report) - Journal 1
     */
    public function generateTitleReport(
        ?string $companyId = null,
        ?\DateTimeImmutable $from = null,
        ?\DateTimeImmutable $until = null
    ): array {
        $events = $this->usageEventRepository->findForCounterReport(
            $companyId,
            'article',
            null,
            $from,
            $until
        );

        $report = [
            'Report_ID' => 'TR_J1',
            'Report_Name' => 'Journal Report 1 (R4)',
            'Report_Version' => '5.0',
            'Release' => '5',
            'Institution_Name' => 'Institution',
            'Institution_ID' => [],
            'Metric_Types' => ['Total_Item_Requests', 'Unique_Item_Requests'],
            'Report_Filters' => [
                'Begin_Date' => $from?->format('Y-m-d') ?? '',
                'End_Date' => $until?->format('Y-m-d') ?? '',
            ],
            'Report_Attributes' => [],
            'Exceptions' => [],
            'Reporting_Period' => [
                'Begin_Date' => $from?->format('Y-m-d') ?? '',
                'End_Date' => $until?->format('Y-m-d') ?? '',
            ],
            'Created' => date('Y-m-d\TH:i:s\Z'),
            'Created_By' => 'Teckiz OJS',
            'Items' => [],
        ];

        // Group by entity
        $items = [];
        foreach ($events as $event) {
            $entityId = $event->getEntityId();
            if (!isset($items[$entityId])) {
                $items[$entityId] = [
                    'Title' => '', // Should be fetched from Article
                    'Publisher' => '',
                    'Platform' => 'Teckiz OJS',
                    'Item_ID' => [
                        ['Type' => 'Proprietary', 'Value' => $entityId],
                    ],
                    'Performance' => [
                        'Period' => [
                            'Begin_Date' => $from?->format('Y-m-d') ?? '',
                            'End_Date' => $until?->format('Y-m-d') ?? '',
                        ],
                        'Instance' => [
                            [
                                'Metric_Type' => 'Total_Item_Requests',
                                'Count' => 0,
                            ],
                            [
                                'Metric_Type' => 'Unique_Item_Requests',
                                'Count' => 0,
                            ],
                        ],
                    ],
                ];
            }

            if ($event->getEventType() === 'request') {
                $items[$entityId]['Performance']['Instance'][0]['Count']++;
            }
        }

        // Calculate unique requests
        foreach ($items as $entityId => &$item) {
            $item['Performance']['Instance'][1]['Count'] = $this->usageEventRepository->countUniqueRequests(
                $companyId,
                'article',
                $entityId,
                $from,
                $until
            );
        }

        $report['Items'] = array_values($items);

        return $report;
    }

    /**
     * Generate PR (Platform Report) - PR 1
     */
    public function generatePlatformReport(
        ?string $companyId = null,
        ?\DateTimeImmutable $from = null,
        ?\DateTimeImmutable $until = null
    ): array {
        $events = $this->usageEventRepository->findForCounterReport(
            $companyId,
            null,
            null,
            $from,
            $until
        );

        $report = [
            'Report_ID' => 'PR_P1',
            'Report_Name' => 'Platform Report 1 (R4)',
            'Report_Version' => '5.0',
            'Release' => '5',
            'Institution_Name' => 'Institution',
            'Institution_ID' => [],
            'Metric_Types' => ['Total_Item_Requests', 'Unique_Item_Requests'],
            'Report_Filters' => [
                'Begin_Date' => $from?->format('Y-m-d') ?? '',
                'End_Date' => $until?->format('Y-m-d') ?? '',
            ],
            'Reporting_Period' => [
                'Begin_Date' => $from?->format('Y-m-d') ?? '',
                'End_Date' => $until?->format('Y-m-d') ?? '',
            ],
            'Created' => date('Y-m-d\TH:i:s\Z'),
            'Created_By' => 'Teckiz OJS',
            'Platform' => 'Teckiz OJS',
            'Performance' => [
                'Period' => [
                    'Begin_Date' => $from?->format('Y-m-d') ?? '',
                    'End_Date' => $until?->format('Y-m-d') ?? '',
                ],
                'Instance' => [
                    [
                        'Metric_Type' => 'Total_Item_Requests',
                        'Count' => count(array_filter($events, fn($e) => $e->getEventType() === 'request')),
                    ],
                    [
                        'Metric_Type' => 'Unique_Item_Requests',
                        'Count' => $this->usageEventRepository->countUniqueRequests($companyId, null, null, $from, $until),
                    ],
                ],
            ],
        ];

        return $report;
    }

    /**
     * Generate IR (Item Report) - IR A1
     */
    public function generateItemReport(
        string $entityId,
        ?string $companyId = null,
        ?\DateTimeImmutable $from = null,
        ?\DateTimeImmutable $until = null
    ): array {
        $events = $this->usageEventRepository->findForCounterReport(
            $companyId,
            'article',
            $entityId,
            $from,
            $until
        );

        $report = [
            'Report_ID' => 'IR_A1',
            'Report_Name' => 'Item Report 1 (R4)',
            'Report_Version' => '5.0',
            'Release' => '5',
            'Institution_Name' => 'Institution',
            'Item_ID' => [
                ['Type' => 'Proprietary', 'Value' => $entityId],
            ],
            'Metric_Types' => ['Total_Item_Requests', 'Unique_Item_Requests'],
            'Report_Filters' => [
                'Begin_Date' => $from?->format('Y-m-d') ?? '',
                'End_Date' => $until?->format('Y-m-d') ?? '',
            ],
            'Reporting_Period' => [
                'Begin_Date' => $from?->format('Y-m-d') ?? '',
                'End_Date' => $until?->format('Y-m-d') ?? '',
            ],
            'Created' => date('Y-m-d\TH:i:s\Z'),
            'Created_By' => 'Teckiz OJS',
            'Performance' => [
                'Period' => [
                    'Begin_Date' => $from?->format('Y-m-d') ?? '',
                    'End_Date' => $until?->format('Y-m-d') ?? '',
                ],
                'Instance' => [
                    [
                        'Metric_Type' => 'Total_Item_Requests',
                        'Count' => count(array_filter($events, fn($e) => $e->getEventType() === 'request')),
                    ],
                    [
                        'Metric_Type' => 'Unique_Item_Requests',
                        'Count' => $this->usageEventRepository->countUniqueRequests($companyId, 'article', $entityId, $from, $until),
                    ],
                ],
            ],
        ];

        return $report;
    }

    /**
     * Export report as CSV
     */
    public function exportAsCsv(array $report): string
    {
        $csv = [];
        
        // Header
        $csv[] = implode(',', array_keys($report));
        
        // Simple CSV export - in production, use proper CSV library
        foreach ($report as $key => $value) {
            if (is_array($value)) {
                $csv[] = $key . ',' . json_encode($value);
            } else {
                $csv[] = $key . ',' . $value;
            }
        }

        return implode("\n", $csv);
    }
}

