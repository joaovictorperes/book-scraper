<?php

use App\Exceptions\ParseException;
use App\Services\Scraping\CatalogPageParser;

it('extrai os 20 livros da primeira página com URLs absolutas', function () {
    $page = (new CatalogPageParser)->parse(htmlFixture('catalog-page-1.html'), 'https://books.toscrape.com/index.html');

    expect($page->bookUrls)->toHaveCount(20)
        ->and($page->bookUrls[0])->toBe('https://books.toscrape.com/catalogue/a-light-in-the-attic_1000/index.html')
        ->and($page->currentPage)->toBe(1)
        ->and($page->totalPages)->toBe(50)
        ->and($page->nextPageUrl)->toBe('https://books.toscrape.com/catalogue/page-2.html');
});

it('resolve links relativos de páginas dentro de /catalogue e não tem próxima na última', function () {
    $page = (new CatalogPageParser)->parse(htmlFixture('catalog-page-50.html'), 'https://books.toscrape.com/catalogue/page-50.html');

    expect($page->bookUrls[0])->toStartWith('https://books.toscrape.com/catalogue/')
        ->and($page->bookUrls[0])->not->toContain('catalogue/catalogue')
        ->and($page->currentPage)->toBe(50)
        ->and($page->nextPageUrl)->toBeNull();
});

it('falha alto quando a página não tem livros', function () {
    (new CatalogPageParser)->parse('<html><body><p>Site mudou</p></body></html>', 'https://books.toscrape.com/');
})->throws(ParseException::class);
