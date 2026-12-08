<?php

namespace App\Livewire\Concerns;

use App\Models\Month;
use App\Support\Period;
use Livewire\Attributes\Locked;

/** O mês em tela vem de ?mes=AAAA-MM. Sem isso, vale o mês atual. */
trait HasPeriod
{
    #[Locked]
    public string $period = '';

    public function mountHasPeriod(): void
    {
        $this->period = Period::resolve($this->period !== '' ? $this->period : request()->query('mes'));
    }

    protected function month(): ?Month
    {
        return Month::forPeriod($this->period);
    }
}
