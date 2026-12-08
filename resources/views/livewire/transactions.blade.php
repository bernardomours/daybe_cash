@php
    use App\Enums\TransactionKind;
    use App\Support\Money;
    use App\Support\Period;
    $closed = $currentMonth?->isClosed() ?? false;
@endphp

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-medium">Lançamentos</h1>
        @if ($currentMonth && ! $closed)
            <div class="flex flex-wrap gap-2">
                <button class="btn btn-dark" wire:click="$dispatch('new-transaction', { kind: 'expense' })"><x-icon name="up" class="size-4" /> Nova saída</button>
                <button class="btn btn-lime" wire:click="$dispatch('new-transaction', { kind: 'income' })"><x-icon name="down" class="size-4" /> Nova entrada</button>
                <button class="btn bg-white hover:bg-line" wire:click="$dispatch('new-transaction', { kind: 'invoice' })">Pagar fatura</button>
            </div>
        @elseif ($closed)
            <span class="chip gap-1.5 bg-ink text-white"><x-icon name="lock" class="size-3.5" /> Mês fechado</span>
        @endif
    </div>

    @if (! $currentMonth)
        <section class="card flex flex-col items-start gap-4">
            <p class="text-muted">{{ Period::label($period) }} ainda não foi aberto.</p>
            <button class="btn btn-dark" wire:click="$dispatch('open-month-balances')">Preencher saldos</button>
        </section>
    @else
        <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ([
                'Entradas' => [$summary->income(), 'text-income'],
                'Saídas' => [$summary->spent(), 'text-expense'],
                'Saldo em conta' => [$summary->debitAvailable(), 'text-ink'],
                'Crédito disponível' => [$summary->creditAvailable(), 'text-ink'],
            ] as $label => [$cents, $color])
                <div class="rounded-3xl bg-white px-5 py-4">
                    <dt class="text-sm text-muted">{{ $label }}</dt>
                    <dd class="money mt-1 text-xl font-semibold tabular-nums sm:text-2xl {{ $color }}">{{ Money::format($cents) }}</dd>
                </div>
            @endforeach
        </dl>

        <section class="card">
            <x-segmented model="filter" label="Mostrar" class="w-full sm:w-fit" :options="['' => 'Tudo', 'income' => 'Entradas', 'expense' => 'Saídas', 'invoice' => 'Faturas']" />

            @forelse ($days as $date => $items)
                <div wire:key="day-{{ $date }}">
                    <h2 class="mt-6 text-sm font-semibold text-muted">{{ \Carbon\Carbon::parse($date)->translatedFormat('j \d\e F, l') }}</h2>
                    <ul class="divide-y divide-line">
                        @foreach ($items as $item)
                            @php
                                $incoming = $item->kind === TransactionKind::Income;
                                $details = $item->kind === TransactionKind::Invoice
                                    ? ['Fatura '.$item->cardBank?->name, 'pago com '.$item->bank->name]
                                    : [$item->category?->name, $item->bank->name, $incoming ? null : mb_strtolower($item->method->label())];
                            @endphp
                            <li class="flex flex-wrap items-center gap-x-3 gap-y-1 py-3" wire:key="item-{{ $item->id }}">
                                <span class="icon-btn {{ $incoming ? 'bg-lime-soft text-forest' : '' }}"><x-icon :name="$incoming ? 'down' : 'up'" class="size-4" /></span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-semibold">{{ $item->description }}</p>
                                    <p class="text-sm text-muted">{{ implode(', ', array_filter($details)) }}. {{ $item->user->name }}</p>
                                </div>
                                <p class="money whitespace-nowrap font-semibold tabular-nums {{ $incoming ? 'text-income' : 'text-expense' }}">{{ $incoming ? '+' : '-' }}{{ Money::format($item->amount_cents) }}</p>
                                @unless ($closed)
                                    <div class="flex w-full justify-end gap-1 sm:w-auto">
                                        <button class="icon-btn size-9" aria-label="Editar {{ $item->description }}" title="Editar"
                                                wire:click="$dispatch('edit-transaction', { id: {{ $item->id }} })"><x-icon name="edit" class="size-4" /></button>
                                        <button class="icon-btn size-9" aria-label="Apagar {{ $item->description }}" title="Apagar"
                                                wire:click="delete({{ $item->id }})" wire:confirm="Apagar {{ $item->description }}?"><x-icon name="trash" class="size-4" /></button>
                                    </div>
                                @endunless
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <p class="py-10 text-center text-muted">Nada registrado aqui.</p>
            @endforelse
        </section>
    @endif
</div>
