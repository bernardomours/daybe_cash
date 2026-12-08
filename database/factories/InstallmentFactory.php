<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Bank;
use App\Models\Category;
use App\Models\Installment;
use App\Support\Period;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Installment> */
class InstallmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->word(),
            'category_id' => Category::factory(),
            'bank_id' => Bank::factory(),
            'method' => PaymentMethod::Credit,
            'amount_cents' => 15000,
            'count' => 10,
            'already_paid' => 0,
            'first_period' => Period::current(),
            'due_day' => 15,
        ];
    }
}
