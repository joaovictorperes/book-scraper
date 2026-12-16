<?php

use App\Exceptions\ParseException;
use App\Services\Scraping\BookDetailParser;

const DETAIL_URL = 'https://books.toscrape.com/catalogue/a-light-in-the-attic_1000/index.html';

it('extrai todos os campos da página de detalhe', function () {
    $book = (new BookDetailParser)->parse(htmlFixture('book-detail.html'), DETAIL_URL);

    expect($book->upc)->toBe('a897fe39b1053632')
        ->and($book->title)->toBe('A Light in the Attic')
        ->and($book->price)->toBe('51.77')
        ->and($book->currency)->toBe('GBP')
        ->and($book->stockQuantity)->toBe(22)
        ->and($book->rating)->toBe(3)
        ->and($book->categoryName)->toBe('Poetry')
        ->and($book->sourceUrl)->toBe(DETAIL_URL);
});

it('aceita o preço com erro de codificação "Â£"', function () {
    $html = str_replace('<p class="price_color">£51.77</p>', '<p class="price_color">Â£51.77</p>', htmlFixture('book-detail.html'));

    expect((new BookDetailParser)->parse($html, DETAIL_URL)->price)->toBe('51.77');
});

it('entende livro fora de estoque como zero', function () {
    $html = str_replace('<td>In stock (22 available)</td>', '<td>Out of stock</td>', htmlFixture('book-detail.html'));

    expect((new BookDetailParser)->parse($html, DETAIL_URL)->stockQuantity)->toBe(0);
});

it('falha alto quando falta um campo obrigatório', function (string $search, string $replace) {
    $html = str_replace($search, $replace, htmlFixture('book-detail.html'));

    (new BookDetailParser)->parse($html, DETAIL_URL);
})->with([
    'sem UPC' => ['<th>UPC</th><td>a897fe39b1053632</td>', '<th>UPC</th><td></td>'],
    'preço ilegível' => ['<p class="price_color">£51.77</p>', '<p class="price_color">grátis</p>'],
    'nota desconhecida' => ['star-rating Three', 'star-rating Six'],
])->throws(ParseException::class);
