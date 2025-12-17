<?php

namespace App\Controller;

use App\Service\Feed\FeedService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/feed', name: 'feed_')]
class FeedController extends AbstractController
{
    public function __construct(
        private FeedService $feedService
    ) {
    }

    #[Route('/journal/{id}/rss', name: 'journal_rss', methods: ['GET'])]
    public function journalRss(string $id, Request $request): Response
    {
        $limit = (int) ($request->query->get('limit') ?? 20);
        $rss = $this->feedService->generateJournalRss($id, $limit);

        if (empty($rss)) {
            return new Response('Journal not found', Response::HTTP_NOT_FOUND);
        }

        $response = new Response($rss);
        $response->headers->set('Content-Type', 'application/rss+xml; charset=UTF-8');

        return $response;
    }

    #[Route('/journal/{id}/atom', name: 'journal_atom', methods: ['GET'])]
    public function journalAtom(string $id, Request $request): Response
    {
        $limit = (int) ($request->query->get('limit') ?? 20);
        $atom = $this->feedService->generateJournalAtom($id, $limit);

        if (empty($atom)) {
            return new Response('Journal not found', Response::HTTP_NOT_FOUND);
        }

        $response = new Response($atom);
        $response->headers->set('Content-Type', 'application/atom+xml; charset=UTF-8');

        return $response;
    }

    #[Route('/issue/{id}/rss', name: 'issue_rss', methods: ['GET'])]
    public function issueRss(string $id): Response
    {
        $rss = $this->feedService->generateIssueRss($id);

        if (empty($rss)) {
            return new Response('Issue not found', Response::HTTP_NOT_FOUND);
        }

        $response = new Response($rss);
        $response->headers->set('Content-Type', 'application/rss+xml; charset=UTF-8');

        return $response;
    }
}

