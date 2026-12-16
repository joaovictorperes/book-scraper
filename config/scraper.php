<?php

return [
    // Página inicial do catálogo; as demais são descobertas pelo link "next".
    'base_url' => env('SCRAPER_BASE_URL', 'https://books.toscrape.com/'),

    // Pausa entre requisições, para não sobrecarregar o site (ADR de politeness).
    'delay_ms' => (int) env('SCRAPER_DELAY_MS', 200),

    'timeout' => (int) env('SCRAPER_TIMEOUT', 15),

    // Novas tentativas em erro de rede ou 5xx, com espera crescente.
    'retries' => (int) env('SCRAPER_RETRIES', 3),

    'user_agent' => env('SCRAPER_USER_AGENT', 'ScraperBooksDesafio/1.0 (+estudo)'),
];
