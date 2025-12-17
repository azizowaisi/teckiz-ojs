<?php

namespace App\Service\Citation;

use App\Entity\Article;

/**
 * Citation service for generating citations in various formats
 * 
 * Supports CSL (Citation Style Language) and export formats (RIS, BibTeX)
 */
class CitationService
{
    /**
     * Generate citation in specified style
     */
    public function generateCitation(Article $article, string $style = 'apa'): string
    {
        return match ($style) {
            'apa' => $this->generateApa($article),
            'mla' => $this->generateMla($article),
            'chicago' => $this->generateChicago($article),
            'harvard' => $this->generateHarvard($article),
            'vancouver' => $this->generateVancouver($article),
            default => $this->generateApa($article),
        };
    }

    /**
     * Export as RIS format
     */
    public function exportRis(Article $article): string
    {
        $journal = $article->getIssue()?->getJournal();
        $submission = $article->getSubmission();
        $author = $submission?->getAuthor();
        $issue = $article->getIssue();

        $ris = [];
        $ris[] = 'TY  - JOUR';
        $ris[] = 'TI  - ' . $article->getTitle();
        
        if ($author) {
            $ris[] = 'AU  - ' . trim(($author->getLastName() ?? '') . ', ' . ($author->getFirstName() ?? ''));
        }
        
        if ($journal) {
            $ris[] = 'T2  - ' . $journal->getTitle();
            if ($journal->getIssn()) {
                $ris[] = 'SN  - ' . $journal->getIssn();
            }
        }
        
        if ($issue) {
            $ris[] = 'PY  - ' . ($issue->getPublishedAt()?->format('Y') ?? '');
            $ris[] = 'VL  - ' . ($issue->getVolume() ?? '');
            $ris[] = 'IS  - ' . ($issue->getNumber() ?? '');
        }
        
        if ($article->getPageStart()) {
            $pages = (string) $article->getPageStart();
            if ($article->getPageEnd()) {
                $pages .= '-' . $article->getPageEnd();
            }
            $ris[] = 'SP  - ' . $pages;
        }
        
        if ($article->getDoi()) {
            $ris[] = 'DO  - ' . $article->getDoi();
        }
        
        if ($article->getAbstract()) {
            $ris[] = 'AB  - ' . $article->getAbstract();
        }
        
        $ris[] = 'ER  - ';

        return implode("\n", $ris);
    }

    /**
     * Export as BibTeX format
     */
    public function exportBibtex(Article $article): string
    {
        $journal = $article->getIssue()?->getJournal();
        $submission = $article->getSubmission();
        $author = $submission?->getAuthor();
        $issue = $article->getIssue();

        $bibtex = [];
        $bibtex[] = '@article{' . $this->generateBibtexKey($article) . ',';
        
        if ($author) {
            $authorName = trim(($author->getLastName() ?? '') . ', ' . ($author->getFirstName() ?? ''));
            $bibtex[] = '  author = {' . $authorName . '},';
        }
        
        $bibtex[] = '  title = {' . $article->getTitle() . '},';
        
        if ($journal) {
            $bibtex[] = '  journal = {' . $journal->getTitle() . '},';
            if ($journal->getIssn()) {
                $bibtex[] = '  issn = {' . $journal->getIssn() . '},';
            }
        }
        
        if ($issue) {
            $bibtex[] = '  year = {' . ($issue->getPublishedAt()?->format('Y') ?? '') . '},';
            $bibtex[] = '  volume = {' . ($issue->getVolume() ?? '') . '},';
            $bibtex[] = '  number = {' . ($issue->getNumber() ?? '') . '},';
        }
        
        if ($article->getPageStart()) {
            $pages = (string) $article->getPageStart();
            if ($article->getPageEnd()) {
                $pages .= '--' . $article->getPageEnd();
            }
            $bibtex[] = '  pages = {' . $pages . '},';
        }
        
        if ($article->getDoi()) {
            $bibtex[] = '  doi = {' . $article->getDoi() . '},';
        }
        
        $bibtex[] = '}';

        return implode("\n", $bibtex);
    }

