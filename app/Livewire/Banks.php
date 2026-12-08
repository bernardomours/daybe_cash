<?php

namespace App\Livewire;

use App\Enums\TransactionKind;
use App\Livewire\Concerns\HasPeriod;
use App\Models\Bank;
use App\Models\Category;
use App\Models\User;
use App\Support\MonthSummary;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Bancos')]
class Banks extends Component
{
    use HasPeriod;

    public bool $open = false;

    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $ownerId = '';

    public string $categoryName = '';

    public string $categoryKind = 'expense';

    #[On('data-changed')]
    public function refresh(): void {}

    public function create(): void
    {
        $this->reset('editingId', 'name');
        $this->resetValidation();
        $this->ownerId = (string) auth()->id();
        $this->open = true;
    }

    public function edit(int $id): void
    {
        $bank = Bank::findOrFail($id);

        $this->resetValidation();
        $this->editingId = $bank->id;
        $this->name = $bank->name;
        $this->ownerId = (string) $bank->owner_id;
        $this->open = true;
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:60'],
            'ownerId' => ['nullable', 'exists:users,id'],
        ]);

        Bank::updateOrCreate(['id' => $this->editingId], [
            'name' => trim($this->name),
            'owner_id' => $this->ownerId === '' ? null : (int) $this->ownerId,
        ]);

        $this->open = false;
        $this->dispatch('toast', message: 'Banco salvo.');
    }

    public function toggle(int $id): void
    {
        $bank = Bank::findOrFail($id);
        $bank->update(['active' => ! $bank->active]);
    }

    public function delete(int $id): void
    {
        $bank = Bank::findOrFail($id);

        if ($bank->isInUse()) {
            $this->dispatch('toast', message: 'Esse banco tem histórico. Desative em vez de apagar.');

            return;
        }

        $bank->delete();
        $this->dispatch('toast', message: 'Banco apagado.');
    }

    public function addCategory(): void
    {
        $this->categoryName = trim($this->categoryName);

        $this->validate([
            'categoryKind' => ['required', Rule::in(['income', 'expense'])],
            'categoryName' => ['required', 'string', 'max:40', Rule::unique('categories', 'name')->where('kind', $this->categoryKind)],
        ]);

        Category::create(['name' => $this->categoryName, 'kind' => $this->categoryKind]);

        $this->reset('categoryName');
    }

    public function deleteCategory(int $id): void
    {
        $category = Category::findOrFail($id);

        if ($category->isInUse()) {
            $this->dispatch('toast', message: "{$category->name} já tem registros e fica na lista.");

            return;
        }

        $category->delete();
    }

    public function render()
    {
        $month = $this->month();

        return view('livewire.banks', [
            'currentMonth' => $month,
            'banks' => Bank::with('owner')->orderByDesc('active')->orderBy('name')->get(),
            'figures' => $month ? (new MonthSummary($month))->byBank() : [],
            'users' => User::orderBy('id')->get(),
            'categoryGroups' => [
                'Saídas' => Category::where('kind', TransactionKind::Expense)->orderBy('id')->get(),
                'Entradas' => Category::where('kind', TransactionKind::Income)->orderBy('id')->get(),
            ],
        ]);
    }
}
