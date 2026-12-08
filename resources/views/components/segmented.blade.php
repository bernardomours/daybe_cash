@props(['model', 'options', 'label'])

<fieldset {{ $attributes->class('flex rounded-full bg-off p-1') }}>
    <legend class="sr-only">{{ $label }}</legend>
    @foreach ($options as $value => $text)
        <label class="flex-1" wire:key="{{ $model }}-{{ $value }}">
            <input type="radio" class="peer sr-only" name="{{ $model }}" value="{{ $value }}" wire:model.live="{{ $model }}">
            <span class="block cursor-pointer whitespace-nowrap rounded-full px-4 py-2 text-center text-sm font-medium text-muted peer-checked:bg-white peer-checked:font-semibold peer-checked:text-ink peer-focus-visible:outline-2 peer-focus-visible:outline-forest">{{ $text }}</span>
        </label>
    @endforeach
</fieldset>
