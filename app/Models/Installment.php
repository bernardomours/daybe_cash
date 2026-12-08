<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Support\Period;
use Database\Factories\InstallmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Conta avulsa (1 parcela) ou parcelamento. */
#[Fillable([
    'name', 'category_id', 'bank_id', 'method', 'amount_cents',
    'count', 'already_paid', 'first_period', 'due_day',
])]
class Installment extends Model
{
    /** @use HasFactory<InstallmentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'amount_cents' => 'integer',
            'count' => 'integer',
            'already_paid' => 'integer',
            'due_day' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function lastPeriod(): string
    {
        return Period::add($this->first_period, $this->count - 1);
    }

    public function paidCount(): int
    {
        $registered = $this->transactions_count ?? $this->transactions()->count();

        return min($this->count, $this->already_paid + $registered);
    }

    public function isSettled(): bool
    {
        return $this->paidCount() >= $this->count;
    }

    /** Há parcela vencendo (ou atrasada) até o período informado. */
    public function isPendingIn(string $period): bool
    {
        $expected = max(0, min($this->count, Period::diff($this->first_period, $period) + 1));

        return $this->paidCount() < $expected;
    }

    public function remainingCents(): int
    {
        return ($this->count - $this->paidCount()) * $this->amount_cents;
    }

    public function typeLabel(): string
    {
        return match (true) {
            $this->count === 1 => 'Conta avulsa',
            $this->count > 12 => 'Parcelamento longo',
            default => 'Parcelamento',
        };
    }

    public function paymentDescription(): string
    {
        return $this->count === 1 ? $this->name : "{$this->name} ".($this->paidCount() + 1)."/{$this->count}";
    }
}
