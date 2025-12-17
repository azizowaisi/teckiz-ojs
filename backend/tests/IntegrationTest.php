<?php

namespace App\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Integration test to verify all OJS integrations are implemented
 */
class IntegrationTest extends TestCase
{
    private string $basePath;

    protected function setUp(): void
    {
        $this->basePath = dirname(__DIR__);
    }

    public function testPhase1ServicesExist(): void
    {
        // DOI Services
        $this->assertFileExists($this->basePath . '/src/Service/Doi/DoiRegistrationAgencyInterface.php');
        $this->assertFileExists($this->basePath . '/src/Service/Doi/CrossRefService.php');
        $this->assertFileExists($this->basePath . '/src/Service/Doi/DataCiteService.php');
        $this->assertFileExists($this->basePath . '/src/Service/Doi/DoiService.php');

        // ORCID Service
        $this->assertFileExists($this->basePath . '/src/Service/Orcid/OrcidService.php');

        // OAI Services
        $this->assertFileExists($this->basePath . '/src/Service/Oai/OaiService.php');
        $this->assertFileExists($this->basePath . '/src/Service/Oai/OaiMetadataFormatterInterface.php');
        $this->assertFileExists($this->basePath . '/src/Service/Oai/OaiMetadataFormatterFactory.php');
        $this->assertFileExists($this->basePath . '/src/Service/Oai/DublinCoreFormatter.php');
        $this->assertFileExists($this->basePath . '/src/Service/Oai/MarcFormatter.php');
        $this->assertFileExists($this->basePath . '/src/Service/Oai/MarcXmlFormatter.php');
    }

    public function testPhase2ServicesExist(): void
    {
        // DOAJ Service
        $this->assertFileExists($this->basePath . '/src/Service/Doaj/DoajService.php');

        // Statistics Services
        $this->assertFileExists($this->basePath . '/src/Service/Statistics/CounterService.php');
        $this->assertFileExists($this->basePath . '/src/Service/Statistics/UsageTrackingService.php');

        // Citation Service
        $this->assertFileExists($this->basePath . '/src/Service/Citation/CitationService.php');

        // Feed Service
        $this->assertFileExists($this->basePath . '/src/Service/Feed/FeedService.php');
    }

    public function testPhase3ServicesExist(): void
    {
        // Payment Service
        $this->assertFileExists($this->basePath . '/src/Service/Payment/PayPalService.php');

        // PubMed Service
        $this->assertFileExists($this->basePath . '/src/Service/PubMed/PubMedService.php');

        // Metadata Services
        $this->assertFileExists($this->basePath . '/src/Service/GoogleScholar/GoogleScholarService.php');
        $this->assertFileExists($this->basePath . '/src/Service/DublinCore/DublinCoreService.php');
    }

    public function testControllersExist(): void
    {
        $controllers = [
            'DoiController.php',
            'OrcidController.php',
            'OaiController.php',
            'DoajController.php',
            'StatisticsController.php',
            'CitationController.php',
            'FeedController.php',
            'PaymentController.php',
            'PubMedController.php',
            'MetadataController.php',
        ];

        foreach ($controllers as $controller) {
            $this->assertFileExists($this->basePath . '/src/Controller/' . $controller, "Controller {$controller} should exist");
        }
    }

    public function testEntitiesExist(): void
    {
        // Core entities (should exist)
        $this->assertFileExists($this->basePath . '/src/Entity/Article.php');
        $this->assertFileExists($this->basePath . '/src/Entity/Issue.php');
        $this->assertFileExists($this->basePath . '/src/Entity/User.php');
        $this->assertFileExists($this->basePath . '/src/Entity/Journal.php');
        $this->assertFileExists($this->basePath . '/src/Entity/Company.php');

        // New entities
        $this->assertFileExists($this->basePath . '/src/Entity/UsageEvent.php');
        $this->assertFileExists($this->basePath . '/src/Entity/Payment.php');
        $this->assertFileExists($this->basePath . '/src/Entity/Subscription.php');
    }

    public function testRepositoriesExist(): void
    {
        $repositories = [
            'UsageEventRepository.php',
            'PaymentRepository.php',
            'SubscriptionRepository.php',
        ];

        foreach ($repositories as $repository) {
            $this->assertFileExists($this->basePath . '/src/Repository/' . $repository, "Repository {$repository} should exist");
        }
    }

    public function testEntityFields(): void
    {
        // Check Article has DOI fields
        $articleContent = file_get_contents($this->basePath . '/src/Entity/Article.php');
        $this->assertStringContainsString('doiStatus', $articleContent, 'Article should have doiStatus field');

        // Check Issue has DOI fields
        $issueContent = file_get_contents($this->basePath . '/src/Entity/Issue.php');
        $this->assertStringContainsString('doi', $issueContent, 'Issue should have doi field');
        $this->assertStringContainsString('doiStatus', $issueContent, 'Issue should have doiStatus field');

        // Check User has ORCID field
        $userContent = file_get_contents($this->basePath . '/src/Entity/User.php');
        $this->assertStringContainsString('orcid', $userContent, 'User should have orcid field');
    }

    public function testServiceConfiguration(): void
    {
        $servicesYaml = file_get_contents($this->basePath . '/config/services.yaml');
        
        // Check Phase 1 services
        $this->assertStringContainsString('App\\Service\\Doi\\CrossRefService', $servicesYaml);
        $this->assertStringContainsString('App\\Service\\Doi\\DataCiteService', $servicesYaml);
        $this->assertStringContainsString('App\\Service\\Orcid\\OrcidService', $servicesYaml);
        $this->assertStringContainsString('App\\Service\\Oai\\OaiService', $servicesYaml);

        // Check Phase 2 services
        $this->assertStringContainsString('App\\Service\\Doaj\\DoajService', $servicesYaml);
        $this->assertStringContainsString('App\\Service\\Statistics\\CounterService', $servicesYaml);
        $this->assertStringContainsString('App\\Service\\Citation\\CitationService', $servicesYaml);
        $this->assertStringContainsString('App\\Service\\Feed\\FeedService', $servicesYaml);

        // Check Phase 3 services
        $this->assertStringContainsString('App\\Service\\Payment\\PayPalService', $servicesYaml);
        $this->assertStringContainsString('App\\Service\\PubMed\\PubMedService', $servicesYaml);
        $this->assertStringContainsString('App\\Service\\GoogleScholar\\GoogleScholarService', $servicesYaml);
        $this->assertStringContainsString('App\\Service\\DublinCore\\DublinCoreService', $servicesYaml);
    }

    public function testDocumentationExists(): void
    {
        $docs = [
            '../INTEGRATIONS.md',
            '../INTEGRATION_CHECKLIST.md',
            '../IMPLEMENTATION_SUMMARY.md',
            '../PHASE2_IMPLEMENTATION.md',
            '../PHASE3_IMPLEMENTATION.md',
            '../INTEGRATIONS_COMPLETE.md',
            '../SETUP_INTEGRATIONS.md',
            '../QUICK_START.md',
        ];

        foreach ($docs as $doc) {
            $path = $this->basePath . '/' . $doc;
            $this->assertFileExists($path, "Documentation {$doc} should exist");
        }
    }
}

