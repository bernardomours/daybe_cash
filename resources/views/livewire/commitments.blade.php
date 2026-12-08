@php
    use App\Support\Money;
    use App\Support\Period;
    $canPay = $currentMonth && ! $currentMonth->isClosed();
@endphp

<div class="space-y-5">
    <h1 class="text-3xl font-medium">Fixos e parcelas</h1>

    <div class="grid items-start gap-5 lg:grid-cols-2">
        {{-- Gastos fixos --}}
        <section class="card">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-medium">Gastos fixos</h2>
                    <p class="text-sm text-muted"><span class="money font-semibold text-ink">{{ Money::format($fixedTotal) }}</span> por mês</p>
                </div>
                <button class="btn btn-dark" wire:click="create('fixed')"><x-icon name="plus" class="size-4" /> Adicionar</button>
            </div>

            <ul class="mt-4 divide-y divide-line">
                @forelse ($fixed as $item)
                    <li class="flex items-center gap-3 py-4" wire:key="fixed-{{ $item->id }}">
                        <div @class(['min-w-0 flex-1', 'opacity-50' => ! $item->active])>
                            <button class="block max-w-full truncate text-left font-semibold underline-offset-4 hover:underline" wire:click="editFixed({{ $item->id }})">{{ $item->name }}</button>
                            <p class="text-sm text-muted">{{ $item->category->name }}, dia {{ $item->due_day }}, {{ $item->bank->name }}</p>
                        </div>
                        <p class="money whitespace-nowrap font-semibold tabular-nums">{{ Money::format($item->amount_cents) }}</p>
                        <div class="w-20 shrink-0 text-right">
                            @if (in_array($item->id, $paidFixed))
                                <span class="chip bg-lime-soft text-forest">Pago</span>
                            @elseif (! $item->active)
                                <button class="chip bg-off text-muted hover:bg-line" wire:click="toggleFixed({{ $item->id }})">Retomar</button>
                            @elseif ($canPay)
                                <button class="btn btn-lime h-9 px-4" wire:click="$dispatch('pay-bill', { type: 'fixed', id: {{ $item->id }} })">Pagar</button>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="py-8 text-center text-muted">Nenhum gasto fixo. Comece pela casa, academia ou IAs.</li>
                @endforelse
            </ul>
        </section>

        {{-- Parcelas e contas avulsas --}}
        <section class="card">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-medium">Parcelas e avulsas</h2>
                    <p class="text-sm text-muted">Falta pagar <span class="money font-semibold text-ink">{{ Money::format($remainingTotal) }}</span></p>
                </div>
                <button class="btn btn-dark" wire:click="create('installment')"><x-icon name="plus" class="size-4" /> Adicionar</button>
            </div>

            <ul class="mt-4 divide-y divide-line">
                @forelse ($installments as $item)
                    @php $paid = $item->paidCount(); @endphp
                    <li class="py-4" wire:key="installment-{{ $item->id }}">
                        <div class="flex items-center gap-3">
                            <div class="min-w-0 flex-1">
                                <button class="block max-w-full truncate text-left font-semibold underline-offset-4 hover:underline" wire:click="editInstallment({{ $item->id }})">{{ $item->name }}</button>
                                <p class="text-sm text-muted">{{ $item->typeLabel() }}, dia {{ $item->due_day }}, {{ $item->bank->name }}</p>
                            </div>
                            <p class="money whitespace-nowrap font-semibold tabular-nums">{{ Money::format($item->amount_cents) }}</p>
                            <div class="w-20 shrink-0 text-right">
                                @if (in_array($item->id, $paidInstallments))
                                    <span class="chip bg-lime-soft text-forest">Pago</span>
                                @elseif ($item->isSettled())
                                    <span class="chip bg-forest text-lime">Quitado</span>
                                @elseif ($canPay && $item->isPendingIn($period))
                                    <button class="btn btn-lime h-9 px-4" wire:click="$dispatch('pay-bill', { type: 'installment', id: {{ $item->id }} })">Pagar</button>
                                @elseif ($item->first_period > $period)
                                    <span class="chip bg-off text-muted">Futuro</span>
                                @endif
                            </div>
                        </div>

                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-off" role="progressbar" aria-label="Parcelas pagas de {{ $item->name }}" aria-valuemin="0" aria-valuemax="{{ $item->count }}" aria-valuenow="{{ $paid }}">
                            <div class="h-full rounded-full bg-lime" style="width: {{ $paid / $item->count * 100 }}%"></div>
                        </div>
                        <div class="mt-1.5 flex justify-between gap-3 text-xs text-muted">
                            <span>{{ $paid }} de {{ $item->count }} {{ $item->count === 1 ? 'paga' : 'pagas' }}</span>
                            <span>{{ $item->count === 1 ? Period::short($item->first_period) : Period::short($item->first_period).' até '.Period::short($item->lastPeriod()) }}</span>
                        </div>
                    </li>
                @empty
                    <li class="py-8 text-center text-muted">Nenhuma parcela ou conta avulsa.</li>
                @endforelse
            </ul>
        </section>
    </div>

    @if ($form)
        @php $isInstallment = $form === 'installment'; @endphp
        <x-modal :title="$isInstallment ? ($editingId ? 'Editar parcela' : 'Nova parcela ou conta') : ($editingId ? 'Editar gasto fixo' : 'Novo gasto fixo')" close="clear">
            @if ($banks->isEmpty())
                <p class="mb-5 text-muted">Cadastre um banco primeiro.</p>
                <a class="btn btn-dark w-full" href="{{ route('banks') }}" wire:navigate>Cadastrar banco</a>
            @else
                <form wire:submit="save" class="space-y-4">
                    <x-field label="Nome" name="name">
                        <input id="name" class="field" wire:model="name" maxlength="80" placeholder="{{ $isInstallment ? 'Ex.: notebook' : 'Ex.: aluguel' }}">
                    </x-field>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-field :label="$isInstallment ? 'Valor da parcela' : 'Valor'" name="amount">
                            <x-money-input id="amount" wire:model="amount" />
                        </x-field>
                        <x-field label="Vence no dia" name="dueDay">
                            <input id="dueDay" class="field" wire:model="dueDay" type="number" min="1" max="31" inputmode="numeric" placeholder="1 a 31">
                        </x-field>
                        <x-field label="Tipo" name="categoryId">
                            <select id="categoryId" class="field" wire:model="categoryId">
                                <option value="">Escolha</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </x-field>
                        <x-field label="Banco" name="bankId">
                            <select id="bankId" class="field" wire:model="bankId">
                                <option value="">Escolha</option>
                                @foreach ($banks as $bank)
                                    <option value="{{ $bank->id }}">{{ $bank->label() }}</option>
                                @endforeach
                            </select>
                        </x-field>
                    </div>

                    <x-segmented model="method" label="Forma de pagamento" :options="['debit' => 'Débito', 'credit' => 'Crédito']" />

                    @if ($isInstallment)
                        <div class="grid grid-cols-2 gap-4">
                            <x-field label="Parcelas" name="count">
                                <input id="count" class="field" wire:model.live.debounce.400ms="count" type="number" min="1" max="480" inputmode="numeric" placeholder="1 se for avulsa">
                            </x-field>
                            <x-field label="Já pagas" name="alreadyPaid">
                                <input id="alreadyPaid" class="field" wire:model="alreadyPaid" type="number" min="0" inputmode="numeric">
                            </x-field>
                            <x-field label="Primeira parcela" name="firstPeriod" class="col-span-2">
                                <input id="firstPeriod" class="field" wire:model.live="firstPeriod" type="month">
                            </x-field>
                        </div>
                        @if (Period::valid($firstPeriod) && (int) $count > 1 && (int) $count <= 480)
                            <p class="rounded-2xl bg-lime-soft px-4 py-3 text-sm font-medium text-forest">
                                Última parcela em {{ mb_strtolower(Period::label(Period::add($firstPeriod, (int) $count - 1))) }}.
                            </p>
                        @endif
                    @endif

                    <button class="btn btn-dark h-12 w-full" wire:loading.attr="disabled">Salvar</button>

                    @if ($editingId)
                        <div class="flex justify-center gap-6 text-sm font-semibold text-muted">
                            @unless ($isInstallment)
                                <button type="button" class="hover:text-ink" wire:click="toggleFixed({{ $editingId }})" x-on:click="$refs.close.click()">
                                    {{ $fixed->firstWhere('id', $editingId)?->active ? 'Pausar' : 'Retomar' }}
                                </button>
                            @endunless
                            <button type="button" class="hover:text-expense" wire:click="delete" wire:confirm="Apagar {{ $name }}?">Apagar</button>
                        </div>
                    @endif
                </form>
            @endif
        </x-modal>
    @endif
</div>
