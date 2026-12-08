<?php

namespace App\Livewire;

use App\Enums\TransactionKind;
use App\Livewire\Concerns\HasPeriod;
use App\Models\Bank;
use App\Models\Month;
use App\Models\User;
use App\Support\MonthSummary;
use App\Support\PendingBills;
use App\Support\Period;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Painel')]
class Dashboard extends Component
{
    use HasPeriod;

    /** Vazio mostra os dois; senão, o id de quem se quer ver. */
    public string $owner = '';

    #[On('data-changed')]
    public function refresh(): void {}

    public function closeMonth(): void
    {
        $month = $this->month();

        if (! $month || $month->isClosed()) {
            return;
        }

        $month->close(auth()->user());

        $this->dispatch('data-changed');
        $this->dispatch('toast', message: "{$month->label()} fechado.");
    }

    public function render()
    {
        $month = $this->month();
        $ownerId = $this->owner === '' ? null : (int) $this->owner;

        $data = [
            'currentMonth' => $month,
            'users' => User::orderBy('id')->get(),
            'hasBanks' => Bank::active()->exists(),
            'pendingMonth' => Month::where('period', '<', $this->period)->whereNull('closed_at')->orderByDesc('period')->first(),
        ];

        if (! $month) {
            return view('livewire.dashboard', $data);
        }

        $summary = new MonthSummary($month, $ownerId);
        $previousMonth = Month::forPeriod(Period::add($this->period, -1));
        $previous = $previousMonth ? new MonthSummary($previousMonth, $ownerId) : null;

        // O gráfico do saldo vai até hoje, ou até o último lançamento do mês.
        $daysInMonth = Period::start($this->period)->daysInMonth;
        $lastRecordDay = (int) $summary->transactions()->max(fn ($t) => $t->date->day);
        $lastDay = match (true) {
            $this->period === Period::current() => max(now()->day, $lastRecordDay),
            $this->period < Period::current() => $daysInMonth,
            default => max(1, $lastRecordDay),
        };
        $daily = $summary->dailyBalance($lastDay);

        $history = Month::where('period', '<=', $this->period)->orderByDesc('period')->limit(6)->get()
            ->reverse()
            ->values()
            ->map(fn (Month $m) => $m->is($month) ? $summary : new MonthSummary($m, $ownerId));

        return view('livewire.dashboard', $data + [
            'summary' => $summary,
            'previous' => $previous,
            'spending' => $summary->byCategory(TransactionKind::Expense),
            'earning' => $summary->byCategory(TransactionKind::Income),
            'recent' => $summary->transactions()->take(5),
            'pending' => $month->isClosed() ? collect() : PendingBills::for($this->period),
            'balanceLabels' => array_keys($daily),
            'balanceSeries' => [[
                'name' => 'Saldo em conta',
                'color' => '#15420F',
                'values' => array_values($daily),
            ]],
            'historyLabels' => $history->map(fn (MonthSummary $s) => Period::short($s->month->period))->all(),
            'historySeries' => [
                ['name' => 'Entradas', 'color' => '#12814A', 'values' => $history->map(fn (MonthSummary $s) => $s->income())->all()],
                ['name' => 'Saídas', 'color' => '#C93A36', 'values' => $history->map(fn (MonthSummary $s) => $s->spent())->all()],
            ],
        ]);
    }
}
