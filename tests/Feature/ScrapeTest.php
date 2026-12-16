<?php

use App\Enums\ScrapeStatus;
use App\Exceptions\ParseException;
use App\Jobs\StartScrapeJob;
use App\Models\Book;
use App\Models\ScrapeRun;
use App\Services\HtmlFetcher;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeHtmlFetcher;

beforeEach(fn () => config(['scraper.delay_ms' => 0, 'scraper.retries' => 1]));

/** Página de listagem com um único livro e sem paginação. */
function singleBookCatalog(): string
{
    return '<html><body><article class="product_pod"><h3>'
        .'<a href="catalogue/a-light-in-the-attic_1000/index.html">A Light</a>'
        .'</h3></article></body></html>';
}

it('aceita o pedido de coleta com 202 e envia para a fila', function () {
    Queue::fake();

    $response = $this->postJson('/scrape');

    $response->assertAccepted()->assertJsonPath('data.status', 'pending');
    Queue::assertPushed(StartScrapeJob::class);
});

it('responde 409 quando já existe uma coleta em andamento', function () {
    Queue::fake();
    ScrapeRun::factory()->running()->create();

    $this->postJson('/scrape')->assertConflict();
    Queue::assertNothingPushed();
});

it('coleta o catálogo de ponta a ponta e grava os livros', function () {
    Http::fake([
        'books.toscrape.com/catalogue/a-light-in-the-attic_1000/index.html' => Http::response(htmlFixture('book-detail.html')),
        'books.toscrape.com/*' => Http::response(singleBookCatalog()),
    ]);

    $id = $this->postJson('/scrape')->assertAccepted()->json('data.id');

    $this->getJson("/scrape/{$id}")
        ->assertOk()
        ->assertJsonPath('data.status', ScrapeStatus::Completed->value)
        ->assertJsonPath('data.books.created', 1)
        ->assertJsonPath('data.progress.processed_pages', 1);

    expect(Book::sole()->upc)->toBe('a897fe39b1053632');
});

it('conta erro de rede num livro em books_failed e conclui a coleta com erros', function () {
    Http::fake([
        'books.toscrape.com/catalogue/*' => Http::response('erro', 500),
        'books.toscrape.com/*' => Http::response(singleBookCatalog()),
    ]);

    $id = $this->postJson('/scrape')->json('data.id');

    $run = ScrapeRun::find($id);
    expect($run->status)->toBe(ScrapeStatus::CompletedWithErrors)
        ->and($run->books_failed)->toBe(1)
        ->and($run->error_message)->toContain('1 livro(s)')
        ->and(Book::count())->toBe(0);
});

it('marca a coleta como falha quando o HTML não tem o formato esperado', function () {
    Http::fake(['books.toscrape.com/*' => Http::response('<html><body>site mudou</body></html>')]);
    $run = ScrapeRun::factory()->create();

    // Na fila síncrona dos testes, a exceção do job sobe até quem despachou.
    expect(fn () => StartScrapeJob::dispatchSync($run))->toThrow(ParseException::class);

    expect($run->fresh()->status)->toBe(ScrapeStatus::Failed)
        ->and($run->fresh()->error_message)->toContain('livros da listagem');
});

it('marca a coleta como falha quando a página de um livro não tem o formato esperado', function () {
    $this->app->instance(HtmlFetcher::class, new FakeHtmlFetcher([
        'https://books.toscrape.com/' => singleBookCatalog(),
        'https://books.toscrape.com/catalogue/a-light-in-the-attic_1000/index.html' => '<html><body>layout novo</body></html>',
    ]));

    $id = $this->postJson('/scrape')->assertAccepted()->json('data.id');

    $run = ScrapeRun::find($id);
    expect($run->status)->toBe(ScrapeStatus::Failed)
        ->and($run->error_message)->toContain('1 página(s)')
        ->and(Book::count())->toBe(0);
});

it('atualiza o livro e registra o histórico quando o preço muda numa nova coleta', function () {
    $bookUrl = 'https://books.toscrape.com/catalogue/a-light-in-the-attic_1000/index.html';
    $pages = ['https://books.toscrape.com/' => singleBookCatalog(), $bookUrl => htmlFixture('book-detail.html')];

    $this->app->instance(HtmlFetcher::class, new FakeHtmlFetcher($pages));
    $this->postJson('/scrape')->assertAccepted();

    $pages[$bookUrl] = str_replace('£51.77', '£45.00', $pages[$bookUrl]);
    $this->app->instance(HtmlFetcher::class, new FakeHtmlFetcher($pages));
    $secondId = $this->postJson('/scrape')->assertAccepted()->json('data.id');

    $book = Book::sole();
    expect($book->price)->toBe('45.00')
        ->and(ScrapeRun::find($secondId)->books_updated)->toBe(1)
        ->and($book->priceHistories()->latest('id')->first())
        ->price->toBe('45.00')
        ->previous_price->toBe('51.77')
        ->scrape_run_id->toBe($secondId);
});

it('libera uma nova coleta quando a anterior ficou abandonada', function () {
    Queue::fake();
    $stale = ScrapeRun::factory()->running()->create(['updated_at' => now()->subMinutes(30)]);

    $this->postJson('/scrape')->assertAccepted();

    expect($stale->fresh()->status)->toBe(ScrapeStatus::Failed)
        ->and($stale->fresh()->error_message)->toContain('abandonada');
});

it('devolve 404 para uma coleta que não existe', function () {
    $this->getJson('/scrape/'.fake()->uuid())->assertNotFound();
});
