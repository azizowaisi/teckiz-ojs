<?php

namespace App\Service\DublinCore;

use App\Entity\Article;
use App\Entity\Journal;

/**
 * Dublin Core metadata service
 * 
 * Generates Dublin Core (DC11) metadata tags
 */
class DublinCoreService
{
    /**
     * Generate Dublin Core meta tags
     */
    public function generateMetaTags(Article $article): array
    {
        $journal = $article->getIssue()?->getJournal();
        $submission = $article->getSubmission();
        $author = $submission?->getAuthor();
        $issue = $article->getIssue();

        $tags = [];

        // DC.Title
        $tags['DC.Title'] = $article->getTitle();

        // DC.Creator
        if ($author) {
            $tags['DC.Creator'] = trim(($author->getFirstName() ?? '') . ' ' . ($author->getLastName() ?? ''));
        }

        // DC.Subject
        if ($article->getKeywords()) {
            $tags['DC.Subject'] = explode(',', $article->getKeywords());
        }

        // DC.Description
        if ($article->getAbstract()) {
            $tags['DC.Description'] = $article->getAbstract();
        }

        // DC.Publisher
        if ($journal) {
            $tags['DC.Publisher'] = $journal->getCompany()?->getName() ?? 'Publisher';
        }

        // DC.Contributor
        // Can be extended with additional authors

        // DC.Date
        if ($issue?->getPublishedAt()) {
            $tags['DC.Date'] = $issue->getPublishedAt()->format('Y-m-d');
        }

        // DC.Type
        $tags['DC.Type'] = 'Text';

        // DC.Format
        $tags['DC.Format'] = 'application/pdf';

        // DC.Identifier
        $identifiers = [];
        if ($article->getDoi()) {
            $identifiers[] = 'https://doi.org/' . $article->getDoi();
        }
        $identifiers[] = $article->getId();
        $tags['DC.Identifier'] = $identifiers;

        // DC.Source
        if ($journal) {
            $tags['DC.Source'] = $journal->getTitle();
        }

        // DC.Language
        $tags['DC.Language'] = 'en';

        // DC.Relation
        // Can be extended with related articles

        // DC.Coverage
        // Can be extended with geographic/temporal coverage

        // DC.Rights
        // Can be extended with copyright information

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
            if (is_array($value)) {
                foreach ($value as $item) {
                    $html[] = sprintf(
                        '<meta name="%s" content="%s">',
                        htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
                        htmlspecialchars($item, ENT_QUOTES, 'UTF-8')
                    );
                }
            } else {
                $html[] = sprintf(
                    '<meta name="%s" content="%s">',
                    htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
                    htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
                );
            }
        }

        return implode("\n", $html);
    }

    /**
     * Generate Dublin Core XML
     */
    public function generateXml(Article $article): string
    {
        $tags = $this->generateMetaTags($article);

        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><metadata></metadata>');
        $xml->addAttribute('xmlns:dc', 'http://purl.org/dc/elements/1.1/');
        $xml->addAttribute('xmlns:oai_dc', 'http://www.openarchives.org/OAI/2.0/oai_dc/');
        $xml->addAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $xml->addAttribute('xsi:schemaLocation', 'http://www.openarchives.org/OAI/2.0/oai_dc/ http://www.openarchives.org/OAI/2.0/oai_dc.xsd');

        $dc = $xml->addChild('dc', '', 'http://purl.org/dc/elements/1.1/');

        foreach ($tags as $name => $value) {
            $elementName = str_replace('DC.', '', $name);
            if (is_array($value)) {
                foreach ($value as $item) {
                    $element = $dc->addChild($elementName, htmlspecialchars($item, ENT_XML1, 'UTF-8'), 'http://purl.org/dc/elements/1.1/');
                }
            } else {
                $dc->addChild($elementName, htmlspecialchars($value, ENT_XML1, 'UTF-8'), 'http://purl.org/dc/elements/1.1/');
            }
        }

        return $xml->asXML();
    }
}

