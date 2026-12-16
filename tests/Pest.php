<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        // Nenhum teste acessa a internet: requisição sem fake quebra o teste.
        Http::preventStrayRequests();
    })
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

/** Conteúdo de um HTML salvo em tests/Fixtures. */
function htmlFixture(string $name): string
{
    return file_get_contents(__DIR__.'/Fixtures/'.$name);
}
