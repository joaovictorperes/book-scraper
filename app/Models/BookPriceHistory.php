<?php

namespace App\Models;

use Database\Factories\BookPriceHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookPriceHistory extends Model
{
    /** @use HasFactory<BookPriceHistoryFactory> */
    use HasFactory;

    /** O histórico só recebe inserções; recorded_at diz quando o preço foi visto. */
    public $timestamps = false;

    protected $fillable = [
        'book_id',
        'price',
        'previous_price',
        'scrape_run_id',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'previous_price' => 'decimal:2',
            'recorded_at' => 'datetime',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function scrapeRun(): BelongsTo
    {
        return $this->belongsTo(ScrapeRun::class);
    }
}
