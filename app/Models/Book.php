<?php

namespace App\Models;

use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use HasFactory;

    protected $fillable = [
        'upc',
        'source_url',
        'title',
        'price',
        'currency',
        'stock_quantity',
        'rating',
        'category_id',
        'last_scraped_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'rating' => 'integer',
            'last_scraped_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(BookPriceHistory::class)->latest('recorded_at');
    }

    /** Busca parcial pelo título. */
    public function scopeTitleContains(Builder $query, string $term): void
    {
        $query->where('title', 'like', '%'.$term.'%');
    }

    /** Filtra pelo slug da categoria, por exemplo "travel". */
    public function scopeInCategory(Builder $query, string $slug): void
    {
        $query->whereHas('category', fn (Builder $category) => $category->where('slug', $slug));
    }

    public function scopeMinPrice(Builder $query, string $price): void
    {
        $query->where('price', '>=', $price);
    }

    public function scopeMaxPrice(Builder $query, string $price): void
    {
        $query->where('price', '<=', $price);
    }

    public function scopeMinRating(Builder $query, int $rating): void
    {
        $query->where('rating', '>=', $rating);
    }

    public function scopeInStock(Builder $query): void
    {
        $query->where('stock_quantity', '>', 0);
    }
}
