<?php

namespace App\Controller;

use App\Repository\ArticleRepository;
use App\Service\Citation\CitationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/citation', name: 'api_citation_')]
class CitationController extends AbstractController
{
    public function __construct(
        private CitationService $citationService,
        private ArticleRepository $articleRepository
    ) {
    }

    #[Route('/article/{id}', name: 'get_citation', methods: ['GET'])]
    public function getCitation(string $id, Request $request): JsonResponse
    {
        $article = $this->articleRepository->find($id);
        
        if (!$article) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Article not found'
            ], Response::HTTP_NOT_FOUND);
        }

        $style = $request->query->get('style', 'apa');
        $citation = $this->citationService->generateCitation($article, $style);

        return new JsonResponse([
            'success' => true,
            'citation' => $citation,
            'style' => $style
        ]);
    }

    #[Route('/article/{id}/ris', name: 'export_ris', methods: ['GET'])]
    public function exportRis(string $id): Response
    {
        $article = $this->articleRepository->find($id);
        
        if (!$article) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Article not found'
            ], Response::HTTP_NOT_FOUND);
        }

        $ris = $this->citationService->exportRis($article);

        $response = new Response($ris);
        $response->headers->set('Content-Type', 'application/x-research-info-systems');
        $response->headers->set('Content-Disposition', 'attachment; filename="article_' . $id . '.ris"');

        return $response;
    }

    #[Route('/article/{id}/bibtex', name: 'export_bibtex', methods: ['GET'])]
    public function exportBibtex(string $id): Response
    {
        $article = $this->articleRepository->find($id);
        
        if (!$article) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Article not found'
            ], Response::HTTP_NOT_FOUND);
        }

        $bibtex = $this->citationService->exportBibtex($article);

        $response = new Response($bibtex);
        $response->headers->set('Content-Type', 'application/x-bibtex');
        $response->headers->set('Content-Disposition', 'attachment; filename="article_' . $id . '.bib"');

        return $response;
    }

    #[Route('/article/{id}/formats', name: 'list_formats', methods: ['GET'])]
    public function listFormats(string $id): JsonResponse
    {
        $article = $this->articleRepository->find($id);
        
        if (!$article) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Article not found'
            ], Response::HTTP_NOT_FOUND);
        }

        $formats = [
            'styles' => ['apa', 'mla', 'chicago', 'harvard', 'vancouver'],
            'exports' => ['ris', 'bibtex']
        ];

        return new JsonResponse([
            'success' => true,
            'formats' => $formats
        ]);
    }
}

