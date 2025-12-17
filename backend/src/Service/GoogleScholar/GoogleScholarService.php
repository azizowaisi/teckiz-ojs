<?php

namespace App\Service\GoogleScholar;

use App\Entity\Article;
use App\Entity\Journal;

/**
 * Google Scholar metadata service
 * 
 * Generates metadata tags optimized for Google Scholar indexing
 */
class GoogleScholarService
{
    /**
     * Generate Google Scholar meta tags for an article
     */
    public function generateMetaTags(Article $article): array
    {
        $journal = $article->getIssue()?->getJournal();
        $submission = $article->getSubmission();
        $author = $submission?->getAuthor();
        $issue = $article->getIssue();

        $tags = [];

        // Citation title
        $tags['citation_title'] = $article->getTitle();

        // Citation authors
        if ($author) {
            $tags['citation_author'] = trim(($author->getFirstName() ?? '') . ' ' . ($author->getLastName() ?? ''));
        }

        // Citation publication date
        if ($issue?->getPublishedAt()) {
            $tags['citation_publication_date'] = $issue->getPublishedAt()->format('Y/m/d');
        }

        // Citation journal
        if ($journal) {
            $tags['citation_journal_title'] = $journal->getTitle();
        }

        // Citation volume and issue
        if ($issue) {
            if ($issue->getVolume()) {
                $tags['citation_volume'] = (string) $issue->getVolume();
            }
            if ($issue->getNumber()) {
                $tags['citation_issue'] = (string) $issue->getNumber();
            }
        }

        // Citation first page
        if ($article->getPageStart()) {
            $tags['citation_firstpage'] = (string) $article->getPageStart();
        }

        // Citation last page
        if ($article->getPageEnd()) {
            $tags['citation_lastpage'] = (string) $article->getPageEnd();
        }

        // Citation DOI
        if ($article->getDoi()) {
            $tags['citation_doi'] = $article->getDoi();
        }

        // Citation ISSN
        if ($journal?->getIssn()) {
            $tags['citation_issn'] = $journal->getIssn();
        }

        // Citation abstract
        if ($article->getAbstract()) {
            $tags['citation_abstract'] = $article->getAbstract();
        }

        // Citation PDF URL (if available)
        // $tags['citation_pdf_url'] = '';

        // Citation language
        $tags['citation_language'] = 'en';

        return $tags;
    }

    /**
     * Generate HTML meta tags string
     */
    public function generateHtmlMetaTags(Article $article): string
    {
        $tags = $this->generateMetaTags($article);
        $html = [];

        foreach ($tags as $name => $value) {
            $html[] = sprintf(
                '<meta name="%s" content="%s">',
                htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
            );
        }

        return implode("\n", $html);
    }

    /**
     * Generate structured data (JSON-LD) for Google Scholar
     */
    public function generateStructuredData(Article $article): array
    {
        $journal = $article->getIssue()?->getJournal();
        $submission = $article->getSubmission();
        $author = $submission?->getAuthor();
        $issue = $article->getIssue();

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'ScholarlyArticle',
            'headline' => $article->getTitle(),
            'datePublished' => $issue?->getPublishedAt()?->format('Y-m-d') ?? '',
        ];

        if ($author) {
            $data['author'] = [
                '@type' => 'Person',
                'name' => trim(($author->getFirstName() ?? '') . ' ' . ($author->getLastName() ?? '')),
            ];
        }

        if ($journal) {
            $data['publisher'] = [
                '@type' => 'Organization',
                'name' => $journal->getCompany()?->getName() ?? 'Publisher',
            ];

            $data['isPartOf'] = [
                '@type' => 'Periodical',
                'name' => $journal->getTitle(),
            ];
        }

        if ($article->getAbstract()) {
            $data['description'] = $article->getAbstract();
        }

        if ($article->getDoi()) {
            $data['identifier'] = [
                '@type' => 'PropertyValue',
                'propertyID' => 'DOI',
                'value' => $article->getDoi(),
            ];
        }

        return $data;
    }

    /**
     * Generate sitemap entry for article
     */
    public function generateSitemapEntry(Article $article, string $baseUrl): array
    {
        return [
            'loc' => $baseUrl . '/article/' . $article->getId(),
            'lastmod' => $article->getUpdatedAt()?->format('Y-m-d') ?? $article->getCreatedAt()?->format('Y-m-d'),
            'changefreq' => 'monthly',
            'priority' => '0.8',
        ];
    }
}

