@php use App\Support\Money; @endphp

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-medium">Bancos</h1>
        <button class="btn btn-dark" wire:click="create"><x-icon name="plus" class="size-4" /> Adicionar banco</button>
    </div>

    @if ($banks->isEmpty())
        <section class="card text-muted">Nenhum banco cadastrado.</section>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($banks as $bank)
                <article wire:key="bank-{{ $bank->id }}" @class(['card flex flex-col', 'opacity-60' => ! $bank->active])>
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="truncate text-xl font-semibold">{{ $bank->name }}</h2>
                            <p class="text-sm text-muted">{{ $bank->ownerName() }}{{ $bank->active ? '' : ', desativado' }}</p>
                        </div>
                        <button class="icon-btn size-9" wire:click="edit({{ $bank->id }})" aria-label="Editar {{ $bank->name }}" title="Editar"><x-icon name="edit" class="size-4" /></button>
                    </div>

                    @if ($currentMonth)
                        <dl class="mt-5 space-y-2 text-sm">
                            <div class="flex justify-between gap-3">
                                <dt class="text-muted">Em conta</dt>
                                <dd @class(['money font-semibold tabular-nums', 'text-expense' => ($figures[$bank->id]['debit'] ?? 0) < 0])>{{ Money::format($figures[$bank->id]['debit'] ?? 0) }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-muted">Crédito disponível</dt>
                                <dd class="money font-semibold tabular-nums">{{ Money::format($figures[$bank->id]['credit'] ?? 0) }}</dd>
                            </div>
                        </dl>
                    @endif

                    <div class="mt-5 flex gap-4 text-sm font-semibold text-muted">
                        <button class="hover:text-ink" wire:click="toggle({{ $bank->id }})">{{ $bank->active ? 'Desativar' : 'Reativar' }}</button>
                        <button class="hover:text-expense" wire:click="delete({{ $bank->id }})" wire:confirm="Apagar {{ $bank->name }}?">Apagar</button>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    <section class="card">
        <h2 class="text-lg font-medium">Tipos de lançamento</h2>

        @foreach ($categoryGroups as $group => $categories)
            <h3 class="mb-2 mt-4 text-sm font-semibold text-muted">{{ $group }}</h3>
            <ul class="flex flex-wrap gap-2">
                @foreach ($categories as $category)
                    <li class="flex items-center gap-1 rounded-full bg-off py-1 pl-4 pr-1 text-sm font-medium" wire:key="category-{{ $category->id }}">
                        {{ $category->name }}
                        <button class="inline-flex size-7 items-center justify-center rounded-full text-muted hover:bg-line hover:text-ink"
                                wire:click="deleteCategory({{ $category->id }})" wire:confirm="Remover {{ $category->name }}?" aria-label="Remover {{ $category->name }}"><x-icon name="close" class="size-3.5" /></button>
                    </li>
                @endforeach
            </ul>
        @endforeach

        <form wire:submit="addCategory" class="mt-6 flex flex-wrap items-start gap-3">
            <x-segmented model="categoryKind" label="Grupo do novo tipo" :options="['expense' => 'Saída', 'income' => 'Entrada']" />
            <div class="min-w-48 flex-1">
                <label class="sr-only" for="categoryName">Nome do novo tipo</label>
                <input id="categoryName" class="field h-11" wire:model="categoryName" maxlength="40" placeholder="Novo tipo, ex.: pet">
                @error('categoryName') <p class="mt-1.5 text-sm font-medium text-expense" role="alert">{{ $message }}</p> @enderror
            </div>
            <button class="btn btn-lime">Adicionar</button>
        </form>
    </section>

    @if ($open)
        <x-modal :title="$editingId ? 'Editar banco' : 'Novo banco'" close="$set('open', false)">
            <form wire:submit="save" class="space-y-4">
                <x-field label="Nome" name="name">
                    <input id="name" class="field" wire:model="name" maxlength="60" placeholder="Ex.: Nubank" autofocus>
                </x-field>
                <x-field label="Titular" name="ownerId">
                    <select id="ownerId" class="field" wire:model="ownerId">
                        @foreach ($users as $person)
                            <option value="{{ $person->id }}">{{ $person->name }}</option>
                        @endforeach
                        <option value="">Conjunta</option>
                    </select>
                </x-field>
                <button class="btn btn-dark h-12 w-full" wire:loading.attr="disabled">Salvar</button>
            </form>
        </x-modal>
    @endif
</div>
