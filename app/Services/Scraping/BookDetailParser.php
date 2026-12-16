<?php

namespace App\Services\Scraping;

use App\Data\BookData;
use App\Exceptions\ParseException;

/** Interpreta a página de detalhe de um livro. Só lê HTML, não baixa nada. */
class BookDetailParser
{
    private const RATINGS = ['One' => 1, 'Two' => 2, 'Three' => 3, 'Four' => 4, 'Five' => 5];

    private const CURRENCIES = ['£' => 'GBP', '€' => 'EUR', '$' => 'USD'];

    public function parse(string $html, string $url): BookData
    {
        $doc = new HtmlPage($html, $url);
        $info = $this->productInformation($doc);

        $upc = $info['UPC'] ?? '';
        if (! preg_match('/^[a-z0-9]{16}$/i', $upc)) {
            throw ParseException::missing('UPC', $url);
        }

        [$price, $currency] = $this->price($doc->requireText('.product_main .price_color', 'preço'), $url);

        return new BookData(
            upc: strtolower($upc),
            sourceUrl: $url,
            title: $doc->requireText('.product_main h1', 'título'),
            price: $price,
            currency: $currency,
            stockQuantity: $this->stock($info['Availability'] ?? '', $url),
            rating: $this->rating($doc, $url),
            categoryName: $doc->requireText('ul.breadcrumb li:nth-child(3) a', 'categoria'),
        );
    }

    /**
     * Tabela "Product Information": UPC, Availability etc.
     *
     * @return array<string, string>
     */
    private function productInformation(HtmlPage $doc): array
    {
        $info = [];
        foreach ($doc->all('table.table-striped tr') as $row) {
            $key = trim($row->querySelector('th')?->textContent ?? '');
            $value = trim($row->querySelector('td')?->textContent ?? '');
            if ($key !== '') {
                $info[$key] = $value;
            }
        }

        return $info;
    }

    /**
     * "£51.77" vira ["51.77", "GBP"]. Aceita "Â£", erro de codificação comum
     * quando a página é lida como Latin-1. O valor fica como string (ADR 0005).
     *
     * @return array{string, string}
     */
    private function price(string $text, string $url): array
    {
        $text = str_replace('Â', '', $text);

        if (! preg_match('/^\s*([£€$])\s*(\d+(?:\.\d{1,2})?)\s*$/u', $text, $matches)) {
            throw ParseException::missing('preço', $url);
        }

        return [number_format((float) $matches[2], 2, '.', ''), self::CURRENCIES[$matches[1]]];
    }

    /** "In stock (22 available)" vira 22; "Out of stock" vira 0. */
    private function stock(string $availability, string $url): int
    {
        if (preg_match('/\((\d+)\s+available\)/i', $availability, $matches)) {
            return (int) $matches[1];
        }

        if (stripos($availability, 'out of stock') !== false) {
            return 0;
        }

        throw ParseException::missing('estoque', $url);
    }

    /** A nota vem como classe CSS: "star-rating Three". */
    private function rating(HtmlPage $doc, string $url): int
    {
        $classes = $doc->first('.product_main p.star-rating')?->classList;

        foreach (self::RATINGS as $word => $value) {
            if ($classes?->contains($word)) {
                return $value;
            }
        }

        throw ParseException::missing('nota', $url);
    }
}
