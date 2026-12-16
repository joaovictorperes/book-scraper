<?php

return [
    // Página inicial do catálogo; as demais seguem o padrão catalogue/page-N.html.
    'base_url' => env('SCRAPER_BASE_URL', 'https://books.toscrape.com/'),

    // Pausa antes de cada requisição ou grupo de requisições em paralelo, para não sobrecarregar o site (ADRs 0008 e 0015).
    'delay_ms' => (int) env('SCRAPER_DELAY_MS', 200),

    'timeout' => (int) env('SCRAPER_TIMEOUT', 15),

    // Novas tentativas em erro de rede ou 5xx, com espera crescente.
    'retries' => (int) env('SCRAPER_RETRIES', 3),

    // Livros de uma página baixados ao mesmo tempo por worker (Http::pool).
    'concurrency' => (int) env('SCRAPER_CONCURRENCY', 5),

    // Coleta pendente ou rodando sem nenhum progresso por esse tempo é considerada abandonada.
    'stale_after_minutes' => (int) env('SCRAPER_STALE_AFTER_MINUTES', 10),

    'user_agent' => env('SCRAPER_USER_AGENT', 'ScraperBooksDesafio/1.0 (+estudo)'),
];
