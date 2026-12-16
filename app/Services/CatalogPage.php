<?php

namespace App\Services;

/** Resultado de uma página da listagem: links dos livros e paginação. */
final readonly class CatalogPage
{
    /**
     * @param  list<string>  $bookUrls  URLs absolutas das páginas de detalhe
     */
    public function __construct(
        public array $bookUrls,
        public ?string $nextPageUrl,
        public int $currentPage,
        public int $totalPages,
    ) {}
}
