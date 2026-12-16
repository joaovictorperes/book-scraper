<?php

namespace App\Http\Resources;

use App\Models\Book;
use App\Models\BookPriceHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Book */
class BookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'upc' => $this->upc,
            'title' => $this->title,
            'price' => $this->price,
            'currency' => $this->currency,
            'stock_quantity' => $this->stock_quantity,
            'in_stock' => $this->stock_quantity > 0,
            'rating' => $this->rating,
            'category' => $this->whenLoaded('category', fn () => [
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ]),
            'source_url' => $this->source_url,
            'price_history' => $this->whenLoaded('priceHistories', fn () => $this->priceHistories->map(fn (BookPriceHistory $history) => [
                'price' => $history->price,
                'previous_price' => $history->previous_price,
                'recorded_at' => $history->recorded_at?->toIso8601String(),
            ])),
            'last_scraped_at' => $this->last_scraped_at?->toIso8601String(),
        ];
    }
}
