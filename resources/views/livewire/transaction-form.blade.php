<div>
    @if ($open)
        <x-modal :title="$transactionId ? 'Editar lançamento' : ['expense' => 'Nova saída', 'income' => 'Nova entrada', 'invoice' => 'Pagar fatura'][$kind]" close="$set('open', false)">
            <form wire:submit="save" class="space-y-4">
                @unless ($fixedExpenseId || $installmentId)
                    <x-segmented model="kind" label="Tipo de lançamento" :options="['expense' => 'Saída', 'income' => 'Entrada', 'invoice' => 'Fatura']" />
                @endunless

                <x-field label="Valor" name="amount">
                    <x-money-input id="amount" wire:model="amount" class="h-14 text-2xl font-semibold" />
                </x-field>

                @if ($kind === 'expense')
                    <x-segmented model="method" label="Forma de pagamento" :options="['debit' => 'Débito', 'credit' => 'Crédito']" />
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    @if ($kind !== 'invoice')
                        <x-field label="Tipo" name="categoryId" wire:key="category-{{ $kind }}">
                            <select id="categoryId" class="field" wire:model="categoryId">
                                <option value="">Escolha</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </x-field>
                    @endif

                    <x-field :label="$kind === 'income' ? 'Entrou em' : ($kind === 'invoice' ? 'Pago com a conta' : 'Banco')" name="bankId">
                        <select id="bankId" class="field" wire:model="bankId">
                            <option value="">Escolha</option>
                            @foreach ($banks as $bank)
                                <option value="{{ $bank->id }}">{{ $bank->label() }}</option>
                            @endforeach
                        </select>
                    </x-field>

                    @if ($kind === 'invoice')
                        <x-field label="Cartão" name="cardBankId">
                            <select id="cardBankId" class="field" wire:model="cardBankId">
                                <option value="">Escolha</option>
                                @foreach ($banks as $bank)
                                    <option value="{{ $bank->id }}">{{ $bank->label() }}</option>
                                @endforeach
                            </select>
                        </x-field>
                    @endif

                    <x-field label="Data" name="date">
                        <input id="date" type="date" class="field" wire:model="date">
                    </x-field>
                </div>

                <x-field label="Descrição" name="description">
                    <input id="description" type="text" class="field" wire:model="description" maxlength="120"
                           placeholder="{{ ['expense' => 'Ex.: compras da semana', 'income' => 'Ex.: site do cliente', 'invoice' => 'Ex.: fatura de dezembro'][$kind] }}">
                </x-field>

                <button class="btn btn-dark h-12 w-full" wire:loading.attr="disabled">Salvar</button>
            </form>
        </x-modal>
    @endif
</div>
