<?php

namespace App\Services;

use App\Data\BookData;
use App\Enums\UpsertResult;
use App\Models\Book;
use App\Models\BookPriceHistory;
use App\Models\Category;
use App\Models\ScrapeRun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Grava um livro coletado: cria, atualiza ou mantém, e registra mudança de preço. */
class BookUpsertService
{
    public function upsert(BookData $data, ?ScrapeRun $run = null): UpsertResult
    {
        return DB::transaction(function () use ($data, $run) {
            $category = Category::firstOrCreate(
                ['slug' => Str::slug($data->categoryName)],
                ['name' => $data->categoryName],
            );

            // Trava a linha do livro, se existir, para duas coletas não gravarem ao mesmo tempo.
            $book = Book::where('upc', $data->upc)->lockForUpdate()->first() ?? new Book(['upc' => $data->upc]);
            $previousPrice = $book->exists ? $book->price : null;

            $book->fill([
                'source_url' => $data->sourceUrl,
                'title' => $data->title,
                'price' => $data->price,
                'currency' => $data->currency,
                'stock_quantity' => $data->stockQuantity,
                'rating' => $data->rating,
                'category_id' => $category->id,
            ]);

            $result = match (true) {
                ! $book->exists => UpsertResult::Created,
                $book->isDirty() => UpsertResult::Updated,
                default => UpsertResult::Unchanged,
            };

            $book->last_scraped_at = now();
            $book->save();

            // Preço comparado como string (decimal:2), sem passar por float.
            if ($previousPrice !== $book->price) {
                BookPriceHistory::create([
                    'book_id' => $book->id,
                    'price' => $book->price,
                    'previous_price' => $previousPrice,
                    'scrape_run_id' => $run?->id,
                    'recorded_at' => now(),
                ]);
            }

            return $result;
        });
    }
}
