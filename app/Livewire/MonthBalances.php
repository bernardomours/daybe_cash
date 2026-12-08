<?php

namespace App\Livewire;

use App\Exceptions\ClosedMonthException;
use App\Livewire\Concerns\HasPeriod;
use App\Models\Bank;
use App\Models\Month;
use App\Support\Money;
use App\Support\MonthSummary;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Component;

/** Saldo em conta e limite de crédito de cada banco no começo do mês. */
class MonthBalances extends Component
{
    use HasPeriod;

    public bool $open = false;

    /** @var array<int, array{debit: string, credit: string}> */
    public array $rows = [];

    #[On('open-month-balances')]
    public function openForm(): void
    {
        $month = $this->month();

        if ($month?->isClosed()) {
            $this->dispatch('toast', message: 'Este mês está fechado.');

            return;
        }

        $this->resetValidation();
        $this->rows = [];

        $current = $month?->balances->keyBy('bank_id');
        $previous = Month::where('period', '<', $this->period)->orderByDesc('period')->first();
        // Sugestão: o que sobrou na conta e o mesmo limite do mês anterior.
        $suggested = $month || ! $previous ? [] : (new MonthSummary($previous))->byBank();

        foreach (Bank::active()->orderBy('name')->get() as $bank) {
            $debit = $current?->get($bank->id)?->debit_cents ?? $suggested[$bank->id]['debit'] ?? null;
            $credit = $current?->get($bank->id)?->credit_cents ?? $suggested[$bank->id]['limit'] ?? null;

            $this->rows[$bank->id] = [
                'debit' => $debit === null ? '' : Money::input($debit),
                'credit' => $credit === null ? '' : Money::input($credit),
            ];
        }

        $this->open = true;
    }

    public function save(): void
    {
        $this->resetValidation();
        $values = [];

        foreach (Bank::whereKey(array_keys($this->rows))->pluck('id') as $bankId) {
            foreach (['debit' => 'debit_cents', 'credit' => 'credit_cents'] as $field => $column) {
                $typed = trim($this->rows[$bankId][$field] ?? '');
                $cents = $typed === '' ? 0 : Money::parse($typed);

                if ($cents === null || ($field === 'credit' && $cents < 0)) {
                    $this->addError("rows.{$bankId}.{$field}", 'Valor inválido.');
                }

                $values[$bankId][$column] = $cents;
            }
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $isNew = $this->month() === null;

        try {
            DB::transaction(function () use ($values): void {
                $month = Month::firstOrCreate(['period' => $this->period]);

                if ($month->isClosed()) {
                    throw new ClosedMonthException;
                }

                foreach ($values as $bankId => $balance) {
                    $month->balances()->updateOrCreate(['bank_id' => $bankId], $balance);
                }
            });
        } catch (ClosedMonthException $exception) {
            $this->addError('rows', $exception->getMessage());

            return;
        }

        $this->open = false;
        $this->dispatch('data-changed');
        $this->dispatch('toast', message: $isNew ? 'Mês aberto.' : 'Saldos salvos.');
    }

    public function render()
    {
        return view('livewire.month-balances', [
            'banks' => $this->open ? Bank::with('owner')->active()->orderBy('name')->get() : collect(),
        ]);
    }
}
