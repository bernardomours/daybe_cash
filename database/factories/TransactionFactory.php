<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\TransactionKind;
use App\Models\Bank;
use App\Models\Category;
use App\Models\Month;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Transaction> */
class TransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'month_id' => Month::factory(),
            'user_id' => User::factory(),
            'bank_id' => Bank::factory(),
            'category_id' => Category::factory(),
            'kind' => TransactionKind::Expense,
            'method' => PaymentMethod::Debit,
            'description' => fake()->words(2, true),
            'amount_cents' => fake()->numberBetween(1000, 50000),
            'date' => now()->toDateString(),
        ];
    }

    public function income(): static
    {
        return $this->state(['kind' => TransactionKind::Income, 'category_id' => Category::factory()->income()]);
    }

    public function credit(): static
    {
        return $this->state(['method' => PaymentMethod::Credit]);
    }

    public function invoice(): static
    {
        return $this->state(['kind' => TransactionKind::Invoice, 'category_id' => null]);
    }
}
