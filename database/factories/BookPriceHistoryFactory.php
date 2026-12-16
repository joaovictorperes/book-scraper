<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\BookPriceHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookPriceHistory>
 */
class BookPriceHistoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'price' => number_format($this->faker->randomFloat(2, 10, 60), 2, '.', ''),
            'previous_price' => null,
            'scrape_run_id' => null,
            'recorded_at' => now(),
        ];
    }
}
