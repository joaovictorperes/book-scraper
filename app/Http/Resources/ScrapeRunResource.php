<?php

namespace App\Http\Resources;

use App\Models\ScrapeRun;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ScrapeRun */
class ScrapeRunResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'progress' => [
                'total_pages' => $this->total_pages,
                'processed_pages' => $this->processed_pages,
                'percent' => $this->total_pages > 0
                    ? round($this->processed_pages / $this->total_pages * 100, 1)
                    : 0,
            ],
            'books' => [
                'created' => $this->books_created,
                'updated' => $this->books_updated,
                'unchanged' => $this->books_unchanged,
                'failed' => $this->books_failed,
            ],
            'error_message' => $this->error_message,
            'started_at' => $this->started_at?->toIso8601String(),
            'finished_at' => $this->finished_at?->toIso8601String(),
            'links' => [
                'self' => url("/scrape/{$this->id}"),
            ],
        ];
    }
}
