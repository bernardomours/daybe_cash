<?php

namespace App\Models;

use App\Exceptions\ClosedMonthException;
use App\Support\Period;
use Database\Factories\MonthFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['period', 'closed_at', 'closed_by'])]
class Month extends Model
{
    /** @use HasFactory<MonthFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        $guard = function (Month $month): void {
            if ($month->getOriginal('closed_at') !== null) {
                throw new ClosedMonthException;
            }
        };

        static::updating($guard);
        static::deleting($guard);
    }

    protected function casts(): array
    {
        return ['closed_at' => 'datetime'];
    }

    public static function forPeriod(string $period): ?self
    {
        return self::where('period', $period)->first();
    }

    public static function isClosedById(int $id): bool
    {
        return self::whereKey($id)->whereNotNull('closed_at')->exists();
    }

    public function balances(): HasMany
    {
        return $this->hasMany(MonthBalance::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function isClosed(): bool
    {
        return $this->closed_at !== null;
    }

    public function close(User $user): void
    {
        $this->update(['closed_at' => now(), 'closed_by' => $user->id]);
    }

    public function label(): string
    {
        return Period::label($this->period);
    }
}
