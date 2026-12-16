<?php

namespace App\Models;

use App\Enums\ScrapeStatus;
use Database\Factories\ScrapeRunFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScrapeRun extends Model
{
    /** @use HasFactory<ScrapeRunFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'status',
        'batch_id',
        'total_pages',
        'processed_pages',
        'books_created',
        'books_updated',
        'books_unchanged',
        'books_failed',
        'error_message',
        'started_at',
        'finished_at',
    ];

    /** Mesmos padrões da migration, para o model recém-criado já vir com eles. */
    protected $attributes = [
        'status' => ScrapeStatus::Pending->value,
        'total_pages' => 0,
        'processed_pages' => 0,
        'books_created' => 0,
        'books_updated' => 0,
        'books_unchanged' => 0,
        'books_failed' => 0,
    ];

    protected function casts(): array
    {
        return [
            'status' => ScrapeStatus::class,
            'total_pages' => 'integer',
            'processed_pages' => 'integer',
            'books_created' => 'integer',
            'books_updated' => 'integer',
            'books_unchanged' => 'integer',
            'books_failed' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(BookPriceHistory::class);
    }

    /**
     * Marca como falha a coleta pendente ou rodando que ficou sem progresso, por exemplo
     * depois de um "docker compose down" no meio da coleta. Sem isso, todo POST /scrape daria 409.
     */
    public static function failStaleRuns(): int
    {
        $minutes = (int) config('scraper.stale_after_minutes');

        return static::query()
            ->whereIn('status', [ScrapeStatus::Pending, ScrapeStatus::Running])
            ->where('updated_at', '<', now()->subMinutes($minutes))
            ->update([
                'status' => ScrapeStatus::Failed,
                'error_message' => "Coleta abandonada: sem progresso por mais de {$minutes} minutos.",
                'finished_at' => now(),
            ]);
    }

    public static function hasActiveRun(): bool
    {
        return static::query()
            ->whereIn('status', [ScrapeStatus::Pending, ScrapeStatus::Running])
            ->exists();
    }
}
