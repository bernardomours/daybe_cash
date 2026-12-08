<?php

namespace App\Livewire;

use App\Enums\PaymentMethod;
use App\Enums\TransactionKind;
use App\Exceptions\ClosedMonthException;
use App\Livewire\Concerns\HasPeriod;
use App\Models\Bank;
use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\Installment;
use App\Models\Month;
use App\Models\Transaction;
use App\Support\Money;
use App\Support\Period;
use Closure;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class TransactionForm extends Component
{
    use HasPeriod;

    public bool $open = false;

    #[Locked]
    public ?int $transactionId = null;

    #[Locked]
    public ?int $fixedExpenseId = null;

    #[Locked]
    public ?int $installmentId = null;

    public string $kind = 'expense';

    public string $method = 'debit';

    public string $amount = '';

    public string $description = '';

    public string $date = '';

    public string $bankId = '';

    public string $cardBankId = '';

    public string $categoryId = '';

    #[On('new-transaction')]
    public function openNew(string $kind = 'expense'): void
    {
        if (! $this->canWrite()) {
            return;
        }

        $this->clear();
        $this->kind = TransactionKind::tryFrom($kind)?->value ?? 'expense';
        $this->open = true;
    }

    #[On('edit-transaction')]
    public function openEdit(int $id): void
    {
        if (! $this->canWrite()) {
            return;
        }

        $transaction = $this->month()->transactions()->findOrFail($id);

        $this->clear();
        $this->transactionId = $transaction->id;
        $this->fixedExpenseId = $transaction->fixed_expense_id;
        $this->installmentId = $transaction->installment_id;
        $this->kind = $transaction->kind->value;
        $this->method = $transaction->method->value;
        $this->amount = Money::input($transaction->amount_cents);
        $this->description = $transaction->description;
        $this->date = $transaction->date->toDateString();
        $this->bankId = (string) $transaction->bank_id;
        $this->cardBankId = (string) $transaction->card_bank_id;
        $this->categoryId = (string) $transaction->category_id;
        $this->open = true;
    }

    /** Abre o formulário já preenchido com um gasto fixo ou uma parcela. */
    #[On('pay-bill')]
    public function openPayment(string $type, int $id): void
    {
        if (! $this->canWrite()) {
            return;
        }

        $bill = $type === 'fixed' ? FixedExpense::findOrFail($id) : Installment::findOrFail($id);

        $this->clear();

        if ($bill instanceof FixedExpense) {
            $this->fixedExpenseId = $bill->id;
            $this->description = $bill->name;
        } else {
            $this->installmentId = $bill->id;
            $this->description = $bill->paymentDescription();
        }

        $this->kind = 'expense';
        $this->method = $bill->method->value;
        $this->amount = Money::input($bill->amount_cents);
        $this->bankId = (string) $bill->bank_id;
        $this->categoryId = (string) $bill->category_id;
        $this->open = true;
    }

    public function updatedKind(): void
    {
        $this->categoryId = '';
        $this->method = 'debit';
        $this->resetValidation();
    }

    public function save(): void
    {
        $month = $this->month();

        if (! $month || $month->isClosed()) {
            $this->addError('amount', 'Este mês está fechado.');

            return;
        }

        $kind = TransactionKind::tryFrom($this->kind) ?? TransactionKind::Expense;
        $start = Period::start($this->period);

        $this->validate([
            'kind' => ['required', Rule::enum(TransactionKind::class)],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'amount' => ['required', function (string $attribute, mixed $value, Closure $fail): void {
                if ((Money::parse($value) ?? 0) <= 0) {
                    $fail('Digite um valor maior que zero.');
                }
            }],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$start->toDateString(), 'before_or_equal:'.$start->endOfMonth()->toDateString()],
            'bankId' => ['required', 'exists:banks,id'],
            'cardBankId' => $kind === TransactionKind::Invoice ? ['required', 'exists:banks,id'] : ['nullable'],
            'categoryId' => $kind === TransactionKind::Invoice ? ['nullable'] : ['required', Rule::exists('categories', 'id')->where('kind', $kind->value)],
            'description' => ['nullable', 'string', 'max:120'],
        ]);

        if (! $this->transactionId && $this->alreadyPaid($month)) {
            $this->addError('amount', 'Essa conta já foi paga.');

            return;
        }

        $isExpense = $kind === TransactionKind::Expense;
        $category = $kind === TransactionKind::Invoice ? null : Category::find($this->categoryId);

        $data = [
            'kind' => $kind,
            'method' => $isExpense ? $this->method : PaymentMethod::Debit->value,
            'amount_cents' => Money::parse($this->amount),
            'date' => $this->date,
            'bank_id' => (int) $this->bankId,
            'card_bank_id' => $kind === TransactionKind::Invoice ? (int) $this->cardBankId : null,
            'category_id' => $category?->id,
            'fixed_expense_id' => $isExpense ? $this->fixedExpenseId : null,
            'installment_id' => $isExpense ? $this->installmentId : null,
            'description' => trim($this->description) ?: ($category?->name ?? 'Fatura do cartão'),
        ];

        try {
            if ($this->transactionId) {
                $month->transactions()->findOrFail($this->transactionId)->update($data);
            } else {
                $month->transactions()->create($data + ['user_id' => auth()->id()]);
            }
        } catch (ClosedMonthException $exception) {
            $this->addError('amount', $exception->getMessage());

            return;
        }

        $this->open = false;
        $this->dispatch('data-changed');
        $this->dispatch('toast', message: $this->transactionId ? 'Alteração salva.' : "{$kind->label()} registrada.");
    }

    private function alreadyPaid(Month $month): bool
    {
        if ($this->fixedExpenseId) {
            return FixedExpense::findOrFail($this->fixedExpenseId)->isPaidIn($month);
        }

        return $this->installmentId !== null && Installment::findOrFail($this->installmentId)->isSettled();
    }

    private function canWrite(): bool
    {
        $month = $this->month();

        if (! $month) {
            $this->dispatch('open-month-balances');

            return false;
        }

        if ($month->isClosed()) {
            $this->dispatch('toast', message: 'Este mês está fechado.');

            return false;
        }

        return true;
    }

    private function clear(): void
    {
        $this->resetExcept('period');
        $this->resetValidation();
        $this->date = Period::defaultDate($this->period);

        // Começa pelo último banco que a pessoa usou.
        $this->bankId = (string) (Transaction::where('user_id', auth()->id())->latest('id')->value('bank_id')
            ?? Bank::active()->orderByRaw('owner_id = ? desc', [auth()->id()])->value('id'));
        $this->cardBankId = $this->bankId;
    }

    public function render()
    {
        return view('livewire.transaction-form', [
            'banks' => $this->open
                ? Bank::with('owner')->where(fn ($q) => $q->where('active', true)->orWhereIn('id', array_filter([$this->bankId, $this->cardBankId])))->orderBy('name')->get()
                : collect(),
            'categories' => $this->open ? Category::where('kind', $this->kind)->orderBy('id')->get() : collect(),
        ]);
    }
}
