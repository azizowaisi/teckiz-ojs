<?php

namespace App\Controller;

use App\Service\Statistics\CounterService;
use App\Service\Statistics\UsageTrackingService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/statistics', name: 'api_statistics_')]
class StatisticsController extends AbstractController
{
    public function __construct(
        private CounterService $counterService,
        private UsageTrackingService $usageTrackingService
    ) {
    }

    #[Route('/counter/tr', name: 'counter_title_report', methods: ['GET'])]
    public function generateTitleReport(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_JOURNAL_MANAGER');

        $from = $request->query->get('from') ? new \DateTimeImmutable($request->query->get('from')) : null;
        $until = $request->query->get('until') ? new \DateTimeImmutable($request->query->get('until')) : null;
        $companyId = $request->query->get('company_id');

        $report = $this->counterService->generateTitleReport($companyId, $from, $until);

        return new JsonResponse($report);
    }

    #[Route('/counter/pr', name: 'counter_platform_report', methods: ['GET'])]
    public function generatePlatformReport(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_JOURNAL_MANAGER');

        $from = $request->query->get('from') ? new \DateTimeImmutable($request->query->get('from')) : null;
        $until = $request->query->get('until') ? new \DateTimeImmutable($request->query->get('until')) : null;
        $companyId = $request->query->get('company_id');

        $report = $this->counterService->generatePlatformReport($companyId, $from, $until);

        return new JsonResponse($report);
    }

    #[Route('/counter/ir/{entityId}', name: 'counter_item_report', methods: ['GET'])]
    public function generateItemReport(string $entityId, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $from = $request->query->get('from') ? new \DateTimeImmutable($request->query->get('from')) : null;
        $until = $request->query->get('until') ? new \DateTimeImmutable($request->query->get('until')) : null;
        $companyId = $request->query->get('company_id');

        $report = $this->counterService->generateItemReport($entityId, $companyId, $from, $until);

        return new JsonResponse($report);
    }

    #[Route('/counter/tr/export', name: 'counter_title_report_export', methods: ['GET'])]
    public function exportTitleReport(Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_JOURNAL_MANAGER');

        $from = $request->query->get('from') ? new \DateTimeImmutable($request->query->get('from')) : null;
        $until = $request->query->get('until') ? new \DateTimeImmutable($request->query->get('until')) : null;
        $companyId = $request->query->get('company_id');

        $report = $this->counterService->generateTitleReport($companyId, $from, $until);
        $csv = $this->counterService->exportAsCsv($report);

        $response = new Response($csv);
        $response->headers->set('Content-Type', 'text/csv');
        $response->headers->set('Content-Disposition', 'attachment; filename="counter_tr_report.csv"');

        return $response;
    }

    #[Route('/track', name: 'track_usage', methods: ['POST'])]
    public function trackUsage(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $data = json_decode($request->getContent(), true);
        
        $eventType = $data['event_type'] ?? 'request';
        $entityType = $data['entity_type'] ?? 'article';
        $entityId = $data['entity_id'] ?? null;
        $company = $this->getUser()?->getCompany();

        if (!$entityId || !$company) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Missing required parameters'
            ], Response::HTTP_BAD_REQUEST);
        }

        $ipAddress = $request->getClientIp();
        $userAgent = $request->headers->get('User-Agent');

        $event = $this->usageTrackingService->trackEvent(
            $eventType,
            $entityType,
            $entityId,
            $company,
            $ipAddress,
            $userAgent
        );

        return new JsonResponse([
            'success' => true,
            'event_id' => $event->getId()
        ]);
    }
}

