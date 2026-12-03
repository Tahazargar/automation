<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Parsing;

use Symfony\Component\DomCrawler\Crawler;

/**
 * Thin wrapper around DomCrawler so services can parse with CSS selectors
 * without depending on the parser implementation directly.
 */
final class HtmlDocument
{
    private function __construct(private readonly Crawler $crawler) {}

    public static function fromString(string $html): self
    {
        $crawler = new Crawler;
        $crawler->addHtmlContent($html);

        return new self($crawler);
    }

    public function crawler(): Crawler
    {
        return $this->crawler;
    }

    public function filter(string $selector): Crawler
    {
        return $this->crawler->filter($selector);
    }

    public function text(string $selector): ?string
    {
        $node = $this->crawler->filter($selector);

        if ($node->count() === 0) {
            return null;
        }

        $text = trim($node->first()->text('', false));

        return $text === '' ? null : $text;
    }

    public function attribute(string $selector, string $attribute): ?string
    {
        $node = $this->crawler->filter($selector);

        if ($node->count() === 0) {
            return null;
        }

        $value = $node->first()->attr($attribute);

        return $value === null || $value === '' ? null : $value;
    }
}
