<?php

namespace App\Support;

use App\Enums\PaymentMethod;
use App\Enums\TransactionKind;
use App\Models\Month;
use App\Models\MonthBalance;
use App\Models\Transaction;
use Illuminate\Support\Collection;

/**
 * Contas de um mês. Com $ownerId, considera só os bancos daquela pessoa.
 *
 * Entrada soma na conta. Saída no débito sai da conta, no crédito consome o limite.
 * Fatura sai da conta e devolve limite ao cartão, sem contar de novo como gasto.
 */
final class MonthSummary
{
    /** @var Collection<int, MonthBalance> */
    private Collection $balances;

    /** @var Collection<int, Transaction> */
    private Collection $transactions;

    public function __construct(public readonly Month $month, private readonly ?int $ownerId = null)
    {
        $this->balances = $month->balances()->with('bank')->get();
        $this->transactions = $month->transactions()
            ->with(['bank', 'cardBank', 'category', 'user'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();
    }

    private function accountMatches(Transaction $transaction): bool
    {
        return $this->ownerId === null || $transaction->bank->owner_id === $this->ownerId;
    }

    private function cardMatches(Transaction $transaction): bool
    {
        return $this->ownerId === null || ($transaction->cardBank ?? $transaction->bank)->owner_id === $this->ownerId;
    }

    /** @return Collection<int, Transaction> */
    public function transactions(): Collection
    {
        return $this->transactions->filter(fn (Transaction $t) => $this->accountMatches($t))->values();
    }

    /** @return Collection<int, MonthBalance> */
    private function ownBalances(): Collection
    {
        return $this->balances->filter(fn (MonthBalance $b) => $this->ownerId === null || $b->bank->owner_id === $this->ownerId);
    }

    public function openingDebit(): int
    {
        return (int) $this->ownBalances()->sum('debit_cents');
    }

    public function openingCredit(): int
    {
        return (int) $this->ownBalances()->sum('credit_cents');
    }

    public function income(): int
    {
        return (int) $this->transactions()->where('kind', TransactionKind::Income)->sum('amount_cents');
    }

    public function spent(): int
    {
        return (int) $this->transactions()->where('kind', TransactionKind::Expense)->sum('amount_cents');
    }

    public function debitAvailable(): int
    {
        $outflow = $this->transactions()
            ->filter(fn (Transaction $t) => $t->kind !== TransactionKind::Income && $t->method === PaymentMethod::Debit)
            ->sum('amount_cents');

        return $this->openingDebit() + $this->income() - (int) $outflow;
    }

    public function creditUsed(): int
    {
        $card = $this->transactions->filter(fn (Transaction $t) => $this->cardMatches($t));

        $used = $card->filter(fn (Transaction $t) => $t->kind === TransactionKind::Expense && $t->method === PaymentMethod::Credit);
        $released = $card->where('kind', TransactionKind::Invoice);

        return (int) $used->sum('amount_cents') - (int) $released->sum('amount_cents');
    }

    public function creditAvailable(): int
    {
        return $this->openingCredit() - $this->creditUsed();
    }

    /** @return Collection<string, int> Total por tipo, do maior para o menor. */
    public function byCategory(TransactionKind $kind): Collection
    {
        return $this->transactions()
            ->where('kind', $kind)
            ->groupBy(fn (Transaction $t) => $t->category?->name ?? 'Sem tipo')
            ->map(fn (Collection $group) => (int) $group->sum('amount_cents'))
            ->sortDesc();
    }

    /** @return array<int, array{debit: int, credit: int, limit: int}> Disponível em cada banco. */
    public function byBank(): array
    {
        $banks = [];
        $add = function (int $bankId, string $key, int $cents) use (&$banks): void {
            $banks[$bankId] ??= ['debit' => 0, 'credit' => 0, 'limit' => 0];
            $banks[$bankId][$key] += $cents;
        };

        foreach ($this->balances as $balance) {
            $add($balance->bank_id, 'debit', $balance->debit_cents);
            $add($balance->bank_id, 'credit', $balance->credit_cents);
            $add($balance->bank_id, 'limit', $balance->credit_cents);
        }

        foreach ($this->transactions as $t) {
            if ($t->kind === TransactionKind::Income) {
                $add($t->bank_id, 'debit', $t->amount_cents);
            } elseif ($t->method === PaymentMethod::Debit) {
                $add($t->bank_id, 'debit', -$t->amount_cents);
            } else {
                $add($t->bank_id, 'credit', -$t->amount_cents);
            }

            if ($t->kind === TransactionKind::Invoice) {
                $add($t->card_bank_id ?? $t->bank_id, 'credit', $t->amount_cents);
            }
        }

        return $banks;
    }

    /** @return array<int, int> Saldo em conta ao fim de cada dia, até $lastDay. */
    public function dailyBalance(int $lastDay): array
    {
        $running = $this->openingDebit();
        $byDay = $this->transactions()->groupBy(fn (Transaction $t) => $t->date->day);
        $series = [];

        for ($day = 1; $day <= $lastDay; $day++) {
            foreach ($byDay->get($day, []) as $t) {
                if ($t->kind === TransactionKind::Income) {
                    $running += $t->amount_cents;
                } elseif ($t->method === PaymentMethod::Debit) {
                    $running -= $t->amount_cents;
                }
            }

            $series[$day] = $running;
        }

        return $series;
    }
}
