<?php

namespace App\Jobs;

use App\Enums\ScrapeStatus;
use App\Models\ScrapeRun;
use App\Services\CatalogPageParser;
use App\Services\HtmlFetcher;
use Illuminate\Bus\Batch;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Throwable;
use Uri\WhatWg\Url;

/**
 * Primeiro passo da coleta: lê a página 1 para saber quantas páginas existem
 * e dispara um lote (batch) com um job por página do catálogo.
 */
class StartScrapeJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public ScrapeRun $run) {}

    /** Tag no Horizon, para filtrar no painel todos os jobs de uma coleta. */
    public function tags(): array
    {
        return ['scrape:'.$this->run->id];
    }

    public function handle(HtmlFetcher $fetcher, CatalogPageParser $parser): void
    {
        // Toda linha de log desta coleta sai com o id, inclusive nos jobs de página.
        Context::add('scrape_run_id', $this->run->id);

        $firstPageUrl = config('scraper.base_url');
        $firstPage = $parser->parse($fetcher->fetch($firstPageUrl), $firstPageUrl);

        $this->run->update([
            'status' => ScrapeStatus::Running,
            'total_pages' => $firstPage->totalPages,
            'started_at' => now(),
        ]);

        Log::info('Coleta iniciada', ['pages' => $firstPage->totalPages]);

        $jobs = [];
        for ($page = 1; $page <= $firstPage->totalPages; $page++) {
            $jobs[] = new ScrapeCatalogPageJob($this->run->id, $this->pageUrl($firstPageUrl, $page));
        }

        $runId = $this->run->id;

        $batch = Bus::batch($jobs)
            ->name("scrape:{$runId}")
            ->allowFailures()
            ->finally(function (Batch $batch) use ($runId) {
                $run = ScrapeRun::find($runId);

                if ($run === null) {
                    return;
                }

                $status = match (true) {
                    $batch->failedJobs > 0 => ScrapeStatus::Failed,
                    $run->books_failed > 0 => ScrapeStatus::CompletedWithErrors,
                    default => ScrapeStatus::Completed,
                };

                $run->update([
                    'status' => $status,
                    'error_message' => match ($status) {
                        ScrapeStatus::Failed => "{$batch->failedJobs} página(s) falharam; veja os logs.",
                        ScrapeStatus::CompletedWithErrors => "{$run->books_failed} livro(s) não puderam ser baixados; veja os logs.",
                        default => null,
                    },
                    'finished_at' => now(),
                ]);

                Log::info('Coleta finalizada', [
                    'scrape_run_id' => $runId,
                    'status' => $status->value,
                    'duration_seconds' => (int) $run->started_at?->diffInSeconds($run->finished_at),
                    'created' => $run->books_created,
                    'updated' => $run->books_updated,
                    'unchanged' => $run->books_unchanged,
                    'failed' => $run->books_failed,
                    'failed_pages' => $batch->failedJobs,
                ]);
            })
            ->dispatch();

        $this->run->update(['batch_id' => $batch->id]);
    }

    public function failed(Throwable $e): void
    {
        Log::error('Coleta falhou ao iniciar', ['scrape_run_id' => $this->run->id, 'error' => $e->getMessage()]);

        $this->run->update([
            'status' => ScrapeStatus::Failed,
            'error_message' => $e->getMessage(),
            'finished_at' => now(),
        ]);
    }

    /** A página 1 é a raiz; as demais seguem o padrão catalogue/page-N.html. */
    private function pageUrl(string $base, int $page): string
    {
        return $page === 1 ? $base : Url::parse("catalogue/page-{$page}.html", Url::parse($base))->toAsciiString();
    }
}
