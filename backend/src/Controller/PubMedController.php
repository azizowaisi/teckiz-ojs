<?php

namespace App\Controller;

use App\Repository\ArticleRepository;
use App\Service\PubMed\PubMedService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/pubmed', name: 'api_pubmed_')]
class PubMedController extends AbstractController
{
    public function __construct(
        private PubMedService $pubmedService,
        private ArticleRepository $articleRepository
    ) {
    }

    #[Route('/article/{id}/export', name: 'export_article', methods: ['GET'])]
    public function exportArticle(string $id): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $article = $this->articleRepository->find($id);
        
        if (!$article) {
            return new Response('Article not found', Response::HTTP_NOT_FOUND);
        }

        $xml = $this->pubmedService->exportArticle($article);

        $response = new Response($xml);
        $response->headers->set('Content-Type', 'application/xml; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="article_' . $id . '_pubmed.xml"');

        return $response;
    }

    #[Route('/articles/export', name: 'export_articles', methods: ['POST'])]
    public function exportArticles(Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_JOURNAL_MANAGER');

        $data = json_decode($request->getContent(), true);
        $articleIds = $data['article_ids'] ?? [];

        if (empty($articleIds)) {
            return new Response('No article IDs provided', Response::HTTP_BAD_REQUEST);
        }

        $articles = [];
        foreach ($articleIds as $articleId) {
            $article = $this->articleRepository->find($articleId);
            if ($article) {
                $articles[] = $article;
            }
        }

        if (empty($articles)) {
            return new Response('No articles found', Response::HTTP_NOT_FOUND);
        }

        $xml = $this->pubmedService->exportArticles($articles);

        $response = new Response($xml);
        $response->headers->set('Content-Type', 'application/xml; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="articles_pubmed.xml"');

        return $response;
    }
}

