<?php

namespace App\Models;

use App\Models\Concerns\LockedWhenMonthCloses;
use Database\Factories\MonthBalanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['month_id', 'bank_id', 'debit_cents', 'credit_cents'])]
class MonthBalance extends Model
{
    /** @use HasFactory<MonthBalanceFactory> */
    use HasFactory, LockedWhenMonthCloses;

    protected function casts(): array
    {
        return ['debit_cents' => 'integer', 'credit_cents' => 'integer'];
    }

    public function month(): BelongsTo
    {
        return $this->belongsTo(Month::class);
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }
}
