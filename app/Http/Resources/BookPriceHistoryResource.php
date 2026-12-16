<?php

namespace App\Http\Resources;

use App\Models\BookPriceHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BookPriceHistory */
class BookPriceHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'price' => $this->price,
            'previous_price' => $this->previous_price,
            'scrape_run_id' => $this->scrape_run_id,
            'recorded_at' => $this->recorded_at?->toIso8601String(),
        ];
    }
}
