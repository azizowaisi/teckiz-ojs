<?php

namespace App\Service;

use App\Entity\Company;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Twig\Environment;

class EmailService
{
    public function __construct(
        private MailerInterface $mailer,
        private Environment $twig
    ) {
    }

    public function sendSubmissionNotification(Company $company, array $data): void
    {
        $template = $this->getTemplate($company, 'submission_notification');
        
        $email = (new Email())
            ->from($company->getSettings()['from_email'] ?? 'noreply@example.com')
            ->to($data['to'])
            ->subject($data['subject'] ?? 'New Submission')
            ->html($this->twig->render($template, $data));

        $this->mailer->send($email);
    }

    public function sendReviewRequest(Company $company, array $data): void
    {
        $template = $this->getTemplate($company, 'review_request');
        
        $email = (new Email())
            ->from($company->getSettings()['from_email'] ?? 'noreply@example.com')
            ->to($data['to'])
            ->subject($data['subject'] ?? 'Review Request')
            ->html($this->twig->render($template, $data));

        $this->mailer->send($email);
    }

    public function sendDecisionNotification(Company $company, array $data): void
    {
        $template = $this->getTemplate($company, 'decision_notification');
        
        $email = (new Email())
            ->from($company->getSettings()['from_email'] ?? 'noreply@example.com')
            ->to($data['to'])
            ->subject($data['subject'] ?? 'Submission Decision')
            ->html($this->twig->render($template, $data));

        $this->mailer->send($email);
    }

    private function getTemplate(Company $company, string $templateName): string
    {
        $companyTemplate = "emails/{$company->getId()}/{$templateName}.html.twig";
        $defaultTemplate = "emails/default/{$templateName}.html.twig";

        if ($this->twig->getLoader()->exists($companyTemplate)) {
            return $companyTemplate;
        }

        return $defaultTemplate;
    }
}

