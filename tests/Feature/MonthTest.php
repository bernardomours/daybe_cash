<?php

namespace Tests\Feature;

use App\Exceptions\ClosedMonthException;
use App\Livewire\Dashboard;
use App\Livewire\MonthBalances;
use App\Livewire\TransactionForm;
use App\Livewire\Transactions;
use App\Models\Bank;
use App\Models\Category;
use App\Models\Month;
use App\Models\MonthBalance;
use App\Models\Transaction;
use App\Models\User;
use App\Support\MonthSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MonthTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Bank $bank;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-07 12:00');
        $this->user = User::factory()->create();
        $this->bank = Bank::factory()->create(['owner_id' => $this->user->id]);
        $this->actingAs($this->user);
    }

    private function openMonth(string $period = '2026-12'): Month
    {
        $month = Month::factory()->create(['period' => $period]);
        MonthBalance::factory()->for($month)->for($this->bank)->create(['debit_cents' => 100000, 'credit_cents' => 200000]);

        return $month;
    }

    public function test_every_record_updates_the_account_and_card(): void
    {
        $month = $this->openMonth();
        $base = ['month_id' => $month->id, 'bank_id' => $this->bank->id];

        Transaction::factory()->income()->create($base + ['amount_cents' => 50000]);
        Transaction::factory()->create($base + ['amount_cents' => 20000]);
        Transaction::factory()->credit()->create($base + ['amount_cents' => 30000]);
        Transaction::factory()->invoice()->create($base + ['amount_cents' => 10000, 'card_bank_id' => $this->bank->id]);

        $summary = new MonthSummary($month);

        $this->assertSame(120000, $summary->debitAvailable());
        $this->assertSame(180000, $summary->creditAvailable());
        $this->assertSame(50000, $summary->income());
        $this->assertSame(50000, $summary->spent(), 'Pagar a fatura não conta como gasto de novo.');
        $this->assertSame(['debit' => 120000, 'credit' => 180000, 'limit' => 200000], $summary->byBank()[$this->bank->id]);
        $this->assertSame(120000, $summary->dailyBalance(7)[7]);
    }

    public function test_expense_is_registered_through_the_form(): void
    {
        $month = $this->openMonth();
        $category = Category::factory()->create();

        Livewire::test(TransactionForm::class, ['period' => '2026-12'])
            ->dispatch('new-transaction', kind: 'expense')
            ->assertSet('date', '2026-12-07')
            ->set('amount', '1.250,40')
            ->set('categoryId', (string) $category->id)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('open', false);

        $this->assertDatabaseHas('transactions', [
            'month_id' => $month->id, 'user_id' => $this->user->id, 'amount_cents' => 125040,
            'description' => $category->name, 'method' => 'debit',
        ]);
    }

    public function test_form_rejects_dates_outside_the_month_and_empty_amounts(): void
    {
        $this->openMonth();

        Livewire::test(TransactionForm::class, ['period' => '2026-12'])
            ->dispatch('new-transaction', kind: 'income')
            ->set('amount', '0')
            ->set('date', '2026-11-30')
            ->call('save')
            ->assertHasErrors(['amount', 'date', 'categoryId']);

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_month_is_opened_with_the_leftover_of_the_previous_one(): void
    {
        $november = $this->openMonth('2026-11');
        Transaction::factory()->create([
            'month_id' => $november->id, 'bank_id' => $this->bank->id,
            'amount_cents' => 25000, 'date' => '2026-11-10',
        ]);

        Livewire::test(MonthBalances::class, ['period' => '2026-12'])
            ->dispatch('open-month-balances')
            ->assertSet("rows.{$this->bank->id}.debit", '750,00')
            ->assertSet("rows.{$this->bank->id}.credit", '2.000,00')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(75000, (new MonthSummary(Month::forPeriod('2026-12')))->openingDebit());
    }

    public function test_closed_month_cannot_change(): void
    {
        $month = $this->openMonth();
        $transaction = Transaction::factory()->create(['month_id' => $month->id, 'bank_id' => $this->bank->id]);

        Livewire::test(Dashboard::class, ['period' => '2026-12'])->call('closeMonth');

        $this->assertTrue($month->fresh()->isClosed());

        Livewire::test(Transactions::class, ['period' => '2026-12'])->call('delete', $transaction->id);
        Livewire::test(TransactionForm::class, ['period' => '2026-12'])
            ->dispatch('new-transaction', kind: 'expense')
            ->assertSet('open', false);
        Livewire::test(MonthBalances::class, ['period' => '2026-12'])
            ->dispatch('open-month-balances')
            ->assertSet('open', false)
            ->set('rows', [$this->bank->id => ['debit' => '9,00', 'credit' => '9,00']])
            ->call('save')
            ->assertHasErrors('rows');

        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseHas('month_balances', ['month_id' => $month->id, 'debit_cents' => 100000]);

        $this->expectException(ClosedMonthException::class);
        $transaction->update(['amount_cents' => 1]);
    }

    public function test_pages_render_with_and_without_data(): void
    {
        foreach (['/', '/lancamentos', '/contas', '/bancos'] as $url) {
            $this->get($url)->assertOk();
        }

        $month = $this->openMonth();
        Transaction::factory()->income()->create(['month_id' => $month->id, 'bank_id' => $this->bank->id]);
        Transaction::factory()->create(['month_id' => $month->id, 'bank_id' => $this->bank->id]);

        foreach (['/', '/lancamentos', '/contas', '/bancos', '/?mes=2026-11', '/?mes=invalido'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_dashboard_filters_by_person(): void
    {
        $month = $this->openMonth();
        $other = User::factory()->create();
        $otherBank = Bank::factory()->create(['owner_id' => $other->id]);
        MonthBalance::factory()->for($month)->for($otherBank)->create(['debit_cents' => 7700, 'credit_cents' => 0]);

        Livewire::test(Dashboard::class, ['period' => '2026-12'])
            ->assertSee('R$ 1.077,00')
            ->set('owner', (string) $other->id)
            ->assertSee('R$ 77,00')
            ->assertDontSee('R$ 1.077,00');
    }
}
