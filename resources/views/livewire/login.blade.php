<div class="card w-full max-w-sm">
    <p class="mb-8 text-sm font-semibold text-forest">{{ config('app.name') }}</p>

    @if (! $user)
        <h1 class="mb-5 text-3xl font-medium">Quem está entrando?</h1>
        <div class="grid grid-cols-2 gap-3">
            @foreach ($users as $person)
                <button type="button" wire:key="user-{{ $person->id }}" wire:click="choose({{ $person->id }})"
                        class="flex flex-col items-center gap-3 rounded-3xl bg-off py-6 font-semibold transition-colors hover:bg-lime-soft">
                    <x-avatar :user="$person" class="size-16 text-2xl" />
                    {{ $person->name }}
                </button>
            @endforeach
        </div>
    @else
        <form wire:submit="login" class="space-y-4">
            <h1 class="text-3xl font-medium">Olá, {{ $user->name }}</h1>

            @if ($user->password === null)
                <p class="text-muted">Primeiro acesso. Crie sua senha.</p>
                <x-field label="Nova senha" name="password">
                    <input id="password" type="password" class="field" wire:model="password" autocomplete="new-password" placeholder="Mínimo de 8 caracteres" autofocus>
                </x-field>
                <x-field label="Repita a senha" name="password_confirmation">
                    <input id="password_confirmation" type="password" class="field" wire:model="password_confirmation" autocomplete="new-password">
                </x-field>
                @if ($needsSetupCode)
                    <x-field label="Código de primeiro acesso" name="code">
                        <input id="code" type="text" class="field uppercase" wire:model="code" autocomplete="off" autocapitalize="characters">
                    </x-field>
                @endif
                <button class="btn btn-dark w-full" wire:loading.attr="disabled">Criar senha e entrar</button>
            @else
                <x-field label="Senha" name="password">
                    <input id="password" type="password" class="field" wire:model="password" autocomplete="current-password" autofocus>
                </x-field>
                <button class="btn btn-dark w-full" wire:loading.attr="disabled">Entrar</button>
            @endif

            <button type="button" class="w-full text-sm font-medium text-muted hover:text-ink" wire:click="back">Trocar pessoa</button>
        </form>
    @endif
</div>
