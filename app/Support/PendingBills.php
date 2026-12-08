<?php

namespace App\Support;

use App\Models\FixedExpense;
use App\Models\Installment;
use App\Models\Month;
use Illuminate\Support\Collection;

/** Gastos fixos e parcelas que ainda faltam pagar no período. */
final class PendingBills
{
    /** @return Collection<int, array{type: string, id: int, title: string, amount: int, day: int}> */
    public static function for(string $period): Collection
    {
        $month = Month::forPeriod($period);

        $fixed = FixedExpense::where('active', true)->get()
            ->reject(fn (FixedExpense $f) => $f->isPaidIn($month))
            ->map(fn (FixedExpense $f) => [
                'type' => 'fixed', 'id' => $f->id, 'title' => $f->name,
                'amount' => $f->amount_cents, 'day' => $f->due_day,
            ]);

        $installments = Installment::withCount('transactions')->get()
            ->filter(fn (Installment $i) => $i->isPendingIn($period))
            ->map(fn (Installment $i) => [
                'type' => 'installment', 'id' => $i->id, 'title' => $i->paymentDescription(),
                'amount' => $i->amount_cents, 'day' => $i->due_day,
            ]);

        return $fixed->toBase()->merge($installments->toBase())->sortBy('day')->values();
    }
}
