<?php

namespace App\Services\Scraping;

use App\Data\CatalogPage;
use App\Exceptions\ParseException;

/** Interpreta uma página da listagem do catálogo. Só lê HTML, não baixa nada. */
class CatalogPageParser
{
    public function parse(string $html, string $url): CatalogPage
    {
        $doc = new HtmlPage($html, $url);

        $bookUrls = [];
        foreach ($doc->all('article.product_pod h3 a') as $link) {
            $href = $link->getAttribute('href');
            if ($href !== null && $href !== '') {
                $bookUrls[] = $doc->absoluteUrl($href);
            }
        }

        if ($bookUrls === []) {
            throw ParseException::missing('livros da listagem', $url);
        }

        $nextHref = $doc->first('ul.pager li.next a')?->getAttribute('href');

        [$current, $total] = $this->pagination($doc);

        return new CatalogPage(
            bookUrls: $bookUrls,
            nextPageUrl: $nextHref ? $doc->absoluteUrl($nextHref) : null,
            currentPage: $current,
            totalPages: $total,
        );
    }

    /**
     * Lê "Page 1 of 50". Uma listagem de página única não tem paginação.
     *
     * @return array{int, int}
     */
    private function pagination(HtmlPage $doc): array
    {
        $text = trim($doc->first('ul.pager li.current')?->textContent ?? '');

        if ($text === '') {
            return [1, 1];
        }

        if (! preg_match('/Page\s+(\d+)\s+of\s+(\d+)/i', $text, $matches)) {
            throw ParseException::missing('paginação', $doc->url());
        }

        return [(int) $matches[1], (int) $matches[2]];
    }
}
