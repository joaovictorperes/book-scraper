<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => 'Scraper Books to Scrape',
    'endpoints' => [
        'POST /scrape' => 'inicia uma coleta em segundo plano',
        'GET /scrape/{id}' => 'progresso de uma coleta',
        'GET /books' => 'lista paginada, com filtros',
        'GET /books/{id}' => 'detalhe de um livro, com histórico de preços',
        'GET /books/{id}/price-history' => 'histórico de preços de um livro',
        'GET /dashboard' => 'painel web que consome a API',
        'GET /horizon' => 'painel da fila (Laravel Horizon)',
    ],
]));

Route::get('/dashboard', DashboardController::class);
