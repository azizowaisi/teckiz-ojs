<?php

namespace App\Service\Feed;

use App\Entity\Article;
use App\Entity\Issue;
use App\Entity\Journal;
use App\Repository\ArticleRepository;
use App\Repository\IssueRepository;
use App\Repository\JournalRepository;

/**
 * RSS and Atom feed generation service
 */
class FeedService
{
    public function __construct(
        private JournalRepository $journalRepository,
        private IssueRepository $issueRepository,
        private ArticleRepository $articleRepository
    ) {
    }

    /**
     * Generate RSS 2.0 feed for a journal
     */
    public function generateJournalRss(string $journalId, int $limit = 20): string
    {
        $journal = $this->journalRepository->find($journalId);
        if (!$journal) {
            return '';
        }

        $articles = $this->articleRepository->findBy(
            ['issue' => $journal->getIssues()->toArray()],
            ['createdAt' => 'DESC'],
            $limit
        );

        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><rss></rss>');
        $xml->addAttribute('version', '2.0');
        $xml->addAttribute('xmlns:atom', 'http://www.w3.org/2005/Atom');

        $channel = $xml->addChild('channel');
        $channel->addChild('title', htmlspecialchars($journal->getTitle(), ENT_XML1, 'UTF-8'));
        $channel->addChild('link', ''); // Should be journal URL
        $channel->addChild('description', htmlspecialchars($journal->getDescription() ?? '', ENT_XML1, 'UTF-8'));
        $channel->addChild('language', 'en');
        $channel->addChild('lastBuildDate', date('r'));
        $channel->addChild('pubDate', date('r'));

        $atomLink = $channel->addChild('atom:link', '', 'http://www.w3.org/2005/Atom');
        $atomLink->addAttribute('href', ''); // Feed URL
        $atomLink->addAttribute('rel', 'self');
        $atomLink->addAttribute('type', 'application/rss+xml');

        foreach ($articles as $article) {
            $item = $channel->addChild('item');
            $item->addChild('title', htmlspecialchars($article->getTitle(), ENT_XML1, 'UTF-8'));
            $item->addChild('link', ''); // Article URL
            $item->addChild('description', htmlspecialchars($article->getAbstract() ?? '', ENT_XML1, 'UTF-8'));
            $item->addChild('pubDate', $article->getCreatedAt()?->format('r') ?? date('r'));
            $item->addChild('guid', $article->getId());
            
            if ($article->getDoi()) {
                $item->addChild('guid', 'https://doi.org/' . $article->getDoi());
            }
        }

        return $xml->asXML();
    }

    /**
     * Generate Atom feed for a journal
     */
    public function generateJournalAtom(string $journalId, int $limit = 20): string
    {
        $journal = $this->journalRepository->find($journalId);
        if (!$journal) {
            return '';
        }

        $articles = $this->articleRepository->findBy(
            ['issue' => $journal->getIssues()->toArray()],
            ['createdAt' => 'DESC'],
            $limit
        );

        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><feed></feed>');
        $xml->addAttribute('xmlns', 'http://www.w3.org/2005/Atom');

        $xml->addChild('title', htmlspecialchars($journal->getTitle(), ENT_XML1, 'UTF-8'));
        $xml->addChild('subtitle', htmlspecialchars($journal->getDescription() ?? '', ENT_XML1, 'UTF-8'));
        $xml->addChild('link', ''); // Journal URL
        $xml->addChild('id', ''); // Feed ID
        $xml->addChild('updated', date('c'));

        foreach ($articles as $article) {
            $entry = $xml->addChild('entry');
            $entry->addChild('title', htmlspecialchars($article->getTitle(), ENT_XML1, 'UTF-8'));
            $entry->addChild('link', ''); // Article URL
            $entry->addChild('id', $article->getId());
            $entry->addChild('updated', $article->getUpdatedAt()?->format('c') ?? date('c'));
            $entry->addChild('published', $article->getCreatedAt()?->format('c') ?? date('c'));
            
            $summary = $entry->addChild('summary');
            $summary->addAttribute('type', 'html');
            $summary->addChild('![CDATA[' . htmlspecialchars($article->getAbstract() ?? '', ENT_XML1, 'UTF-8') . ']]');
        }

        return $xml->asXML();
    }

    /**
     * Generate RSS feed for an issue
     */
    public function generateIssueRss(string $issueId): string
    {
        $issue = $this->issueRepository->find($issueId);
        if (!$issue) {
            return '';
        }

        $articles = $issue->getArticles()->toArray();

        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><rss></rss>');
        $xml->addAttribute('version', '2.0');

        $channel = $xml->addChild('channel');
        $channel->addChild('title', htmlspecialchars($issue->getTitle(), ENT_XML1, 'UTF-8'));
        $channel->addChild('link', ''); // Issue URL
        $channel->addChild('description', htmlspecialchars($issue->getTitle(), ENT_XML1, 'UTF-8'));
        $channel->addChild('language', 'en');
        $channel->addChild('pubDate', $issue->getPublishedAt()?->format('r') ?? date('r'));

        foreach ($articles as $article) {
            $item = $channel->addChild('item');
            $item->addChild('title', htmlspecialchars($article->getTitle(), ENT_XML1, 'UTF-8'));
            $item->addChild('link', ''); // Article URL
            $item->addChild('description', htmlspecialchars($article->getAbstract() ?? '', ENT_XML1, 'UTF-8'));
            $item->addChild('pubDate', $article->getCreatedAt()?->format('r') ?? date('r'));
        }

        return $xml->asXML();
    }
}

