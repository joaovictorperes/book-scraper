<?php

use App\Enums\UpsertResult;
use App\Models\Book;
use App\Models\BookPriceHistory;
use App\Models\Category;
use App\Models\ScrapeRun;
use App\Services\BookData;
use App\Services\BookUpsertService;

function bookData(array $overrides = []): BookData
{
    return new BookData(...array_merge([
        'upc' => 'a897fe39b1053632',
        'sourceUrl' => 'https://books.toscrape.com/catalogue/a-light-in-the-attic_1000/index.html',
        'title' => 'A Light in the Attic',
        'price' => '51.77',
        'currency' => 'GBP',
        'stockQuantity' => 22,
        'rating' => 3,
        'categoryName' => 'Poetry',
    ], $overrides));
}

it('cria o livro, a categoria e a primeira entrada do histórico', function () {
    $run = ScrapeRun::factory()->running()->create();

    $result = app(BookUpsertService::class)->upsert(bookData(), $run);

    expect($result)->toBe(UpsertResult::Created)
        ->and(Book::count())->toBe(1)
        ->and(Category::sole()->slug)->toBe('poetry');

    $history = BookPriceHistory::sole();
    expect($history->price)->toBe('51.77')
        ->and($history->previous_price)->toBeNull()
        ->and($history->scrape_run_id)->toBe($run->id);
});

it('não duplica nem registra histórico quando nada mudou', function () {
    $service = app(BookUpsertService::class);
    $service->upsert(bookData());

    $result = $service->upsert(bookData());

    expect($result)->toBe(UpsertResult::Unchanged)
        ->and(Book::count())->toBe(1)
        ->and(BookPriceHistory::count())->toBe(1);
});

it('atualiza o preço e guarda o preço anterior no histórico', function () {
    $service = app(BookUpsertService::class);
    $service->upsert(bookData());

    $result = $service->upsert(bookData(['price' => '45.00']));

    expect($result)->toBe(UpsertResult::Updated)
        ->and(Book::sole()->price)->toBe('45.00');

    $last = BookPriceHistory::latest('id')->first();
    expect($last->price)->toBe('45.00')
        ->and($last->previous_price)->toBe('51.77');
});

it('registra uma linha por mudança de preço, inclusive quando volta a um preço antigo', function () {
    $service = app(BookUpsertService::class);

    foreach (['20.00', '25.00', '25.00', '20.00', '30.00'] as $price) {
        $service->upsert(bookData(['price' => $price]));
    }

    $history = BookPriceHistory::orderBy('id')->get(['price', 'previous_price']);

    expect($history)->toHaveCount(4)
        ->and($history->pluck('price')->all())->toBe(['20.00', '25.00', '20.00', '30.00'])
        ->and($history->pluck('previous_price')->all())->toBe([null, '20.00', '25.00', '20.00'])
        ->and(Book::sole()->price)->toBe('30.00');
});

it('conta como atualizado quando muda algo que não é o preço, sem novo histórico', function () {
    $service = app(BookUpsertService::class);
    $service->upsert(bookData());

    expect($service->upsert(bookData(['stockQuantity' => 5])))->toBe(UpsertResult::Updated)
        ->and(BookPriceHistory::count())->toBe(1);
});
