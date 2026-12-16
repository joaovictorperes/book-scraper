<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

class ScrapeAlreadyRunningException extends RuntimeException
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
