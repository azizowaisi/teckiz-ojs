<?php

namespace App\Controller;

use App\Entity\Article;
use App\Entity\Review;
use App\Repository\ArticleRepository;
use App\Repository\ReviewRepository;
use App\Repository\UserRepository;
use App\Service\Orcid\OrcidService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/orcid', name: 'api_orcid_')]
class OrcidController extends AbstractController
{
    public function __construct(
        private OrcidService $orcidService,
        private UserRepository $userRepository,
        private ArticleRepository $articleRepository,
        private ReviewRepository $reviewRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    #[Route('/authorize', name: 'authorize', methods: ['GET'])]
    public function getAuthorizationUrl(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $state = $request->query->get('state');
        $url = $this->orcidService->getAuthorizationUrl($state);

        if (!$url) {
            return new JsonResponse([
                'success' => false,
                'message' => 'ORCID service is not configured'
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return new JsonResponse([
            'success' => true,
            'authorization_url' => $url
        ]);
    }

    #[Route('/callback', name: 'callback', methods: ['GET'])]
    public function handleCallback(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $code = $request->query->get('code');
        $error = $request->query->get('error');

        if ($error) {
            return new JsonResponse([
                'success' => false,
                'message' => 'ORCID authorization failed: ' . $error
            ], Response::HTTP_BAD_REQUEST);
        }

        if (!$code) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Authorization code not provided'
            ], Response::HTTP_BAD_REQUEST);
        }

        $accessToken = $this->orcidService->getAccessToken($code);

        if (!$accessToken) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Failed to obtain access token'
            ], Response::HTTP_BAD_REQUEST);
        }

        // Get current user and update with ORCID info
        $user = $this->getUser();
        if ($user) {
            // Get ORCID ID from profile
            $profile = $this->orcidService->getProfile('', $accessToken);
            if ($profile && isset($profile['orcid-identifier']['path'])) {
                $user->setOrcid($profile['orcid-identifier']['path']);
                $this->entityManager->persist($user);
                $this->entityManager->flush();
            }
        }

        return new JsonResponse([
            'success' => true,
            'message' => 'ORCID account linked successfully',
            'access_token' => $accessToken // In production, store this securely
        ]);
    }

    #[Route('/profile/{orcidId}', name: 'get_profile', methods: ['GET'])]
    public function getProfile(string $orcidId): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $profile = $this->orcidService->getProfile($orcidId);

        if (!$profile) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Failed to retrieve ORCID profile'
            ], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse([
            'success' => true,
            'profile' => $profile
        ]);
    }

    #[Route('/work/{articleId}/send', name: 'send_work', methods: ['POST'])]
    public function sendWorkToOrcid(string $articleId, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_AUTHOR');

        $article = $this->articleRepository->find($articleId);
        if (!$article) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Article not found'
            ], Response::HTTP_NOT_FOUND);
        }

        $user = $this->getUser();
        if (!$user) {
            return new JsonResponse([
                'success' => false,
                'message' => 'User not authenticated'
            ], Response::HTTP_UNAUTHORIZED);
        }

        $accessToken = $request->request->get('access_token');
        $result = $this->orcidService->sendWorkToOrcid($user, $article, $accessToken);

        return new JsonResponse($result, $result['success'] ? Response::HTTP_OK : Response::HTTP_BAD_REQUEST);
    }

    #[Route('/review/{reviewId}/send', name: 'send_review', methods: ['POST'])]
    public function sendReviewToOrcid(string $reviewId, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_REVIEWER');

        $review = $this->reviewRepository->find($reviewId);
        if (!$review) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Review not found'
            ], Response::HTTP_NOT_FOUND);
        }

        $user = $this->getUser();
        if (!$user) {
            return new JsonResponse([
                'success' => false,
                'message' => 'User not authenticated'
            ], Response::HTTP_UNAUTHORIZED);
        }

        $accessToken = $request->request->get('access_token');
        $result = $this->orcidService->sendReviewToOrcid($user, $review, $accessToken);

        return new JsonResponse($result, $result['success'] ? Response::HTTP_OK : Response::HTTP_BAD_REQUEST);
    }

    #[Route('/validate/{orcidId}', name: 'validate', methods: ['GET'])]
    public function validateOrcidId(string $orcidId): JsonResponse
    {
        $isValid = $this->orcidService->validateOrcidId($orcidId);

        return new JsonResponse([
            'success' => true,
            'valid' => $isValid,
            'normalized' => $isValid ? $this->orcidService->normalizeOrcidId($orcidId) : null
        ]);
    }
}

