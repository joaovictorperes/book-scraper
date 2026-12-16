<?php

namespace App\Services\Scraping;

use Uri\WhatWg\Url;

final class UrlResolver
{
    /** Resolve "../../page-2.html" contra a URL base, como o navegador faz. */
    public static function resolve(string $base, string $href): string
    {
        return Url::parse($href, Url::parse($base))->toAsciiString();
    }
}
