<div class="relative">
    <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-muted">R$</span>
    <input {{ $attributes->class('field pl-11 tabular-nums') }} type="text" inputmode="decimal" autocomplete="off"
           placeholder="0,00" x-data x-mask:dynamic="$money($input, ',', '.')">
</div>
