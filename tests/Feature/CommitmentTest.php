<?php

namespace Tests\Feature;

use App\Livewire\Banks;
use App\Livewire\Commitments;
use App\Livewire\TransactionForm;
use App\Models\Bank;
use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\Installment;
use App\Models\Month;
use App\Models\User;
use App\Support\PendingBills;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CommitmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-07 12:00');
        $this->actingAs(User::factory()->create());
    }

    public function test_old_installment_suggests_past_parcels_as_paid_and_computes_the_end(): void
    {
        $bank = Bank::factory()->create();
        $category = Category::factory()->create();

        Livewire::test(Commitments::class, ['period' => '2026-12'])
            ->call('create', 'installment')
            ->set('name', 'Notebook')
            ->set('amount', '300,00')
            ->set('dueDay', '15')
            ->set('categoryId', (string) $category->id)
            ->set('bankId', (string) $bank->id)
            ->set('count', '24')
            ->set('firstPeriod', '2026-09')
            ->assertSet('alreadyPaid', '3')
            ->assertSee('Última parcela em agosto 2028')
            ->call('save')
            ->assertHasNoErrors();

        $installment = Installment::sole();
        $this->assertSame('2028-08', $installment->lastPeriod());
        $this->assertSame('Notebook 4/24', $installment->paymentDescription());
        $this->assertTrue($installment->isPendingIn('2026-12'));
    }

    public function test_paying_a_parcel_removes_it_from_the_pending_list(): void
    {
        Month::factory()->create(['period' => '2026-12']);
        $installment = Installment::factory()->create(['count' => 3, 'first_period' => '2026-12']);
        $fixed = FixedExpense::factory()->create();

        $this->assertCount(2, PendingBills::for('2026-12'));

        $form = Livewire::test(TransactionForm::class, ['period' => '2026-12']);
        $form->dispatch('pay-bill', type: 'installment', id: $installment->id)->call('save')->assertHasNoErrors();
        $form->dispatch('pay-bill', type: 'fixed', id: $fixed->id)->call('save')->assertHasNoErrors();

        $this->assertCount(0, PendingBills::for('2026-12'));
        $this->assertSame(1, $installment->fresh()->paidCount());

        $form->dispatch('pay-bill', type: 'fixed', id: $fixed->id)->call('save')->assertHasErrors('amount');
        $this->assertDatabaseCount('transactions', 2);
    }

    public function test_bank_with_history_is_not_deleted(): void
    {
        $used = FixedExpense::factory()->create()->bank;
        $unused = Bank::factory()->create();

        Livewire::test(Banks::class)->call('delete', $used->id)->call('delete', $unused->id);

        $this->assertModelExists($used);
        $this->assertModelMissing($unused);
    }
}
