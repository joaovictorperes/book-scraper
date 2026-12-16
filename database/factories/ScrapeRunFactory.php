<?php

namespace Database\Factories;

use App\Enums\ScrapeStatus;
use App\Models\ScrapeRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScrapeRun>
 */
class ScrapeRunFactory extends Factory
{
    public function definition(): array
    {
        return [
            'status' => ScrapeStatus::Pending,
        ];
    }

    public function running(): static
    {
        return $this->state(fn () => ['status' => ScrapeStatus::Running, 'started_at' => now()]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => ScrapeStatus::Completed,
            'started_at' => now()->subMinutes(5),
            'finished_at' => now(),
        ]);
    }
}
