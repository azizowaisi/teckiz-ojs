<?php

namespace App\Service\PubMed;

use App\Entity\Article;
use Psr\Log\LoggerInterface;

/**
 * PubMed export service
 * 
 * Generates PubMed XML format for article export
 * @see https://www.ncbi.nlm.nih.gov/books/NBK3827/
 */
class PubMedService
{
    public function __construct(
        private LoggerInterface $logger
    ) {
    }

    /**
     * Export article as PubMed XML
     */
    public function exportArticle(Article $article): string
    {
        $journal = $article->getIssue()?->getJournal();
        $submission = $article->getSubmission();
        $author = $submission?->getAuthor();
        $issue = $article->getIssue();

        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><PubmedArticleSet></PubmedArticleSet>');
        $xml->addAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $xml->addAttribute('xsi:noNamespaceSchemaLocation', 'http://www.ncbi.nlm.nih.gov/corehtml/query/egifs/http://www.ncbi.nlm.nih.gov/entrez/query/static/pubmed.xsd');

        $pubmedArticle = $xml->addChild('PubmedArticle');
        $medlineCitation = $pubmedArticle->addChild('MedlineCitation');
        $medlineCitation->addAttribute('Status', 'MEDLINE');
        $medlineCitation->addAttribute('Owner', 'NLM');

        // PMID (PubMed ID) - would be assigned by PubMed
        $pmid = $medlineCitation->addChild('PMID');
        $pmid->addAttribute('Version', '1');
        $pmid->addChild('![CDATA[' . $article->getId() . ']]');

        // Article
        $articleElement = $medlineCitation->addChild('Article');
        $articleElement->addAttribute('PubModel', 'Print');

        // Journal
        $journalElement = $articleElement->addChild('Journal');
        $journalElement->addAttribute('ISSN', $journal?->getIssn() ?? '');
        $journalElement->addAttribute('IssnType', 'Print');
        
        $journalTitle = $journalElement->addChild('Title');
        $journalTitle->addChild('![CDATA[' . ($journal?->getTitle() ?? '') . ']]');
        
        $isoAbbreviation = $journalElement->addChild('ISOAbbreviation');
        $isoAbbreviation->addChild('![CDATA[' . ($journal?->getTitle() ?? '') . ']]');

        // Journal Issue
        if ($issue) {
            $journalIssue = $journalElement->addChild('JournalIssue');
            $journalIssue->addAttribute('CitedMedium', 'Print');
            
            if ($issue->getVolume()) {
                $volume = $journalIssue->addChild('Volume');
                $volume->addChild('![CDATA[' . $issue->getVolume() . ']]');
            }
            
            if ($issue->getNumber()) {
                $issueNumber = $journalIssue->addChild('Issue');
                $issueNumber->addChild('![CDATA[' . $issue->getNumber() . ']]');
            }
            
            if ($issue->getPublishedAt()) {
                $pubDate = $journalIssue->addChild('PubDate');
                $year = $pubDate->addChild('Year');
                $year->addChild('![CDATA[' . $issue->getPublishedAt()->format('Y') . ']]');
                $month = $pubDate->addChild('Month');
                $month->addChild('![CDATA[' . $issue->getPublishedAt()->format('M') . ']]');
            }
        }

        // Article Title
        $articleTitle = $articleElement->addChild('ArticleTitle');
        $articleTitle->addChild('![CDATA[' . $article->getTitle() . ']]');

        // Authors
        if ($author) {
            $authorList = $articleElement->addChild('AuthorList');
            $authorList->addAttribute('CompleteYN', 'Y');
            
            $authorElement = $authorList->addChild('Author');
            $authorElement->addAttribute('ValidYN', 'Y');
            
            $lastName = $authorElement->addChild('LastName');
            $lastName->addChild('![CDATA[' . ($author->getLastName() ?? '') . ']]');
            
            $firstName = $authorElement->addChild('ForeName');
            $firstName->addChild('![CDATA[' . ($author->getFirstName() ?? '') . ']]');
        }

        // Abstract
        if ($article->getAbstract()) {
            $abstract = $articleElement->addChild('Abstract');
            $abstractText = $abstract->addChild('AbstractText');
            $abstractText->addAttribute('Label', '');
            $abstractText->addChild('![CDATA[' . $article->getAbstract() . ']]');
        }

        // Pagination
        if ($article->getPageStart()) {
            $pagination = $articleElement->addChild('Pagination');
            $medlinePgn = $pagination->addChild('MedlinePgn');
            $pages = (string) $article->getPageStart();
            if ($article->getPageEnd()) {
                $pages .= '-' . $article->getPageEnd();
            }
            $medlinePgn->addChild('![CDATA[' . $pages . ']]');
        }

        // DOI
        if ($article->getDoi()) {
            $articleIdList = $articleElement->addChild('ArticleIdList');
            $articleId = $articleIdList->addChild('ArticleId');
            $articleId->addAttribute('IdType', 'doi');
            $articleId->addChild('![CDATA[' . $article->getDoi() . ']]');
        }

        // Medline Journal Info
        $medlineJournalInfo = $medlineCitation->addChild('MedlineJournalInfo');
        $country = $medlineJournalInfo->addChild('Country');
        $country->addChild('![CDATA[United States]]');
        $medlineTA = $medlineJournalInfo->addChild('MedlineTA');
        $medlineTA->addChild('![CDATA[' . ($journal?->getTitle() ?? '') . ']]');

        return $xml->asXML();
    }

    /**
     * Export multiple articles as PubMed XML
     */
    public function exportArticles(array $articles): string
    {
        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><PubmedArticleSet></PubmedArticleSet>');
        $xml->addAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $xml->addAttribute('xsi:noNamespaceSchemaLocation', 'http://www.ncbi.nlm.nih.gov/corehtml/query/egifs/http://www.ncbi.nlm.nih.gov/entrez/query/static/pubmed.xsd');

        foreach ($articles as $article) {
            $articleXml = $this->exportArticle($article);
            $articleElement = new \SimpleXMLElement($articleXml);
            $this->appendXml($xml, $articleElement);
        }

        return $xml->asXML();
    }

    private function appendXml(\SimpleXMLElement $parent, \SimpleXMLElement $child): void
    {
        $node = $parent->addChild($child->getName(), (string) $child);
        foreach ($child->attributes() as $attr => $value) {
            $node->addAttribute($attr, $value);
        }
        foreach ($child->children() as $childNode) {
            $this->appendXml($node, $childNode);
        }
    }
}

