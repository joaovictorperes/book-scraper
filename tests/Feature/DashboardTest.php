<?php

use App\Models\Book;
use App\Models\ScrapeRun;

it('mostra o painel com os números do catálogo e as coletas recentes', function () {
    Book::factory()->count(3)->create(['stock_quantity' => 5]);
    $run = ScrapeRun::factory()->completed()->create();

    $this->get('/dashboard')
        ->assertOk()
        ->assertViewIs('dashboard')
        ->assertViewHas('stats', fn (array $stats) => $stats['books'] === 3 && $stats['in_stock'] === 3)
        ->assertSee($run->id);
});

it('abre o painel mesmo sem nenhuma coleta', function () {
    $this->get('/dashboard')
        ->assertOk()
        ->assertViewHas('recentRuns', []);
});