    private function generateApa(Article $article): string
    {
        $journal = $article->getIssue()?->getJournal();
        $submission = $article->getSubmission();
        $author = $submission?->getAuthor();
        $issue = $article->getIssue();

        $citation = [];
        
        if ($author) {
            $lastName = $author->getLastName() ?? '';
            $firstName = $author->getFirstName() ?? '';
            $citation[] = $lastName . ', ' . substr($firstName, 0, 1) . '.';
        }
        
        $year = $issue?->getPublishedAt()?->format('Y') ?? '';
        $citation[] = ' (' . $year . ').';
        
        $citation[] = ' ' . $article->getTitle() . '.';
        
        if ($journal) {
            $citation[] = ' ' . $journal->getTitle();
            if ($issue) {
                $citation[] = ', ' . $issue->getVolume();
                if ($issue->getNumber()) {
                    $citation[] = '(' . $issue->getNumber() . ')';
                }
            }
            if ($article->getPageStart()) {
                $pages = (string) $article->getPageStart();
                if ($article->getPageEnd()) {
                    $pages .= '-' . $article->getPageEnd();
                }
                $citation[] = ', ' . $pages . '.';
            }
        }

        return implode('', $citation);
    }

    private function generateMla(Article $article): string
    {
        $journal = $article->getIssue()?->getJournal();
        $submission = $article->getSubmission();
        $author = $submission?->getAuthor();
        $issue = $article->getIssue();

        $citation = [];
        
        if ($author) {
            $citation[] = ($author->getLastName() ?? '') . ', ' . ($author->getFirstName() ?? '') . '.';
        }
        
        $citation[] = ' "' . $article->getTitle() . '."';
        
        if ($journal) {
            $citation[] = ' ' . $journal->getTitle() . ',';
            if ($issue) {
                $citation[] = ' vol. ' . $issue->getVolume();
                if ($issue->getNumber()) {
                    $citation[] = ', no. ' . $issue->getNumber();
                }
                $citation[] = ', ' . ($issue->getPublishedAt()?->format('Y') ?? '');
            }
            if ($article->getPageStart()) {
                $pages = (string) $article->getPageStart();
                if ($article->getPageEnd()) {
                    $pages .= '-' . $article->getPageEnd();
                }
                $citation[] = ', pp. ' . $pages . '.';
            }
        }

        return implode('', $citation);
    }

    private function generateChicago(Article $article): string
    {
        // Similar to APA with minor differences
        return $this->generateApa($article);
    }

    private function generateHarvard(Article $article): string
    {
        // Similar to APA
        return $this->generateApa($article);
    }

    private function generateVancouver(Article $article): string
    {
        $journal = $article->getIssue()?->getJournal();
        $submission = $article->getSubmission();
        $author = $submission?->getAuthor();
        $issue = $article->getIssue();

        $citation = [];
        
        if ($author) {
            $citation[] = ($author->getLastName() ?? '') . ' ' . substr($author->getFirstName() ?? '', 0, 1) . '.';
        }
        
        $citation[] = ' ' . $article->getTitle() . '.';
        
        if ($journal) {
            $citation[] = ' ' . $journal->getTitle() . '.';
            $citation[] = ' ' . ($issue?->getPublishedAt()?->format('Y') ?? '');
            if ($issue) {
                $citation[] = ';' . $issue->getVolume();
                if ($issue->getNumber()) {
                    $citation[] = '(' . $issue->getNumber() . ')';
                }
            }
            if ($article->getPageStart()) {
                $citation[] = ':' . $article->getPageStart();
                if ($article->getPageEnd()) {
                    $citation[] = '-' . $article->getPageEnd();
                }
            }
        }

        return implode('', $citation);
    }

    private function generateBibtexKey(Article $article): string
    {
        $submission = $article->getSubmission();
        $author = $submission?->getAuthor();
        $issue = $article->getIssue();
        
        $key = '';
        if ($author && $author->getLastName()) {
            $key .= strtolower(substr($author->getLastName(), 0, 3));
        }
        $key .= ($issue?->getPublishedAt()?->format('Y') ?? date('Y'));
        $key .= substr(str_replace(' ', '', $article->getTitle()), 0, 3);
        
        return strtolower($key);
    }
}

