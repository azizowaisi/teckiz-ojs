<?php

namespace App\Controller;

use App\Entity\Article;
use App\Entity\Issue;
use App\Repository\ArticleRepository;
use App\Repository\IssueRepository;
use App\Service\Doi\DoiService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/doi', name: 'api_doi_')]
class DoiController extends AbstractController
{
    public function __construct(
        private DoiService $doiService,
        private ArticleRepository $articleRepository,
        private IssueRepository $issueRepository
    ) {
    }

    #[Route('/article/{id}/register', name: 'register_article', methods: ['POST'])]
    public function registerArticleDoi(string $id): JsonResponse
    {
        $article = $this->articleRepository->find($id);
        
        if (!$article) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Article not found'
            ], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted('ROLE_JOURNAL_MANAGER');

        $result = $this->doiService->registerArticleDoi($article);

        return new JsonResponse($result, $result['success'] ? Response::HTTP_OK : Response::HTTP_BAD_REQUEST);
    }

    #[Route('/issue/{id}/register', name: 'register_issue', methods: ['POST'])]
    public function registerIssueDoi(string $id): JsonResponse
    {
        $issue = $this->issueRepository->find($id);
        
        if (!$issue) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Issue not found'
            ], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted('ROLE_JOURNAL_MANAGER');

        $result = $this->doiService->registerIssueDoi($issue);

        return new JsonResponse($result, $result['success'] ? Response::HTTP_OK : Response::HTTP_BAD_REQUEST);
    }

    #[Route('/check/{doi}', name: 'check_status', methods: ['GET'])]
    public function checkDoiStatus(string $doi): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $result = $this->doiService->checkDoiStatus($doi);

        return new JsonResponse($result);
    }

    #[Route('/article/{id}/update', name: 'update_article', methods: ['PUT'])]
    public function updateArticleMetadata(string $id): JsonResponse
    {
        $article = $this->articleRepository->find($id);
        
        if (!$article) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Article not found'
            ], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted('ROLE_JOURNAL_MANAGER');

        $result = $this->doiService->updateDoiMetadata($article);

        return new JsonResponse($result, $result['success'] ? Response::HTTP_OK : Response::HTTP_BAD_REQUEST);
    }

    #[Route('/issue/{id}/update', name: 'update_issue', methods: ['PUT'])]
    public function updateIssueMetadata(string $id): JsonResponse
    {
        $issue = $this->issueRepository->find($id);
        
        if (!$issue) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Issue not found'
            ], Response::HTTP_NOT_FOUND);
        }

        $this->denyAccessUnlessGranted('ROLE_JOURNAL_MANAGER');

        $result = $this->doiService->updateDoiMetadata($issue);

        return new JsonResponse($result, $result['success'] ? Response::HTTP_OK : Response::HTTP_BAD_REQUEST);
    }
}

