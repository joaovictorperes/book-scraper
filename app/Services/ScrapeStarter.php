<?php

namespace App\Services;

use App\Exceptions\ScrapeAlreadyRunningException;
use App\Jobs\StartScrapeJob;
use App\Models\ScrapeRun;
use Illuminate\Support\Facades\Cache;

/** Cria uma coleta e a envia para a fila, garantindo uma por vez. */
class ScrapeStarter
{
    public function start(): ScrapeRun
    {
        // O lock cobre só a checagem e a criação, que são rápidas; 10s é folga.
        $lock = Cache::lock('scrape:start', 10);

        if (! $lock->get()) {
            throw new ScrapeAlreadyRunningException;
        }

        try {
            ScrapeRun::failStaleRuns();

            if (ScrapeRun::hasActiveRun()) {
                throw new ScrapeAlreadyRunningException;
            }

            $run = ScrapeRun::create();
        } finally {
            $lock->release();
        }

        StartScrapeJob::dispatch($run);

        return $run;
    }
}
