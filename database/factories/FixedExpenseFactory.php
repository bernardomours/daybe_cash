<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Bank;
use App\Models\Category;
use App\Models\FixedExpense;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FixedExpense> */
class FixedExpenseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->word(),
            'category_id' => Category::factory(),
            'bank_id' => Bank::factory(),
            'method' => PaymentMethod::Debit,
            'amount_cents' => 12000,
            'due_day' => 10,
        ];
    }
}
