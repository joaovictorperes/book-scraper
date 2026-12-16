<?php

namespace Tests\Fakes;

use App\Exceptions\FetchException;
use App\Services\HtmlFetcher;

/**
 * Fetcher em memória para os testes: devolve o HTML cadastrado para cada URL
 * e lança FetchException para as demais, como o fetcher real faria num erro HTTP.
 */
class FakeHtmlFetcher implements HtmlFetcher
{
    /** @param array<string, string> $pages HTML por URL */
    public function __construct(private array $pages = []) {}

    public function fetch(string $url): string
    {
        return $this->pages[$url] ?? throw FetchException::forUrl($url, 'HTTP 404');
    }

    public function fetchMany(array $urls): array
    {
        $results = [];
        foreach ($urls as $url) {
            try {
                $results[$url] = $this->fetch($url);
            } catch (FetchException $e) {
                $results[$url] = $e;
            }
        }

        return $results;
    }
}
