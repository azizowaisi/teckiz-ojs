<?php

namespace App\Controller;

use App\Entity\Article;
use App\Entity\Journal;
use App\Repository\ArticleRepository;
use App\Repository\JournalRepository;
use App\Service\Doaj\DoajService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/doaj', name: 'api_doaj_')]
class DoajController extends AbstractController
{
    public function __construct(
        private DoajService $doajService,
        private JournalRepository $journalRepository,
        private ArticleRepository $articleRepository
    ) {
    }

    #[Route('/journal/{id}/register', name: 'register_journal', methods: ['POST'])]
    public function registerJournal(string $id): JsonResponse
    {
        $journal = $this->journalRepository->find($id);
        
        if (!$journal) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Journal not found'
            ], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted('ROLE_JOURNAL_MANAGER');

        $result = $this->doajService->registerJournal($journal);

        return new JsonResponse($result, $result['success'] ? Response::HTTP_OK : Response::HTTP_BAD_REQUEST);
    }

    #[Route('/article/{id}/register', name: 'register_article', methods: ['POST'])]
    public function registerArticle(string $id): JsonResponse
    {
        $article = $this->articleRepository->find($id);
        
        if (!$article) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Article not found'
            ], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted('ROLE_JOURNAL_MANAGER');

        $result = $this->doajService->registerArticle($article);

        return new JsonResponse($result, $result['success'] ? Response::HTTP_OK : Response::HTTP_BAD_REQUEST);
    }

    #[Route('/article/{doajId}/status', name: 'check_article_status', methods: ['GET'])]
    public function checkArticleStatus(string $doajId): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $result = $this->doajService->checkArticleStatus($doajId);

        return new JsonResponse($result);
    }
}

