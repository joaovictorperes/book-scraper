<?php

namespace App\Providers;

use App\Contracts\HtmlFetcher;
use App\Services\Scraping\HttpHtmlFetcher;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(HtmlFetcher::class, fn () => new HttpHtmlFetcher(
            delayMs: config('scraper.delay_ms'),
            timeout: config('scraper.timeout'),
            retries: config('scraper.retries'),
            userAgent: config('scraper.user_agent'),
        ));
    }

    public function boot(): void
    {
        //
    }
}
