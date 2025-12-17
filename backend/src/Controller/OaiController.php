<?php

namespace App\Controller;

use App\Repository\ArticleRepository;
use App\Repository\IssueRepository;
use App\Repository\JournalRepository;
use App\Service\Oai\OaiService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * OAI-PMH (Open Archives Initiative Protocol for Metadata Harvesting) Controller
 * 
 * Implements OAI-PMH 2.0 protocol for metadata harvesting
 * @see https://www.openarchives.org/OAI/openarchivesprotocol.html
 */
#[Route('/oai', name: 'oai_')]
class OaiController extends AbstractController
{
    public function __construct(
        private OaiService $oaiService,
        private JournalRepository $journalRepository,
        private IssueRepository $issueRepository,
        private ArticleRepository $articleRepository
    ) {
    }

    #[Route('', name: 'index', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $verb = $request->query->get('verb') ?? $request->request->get('verb');

        if (!$verb) {
            return $this->oaiService->errorResponse('badVerb', 'Missing required argument: verb');
        }

        return match ($verb) {
            'Identify' => $this->identify(),
            'ListMetadataFormats' => $this->listMetadataFormats($request),
            'ListSets' => $this->listSets($request),
            'ListIdentifiers' => $this->listIdentifiers($request),
            'ListRecords' => $this->listRecords($request),
            'GetRecord' => $this->getRecord($request),
            default => $this->oaiService->errorResponse('badVerb', "Illegal OAI verb: {$verb}")
        };
    }

    private function identify(): Response
    {
        $response = $this->oaiService->identify();
        return new Response($response, Response::HTTP_OK, ['Content-Type' => 'text/xml; charset=UTF-8']);
    }

    private function listMetadataFormats(Request $request): Response
    {
        $identifier = $request->query->get('identifier') ?? $request->request->get('identifier');
        $formats = $this->oaiService->listMetadataFormats($identifier);
        
        $response = $this->oaiService->buildResponse('ListMetadataFormats', $formats);
        return new Response($response, Response::HTTP_OK, ['Content-Type' => 'text/xml; charset=UTF-8']);
    }

    private function listSets(Request $request): Response
    {
        $resumptionToken = $request->query->get('resumptionToken') ?? $request->request->get('resumptionToken');
        
        if ($resumptionToken) {
            $result = $this->oaiService->resumeListSets($resumptionToken);
        } else {
            $result = $this->oaiService->listSets();
        }

        $response = $this->oaiService->buildResponse('ListSets', $result);
        return new Response($response, Response::HTTP_OK, ['Content-Type' => 'text/xml; charset=UTF-8']);
    }

    private function listIdentifiers(Request $request): Response
    {
        $metadataPrefix = $request->query->get('metadataPrefix') ?? $request->request->get('metadataPrefix');
        $from = $request->query->get('from') ?? $request->request->get('from');
        $until = $request->query->get('until') ?? $request->request->get('until');
        $set = $request->query->get('set') ?? $request->request->get('set');
        $resumptionToken = $request->query->get('resumptionToken') ?? $request->request->get('resumptionToken');

        if (!$metadataPrefix && !$resumptionToken) {
            return $this->oaiService->errorResponse('badArgument', 'Missing required argument: metadataPrefix');
        }

        if ($resumptionToken) {
            $result = $this->oaiService->resumeListIdentifiers($resumptionToken);
        } else {
            $result = $this->oaiService->listIdentifiers($metadataPrefix, $from, $until, $set);
        }

        $response = $this->oaiService->buildResponse('ListIdentifiers', $result);
        return new Response($response, Response::HTTP_OK, ['Content-Type' => 'text/xml; charset=UTF-8']);
    }

    private function listRecords(Request $request): Response
    {
        $metadataPrefix = $request->query->get('metadataPrefix') ?? $request->request->get('metadataPrefix');
        $from = $request->query->get('from') ?? $request->request->get('from');
        $until = $request->query->get('until') ?? $request->request->get('until');
        $set = $request->query->get('set') ?? $request->request->get('set');
        $resumptionToken = $request->query->get('resumptionToken') ?? $request->request->get('resumptionToken');

        if (!$metadataPrefix && !$resumptionToken) {
            return $this->oaiService->errorResponse('badArgument', 'Missing required argument: metadataPrefix');
        }

        if ($resumptionToken) {
            $result = $this->oaiService->resumeListRecords($resumptionToken);
        } else {
            $result = $this->oaiService->listRecords($metadataPrefix, $from, $until, $set);
        }

        $response = $this->oaiService->buildResponse('ListRecords', $result);
        return new Response($response, Response::HTTP_OK, ['Content-Type' => 'text/xml; charset=UTF-8']);
    }

    private function getRecord(Request $request): Response
    {
        $identifier = $request->query->get('identifier') ?? $request->request->get('identifier');
        $metadataPrefix = $request->query->get('metadataPrefix') ?? $request->request->get('metadataPrefix');

        if (!$identifier) {
            return $this->oaiService->errorResponse('badArgument', 'Missing required argument: identifier');
        }

        if (!$metadataPrefix) {
            return $this->oaiService->errorResponse('badArgument', 'Missing required argument: metadataPrefix');
        }

        $result = $this->oaiService->getRecord($identifier, $metadataPrefix);
        
        if (!$result) {
            return $this->oaiService->errorResponse('idDoesNotExist', "The value of the identifier argument is unknown or illegal in this repository.");
        }

        $response = $this->oaiService->buildResponse('GetRecord', $result);
        return new Response($response, Response::HTTP_OK, ['Content-Type' => 'text/xml; charset=UTF-8']);
    }
}

