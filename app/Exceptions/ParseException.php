<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * O HTML não tem o formato esperado. Falha alto: indica que o site mudou
 * ou que o parser está errado, e não deve ser tratado como erro pontual.
 */
class ParseException extends RuntimeException
{
    public static function missing(string $field, string $url): self
    {
        return new self("Campo '{$field}' não encontrado ou inválido em {$url}");
    }
}
