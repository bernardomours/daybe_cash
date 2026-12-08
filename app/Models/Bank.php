<?php

namespace App\Models;

use Database\Factories\BankFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'owner_id', 'active'])]
class Bank extends Model
{
    /** @use HasFactory<BankFactory> */
    use HasFactory;

    protected $attributes = ['active' => true];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @param Builder<Bank> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    public function ownerName(): string
    {
        return $this->owner?->name ?? 'Conjunta';
    }

    public function label(): string
    {
        return "{$this->name} ({$this->ownerName()})";
    }

    /** Um banco com histórico só pode ser desativado. */
    public function isInUse(): bool
    {
        return Transaction::where('bank_id', $this->id)->orWhere('card_bank_id', $this->id)->exists()
            || FixedExpense::where('bank_id', $this->id)->exists()
            || Installment::where('bank_id', $this->id)->exists()
            || MonthBalance::where('bank_id', $this->id)
                ->where(fn (Builder $query) => $query->where('debit_cents', '!=', 0)->orWhere('credit_cents', '!=', 0))
                ->exists();
    }
}
