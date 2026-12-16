<?php

namespace App\Services;

/** Dados de um livro extraídos da página de detalhe, já normalizados. */
final readonly class BookData
{
    public function __construct(
        public string $upc,
        public string $sourceUrl,
        public string $title,
        public string $price,
        public string $currency,
        public int $stockQuantity,
        public int $rating,
        public string $categoryName,
    ) {}
}
