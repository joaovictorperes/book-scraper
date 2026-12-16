<?php

namespace App\Http\Controllers;

use App\Http\Resources\ScrapeRunResource;
use App\Models\ScrapeRun;
use App\Services\ScrapeStarter;
use Illuminate\Http\JsonResponse;

class ScrapeController extends Controller
{
    /** POST /scrape: inicia a coleta em segundo plano. 202 se aceita, 409 se já houver uma. */
    public function store(ScrapeStarter $starter): JsonResponse
    {
        return ScrapeRunResource::make($starter->start())
            ->response()
            ->setStatusCode(202);
    }

    /** GET /scrape/{scrapeRun}: acompanha o progresso de uma coleta. */
    public function show(ScrapeRun $scrapeRun): ScrapeRunResource
    {
        return ScrapeRunResource::make($scrapeRun);
    }
}
