@php
    $period = \App\Support\Period::resolve(request()->query('mes'));
    $current = \App\Support\Period::current();
    $query = fn (string $p) => $p === $current ? [] : ['mes' => $p];
    $route = request()->route()->getName();
    $pages = [
        'dashboard' => ['Painel', 'home'],
        'transactions' => ['Lançamentos', 'list'],
        'commitments' => ['Fixos e parcelas', 'calendar'],
        'banks' => ['Bancos', 'bank'],
    ];
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex, nofollow">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Painel' }} | {{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-off font-sans text-ink antialiased" x-data="{ hidden: $persist(false).as('ocultar-valores') }" :class="{ 'hide-values': hidden }">
    <div class="mx-auto max-w-6xl px-4 pb-28 pt-5 sm:px-6 lg:pb-10">
        <header class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <x-avatar :user="auth()->user()" />
                <p class="text-2xl font-medium">Olá, {{ auth()->user()->name }}</p>
            </div>

            <nav class="order-last hidden items-center gap-1 lg:order-none lg:flex" aria-label="Principal">
                @foreach ($pages as $name => [$label])
                    <a href="{{ route($name, $query($period)) }}" wire:navigate @if ($route === $name) aria-current="page" @endif
                       @class(['rounded-full px-4 py-2.5 text-sm font-medium transition-colors', 'bg-lime text-forest' => $route === $name, 'text-muted hover:bg-white' => $route !== $name])>{{ $label }}</a>
                @endforeach
            </nav>

            <div class="flex w-full items-center justify-between gap-2 sm:w-auto">
                <div class="flex items-center gap-1 rounded-full bg-white p-1">
                    <a class="icon-btn size-9 bg-white" href="{{ route($route, $query(\App\Support\Period::add($period, -1))) }}" wire:navigate aria-label="Mês anterior"><x-icon name="left" /></a>
                    <span class="min-w-32 text-center text-sm font-semibold">{{ \App\Support\Period::label($period) }}</span>
                    @if ($period <= $current)
                        <a class="icon-btn size-9 bg-white" href="{{ route($route, $query(\App\Support\Period::add($period, 1))) }}" wire:navigate aria-label="Próximo mês"><x-icon name="right" /></a>
                    @else
                        <span class="inline-flex size-9 items-center justify-center text-line"><x-icon name="right" /></span>
                    @endif
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="icon-btn size-11 bg-white" aria-label="Sair" title="Sair"><x-icon name="logout" /></button>
                </form>
            </div>
        </header>

        <main>
            {{ $slot }}
        </main>
    </div>

    <nav class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-4 border-t border-line bg-white px-2 pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Principal">
        @foreach ($pages as $name => [$label, $icon])
            <a href="{{ route($name, $query($period)) }}" wire:navigate @if ($route === $name) aria-current="page" @endif
               class="flex flex-col items-center gap-1 py-2 text-[11px] font-medium {{ $route === $name ? 'text-forest' : 'text-muted' }}">
                <span class="rounded-full px-4 py-1 {{ $route === $name ? 'bg-lime' : '' }}"><x-icon :name="$icon" /></span>
                {{ $name === 'commitments' ? 'Fixos' : $label }}
            </a>
        @endforeach
    </nav>

    <livewire:transaction-form :period="$period" />
    <livewire:month-balances :period="$period" />

    <div class="pointer-events-none fixed inset-x-0 bottom-24 z-[60] flex justify-center px-4 lg:bottom-8" role="status" aria-live="polite"
         x-data="{ message: '', timer: null }"
         x-on:toast.window="message = $event.detail.message; clearTimeout(timer); timer = setTimeout(() => message = '', 3500)">
        <p class="rounded-full bg-forest px-5 py-3 text-sm font-semibold text-lime" x-cloak x-show="message" x-text="message"></p>
    </div>
</body>
</html>
