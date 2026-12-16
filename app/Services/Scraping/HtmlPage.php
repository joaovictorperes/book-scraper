<?php

namespace App\Services\Scraping;

use App\Exceptions\ParseException;
use Dom\Element;
use Dom\HTMLDocument;

/**
 * Pequeno apoio sobre o parser HTML5 nativo do PHP 8.4+ (Dom\HTMLDocument),
 * para os parsers consultarem com seletores CSS sem dependência externa.
 */
final class HtmlPage
{
    private HTMLDocument $document;

    public function __construct(string $html, private readonly string $url)
    {
        $this->document = HTMLDocument::createFromString($html, LIBXML_NOERROR, 'UTF-8');
    }

    public function first(string $selector): ?Element
    {
        return $this->document->querySelector($selector);
    }

    /** @return list<Element> */
    public function all(string $selector): array
    {
        return iterator_to_array($this->document->querySelectorAll($selector), false);
    }

    /** Texto do elemento, sem espaços nas pontas; falha alto se não existir. */
    public function requireText(string $selector, string $field): string
    {
        $text = trim($this->first($selector)?->textContent ?? '');

        if ($text === '') {
            throw ParseException::missing($field, $this->url);
        }

        return $text;
    }

    /** Resolve um href relativo contra a URL da página. */
    public function absoluteUrl(string $href): string
    {
        return UrlResolver::resolve($this->url, $href);
    }

    public function url(): string
    {
        return $this->url;
    }
}
