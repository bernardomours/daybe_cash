<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\TransactionKind;
use App\Models\Concerns\LockedWhenMonthCloses;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'month_id', 'user_id', 'bank_id', 'card_bank_id', 'category_id', 'fixed_expense_id',
    'installment_id', 'kind', 'method', 'description', 'amount_cents', 'date',
])]
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use HasFactory, LockedWhenMonthCloses;

    protected function casts(): array
    {
        return [
            'kind' => TransactionKind::class,
            'method' => PaymentMethod::class,
            'amount_cents' => 'integer',
            'date' => 'date',
        ];
    }

    public function month(): BelongsTo
    {
        return $this->belongsTo(Month::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function cardBank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'card_bank_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
