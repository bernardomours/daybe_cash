@php
    use App\Support\Money;
    use App\Support\Period;
@endphp

<div class="space-y-5">
    <h1 class="sr-only">Painel</h1>

    @if ($pendingMonth)
        <p class="flex flex-wrap items-center justify-between gap-2 rounded-3xl bg-white px-5 py-3 text-sm">
            <span class="font-medium text-due">{{ $pendingMonth->label() }} ainda está aberto.</span>
            <a class="font-semibold text-forest underline underline-offset-4" href="{{ route('dashboard', ['mes' => $pendingMonth->period]) }}" wire:navigate>Conferir e fechar</a>
        </p>
    @endif

    @if (! $currentMonth)
        <section class="card flex flex-col items-start gap-5 py-12 sm:px-12">
            <div>
                <h2 class="text-4xl font-medium">Abrir {{ Period::monthName($period) }}</h2>
                <p class="mt-2 text-muted">{{ $hasBanks ? 'Informe o saldo em conta e o limite do crédito.' : 'Cadastre os bancos antes de abrir o mês.' }}</p>
            </div>
            @if ($hasBanks)
                <button class="btn btn-dark" wire:click="$dispatch('open-month-balances')">Preencher saldos</button>
            @else
                <a class="btn btn-dark" href="{{ route('banks') }}" wire:navigate>Cadastrar banco</a>
            @endif
        </section>
    @else
        @php
            $closed = $currentMonth->isClosed();
            $limit = $summary->openingCredit();
            $used = $summary->creditUsed();
            $usedPercent = $limit > 0 ? (int) round($used / $limit * 100) : 0;
            $previousName = Period::monthName(Period::add($period, -1));
            $delta = fn (int $now, ?int $before) => $before ? (int) round(($now - $before) / $before * 100) : null;
        @endphp

        <div class="grid gap-5 lg:grid-cols-3">
            {{-- Saldo em conta --}}
            <section class="card flex flex-col lg:col-span-2">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <x-segmented model="owner" label="De quem" :options="['' => 'Tudo'] + $users->pluck('name', 'id')->all()" />

                    @if ($closed)
                        <span class="chip gap-1.5 bg-ink text-white"><x-icon name="lock" class="size-3.5" /> Mês fechado</span>
                    @else
                        <span class="chip bg-lime-soft text-forest">Mês aberto</span>
                    @endif
                </div>

                <div class="mt-8">
                    <h2 class="text-sm font-medium text-muted">{{ $closed ? 'Saldo final em conta' : 'Saldo em conta' }}</h2>
                    <div class="mt-1 flex flex-wrap items-center gap-3">
                        <p @class(['money text-5xl font-medium tracking-tight tabular-nums sm:text-6xl', 'text-expense' => $summary->debitAvailable() < 0])>{{ Money::format($summary->debitAvailable()) }}</p>
                        <button type="button" class="icon-btn" x-on:click="hidden = ! hidden" :aria-pressed="hidden.toString()" aria-label="Ocultar valores">
                            <x-icon name="eye" x-show="! hidden" />
                            <x-icon name="eye-off" x-show="hidden" x-cloak />
                        </button>
                    </div>
                    <p class="mt-2 text-sm text-muted">Começou o mês com <span class="money font-semibold text-ink">{{ Money::format($summary->openingDebit()) }}</span></p>
                </div>

                <div class="mt-auto flex items-end justify-between gap-4 pt-8">
                    <div class="grid flex-1 grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center">
                        @unless ($closed)
                            <button class="btn btn-dark px-3 sm:px-5" wire:click="$dispatch('new-transaction', { kind: 'expense' })"><x-icon name="up" class="size-4" /> Nova saída</button>
                            <button class="btn btn-line px-3 sm:px-5" wire:click="$dispatch('new-transaction', { kind: 'income' })"><x-icon name="down" class="size-4" /> Nova entrada</button>
                            <button class="btn px-3 text-muted hover:text-ink" wire:click="$dispatch('open-month-balances')">Saldos iniciais</button>
                            <button class="btn px-3 text-muted hover:text-ink" wire:click="closeMonth"
                                    wire:confirm="Fechar {{ Period::monthName($period) }}? Depois disso nada muda neste mês."><x-icon name="lock" class="size-4" /> Fechar mês</button>
                        @endunless
                    </div>
                    <a class="hidden size-16 shrink-0 items-center justify-center rounded-full bg-lime text-forest transition-colors hover:bg-lime/80 sm:inline-flex"
                       href="{{ route('transactions', $period === Period::current() ? [] : ['mes' => $period]) }}" wire:navigate aria-label="Ver lançamentos">
                        <x-icon name="arrow" class="size-7" />
                    </a>
                </div>
            </section>

            {{-- Crédito --}}
            <section class="relative flex flex-col overflow-hidden rounded-card bg-lime p-5 text-forest sm:p-7">
                {{-- Duas alianças: a conta é dos dois. --}}
                <svg class="pointer-events-none absolute -right-10 -top-8 w-56 opacity-10" viewBox="0 0 200 130" fill="none" stroke="currentColor" stroke-width="18" aria-hidden="true">
                    <circle cx="72" cy="65" r="52" /><circle cx="128" cy="65" r="52" />
                </svg>

                <h2 class="self-start rounded-full bg-forest px-4 py-2 text-sm font-semibold text-lime">Crédito</h2>

                <p class="mt-8 text-sm font-medium">Limite disponível</p>
                <p class="money mt-1 text-4xl font-medium tracking-tight tabular-nums">{{ Money::format($summary->creditAvailable()) }}</p>
                @if ($limit > 0)
                    <span class="chip mt-3 self-start bg-white text-forest">{{ $usedPercent }}% usado</span>
                @endif

                <dl class="mt-auto grid grid-cols-2 gap-2 pt-8">
                    <div class="rounded-2xl bg-white/40 p-3">
                        <dt class="text-xs font-medium">Limite do mês</dt>
                        <dd class="money mt-1 font-semibold tabular-nums">{{ Money::format($limit) }}</dd>
                    </div>
                    <div class="rounded-2xl bg-white/40 p-3">
                        <dt class="text-xs font-medium">Usado</dt>
                        <dd class="money mt-1 font-semibold tabular-nums">{{ Money::format($used) }}</dd>
                    </div>
                </dl>
            </section>
        </div>

        <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            {{-- Saídas por tipo --}}
            <section class="card">
                <div class="flex items-center gap-3">
                    <span class="icon-btn"><x-icon name="bag" /></span>
                    <h2 class="text-lg font-medium">Saídas</h2>
                </div>

                @php
                    $spent = $summary->spent();
                    $slices = $spending->take(3);
                    if ($spending->count() > 3) {
                        $slices->put('Demais', $spending->skip(3)->sum());
                    }
                    $colors = ['#9be15a', '#15420f', '#5c9a3a', '#d8dbd3'];
                    $spentDelta = $delta($spent, $previous?->spent());
                    $circle = 2 * M_PI * 52;
                    $offset = 0;
                @endphp

                <div class="relative mx-auto mt-4 size-44">
                    <svg class="size-full -rotate-90" viewBox="0 0 120 120" aria-hidden="true">
                        <circle cx="60" cy="60" r="52" fill="none" stroke="#eceee8" stroke-width="9" />
                        @foreach ($slices->values() as $i => $cents)
                            @php
                                $length = $spent > 0 ? $cents / $spent * $circle : 0;
                                $gap = $slices->count() > 1 ? 12 : 0;
                            @endphp
                            <circle cx="60" cy="60" r="52" fill="none" stroke="{{ $colors[$i] }}" stroke-width="9" stroke-linecap="round"
                                    stroke-dasharray="{{ max(0.1, $length - $gap) }} {{ $circle }}" stroke-dashoffset="{{ -$offset }}" />
                            @php $offset += $length; @endphp
                        @endforeach
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <p class="money text-xl font-semibold tabular-nums">{{ Money::format($spent) }}</p>
                        @if ($spentDelta !== null)
                            <p class="text-xs font-semibold {{ $spentDelta > 0 ? 'text-expense' : 'text-income' }}">{{ $spentDelta > 0 ? '+' : '' }}{{ $spentDelta }}% que {{ $previousName }}</p>
                        @endif
                    </div>
                </div>

                @if ($spending->isEmpty())
                    <p class="mt-4 text-center text-sm text-muted">Nenhuma saída ainda.</p>
                @else
                    <ul class="mt-5 space-y-2 text-sm">
                        @foreach ($slices as $name => $cents)
                            <li class="flex items-center gap-2">
                                <span class="size-2.5 rounded-full" style="background: {{ $colors[$loop->index] }}"></span>
                                <span class="text-muted">{{ $name }}</span>
                                <span class="money ml-auto font-semibold tabular-nums">{{ Money::format($cents) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Entradas por tipo --}}
            <section class="card">
                <div class="flex items-center gap-3">
                    <span class="icon-btn"><x-icon name="coin" /></span>
                    <h2 class="text-lg font-medium">Entradas</h2>
                </div>

                @php
                    $income = $summary->income();
                    $incomeDelta = $delta($income, $previous?->income());
                @endphp

                <p class="money mt-5 text-4xl font-medium tracking-tight tabular-nums">{{ Money::format($income) }}</p>
                @if ($incomeDelta !== null)
                    <p class="mt-1 text-sm font-semibold {{ $incomeDelta < 0 ? 'text-expense' : 'text-income' }}">{{ $incomeDelta > 0 ? '+' : '' }}{{ $incomeDelta }}% que {{ $previousName }}</p>
                @endif

                @if ($earning->isEmpty())
                    <p class="mt-6 text-sm text-muted">Nenhuma entrada ainda.</p>
                @else
                    <ul class="mt-6 space-y-5 text-sm">
                        @foreach ($earning->take(5) as $name => $cents)
                            @php $share = (int) round($cents / $income * 100); @endphp
                            <li>
                                <div class="flex justify-between gap-3">
                                    <span @class(['font-semibold' => $loop->first, 'text-muted' => ! $loop->first])>{{ $name }}</span>
                                    <span class="money tabular-nums {{ $loop->first ? 'font-semibold' : 'text-muted' }}">{{ Money::format($cents) }}</span>
                                </div>
                                <div class="relative mt-2 h-2 rounded-full bg-off">
                                    <div class="h-full rounded-full {{ $loop->first ? 'bg-lime' : 'bg-[#cfd3c9]' }}" style="width: {{ $share }}%"></div>
                                    @if ($loop->first)
                                        <span class="absolute top-1/2 -translate-x-1/2 -translate-y-1/2 rounded-full bg-forest px-2 py-0.5 text-[11px] font-semibold text-lime"
                                              style="left: clamp(1.25rem, {{ $share }}%, calc(100% - 1.25rem))">{{ $share }}%</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Movimentos --}}
            <section class="card md:col-span-2 lg:col-span-1">
                <div class="flex items-center gap-3">
                    <span class="icon-btn"><x-icon name="list" /></span>
                    <h2 class="text-lg font-medium">Movimentos</h2>
                </div>

                @if ($next = $pending->first())
                    <div class="mt-4 flex items-center gap-3 rounded-2xl border border-due/30 p-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">{{ $next['title'] }} <span class="money tabular-nums">{{ Money::format($next['amount']) }}</span></p>
                            <p class="text-xs font-medium text-due">Vence dia {{ $next['day'] }}</p>
                        </div>
                        <button class="icon-btn size-9 bg-lime text-forest hover:bg-lime/80" aria-label="Pagar {{ $next['title'] }}" title="Pagar"
                                wire:click="$dispatch('pay-bill', { type: '{{ $next['type'] }}', id: {{ $next['id'] }} })"><x-icon name="check" /></button>
                    </div>
                    @if ($pending->count() > 1)
                        <a class="mt-2 block text-right text-xs font-semibold text-muted hover:text-ink" href="{{ route('commitments', $period === Period::current() ? [] : ['mes' => $period]) }}" wire:navigate>
                            Mais {{ $pending->count() - 1 }} a pagar
                        </a>
                    @endif
                @endif

                <ul class="mt-2 divide-y divide-line">
                    @forelse ($recent as $item)
                        @php $incoming = $item->kind === \App\Enums\TransactionKind::Income; @endphp
                        <li class="flex items-center gap-3 py-3" wire:key="recent-{{ $item->id }}">
                            <span class="icon-btn size-9"><x-icon :name="$incoming ? 'down' : 'up'" class="size-4" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold">{{ $item->description }}</p>
                                <p class="text-xs text-muted">{{ $item->date->isToday() ? 'Hoje' : ($item->date->isYesterday() ? 'Ontem' : $item->date->translatedFormat('j \d\e F')) }}</p>
                            </div>
                            <p class="money whitespace-nowrap text-sm font-semibold tabular-nums {{ $incoming ? 'text-income' : 'text-expense' }}">{{ $incoming ? '+' : '-' }}{{ Money::format($item->amount_cents) }}</p>
                        </li>
                    @empty
                        <li class="py-6 text-center text-sm text-muted">Nada registrado ainda.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        <div class="grid gap-5 lg:grid-cols-2">
            <section class="card">
                <h2 class="mb-5 text-lg font-medium">Saldo em conta no mês</h2>
                <x-line-chart :series="$balanceSeries" :labels="$balanceLabels" :every-point="false" :label-every="(int) max(1, ceil(count($balanceLabels) / 8))" />
            </section>
            <section class="card">
                <h2 class="mb-5 text-lg font-medium">Entradas e saídas por mês</h2>
                <x-line-chart :series="$historySeries" :labels="$historyLabels" />
            </section>
        </div>
    @endif
</div>
