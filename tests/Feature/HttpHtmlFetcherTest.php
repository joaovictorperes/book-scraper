<?php

use App\Exceptions\FetchException;
use App\Services\HttpHtmlFetcher;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

function fetcher(int $retries = 3): HttpHtmlFetcher
{
    return new HttpHtmlFetcher(delayMs: 0, timeout: 5, retries: $retries, userAgent: 'teste', concurrency: 2);
}

it('não repete a requisição quando a resposta é 404', function () {
    Http::fake(['*' => Http::response('não encontrado', 404)]);

    expect(fn () => fetcher()->fetch('https://books.toscrape.com/x.html'))
        ->toThrow(FetchException::class, 'HTTP 404');

    Http::assertSentCount(1);
});

it('repete a requisição em erro 5xx até o limite de tentativas', function () {
    Http::fake(['*' => Http::response('erro', 503)]);

    expect(fn () => fetcher(retries: 3)->fetch('https://books.toscrape.com/x.html'))
        ->toThrow(FetchException::class, 'HTTP 503');

    Http::assertSentCount(3);
});

it('converte erro de conexão em FetchException', function () {
    Http::fake(['*' => fn () => throw new ConnectionException('timeout')]);

    expect(fn () => fetcher(retries: 1)->fetch('https://books.toscrape.com/x.html'))
        ->toThrow(FetchException::class, 'erro de conexão');
});

it('baixa várias URLs em paralelo e devolve a falha de cada uma sem interromper as outras', function () {
    Http::fake([
        'books.toscrape.com/ok-*' => Http::response('<html>ok</html>'),
        'books.toscrape.com/*' => Http::response('não encontrado', 404),
    ]);

    $urls = [
        'https://books.toscrape.com/ok-1.html',
        'https://books.toscrape.com/sumiu.html',
        'https://books.toscrape.com/ok-2.html',
    ];

    $results = fetcher()->fetchMany($urls);

    expect(array_keys($results))->toBe($urls)
        ->and($results[$urls[0]])->toBe('<html>ok</html>')
        ->and($results[$urls[1]])->toBeInstanceOf(FetchException::class)
        ->and($results[$urls[2]])->toBe('<html>ok</html>');
});
