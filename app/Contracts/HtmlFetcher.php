<?php

namespace App\Contracts;

use App\Exceptions\FetchException;

interface HtmlFetcher
{
    /**
     * Baixa o HTML da URL.
     *
     * @throws FetchException em erro de rede ou resposta HTTP de erro
     */
    public function fetch(string $url): string;
}
