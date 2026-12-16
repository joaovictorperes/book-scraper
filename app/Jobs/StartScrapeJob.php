<?php

namespace App\Jobs;

use App\Contracts\HtmlFetcher;
use App\Enums\ScrapeStatus;
use App\Models\ScrapeRun;
use App\Services\Scraping\CatalogPageParser;
use App\Services\Scraping\UrlResolver;
use Illuminate\Bus\Batch;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Primeiro passo da coleta: lê a página 1 para saber quantas páginas existem
 * e dispara um lote (batch) com um job por página do catálogo.
 */
class StartScrapeJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public ScrapeRun $run) {}

    public function handle(HtmlFetcher $fetcher, CatalogPageParser $parser): void
    {
        $firstPageUrl = config('scraper.base_url');
        $firstPage = $parser->parse($fetcher->fetch($firstPageUrl), $firstPageUrl);

        $this->run->update([
            'status' => ScrapeStatus::Running,
            'total_pages' => $firstPage->totalPages,
            'started_at' => now(),
        ]);

        Log::info('Coleta iniciada', ['run' => $this->run->id, 'pages' => $firstPage->totalPages]);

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
                $failed = $batch->failedJobs > 0;

                $run?->update([
                    'status' => $failed ? ScrapeStatus::Failed : ScrapeStatus::Completed,
                    'error_message' => $failed ? "{$batch->failedJobs} página(s) falharam; veja os logs." : null,
                    'finished_at' => now(),
                ]);

                Log::info('Coleta finalizada', ['run' => $runId, 'failed_pages' => $batch->failedJobs]);
            })
            ->dispatch();

        $this->run->update(['batch_id' => $batch->id]);
    }

    public function failed(Throwable $e): void
    {
        $this->run->update([
            'status' => ScrapeStatus::Failed,
            'error_message' => $e->getMessage(),
            'finished_at' => now(),
        ]);
    }

    /** A página 1 é a raiz; as demais seguem o padrão catalogue/page-N.html. */
    private function pageUrl(string $base, int $page): string
    {
        return $page === 1 ? $base : UrlResolver::resolve($base, "catalogue/page-{$page}.html");
    }
}
