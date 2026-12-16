<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    public function definition(): array
    {
        $title = Str::title($this->faker->unique()->words(3, true));

        return [
            'upc' => bin2hex(random_bytes(8)),
            'source_url' => 'https://books.toscrape.com/catalogue/'.Str::slug($title).'_'.$this->faker->unique()->numberBetween(1, 99999).'/index.html',
            'title' => $title,
            'price' => number_format($this->faker->randomFloat(2, 10, 60), 2, '.', ''),
            'currency' => 'GBP',
            'stock_quantity' => $this->faker->numberBetween(0, 22),
            'rating' => $this->faker->numberBetween(1, 5),
            'category_id' => Category::factory(),
            'last_scraped_at' => now(),
        ];
    }
}
