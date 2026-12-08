<?php

namespace App\Livewire;

use App\Enums\PaymentMethod;
use App\Enums\TransactionKind;
use App\Livewire\Concerns\HasPeriod;
use App\Models\Bank;
use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\Installment;
use App\Support\Money;
use App\Support\Period;
use Closure;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Gastos fixos mensais, contas avulsas e parcelamentos. */
#[Title('Fixos e parcelas')]
class Commitments extends Component
{
    use HasPeriod;

    /** '' fechado, 'fixed' ou 'installment'. */
    public string $form = '';

    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $categoryId = '';

    public string $bankId = '';

    public string $method = 'debit';

    public string $amount = '';

    public string $dueDay = '';

    public string $count = '';

    public string $firstPeriod = '';

    public string $alreadyPaid = '0';

    #[On('data-changed')]
    public function refresh(): void {}

    public function create(string $form): void
    {
        $this->clear();
        $this->form = $form === 'installment' ? 'installment' : 'fixed';
        $this->method = $this->form === 'installment' ? 'credit' : 'debit';
        $this->firstPeriod = $this->period;
        $this->bankId = (string) Bank::active()->orderByRaw('owner_id = ? desc', [auth()->id()])->value('id');
    }

    public function editFixed(int $id): void
    {
        $this->loadBill(FixedExpense::findOrFail($id));
        $this->form = 'fixed';
    }

    public function editInstallment(int $id): void
    {
        $installment = Installment::findOrFail($id);

        $this->loadBill($installment);
        $this->count = (string) $installment->count;
        $this->firstPeriod = $installment->first_period;
        $this->alreadyPaid = (string) $installment->already_paid;
        $this->form = 'installment';
    }

    private function loadBill(FixedExpense|Installment $bill): void
    {
        $this->clear();
        $this->editingId = $bill->id;
        $this->name = $bill->name;
        $this->categoryId = (string) $bill->category_id;
        $this->bankId = (string) $bill->bank_id;
        $this->method = $bill->method->value;
        $this->amount = Money::input($bill->amount_cents);
        $this->dueDay = (string) $bill->due_day;
    }

    public function updatedCount(): void
    {
        $this->suggestAlreadyPaid();
    }

    public function updatedFirstPeriod(): void
    {
        $this->suggestAlreadyPaid();
    }

    /** Num parcelamento antigo, os meses anteriores já contam como pagos. */
    private function suggestAlreadyPaid(): void
    {
        if ($this->editingId || ! Period::valid($this->firstPeriod)) {
            return;
        }

        $this->alreadyPaid = (string) max(0, min((int) $this->count, Period::diff($this->firstPeriod, Period::current())));
    }

    public function save(): void
    {
        $rules = [
            'name' => ['required', 'string', 'max:80'],
            'categoryId' => ['required', Rule::exists('categories', 'id')->where('kind', TransactionKind::Expense->value)],
            'bankId' => ['required', 'exists:banks,id'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'amount' => ['required', function (string $attribute, mixed $value, Closure $fail): void {
                if ((Money::parse($value) ?? 0) <= 0) {
                    $fail('Digite um valor maior que zero.');
                }
            }],
            'dueDay' => ['required', 'integer', 'between:1,31'],
        ];

        if ($this->form === 'installment') {
            $rules += [
                'count' => ['required', 'integer', 'between:1,480'],
                'firstPeriod' => ['required', 'regex:/^(19|20)\d{2}-(0[1-9]|1[0-2])$/'],
                'alreadyPaid' => ['required', 'integer', 'min:0', 'lte:count'],
            ];
        }

        $this->validate($rules);

        $data = [
            'name' => trim($this->name),
            'category_id' => (int) $this->categoryId,
            'bank_id' => (int) $this->bankId,
            'method' => $this->method,
            'amount_cents' => Money::parse($this->amount),
            'due_day' => (int) $this->dueDay,
        ];

        if ($this->form === 'installment') {
            Installment::updateOrCreate(['id' => $this->editingId], $data + [
                'count' => (int) $this->count,
                'first_period' => $this->firstPeriod,
                'already_paid' => (int) $this->alreadyPaid,
            ]);
        } else {
            FixedExpense::updateOrCreate(['id' => $this->editingId], $data);
        }

        $this->clear();
        $this->dispatch('toast', message: 'Salvo.');
    }

    public function toggleFixed(int $id): void
    {
        $fixed = FixedExpense::findOrFail($id);
        $fixed->update(['active' => ! $fixed->active]);
    }

    public function delete(): void
    {
        $model = $this->form === 'installment' ? Installment::class : FixedExpense::class;
        $model::findOrFail($this->editingId)->delete();

        $this->clear();
        $this->dispatch('toast', message: 'Apagado. Os pagamentos registrados continuam.');
    }

    public function clear(): void
    {
        $this->resetExcept('period');
        $this->resetValidation();
    }

    public function render()
    {
        $month = $this->month();
        $paidFixed = $month?->transactions()->whereNotNull('fixed_expense_id')->pluck('fixed_expense_id')->all() ?? [];
        $paidInstallments = $month?->transactions()->whereNotNull('installment_id')->pluck('installment_id')->all() ?? [];

        $fixed = FixedExpense::with(['category', 'bank.owner'])->orderByDesc('active')->orderBy('due_day')->get();
        $installments = Installment::with(['category', 'bank.owner'])->withCount('transactions')->orderBy('due_day')->get()
            ->sortBy(fn (Installment $i) => $i->isSettled())
            ->values();

        return view('livewire.commitments', [
            'currentMonth' => $month,
            'fixed' => $fixed,
            'installments' => $installments,
            'paidFixed' => $paidFixed,
            'paidInstallments' => $paidInstallments,
            'fixedTotal' => (int) $fixed->where('active', true)->sum('amount_cents'),
            'remainingTotal' => (int) $installments->sum(fn (Installment $i) => $i->remainingCents()),
            'banks' => $this->form ? Bank::with('owner')->active()->orderBy('name')->get() : collect(),
            'categories' => $this->form ? Category::where('kind', TransactionKind::Expense)->orderBy('id')->get() : collect(),
        ]);
    }
}
