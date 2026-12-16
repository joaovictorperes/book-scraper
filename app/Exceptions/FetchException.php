<?php

namespace App\Exceptions;

use RuntimeException;

/** Falha ao baixar uma página (rede ou HTTP). Conta em books_failed e a coleta segue. */
class FetchException extends RuntimeException
{
    public static function forUrl(string $url, string $reason, ?\Throwable $previous = null): self
    {
        return new self("Falha ao baixar {$url}: {$reason}", 0, $previous);
    }
}
