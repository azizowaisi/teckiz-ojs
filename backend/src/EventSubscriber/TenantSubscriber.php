<?php

namespace App\EventSubscriber;

use App\Entity\Company;
use App\Repository\CompanyRepository;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class TenantSubscriber implements EventSubscriberInterface
{
    private ?Company $currentCompany = null;

    public function __construct(
        private CompanyRepository $companyRepository,
        private TokenStorageInterface $tokenStorage
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 10],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();

        // Try to get company from subdomain
        $host = $request->getHost();
        $subdomain = $this->extractSubdomain($host);
        
        if ($subdomain) {
            $company = $this->companyRepository->findBySlug($subdomain);
            if ($company) {
                $this->currentCompany = $company;
                $request->attributes->set('_company', $company);
                return;
            }
        }

        // Try to get company from custom domain
        $company = $this->companyRepository->findByDomain($host);
        if ($company) {
            $this->currentCompany = $company;
            $request->attributes->set('_company', $company);
            return;
        }

        // Try to get company from authenticated user
        $token = $this->tokenStorage->getToken();
        if ($token && $token->getUser() instanceof UserInterface) {
            $user = $token->getUser();
            if (method_exists($user, 'getCompany') && $user->getCompany()) {
                $this->currentCompany = $user->getCompany();
                $request->attributes->set('_company', $this->currentCompany);
                return;
            }
        }

        // Try to get company from API token header
        $apiToken = $request->headers->get('X-Company-Token');
        if ($apiToken) {
            // This would need a CompanyToken entity or similar
            // For now, we'll skip this and rely on user's company
        }
    }

    private function extractSubdomain(string $host): ?string
    {
        $parts = explode('.', $host);
        if (count($parts) > 2) {
            return $parts[0];
        }
        return null;
    }

    public function getCurrentCompany(): ?Company
    {
        return $this->currentCompany;
    }
}

