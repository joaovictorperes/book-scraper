<?php

namespace App\Jobs;

use App\Exceptions\FetchException;
use App\Exceptions\ParseException;
use App\Models\ScrapeRun;
use App\Services\BookDetailParser;
use App\Services\BookUpsertService;
use App\Services\CatalogPageParser;
use App\Services\HtmlFetcher;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;

/**
 * Coleta uma página da listagem: baixa os livros em paralelo (concorrência limitada), interpreta e grava.
 * Erro de rede num livro conta em books_failed e segue; erro de parse falha alto, sem novas tentativas.
 */
class ScrapeCatalogPageJob implements ShouldQueue
{
    use Batchable, Queueable;

    public int $tries = 3;

    /** @var list<int> espera entre tentativas, em segundos */
    public array $backoff = [10, 30];

    /** Tempo máximo do job, em segundos; precisa ficar abaixo do retry_after da fila. */
    public int $timeout = 300;

    public function __construct(public string $runId, public string $pageUrl) {}

    /** Tag no Horizon, para filtrar no painel todos os jobs de uma coleta. */
    public function tags(): array
    {
        return ['scrape:'.$this->runId];
    }

    public function handle(
        HtmlFetcher $fetcher,
        CatalogPageParser $catalogParser,
        BookDetailParser $detailParser,
        BookUpsertService $upsert,
    ): void {
        if ($this->batch()?->cancelled()) {
            return;
        }

        Context::add('scrape_run_id', $this->runId);

        $run = ScrapeRun::findOrFail($this->runId);
        $counts = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'failed' => 0];

        try {
            $page = $catalogParser->parse($fetcher->fetch($this->pageUrl), $this->pageUrl);

            foreach ($fetcher->fetchMany($page->bookUrls) as $bookUrl => $html) {
                if ($html instanceof FetchException) {
                    Log::warning('Livro não baixado', ['url' => $bookUrl, 'error' => $html->getMessage()]);
                    $run->increment('books_failed');
                    $counts['failed']++;

                    continue;
                }

                $result = $upsert->upsert($detailParser->parse($html, $bookUrl), $run);
                $run->increment($result->counterColumn());
                $counts[$result->value]++;
            }
        } catch (ParseException $e) {
            // O HTML não muda entre tentativas: repetir só gastaria requisições e inflaria os contadores.
            Log::error('Página com HTML inesperado', ['url' => $this->pageUrl, 'error' => $e->getMessage()]);
            $this->fail($e);

            return;
        }

        $run->increment('processed_pages');

        Log::info('Página coletada', ['page' => $page->currentPage, 'url' => $this->pageUrl, ...$counts]);
    }
}
