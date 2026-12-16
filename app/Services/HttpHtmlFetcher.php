<?php

namespace App\Services;

use App\Exceptions\FetchException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Throwable;

/** Baixa páginas com o cliente HTTP do Laravel, com pausa, novas tentativas e concorrência limitada. */
class HttpHtmlFetcher implements HtmlFetcher
{
    public function __construct(
        private readonly int $delayMs,
        private readonly int $timeout,
        private readonly int $retries,
        private readonly string $userAgent,
        private readonly int $concurrency = 1,
    ) {}

    public function fetch(string $url): string
    {
        $this->pause();

        try {
            return $this->configure(Http::createPendingRequest())->get($url)->throw()->body();
        } catch (ConnectionException|RequestException $e) {
            throw $this->toFetchException($url, $e);
        }
    }

    public function fetchMany(array $urls): array
    {
        $this->pause();

        // No máximo $concurrency requisições em voo; as demais esperam a vez.
        $responses = Http::pool(function (Pool $pool) use ($urls) {
            foreach ($urls as $url) {
                $this->configure($pool->as($url))->get($url);
            }
        }, concurrency: $this->concurrency);

        $results = [];
        foreach ($urls as $url) {
            $response = $responses[$url];

            $results[$url] = match (true) {
                $response instanceof Response && $response->successful() => $response->body(),
                $response instanceof Response => FetchException::forUrl($url, 'HTTP '.$response->status()),
                default => $this->toFetchException($url, $response),
            };
        }

        return $results;
    }

    private function configure(PendingRequest $request): PendingRequest
    {
        return $request
            ->withUserAgent($this->userAgent)
            ->timeout($this->timeout)
            ->retry(
                $this->retries,
                // Espera crescente com uma variação aleatória (jitter), para as tentativas não saírem juntas.
                fn (int $attempt) => $attempt * 500 + random_int(0, 250),
                // Só repete erro de rede ou 5xx; um 404 não vai mudar.
                fn (Throwable $e) => $e instanceof ConnectionException
                    || ($e instanceof RequestException && $e->response->serverError()),
            );
    }

    /** Pausa antes de cada requisição ou grupo de requisições, para não sobrecarregar o site. */
    private function pause(): void
    {
        if ($this->delayMs > 0) {
            Sleep::usleep($this->delayMs * 1000);
        }
    }

    private function toFetchException(string $url, Throwable $e): FetchException
    {
        $reason = $e instanceof RequestException ? 'HTTP '.$e->response->status() : 'erro de conexão';

        return FetchException::forUrl($url, $reason, $e);
    }
}
