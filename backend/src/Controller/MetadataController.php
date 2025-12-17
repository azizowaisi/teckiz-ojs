<?php

namespace App\Controller;

use App\Repository\ArticleRepository;
use App\Service\DublinCore\DublinCoreService;
use App\Service\GoogleScholar\GoogleScholarService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/metadata', name: 'api_metadata_')]
class MetadataController extends AbstractController
{
    public function __construct(
        private GoogleScholarService $googleScholarService,
        private DublinCoreService $dublinCoreService,
        private ArticleRepository $articleRepository
    ) {
    }

    #[Route('/article/{id}/google-scholar', name: 'google_scholar', methods: ['GET'])]
    public function getGoogleScholarMetadata(string $id): JsonResponse
    {
        $article = $this->articleRepository->find($id);
        
        if (!$article) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Article not found'
            ], Response::HTTP_NOT_FOUND);
        }

        $metaTags = $this->googleScholarService->generateMetaTags($article);
        $htmlTags = $this->googleScholarService->generateHtmlMetaTags($article);
        $structuredData = $this->googleScholarService->generateStructuredData($article);

        return new JsonResponse([
            'success' => true,
            'meta_tags' => $metaTags,
            'html_tags' => $htmlTags,
            'structured_data' => $structuredData
        ]);
    }

    #[Route('/article/{id}/dublin-core', name: 'dublin_core', methods: ['GET'])]
    public function getDublinCoreMetadata(string $id): JsonResponse
    {
        $article = $this->articleRepository->find($id);
        
        if (!$article) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Article not found'
            ], Response::HTTP_NOT_FOUND);
        }

        $metaTags = $this->dublinCoreService->generateMetaTags($article);
        $htmlTags = $this->dublinCoreService->generateHtmlMetaTags($article);
        $xml = $this->dublinCoreService->generateXml($article);

        return new JsonResponse([
            'success' => true,
            'meta_tags' => $metaTags,
            'html_tags' => $htmlTags,
            'xml' => $xml
        ]);
    }

    #[Route('/article/{id}/all', name: 'all_metadata', methods: ['GET'])]
    public function getAllMetadata(string $id): JsonResponse
    {
        $article = $this->articleRepository->find($id);
        
        if (!$article) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Article not found'
            ], Response::HTTP_NOT_FOUND);
        }

        $googleScholar = [
            'meta_tags' => $this->googleScholarService->generateMetaTags($article),
            'html_tags' => $this->googleScholarService->generateHtmlMetaTags($article),
            'structured_data' => $this->googleScholarService->generateStructuredData($article),
        ];

        $dublinCore = [
            'meta_tags' => $this->dublinCoreService->generateMetaTags($article),
            'html_tags' => $this->dublinCoreService->generateHtmlMetaTags($article),
            'xml' => $this->dublinCoreService->generateXml($article),
        ];

        return new JsonResponse([
            'success' => true,
            'google_scholar' => $googleScholar,
            'dublin_core' => $dublinCore
        ]);
    }
}

