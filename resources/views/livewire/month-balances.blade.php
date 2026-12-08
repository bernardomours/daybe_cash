<div>
    @if ($open)
        <x-modal :title="'Saldos de '.\App\Support\Period::monthName($period)" close="$set('open', false)">
            @if ($banks->isEmpty())
                <p class="mb-5 text-muted">Cadastre um banco primeiro.</p>
                <a class="btn btn-dark w-full" href="{{ route('banks') }}" wire:navigate>Cadastrar banco</a>
            @else
                <form wire:submit="save" class="space-y-5">
                    <p class="text-muted">Quanto há em cada conta e o limite livre no crédito.</p>

                    @foreach ($banks as $bank)
                        <fieldset wire:key="balance-{{ $bank->id }}">
                            <legend class="mb-2 font-semibold">{{ $bank->name }} <span class="font-normal text-muted">{{ $bank->ownerName() }}</span></legend>
                            <div class="grid grid-cols-2 gap-3">
                                <x-field label="Em conta" :name="'rows.'.$bank->id.'.debit'">
                                    <x-money-input :id="'rows.'.$bank->id.'.debit'" wire:model="rows.{{ $bank->id }}.debit" />
                                </x-field>
                                <x-field label="Crédito" :name="'rows.'.$bank->id.'.credit'">
                                    <x-money-input :id="'rows.'.$bank->id.'.credit'" wire:model="rows.{{ $bank->id }}.credit" />
                                </x-field>
                            </div>
                        </fieldset>
                    @endforeach

                    @error('rows') <p class="text-sm font-medium text-expense" role="alert">{{ $message }}</p> @enderror

                    <button class="btn btn-dark h-12 w-full" wire:loading.attr="disabled">Salvar saldos</button>
                </form>
            @endif
        </x-modal>
    @endif
</div>
