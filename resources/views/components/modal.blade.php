@props(['title', 'close'])

<div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6" x-data x-trap.inert.noscroll="true"
     x-on:keydown.escape.window="$refs.close.click()">
    <div class="absolute inset-0 bg-ink/40" x-on:click="$refs.close.click()"></div>

    <div class="relative max-h-[92dvh] w-full max-w-lg overflow-y-auto rounded-t-card bg-white p-6 sm:rounded-card sm:p-7"
         role="dialog" aria-modal="true" aria-label="{{ $title }}">
        <div class="mb-5 flex items-center justify-between gap-4">
            <h2 class="text-2xl font-medium">{{ $title }}</h2>
            <button type="button" class="icon-btn" x-ref="close" wire:click="{{ $close }}" aria-label="Fechar janela">
                <x-icon name="close" />
            </button>
        </div>

        {{ $slot }}
    </div>
</div>
