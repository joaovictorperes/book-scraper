<?php

namespace App\Jobs;

use App\Contracts\HtmlFetcher;
use App\Exceptions\FetchException;
use App\Models\ScrapeRun;
use App\Services\BookUpsertService;
use App\Services\Scraping\BookDetailParser;
use App\Services\Scraping\CatalogPageParser;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Coleta uma página da listagem: baixa cada livro, interpreta e grava.
 * Erro de rede num livro conta em books_failed e segue; erro de parse falha alto.
 */
class ScrapeCatalogPageJob implements ShouldQueue
{
    use Batchable, Queueable;

    public int $tries = 3;

    /** @var list<int> espera entre tentativas, em segundos */
    public array $backoff = [10, 30];

    public function __construct(public string $runId, public string $pageUrl) {}

    public function handle(
        HtmlFetcher $fetcher,
        CatalogPageParser $catalogParser,
        BookDetailParser $detailParser,
        BookUpsertService $upsert,
    ): void {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $run = ScrapeRun::findOrFail($this->runId);
        $page = $catalogParser->parse($fetcher->fetch($this->pageUrl), $this->pageUrl);

        foreach ($page->bookUrls as $bookUrl) {
            try {
                $html = $fetcher->fetch($bookUrl);
            } catch (FetchException $e) {
                Log::warning('Livro não baixado', ['run' => $this->runId, 'url' => $bookUrl, 'error' => $e->getMessage()]);
                $run->increment('books_failed');

                continue;
            }

            $result = $upsert->upsert($detailParser->parse($html, $bookUrl), $run);
            $run->increment($result->counterColumn());
        }

        $run->increment('processed_pages');
    }
}
