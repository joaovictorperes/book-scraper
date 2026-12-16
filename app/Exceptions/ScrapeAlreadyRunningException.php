<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use RuntimeException;

/** Resposta esperada da API (409), não um erro: por isso não vai para o log. */
class ScrapeAlreadyRunningException extends RuntimeException implements ShouldntReport
{
    public function __construct()
    {
        parent::__construct('Já existe uma coleta em andamento.');
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 409);
    }
}
