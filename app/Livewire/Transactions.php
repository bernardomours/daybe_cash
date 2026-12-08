<?php

namespace App\Livewire;

use App\Enums\TransactionKind;
use App\Livewire\Concerns\HasPeriod;
use App\Support\MonthSummary;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Lançamentos')]
class Transactions extends Component
{
    use HasPeriod;

    public string $filter = '';

    #[On('data-changed')]
    public function refresh(): void {}

    public function delete(int $id): void
    {
        $month = $this->month();

        if (! $month || $month->isClosed()) {
            $this->dispatch('toast', message: 'Este mês está fechado.');

            return;
        }

        $month->transactions()->findOrFail($id)->delete();

        $this->dispatch('toast', message: 'Lançamento apagado.');
    }

    public function render()
    {
        $month = $this->month();
        $summary = $month ? new MonthSummary($month) : null;
        $kind = TransactionKind::tryFrom($this->filter);

        $transactions = $summary?->transactions() ?? collect();

        return view('livewire.transactions', [
            'currentMonth' => $month,
            'summary' => $summary,
            'days' => $transactions
                ->when($kind, fn ($items) => $items->where('kind', $kind))
                ->groupBy(fn ($t) => $t->date->toDateString()),
        ]);
    }
}
