<?php

namespace Database\Factories;

use App\Enums\TransactionKind;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Category> */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->unique()->word(), 'kind' => TransactionKind::Expense];
    }

    public function income(): static
    {
        return $this->state(['kind' => TransactionKind::Income]);
    }
}
