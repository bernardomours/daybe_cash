<?php

namespace Database\Factories;

use App\Models\Bank;
use App\Models\Month;
use App\Models\MonthBalance;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MonthBalance> */
class MonthBalanceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'month_id' => Month::factory(),
            'bank_id' => Bank::factory(),
            'debit_cents' => 100000,
            'credit_cents' => 200000,
        ];
    }
}
