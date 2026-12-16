<?php

namespace App\Services\Scraping;

use App\Contracts\HtmlFetcher;
use App\Exceptions\FetchException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

/** Baixa páginas com o cliente HTTP do Laravel, com pausa e novas tentativas. */
class HttpHtmlFetcher implements HtmlFetcher
{
    public function __construct(
        private readonly int $delayMs,
        private readonly int $timeout,
        private readonly int $retries,
        private readonly string $userAgent,
    ) {}

    public function fetch(string $url): string
    {
        // Pausa antes de cada requisição, para não sobrecarregar o site.
        if ($this->delayMs > 0) {
            Sleep::usleep($this->delayMs * 1000);
        }

        try {
            return Http::withUserAgent($this->userAgent)
                ->timeout($this->timeout)
                ->retry(
                    $this->retries,
                    fn (int $attempt) => $attempt * 500,
                    // Só repete erro de rede ou 5xx; um 404 não vai mudar.
                    fn (\Throwable $e) => $e instanceof ConnectionException
                        || ($e instanceof RequestException && $e->response->serverError()),
                )
                ->get($url)
                ->throw()
                ->body();
        } catch (ConnectionException $e) {
            throw FetchException::forUrl($url, 'erro de conexão', $e);
        } catch (RequestException $e) {
            throw FetchException::forUrl($url, 'HTTP '.$e->response->status(), $e);
        }
    }
}
