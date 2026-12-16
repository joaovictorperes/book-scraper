<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\ScrapeController;
use Illuminate\Support\Facades\Route;

Route::post('/scrape', [ScrapeController::class, 'store']);
Route::get('/scrape/{scrapeRun}', [ScrapeController::class, 'show'])->whereUuid('scrapeRun');

Route::get('/books', [BookController::class, 'index']);
Route::get('/books/{book}', [BookController::class, 'show'])->whereNumber('book');
Route::get('/books/{book}/price-history', [BookController::class, 'priceHistory'])->whereNumber('book');
