<?php

namespace Database\Factories;

use App\Models\Month;
use App\Support\Period;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Month> */
class MonthFactory extends Factory
{
    public function definition(): array
    {
        return ['period' => Period::current(), 'closed_at' => null];
    }

    public function closed(): static
    {
        return $this->state(['closed_at' => now()]);
    }
}
