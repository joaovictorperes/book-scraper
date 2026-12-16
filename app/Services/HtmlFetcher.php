<?php

namespace App\Services;

use App\Exceptions\FetchException;

interface HtmlFetcher
{
    /**
     * Baixa o HTML da URL.
     *
     * @throws FetchException em erro de rede ou resposta HTTP de erro
     */
    public function fetch(string $url): string;

    /**
     * Baixa várias URLs com concorrência limitada. A falha de uma não interrompe as outras:
     * ela volta como FetchException no lugar do HTML.
     *
     * @param  list<string>  $urls
     * @return array<string, string|FetchException> chaveado pela URL, na mesma ordem
     */
    public function fetchMany(array $urls): array;
}
